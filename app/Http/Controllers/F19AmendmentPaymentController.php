<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PaymentMethod;
use App\Services\F19OrderBalance as Balance;
use App\Services\F19BalancePaypal as Paypal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class F19AmendmentPaymentController extends Controller
{
    public static function nexiConfigured(): bool {
        $endpoint=(string)(config('services.nexi.base_url')?:env('NEXI_BASE_URL'));
        return filled((config('services.nexi.alias')?:env('XPAY_ALIAS'))) && filled((config('services.nexi.secret')?:env('XPAY_SECRET')))
            && filter_var($endpoint,FILTER_VALIDATE_URL) && parse_url($endpoint,PHP_URL_SCHEME)==='https';
    }

    public function selectApp(Request $request, string $orderNumber) {
        $request->validate(['method'=>'required|in:bank_transfer,cash_on_delivery']);
        $order = Order::where('user_id',$request->user()->id)
            ->where('order_number',$orderNumber)->firstOrFail();
        return $this->select($request,(int)$order->id);
    }

    public function select(Request $request,int $id) {
        abort_unless(Balance::selectionReady(),503);
        $user=$request->user();
        abort_unless($user && $user->role==='user' && $user->deleted_at===null,403);
        $v=$request->validate([
            'method'=>'required|in:stripe,paypal,bank_transfer,cash_on_delivery',
            'card'=>'nullable|string|max:32',
            'expected_total'=>'required|integer|min:1',
        ]);
        $method=$v['method'];
        $card=null;
        if($method==='stripe') {
            if(!self::nexiConfigured()) Balance::fail('Pagamento Nexi non disponibile.');
            $value=$v['card']??'new';
            if($value!=='new') {
                if(!ctype_digit($value)) Balance::fail('Carta non valida.');
                $card=PaymentMethod::where('user_id',$user->id)->whereKey((int)$value)->firstOrFail();
                if(!$card->stripe_payment_method_id) Balance::fail('Carta non disponibile.');
            }
        }
        if($method==='paypal' && !Paypal::configured()) Balance::fail('PayPal non disponibile.');
        [$order,$attempt]=DB::transaction(function()use($id,$user,$v,$method,$card){
            $o=DB::table('orders')->where('id',$id)->where('user_id',$user->id)->lockForUpdate()->first();
            abort_unless($o,404);
            $b=DB::table('f19_order_balances')->where('order_id',$id)->lockForUpdate()->first();
            abort_unless($b && $b->kind==='amendment' && (int)$b->user_id===(int)$user->id,404);
            if(!in_array($o->status,['pending','processing'],true)||$o->tracking_number||$b->status!=='due'||$b->due_cents<=0
                ||$b->selected_payment_method||$b->paypal_state||$b->paypal_order_id||Balance::nexiPending($id))
                Balance::fail('Una scelta è già registrata o il saldo non è più disponibile. Ricarica l’ordine.');
            if((int)$b->total_cents!==(int)$v['expected_total']) Balance::fail('Importo aggiornato. Ricarica l’ordine.');
            // The original contractual COD fee is retained; new COD adds exactly 200 cents once.
            $fee=(int)$b->cod_fee_cents;
            $extra=$method==='cash_on_delivery' && !$fee ? 200 : 0;
            $total=(int)$b->total_cents+$extra;
            $due=$total-(int)$b->original_paid_cents-(int)$b->wallet_used_cents-(int)$b->received_cents;
            if($due<=0 || $total>99999999) Balance::fail('Importo non valido.');
            $external=in_array($method,['bank_transfer','cash_on_delivery'],true);
            DB::table('f19_order_balances')->where('id',$b->id)->update([
                'selected_payment_method'=>$method,'method_selected_at'=>now(),'cod_fee_cents'=>$fee+$extra,
                'total_cents'=>$total,'due_cents'=>$due,'status'=>$external?'external_due':'due','updated_at'=>now(),
            ]);
            // Keep gateway/transaction_id of the original payment in orders and in the immutable balance snapshot.
            DB::table('orders')->where('id',$id)->update([
                'payment_method'=>$method,'total'=>Balance::decimal($total),'payment_status'=>'pending','updated_at'=>now(),
            ]);
            $attempt=null;
            if($method==='stripe') {
                // Same XPay OneClick PP/PR parameters as checkout; separate persisted transaction, no cart/order recreation.
                $attempt=[
                    'balance_id'=>$b->id,'order_id'=>$id,'user_id'=>$user->id,
                    'cod_trans'=>'PS'.strtoupper(bin2hex(random_bytes(10))),
                    'num_contratto'=>$card?(string)$card->stripe_payment_method_id:'NC_'.strtoupper(bin2hex(random_bytes(12))),
                    'tipo_richiesta'=>$card?'PR':'PP','amount_cents'=>$due,'status'=>'created',
                    'created_at'=>now(),'updated_at'=>now(),
                ];
                DB::table('f19_balance_nexi_attempts')->insert($attempt);
            }
            return [$o,$attempt];
        },3);
        if($method==='paypal') return app(F19WalletController::class)->start($request,$id,app(Paypal::class));
        if($attempt) {
            $secret=(string)(config('services.nexi.secret')?:env('XPAY_SECRET'));
            $requestUrl=(string)(config('services.nexi.base_url')?:env('NEXI_BASE_URL'));
            $params=[
                'alias'=>(string)(config('services.nexi.alias')?:env('XPAY_ALIAS')),
                'importo'=>$attempt['amount_cents'],'divisa'=>'EUR','codTrans'=>$attempt['cod_trans'],
                'url'=>route('f19.balance.nexi.callback'),'url_back'=>url('/order-detail/'.$order->order_number),
                'num_contratto'=>$attempt['num_contratto'],'tipo_servizio'=>'paga_oc3d',
                'tipo_richiesta'=>$attempt['tipo_richiesta'],
                'nome'=>$user->name,'cognome'=>$user->surname,'email'=>$user->email,
            ];
            $params['mac']=sha1('codTrans='.$params['codTrans'].'divisa=EURimporto='.$params['importo'].$secret);
            // Reuse the same hosted auto-submitting form as the normal checkout.
            return response()->view('cart.pagamento',compact('requestUrl','params'))->header('Cache-Control','no-store')->header('Referrer-Policy','no-referrer');
        }
        try {
            app(\App\Services\Google\GmailService::class)->sendEmail($user->email,
                'Modalità di pagamento ordine #'.$order->order_number.' - Farmacia19',
                'emails.f19-amendment-payment-selected',['order'=>$order,'balance'=>Balance::record($id)]);
        } catch(\Throwable $e) { report($e); }
        if ($request->expectsJson()) return response()->json(['success'=>true]);
        return redirect('/order-detail/'.$order->order_number)->with('success',$method==='cash_on_delivery'
            ?'Contrassegno confermato. Trovi l’importo da riscuotere nel riepilogo.':'Bonifico selezionato. Segui le istruzioni nel riepilogo.');
    }

    // Public gateway callback: never trust the browser session or an unsigned result.
    public function callback(Request $request) {
        abort_unless(Balance::selectionReady(),503);
        $cod=(string)$request->input('codTrans','');
        abort_unless(preg_match('/^PS[A-F0-9]{20}$/D',$cod),404);
        $a=DB::table('f19_balance_nexi_attempts')->where('cod_trans',$cod)->first();
        abort_unless($a,404);
        $secret=(string)(config('services.nexi.secret')?:env('XPAY_SECRET'));
        $esito=(string)$request->input('esito','');
        $amount=(string)$request->input('importo','');
        $currency=(string)$request->input('divisa','');
        $date=(string)$request->input('data','');
        $time=(string)$request->input('orario','');
        $auth=(string)$request->input('codAut','');
        $mac=(string)$request->input('mac','');
        // Same extended DispatcherServlet response MAC as the working Nexi app checkout.
        $expected=sha1('codTrans='.$cod.'esito='.$esito.'importo='.$amount.'divisa='.$currency
            .'data='.$date.'orario='.$time.'codAut='.$auth.$secret);
        abort_unless($secret!=='' && preg_match('/^[a-f0-9]{40}$/iD',$mac) && hash_equals($expected,strtolower($mac))
            && ctype_digit($amount) && (int)$amount===(int)$a->amount_cents && $currency==='EUR',403,'Verifica Nexi non riuscita.');
        $order=DB::transaction(function()use($request,$a,$esito,$auth){
            $o=DB::table('orders')->where('id',$a->order_id)->lockForUpdate()->first();
            $b=DB::table('f19_order_balances')->where('id',$a->balance_id)->lockForUpdate()->first();
            $current=DB::table('f19_balance_nexi_attempts')->where('id',$a->id)->lockForUpdate()->first();
            abort_unless($o && $b && $current && (int)$b->order_id===(int)$o->id,404);
            if($current->status==='completed') return $o;
            if($current->status!=='created' || $b->status!=='due' || $b->selected_payment_method!=='stripe'
                || $o->status==='cancelled' || (int)$b->due_cents!==(int)$current->amount_cents)
                abort(409,'Pagamento da riconciliare con l’assistenza.');
            if($esito==='OK') {
                abort_unless((string)$request->input('codiceEsito','')==='0' && $auth!=='' && strlen($auth)<=100,403);
                if($current->tipo_richiesta==='PP')
                    abort_unless((string)$request->input('num_contratto','')===$current->num_contratto,403,'Contratto Nexi non valido.');
                DB::table('f19_balance_nexi_attempts')->where('id',$current->id)->update([
                    'status'=>'completed','authorization'=>$auth,'verified_at'=>now(),'updated_at'=>now()]);
                DB::table('f19_order_balances')->where('id',$b->id)->update([
                    'received_cents'=>$b->due_cents,'status'=>'settled','paid_at'=>now(),'updated_at'=>now()]);
                DB::table('orders')->where('id',$o->id)->update(['payment_status'=>'paid','paid_at'=>now(),'updated_at'=>now()]);
            } elseif($esito==='KO') {
                // Only an authenticated definitive rejection unlocks another choice.
                DB::table('f19_balance_nexi_attempts')->where('id',$current->id)->update([
                    'status'=>'failed','verified_at'=>now(),'updated_at'=>now()]);
                DB::table('f19_order_balances')->where('id',$b->id)->update([
                    'selected_payment_method'=>null,'method_selected_at'=>null,'updated_at'=>now()]);
                DB::table('orders')->where('id',$o->id)->update(['payment_method'=>$b->original_payment_method,'updated_at'=>now()]);
            }
            // Any other result or return without a callback stays pending, preventing double payment.
            return $o;
        },3);
        return redirect('/order-detail/'.$order->order_number);
    }
}
