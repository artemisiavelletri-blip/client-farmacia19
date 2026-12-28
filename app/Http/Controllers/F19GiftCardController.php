<?php
namespace App\Http\Controllers;

use App\Services\{F19GiftCards as Gift,F19GiftPaypal,F19OrderBalance,F19BalancePaypal};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Cache,Schema};
use Illuminate\Support\{Str,Carbon};


class F19GiftCardController extends Controller
{
    private function ready():void {abort_unless(Schema::hasTable('f19_gift_cards')&&F19OrderBalance::ready(),503);}
    private function customer(Request $r):int{
        $this->ready();$u=$r->user();abort_unless($u&&$u->role==='user'&&$u->deleted_at===null,403);return (int)$u->id;
    }
    private function settings(){
        $this->ready();$s=Gift::settings();abort_unless($s&&Gift::visible(),404);return $s;
    }
    public function index(Request $r){
        $this->ready();
        $settings=Gift::settings();
        abort_unless($settings,404);
        // Keep navigation available; only permitted customers may start a payment.
        if(!Gift::visible()){
            return response()->view('gift-cards.unavailable')->header('Cache-Control','private, no-store');
        }
        $nonce=(string)Str::uuid();
        $r->session()->put('f19-gift-form',$nonce);
        $presets=array_values(array_filter(array_map('intval',explode(',',$settings->presets)),fn($c)=>$c>=$settings->min_cents&&$c<=$settings->max_cents));
        $nexi=F19AmendmentPaymentController::nexiConfigured();$paypal=F19BalancePaypal::configured();
        return response()->view('gift-cards.purchase',compact('settings','presets','nonce','nexi','paypal'))->header('Cache-Control','private, no-store');
    }
    public function purchase(Request $r,F19GiftPaypal $paypal){
        $s=$this->settings();
        $v=$r->validate([
            'nonce'=>'required|uuid','amount'=>'required|string|max:10',
            'sender_name'=>'required|string|max:100','sender_surname'=>'required|string|max:100','sender_email'=>'required|email:rfc|max:254',
            'recipient_name'=>'required|string|max:100','recipient_surname'=>'required|string|max:100','recipient_email'=>'required|email:rfc|max:254|confirmed',
            'message'=>'nullable|string|max:500','delivery'=>'required|in:now,later',
            'delivery_date'=>'required_if:delivery,later|nullable|date_format:Y-m-d',
            'method'=>'required|in:card,applepay,googlepay,paypal','terms'=>'accepted',
        ]);
        if(preg_match('/[\r\n]/',$v['sender_email'].$v['recipient_email']))Gift::fail('Indirizzo email non valido.');
        if(!hash_equals((string)$r->session()->get('f19-gift-form',''),$v['nonce']))Gift::fail('Sessione scaduta. Ricarica la pagina.');
        $amount=Gift::amount($v['amount']);
        if($amount<$s->min_cents||$amount>$s->max_cents)Gift::fail('Scegli un importo fra '.Gift::money($s->min_cents).' e '.Gift::money($s->max_cents).'.');
        if($v['method']==='paypal'?!F19BalancePaypal::configured():!F19AmendmentPaymentController::nexiConfigured())Gift::fail('Metodo di pagamento non disponibile.');
        $when=now();
        if($v['delivery']==='later'){
            $rome=now('Europe/Rome')->startOfDay();
            $date=Carbon::createFromFormat('!Y-m-d',$v['delivery_date'],'Europe/Rome')->startOfDay();
            if($date->lte($rome)||$date->gt($rome->copy()->addYear()))Gift::fail('Scegli una data da domani entro un anno.');
            $when=$date->setTime(8,0)->setTimezone(config('app.timezone','UTC'));
        }
        $lock=Cache::lock('f19-gift-create-'.$v['nonce'],180);
        if(!$lock->get()){
            if(Gift::table()->where('reference',$v['nonce'])->exists())return redirect()->route('f19.gift.status',$v['nonce']);
            return response('Richiesta in corso. Attendi la conferma prima di riprovare.',409);
        }
        try{
            if(Gift::table()->where('reference',$v['nonce'])->exists())return redirect()->route('f19.gift.status',$v['nonce']);
            $buyer=$r->user();
            $id=Gift::table()->insertGetId([
                'reference'=>$v['nonce'],'buyer_id'=>$buyer&&$buyer->role==='user'&&$buyer->deleted_at===null?$buyer->id:null,
                'sender_name'=>$v['sender_name'],'sender_surname'=>$v['sender_surname'],'sender_email'=>$v['sender_email'],
                'recipient_name'=>$v['recipient_name'],'recipient_surname'=>$v['recipient_surname'],'recipient_email'=>$v['recipient_email'],
                'message'=>$v['message']??null,'amount_cents'=>$amount,'valid_days'=>$s->valid_days,
                'method'=>$v['method'],'deliver_at'=>$when,'status'=>'pending',
                'nexi_transaction'=>$v['method']==='paypal'?null:'GC'.strtoupper(bin2hex(random_bytes(10))),
                'nexi_contract'=>$v['method']==='paypal'?null:'NC_'.strtoupper(bin2hex(random_bytes(12))),
                'paypal_create_key'=>$v['method']==='paypal'?(string)Str::uuid():null,
                'paypal_capture_key'=>$v['method']==='paypal'?(string)Str::uuid():null,
                'paypal_started_at'=>$v['method']==='paypal'?now():null,
                'terms_accepted_at'=>now(),'terms_version'=>'v1','created_at'=>now(),'updated_at'=>now(),
            ]);
            $g=Gift::table()->where('id',$id)->first();
            if($g->method==='paypal'){
                try{$url=$paypal->start($g);if($url)return redirect()->away($url);}catch(\Throwable $e){report($e);}
                return redirect()->route('f19.gift.status',$g->reference);
            }
            $secret=(string)(config('services.nexi.secret')?:env('XPAY_SECRET'));
            $requestUrl=(string)(config('services.nexi.base_url')?:env('NEXI_BASE_URL'));
            $params=['alias'=>(string)(config('services.nexi.alias')?:env('XPAY_ALIAS')),'importo'=>$g->amount_cents,'divisa'=>'EUR',
                'codTrans'=>$g->nexi_transaction,'url'=>route('f19.gift.nexi.callback'),'url_back'=>route('f19.gift.status',$g->reference),
                'num_contratto'=>$g->nexi_contract,'tipo_servizio'=>'paga_oc3d','tipo_richiesta'=>'PP',
                'nome'=>$g->sender_name,'cognome'=>$g->sender_surname,'email'=>$g->sender_email];
            if($g->method==='applepay')$params['selectedcard']='APPLEPAY';
            if($g->method==='googlepay')$params['selectedcard']='GOOGLEPAY';
            $params['mac']=sha1('codTrans='.$params['codTrans'].'divisa=EURimporto='.$params['importo'].$secret);
            return response()->view('cart.pagamento',compact('requestUrl','params'))->header('Cache-Control','no-store')->header('Referrer-Policy','no-referrer');
        }finally{$lock->release();}
    }
    private function reference(string $ref){
        $this->ready();$g=Gift::table()->where('reference',$ref)->first();abort_unless($g,404);return $g;
    }
    public function status(string $ref){
        $g=$this->reference($ref);
        return response()->view('gift-cards.status',compact('g'))->header('Cache-Control','private, no-store')->header('Referrer-Policy','no-referrer');
    }
    public function paypalReturn(Request $r,string $ref,F19GiftPaypal $paypal){
        $g=$this->reference($ref);
        $token=(string)$r->query('token','');
        if($token!==''&&$g->paypal_order_id&&hash_equals($g->paypal_order_id,$token)){
            try{$paypal->complete($g,$token);}catch(\Throwable $e){report($e);}
        }
        return redirect()->route('f19.gift.status',$ref);
    }
    public function verify(Request $r,string $ref,F19GiftPaypal $paypal){
        $g=$this->reference($ref);
        if($g->method==='paypal'&&$g->status==='pending'){
            try{
                if($g->paypal_order_id)$paypal->complete($g);
                // With a persisted idempotency key, a failed creation can be retried without a second order.
                $g=$this->reference($ref);
                if($g->status==='pending'&&$r->session()->get('f19-gift-form')===$ref&&!$g->paypal_capture_started_at){
                    $url=$paypal->start($g);if($url)return redirect()->away($url);
                }
            }catch(\Throwable $e){report($e);}
        }
        return redirect()->route('f19.gift.status',$ref);
    }
    public function nexiCallback(Request $r){
        $this->ready();
        $cod=(string)$r->input('codTrans','');abort_unless(preg_match('/^GC[A-F0-9]{20}$/D',$cod),404);
        $g=Gift::table()->where('nexi_transaction',$cod)->first();abort_unless($g,404);
        $secret=(string)(config('services.nexi.secret')?:env('XPAY_SECRET'));
        $out=(string)$r->input('esito','');$amount=(string)$r->input('importo','');$cur=(string)$r->input('divisa','');
        $auth=(string)$r->input('codAut','');$mac=(string)$r->input('mac','');
        $expected=sha1('codTrans='.$cod.'esito='.$out.'importo='.$amount.'divisa='.$cur.'data='.$r->input('data','').'orario='.$r->input('orario','').'codAut='.$auth.$secret);
        abort_unless($secret!==''&&preg_match('/^[a-f0-9]{40}$/iD',$mac)&&hash_equals($expected,strtolower($mac))
            &&ctype_digit($amount)&&(int)$amount===(int)$g->amount_cents&&$cur==='EUR',403);
        if($out==='OK'&&(string)$r->input('codiceEsito','')==='0'){
            abort_unless($auth!==''&&strlen($auth)<=100,403);
            if($g->method==='card')abort_unless((string)$r->input('num_contratto','')===$g->nexi_contract,403);
            Gift::paid($g->id,'NX-'.$cod);
        }elseif($out==='KO'){
            Gift::table()->where('id',$g->id)->where('status','pending')->update(['status'=>'failed','updated_at'=>now()]);
        }
        // Ambiguous outcomes stay pending; a browser return cannot confirm payment.
        return redirect()->route('f19.gift.status',$g->reference);
    }
    public function account(Request $r){
        $uid=$this->customer($r);
        $purchases=Gift::table()->where('buyer_id',$uid)->orderByDesc('id')->paginate(10,['*'],'acquistate');
        $redeemed=Gift::table()->where('redeemed_by',$uid)->orderByDesc('id')->paginate(10,['*'],'riscattate');
        $balance=F19OrderBalance::balance($uid);
        return response()->view('gift-cards.account',compact('purchases','redeemed','balance'))->header('Cache-Control','private, no-store');
    }
    public function redeem(Request $r){
        $uid=$this->customer($r);$v=$r->validate(['code'=>'required|string|max:80']);
        try{Gift::redeem($uid,$v['code']);}catch(\Illuminate\Validation\ValidationException $e){return redirect()->route('f19.gift.account')->withErrors($e->errors());}
        return redirect()->route('f19.gift.account')->with('success','Gift Card riscattata. Il saldo è stato aggiornato.');
    }
}
