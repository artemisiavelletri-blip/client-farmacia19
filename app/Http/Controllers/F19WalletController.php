<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Doctor;
use App\Services\F19OrderBalance as Balance;
use App\Services\F19BalancePaypal as Paypal;
use App\Services\CheckoutDetails;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class F19WalletController extends Controller
{
    private function user(Request $r):int {
        abort_unless($r->user() && $r->user()->role==='user' && $r->user()->deleted_at===null,403);
        abort_unless(Balance::ready(),503);
        return (int)$r->user()->id;
    }
    private function mine(Request $r,int $id):Order {
        return Order::where('user_id',$this->user($r))->findOrFail($id);
    }
    public function index(Request $r) {
        $id=$this->user($r);$balance=Balance::balance($id);
        $entries=DB::table('f19_credit_entries as e')->leftJoin('orders as o','o.id','=','e.order_id')->where('e.user_id',$id)
            ->select('e.*','o.order_number')->orderByDesc('e.id')->paginate(15);
        $credits=(int)DB::table('f19_credit_entries')->where('user_id',$id)->where('amount_cents','>',0)->sum('amount_cents');
        $debits=-(int)DB::table('f19_credit_entries')->where('user_id',$id)->where('amount_cents','<',0)->sum('amount_cents');
        return response()->view('auth.f19-wallet',compact('balance','entries','credits','debits'))->header('Cache-Control','private, no-store');
    }
    public function start(Request $r,int $id,Paypal $paypal) {
        $o=$this->mine($r,$id);$lock=Cache::lock('f19-balance-paypal-'.$id,180);
        if(!$lock->get())return back()->with('error','Pagamento in verifica. Riprova tra poco.');
        try {
            $url=$paypal->start($id,(int)$o->user_id);
            return $url?redirect()->away($url):redirect('/order-detail/'.$o->order_number);
        }catch(ValidationException $e){return back()->with('error',$e->errors()['balance'][0]??'Pagamento non disponibile.');}
        catch(\Throwable $e){report($e);return back()->with('error','Pagamento non confermato. Verifica prima di riprovare.');}
        finally{$lock->release();}
    }
    public function returned(Request $r,int $id,Paypal $paypal) {
        $o=$this->mine($r,$id);$lock=Cache::lock('f19-balance-paypal-'.$id,180);
        if(!$lock->get())return redirect('/order-detail/'.$o->order_number)->with('error','Pagamento in verifica.');
        try {
            $token=$r->isMethod('get')?(string)$r->query('token',''):null;
            $ok=$paypal->complete($id,(int)$o->user_id,$token);
            return redirect('/order-detail/'.$o->order_number)->with($ok?'success':'error',$ok?'Pagamento integrativo confermato.':'Pagamento non ancora confermato. Verifica nuovamente senza creare un altro pagamento.');
        }catch(\Throwable $e){report($e);return redirect('/order-detail/'.$o->order_number)->with('error','Esito non ancora confermato. Non ripetere il pagamento; verifica lo stato.');}
        finally{$lock->release();}
    }
    public function cancel(Request $r,int $id) {
        $o=$this->mine($r,$id);$r->validate(['confirm'=>'accepted']);
        if($o->created_at<now()->subHours(24)) Balance::fail('Contatta l’assistenza per annullare questo ordine.');
        Balance::cancelWalletOrder($id,(int)$o->user_id);
        return redirect('/order-detail/'.$o->order_number)->with('success','Ordine annullato e credito restituito.');
    }

    public function checkout(Request $r) {
        if($r->routeIs('f19.wallet.checkout')||!$r->is('api/*')) return app(F19CreditCheckoutController::class)->start($r);
        abort_unless(Balance::selectionReady(),503);
        $uid=$this->user($r);
        $v=$r->validate(['shipping_address'=>'required|integer','expected_total'=>'required|integer|min:1','expected_credit'=>'required|integer|min:1','credit_confirm'=>'accepted','request_id'=>$r->expectsJson()?'required|uuid':'nullable|uuid','credit_method'=>'nullable|in:stripe,paypal,bank_transfer,cash_on_delivery,applepay,googlepay','credit_card'=>'nullable|string|max:32']);
        $lock=Cache::lock('farmacia19:checkout:user:'.$uid,120);
        if(!$lock->get()) {
            if ($r->expectsJson()) return response()->json(['message'=>'Checkout occupato. Verifica gli ordini prima di riprovare.'],409);
            return back()->with('error','Checkout occupato. Riprova.');
        }
        try {
            \App\Services\F19CreditCheckout::assertIdle($uid);
            // Legacy app flow only; web checkout uses confirmed payment attempts.
            $entryKey = !empty($v['request_id']) ? ($r->expectsJson()?'app-wallet-':'web-wallet-').$uid.'-'.$v['request_id'] : null;
            if ($entryKey) {
                $previous = DB::table('f19_credit_entries')->where('user_id',$uid)->where('entry_key',$entryKey)->first();
                if ($previous) {
                    $existing = Order::where('user_id',$uid)->findOrFail($previous->order_id);
                    return $r->expectsJson()?response()->json(['success'=>true,'order_number'=>$existing->order_number,'total'=>(float)$existing->total]):redirect('/order-detail/'.$existing->order_number);
                }
            }
            if ($r->is('api/*') && (int)$v['expected_total']>(int)$v['expected_credit']) {
                return response()->json(['message'=>'Per utilizzare il credito con un pagamento residuo, aggiorna l’app oppure usa il checkout di Farmacia19.it.'],409);
            }
            if(Cache::has('f19-web-nexi-active-'.$uid)) Balance::fail('Pagamento Nexi avviato: attendi la conferma prima di usare il saldo.');
            foreach(['paypal_checkout_attempts'=>['creating','creation_uncertain','created','approved','capture_uncertain','captured','captured_pending_order'],
                'nexi_checkout_attempts'=>['created','pending','paid_pending_order']] as $table=>$states) {
                if(Schema::hasTable($table)&&DB::table($table)->where('user_id',$uid)->whereIn('status',$states)->exists()) Balance::fail('Un pagamento precedente è ancora da verificare.');
            }
            [$order,$selection]=DB::transaction(function()use($uid,$v,$r,$entryKey){
                $user=User::whereKey($uid)->lockForUpdate()->firstOrFail();
                $shipping=$user->shippingAddresses()->find($v['shipping_address']);
                if(!CheckoutDetails::ready($user)||!CheckoutDetails::addressReady($shipping,true)) Balance::fail('Completa i dati di spedizione e fatturazione.');
                $items=$user->cartItems()->orderBy('id')->lockForUpdate()->get();
                if($items->isEmpty()) Balance::fail('Carrello vuoto.');
                $products=\App\Models\Product::whereIn('id',$items->pluck('product_id')->unique())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $items->load(['discounts','product.iva']);
                foreach($items as $item) if(!$products->has($item->product_id)||!$item->product||!$item->product->iva||$item->quantity<=0) Balance::fail('Carrello da aggiornare.');
                $coupons=$items->pluck('discounts')->flatten()->unique('id');
                if($coupons->count()>1) Balance::fail('Coupon non compatibili.');
                $coupon=$coupons->first();
                if($coupon&&$coupon->max_use&&Order::where('user_id',$uid)->where('coupon_id',$coupon->id)->where('status','!=','cancelled')->count()>=$coupon->max_use) Balance::fail('Coupon non più utilizzabile.');
                if($coupon && (!$coupon->isValid()||!empty($coupon->archived_at))) Balance::fail('Coupon non più attivo. Aggiorna il carrello.');
                if($coupon && $items->contains(fn($item)=>$item->discounts->count()!==1 || (int)$item->discounts->first()->id!==(int)$coupon->id))
                    Balance::fail('Coupon incoerente. Aggiorna il carrello.');
                $total=Balance::cents($user->cart_total);$credit=min($total,Balance::balance($uid));
                if($total!==(int)$v['expected_total'] || $credit!==(int)$v['expected_credit'] || $credit<=0 || $total<=0) Balance::fail('Totale o credito cambiato. Ricarica il checkout.');
                $due=$total-$credit;
                $selection=null;
                // Older app versions deliberately retain their existing PayPal-only workflow.
                $legacyApp=$r->expectsJson();
                if($due>0) {
                    if($legacyApp) {
                        if(!Paypal::configured()) Balance::fail('Il pagamento integrativo PayPal non è disponibile.');
                    } else {
                        // The old web button explicitly promised PayPal. New UI always supplies the chosen method.
                        $choice=$v['credit_method']??null;
                        if(!$choice && empty($v['request_id'])) $choice='paypal';
                        if(!$choice) Balance::fail('Seleziona un metodo di pagamento per il residuo.');
                        $selection=app(F19AmendmentPaymentController::class)->prepareSelection($user,$choice,$v['credit_card']??null);
                    }
                }
                $orderMethod=$selection?$selection[0]:'paypal';
                $discount=Balance::cents($user->cart_discount);
                $shippingCents=Balance::cents($user->cart_shipping_cost);
                if($discount>99999 || $total>99999999) Balance::fail('Totale o coupon non supportato.');
                $prescriber=($r->hasSession()?$r->session()->get('prescriber_id'):null)??$user->prescriber_id;
                if($coupon?->doctor_id) $prescriber=$discount>0?$coupon->doctor?->token:null;
                $doctor=$prescriber?Doctor::where('token',$prescriber)->first():null;
                $noIva=Balance::cents($items->sum->subtotalnoiva);$vat=Balance::cents($items->sum->totalvat);
                if(abs($noIva+$vat-$discount+$shippingCents-$total)>1) Balance::fail('Totali del carrello non coerenti.');
                do{$number=strtoupper(Str::random(10));}while(Order::where('order_number',$number)->exists());
                $order=Order::create(['user_id'=>$uid,'prescriber_id'=>$prescriber,'order_number'=>$number,'subtotal'=>Balance::decimal($noIva),'total_vat'=>Balance::decimal($vat),
                    'shipping_cost'=>Balance::decimal($shippingCents),'total'=>Balance::decimal($total),'payment_method'=>$orderMethod,'payment_gateway'=>'f19_credit',
                    'payment_status'=>$due?'pending':'paid','paid_at'=>$due?null:now(),'status'=>'pending','address'=>$shipping->address,'cap'=>$shipping->cap,
                    'city_id'=>$shipping->city_id,'phone'=>$shipping->phone,'recipient_name'=>$shipping->recipient_name,'note'=>$shipping->note,
                    'coupon_id'=>$discount>0?$coupon?->id:null,'couponDiscount'=>$discount>0?Balance::decimal($discount):null]);
                $fixed=$coupon&&$discount>0&&$coupon->fixDiscount;
                $fixedBase=$fixed?$items->filter(fn($line)=>$coupon->appliesToProduct($line->product))->sum->subtotal:0;
                $remain=$fixed?min($fixedBase,$discount/100):0;
                $left=$fixed?$items->filter(fn($line)=>$coupon->appliesToProduct($line->product))->count():0;
                foreach($items as $item) {
                    $p=$item->product;$netLine=(float)$item->subtotal;
                    if($fixed&&$fixedBase>0&&$coupon->appliesToProduct($p)) {
                        $left--; $allocated=$left===0?$remain:min($remain,round(min($fixedBase,$discount/100)*$netLine/$fixedBase,2));
                        $remain-=$allocated;$netLine=max(0,$netLine-$allocated);
                    }
                    $snapshot=$doctor?$doctor->snapshotForProduct($p,$netLine):[];
                    OrderItem::create(array_merge(['order_id'=>$order->id,'product_id'=>$p->id,'product_name'=>$p->name,'price'=>$p->final_price,
                        'vat_percentage'=>$p->iva->percentage,'quantity'=>$item->quantity,'subtotal'=>$item->subtotalnoiva,'vat_amount'=>$item->totalvat],$snapshot));
                }
                Balance::ledger($uid,$order->id,-$credit,'checkout_use','Credito utilizzato per ordine #'.$number,$entryKey??('checkout-'.$order->id));
                DB::table('f19_order_balances')->insert(['order_id'=>$order->id,'user_id'=>$uid,'kind'=>'credit_checkout','original_cents'=>$total,'total_cents'=>$total,
                    'original_payment_method'=>$orderMethod,'selected_payment_method'=>$legacyApp?'paypal':null,'wallet_used_cents'=>$credit,'due_cents'=>$due,'status'=>$due?'due':'settled','paid_at'=>$due?null:now(),'created_at'=>now(),'updated_at'=>now()]);
                // The existing cart has already reserved stock; consume only these rows.
                DB::table('cart_item_discount')->whereIn('cart_item_id',$items->pluck('id'))->delete();
                DB::table('cart_items')->whereIn('id',$items->pluck('id'))->delete();
                $user->prescriber_id=null;$user->save();
                if($selection) {
                    // Atomic: create the order, reserve credit and select the remaining gateway together.
                    [$method,$channel,$card]=$selection;
                    [$selectedOrder,$attempt]=app(F19AmendmentPaymentController::class)->registerSelection((int)$order->id,$user,$total,$method,$card,$channel);
                    $selection=[$method,$channel,$selectedOrder,$attempt];
                }
                return [$order->refresh(),$selection];
            },3);
            if($r->hasSession()) $r->session()->forget('prescriber_id');
            try {app(\App\Services\Google\GmailService::class)->sendEmail($r->user()->email,'Ordine #'.$order->order_number.' - Farmacia19','emails.f19-wallet-order',['order'=>$order,'balance'=>Balance::record($order->id)]);}
            catch(\Throwable $e){report($e);}
            if ($r->expectsJson()) return response()->json(['success'=>true,'order_number'=>$order->order_number,'total'=>(float)$order->total],201);
            if($selection) {
                [$method,$channel,$selectedOrder,$attempt]=$selection;
                try {
                    return app(F19AmendmentPaymentController::class)->dispatchSelection($r,$r->user(),(int)$order->id,$method,$channel,$selectedOrder,$attempt,false);
                } catch(\Throwable $e) {
                    report($e);
                    return redirect('/order-detail/'.$order->order_number)->with('error','Ordine registrato, pagamento da verificare. Non ripetere l’addebito.');
                }
            }
            return redirect('/order-detail/'.$order->order_number)->with('success','Ordine creato con il credito disponibile.');
        }catch(ValidationException $e){if($r->expectsJson()) throw $e; return back()->withErrors($e->errors());}
        finally{$lock->release();}
    }
}
