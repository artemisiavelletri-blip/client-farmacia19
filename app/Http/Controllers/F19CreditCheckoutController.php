<?php
namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PaymentMethod;
use App\Services\F19CreditCheckout as Checkout;
use App\Services\F19OrderBalance as Balance;
use App\Services\F19BalancePaypal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class F19CreditCheckoutController extends Controller
{
    private function lock(int $uid) { return Cache::lock('farmacia19:checkout:user:'.$uid,180); }
    private function result($a) { return redirect()->route('f19.credit.status',$a->request_id); }
    private function mine(Request $r,string $id) {
        abort_unless(Checkout::ready(),503);
        $a=Checkout::get($id);
        abort_unless($a&&$r->user()&&(int)$a->user_id===(int)$r->user()->id,404);
        return $a;
    }
    private function done($a) {
        $order=Order::findOrFail($a->order_id);
        return redirect()->route('cart.shop_checkout_complete',['order_number'=>$order->order_number,'success'=>1,'payment_method'=>$order->payment_method]);
    }
    private function finalize($a):object {
        [$order,$fresh]=Checkout::finalize($a);
        if($fresh) {
            try {
                app(\App\Services\Google\GmailService::class)->sendEmail($order->user->email,'Ordine #'.$order->order_number.' - Farmacia19',
                    'emails.order',['order'=>$order,'orderItems'=>$order->items,'creditCheckoutBalance'=>Balance::record($order->id)]);
            } catch(\Throwable $e){report($e);}
            try {
                \Telegram\Bot\Laravel\Facades\Telegram::sendMessage(['chat_id'=>'-5268274429','text'=>'✅ Nuovo ordine #'.$order->order_number.' — '.Balance::money(Balance::cents($order->total)).' — '.($order->payment_status==='paid'?'Pagato':'In attesa di pagamento')]);
            } catch(\Throwable $e){report($e);}
        }
        return $order;
    }
    private function sdkPending($a,string $message) {
        return response()->json(['message'=>$message,'status_url'=>route('f19.credit.status',$a->request_id)],409);
    }
    private function cancelled($a) {
        return redirect()->route('cart.shop_checkout')->with('f19_checkout_notice',empty($a->credit_deferred)
            ?'Pagamento annullato. Il credito è nuovamente disponibile.'
            :'Pagamento annullato. Il credito non è stato utilizzato.');
    }
    public function start(Request $r) {
        abort_unless(Checkout::ready(),503);
        $user=$r->user();abort_unless($user&&$user->role==='user'&&$user->deleted_at===null,403);
        $uid=(int)$user->id;
        $sdk=$r->routeIs('f19.credit.paypal.create');
        $v=$r->validate(['shipping_address'=>'required|integer','expected_total'=>'required|integer|min:1','expected_credit'=>'required|integer|min:1',
            'credit_confirm'=>'accepted','request_id'=>'required|uuid','credit_method'=>'nullable|in:stripe,paypal,bank_transfer,cash_on_delivery,applepay,googlepay','credit_card'=>'nullable|string|max:32']);
        if($sdk && (($v['credit_method']??null)!=='paypal'||(int)$v['expected_credit']>=(int)$v['expected_total']))
            return response()->json(['message'=>'Seleziona PayPal per il residuo dell’ordine.'],422);
        $lock=$this->lock($uid);
        if(!$lock->get())return $sdk?response()->json(['message'=>'Checkout occupato. Riprova tra poco.'],409):back()->with('error','Checkout occupato. Riprova tra poco.');
        $a=null;
        try {
            if($old=Checkout::get($v['request_id'])) {
                abort_unless((int)$old->user_id===$uid,404);return $sdk?$this->sdkPending($old,'Tentativo già registrato.'): $this->result($old);
            }
            if($active=Checkout::active($uid))return $sdk?$this->sdkPending($active,'Pagamento già avviato.'): $this->result($active);
            if(Cache::has('f19-web-nexi-active-'.$uid)) Balance::fail('Un pagamento Nexi precedente è ancora da verificare.');
            foreach(['paypal_checkout_attempts'=>['creating','creation_uncertain','created','approved','capture_uncertain','captured','captured_pending_order'],
                'nexi_checkout_attempts'=>['created','pending','paid_pending_order']] as $table=>$states) {
                if(Schema::hasTable($table)&&DB::table($table)->where('user_id',$uid)->whereIn('status',$states)->exists()) Balance::fail('Un pagamento precedente è ancora da verificare.');
            }
            $selection=null;
            if((int)$v['expected_total']>(int)$v['expected_credit']) {
                if(empty($v['credit_method'])) Balance::fail('Seleziona un metodo di pagamento.');
                $selection=$this->selection($user,$v['credit_method'],$v['credit_card']??null);
            }
            $a=Checkout::prepare($uid,$v,$r->session()->get('prescriber_id')??$user->prescriber_id,$selection);
            if(!(int)$a->due_cents||in_array($a->method,['bank_transfer','cash_on_delivery'],true)) {
                $this->finalize($a);$r->session()->forget('prescriber_id');return $this->done(Checkout::get($a->request_id));
            }
            if($a->method==='stripe') return $this->nexi($a,$user);
            $link=$this->startPaypal($a,$sdk);
            if($sdk){
                $a=Checkout::get($a->request_id);
                return response()->json(['id'=>$a->paypal_order_id,'status_url'=>route('f19.credit.status',$a->request_id),
                    'verify_url'=>route('f19.credit.verify',$a->request_id),'cancel_url'=>route('f19.credit.cancel',$a->request_id)]);
            }
            return redirect()->away($link);
        } catch(ValidationException $e) {
            if($sdk)return $a?$this->sdkPending($a,$e->errors()['balance'][0]??'Pagamento da verificare.'):
                response()->json(['message'=>$e->errors()['balance'][0]??'Verifica i dati del checkout.'],422);
            if(!$a)return back()->withErrors($e->errors());
            if(!(int)$a->due_cents||in_array($a->method,['bank_transfer','cash_on_delivery'],true)) {
                Checkout::release($a);return back()->withErrors($e->errors());
            }
            return $this->result($a)->with('error',$e->errors()['balance'][0]??'Pagamento da verificare.');
        } catch(\Throwable $e) {
            report($e);
            if($sdk)return $a?$this->sdkPending($a,'Pagamento da verificare.'):response()->json(['message'=>'Impossibile avviare PayPal.'],500);
            if($a)return $this->result($a)->with('error','Impossibile confermare il pagamento. Verifica prima di riprovare.');
            return back()->with('error','Impossibile avviare il pagamento.');
        } finally {$lock->release();}
    }
    private function selection($user,string $choice,?string $cardValue):array {
        $channel=in_array($choice,['applepay','googlepay'],true)?$choice:null;
        $method=$channel?'stripe':$choice;
        $card=null;
        if(!in_array($method,['stripe','paypal','bank_transfer','cash_on_delivery'],true)) Balance::fail('Metodo di pagamento non valido.');
        if($method==='stripe') {
            $endpoint=(string)(config('services.nexi.base_url')?:env('NEXI_BASE_URL'));
            if(!filled(config('services.nexi.alias')?:env('XPAY_ALIAS'))||!filled(config('services.nexi.secret')?:env('XPAY_SECRET'))
                ||!filter_var($endpoint,FILTER_VALIDATE_URL)||parse_url($endpoint,PHP_URL_SCHEME)!=='https') Balance::fail('Pagamento Nexi non disponibile.');
            $value=$channel?'new':($cardValue??'new');
            if($value!=='new') {
                if(!ctype_digit($value))Balance::fail('Carta non valida.');
                $card=PaymentMethod::where('user_id',$user->id)->whereKey((int)$value)->firstOrFail();
                if(!$card->stripe_payment_method_id)Balance::fail('Carta non disponibile.');
            }
        }
        if($method==='paypal'&&!F19BalancePaypal::configured())Balance::fail('PayPal non disponibile.');
        return [$method,$channel,$card];
    }
    private function nexi($a,$user) {
        $secret=(string)(config('services.nexi.secret')?:env('XPAY_SECRET'));
        $requestUrl=(string)(config('services.nexi.base_url')?:env('NEXI_BASE_URL'));
        $backUrl=\Illuminate\Support\Facades\URL::signedRoute('f19.credit.nexi.back',['id'=>$a->request_id]);
        $params=['alias'=>(string)(config('services.nexi.alias')?:env('XPAY_ALIAS')),'importo'=>$a->due_cents,'divisa'=>'EUR','codTrans'=>$a->cod_trans,
            'url'=>route('f19.credit.nexi.callback'),'url_back'=>$backUrl,
            'num_contratto'=>$a->contract,'tipo_servizio'=>'paga_oc3d','tipo_richiesta'=>$a->request_type,
            'nome'=>$user->name,'cognome'=>$user->surname,'email'=>$user->email];
        if($a->channel==='applepay')$params['selectedcard']='APPLEPAY';
        if($a->channel==='googlepay')$params['selectedcard']='GOOGLEPAY';
        $params['mac']=sha1('codTrans='.$params['codTrans'].'divisa=EURimporto='.$params['importo'].$secret);
        return response()->view('cart.f19-credit-nexi',compact('requestUrl','params','backUrl'))->header('Cache-Control','no-store')->header('Referrer-Policy','no-referrer');
    }
    public function nexiCallback(Request $r) {
        abort_unless(Checkout::ready(),503);
        $cod=(string)$r->input('codTrans','');
        abort_unless(preg_match('/^PS[A-F0-9]{20}$/D',$cod),404);
        $a=DB::table(Checkout::TABLE)->where('cod_trans',$cod)->first();abort_unless($a,404);
        $secret=(string)(config('services.nexi.secret')?:env('XPAY_SECRET'));
        $esito=(string)$r->input('esito','');$amount=(string)$r->input('importo','');$currency=(string)$r->input('divisa','');
        $auth=(string)$r->input('codAut','');$mac=(string)$r->input('mac','');
        $expected=sha1('codTrans='.$cod.'esito='.$esito.'importo='.$amount.'divisa='.$currency.'data='.$r->input('data','').'orario='.$r->input('orario','').'codAut='.$auth.$secret);
        abort_unless($secret!==''&&preg_match('/^[a-f0-9]{40}$/iD',$mac)&&hash_equals($expected,strtolower($mac))
            &&ctype_digit($amount)&&(int)$amount===(int)$a->due_cents&&$currency==='EUR',403,'Verifica Nexi non riuscita.');
        $lock=$this->lock((int)$a->user_id);
        if(!$lock->get())return response('Pagamento in verifica.',409);
        try {
            $a=Checkout::get($a->request_id);
            if($a->order_id)return $this->result($a);
            if($a->status==='cancelled') { if($esito==='OK')report(new \RuntimeException('Nexi OK dopo annullamento: '.$a->request_id));return $this->result($a); }
            if($esito==='OK'&&(string)$r->input('codiceEsito','')==='0'&&$auth!==''&&strlen($auth)<=100) {
                if($a->request_type==='PP'&&!$a->channel)abort_unless((string)$r->input('num_contratto','')===$a->contract,403);
                Checkout::update($a,['status'=>'paid_pending_order','verified_at'=>now(),'authorization'=>$auth]);
                $this->finalize(Checkout::get($a->request_id));
                // Preserve the usual contract-saving behavior for a successful new card.
                if($a->request_type==='PP'&&!$a->channel) {
                    try {
                        $pan=(string)$r->input('pan','');$expiry=(string)$r->input('scadenza_pan','');
                        // Only store a masked tail and a plausible expiration, never the full PAN.
                        if(preg_match('/^\d{6}$/D',$expiry)&&strlen($pan)>=4&&ctype_digit(substr($pan,-4))) {
                            PaymentMethod::withTrashed()->firstOrCreate(['user_id'=>$a->user_id,'stripe_payment_method_id'=>$a->contract],
                                ['holder_name'=>trim((string)$r->input('nome','').' '.(string)$r->input('cognome','')),
                                 'brand'=>substr((string)$r->input('brand',''),0,32),'last4'=>substr($pan,-4),
                                 'exp_month'=>substr($expiry,4,2),'exp_year'=>substr($expiry,0,4)]);
                        }
                    } catch(\Throwable $e){report($e);}
                }
            } elseif($esito==='KO'&&!$a->verified_at) Checkout::release($a);
        } catch(\Throwable $e){report($e);}
        finally {$lock->release();}
        return $this->result($a);
    }
    private function paypalBase():string {return config('services.paypal_checkout.mode')==='live'?'https://api-m.paypal.com':'https://api-m.sandbox.paypal.com';}
    private function paypalHttp() {
        abort_unless(F19BalancePaypal::configured(),503);
        $token=Http::asForm()->withBasicAuth(config('services.paypal_checkout.client_id'),config('services.paypal_checkout.client_secret'))
            ->timeout(15)->post($this->paypalBase().'/v1/oauth2/token',['grant_type'=>'client_credentials'])->throw()->json('access_token');
        if(!is_string($token)||$token==='')throw new \RuntimeException('Token PayPal non disponibile.');
        return Http::withToken($token)->acceptJson()->timeout(25);
    }
    private function startPaypal($a,bool $sdk=false):?string {
        if($a->approval_url)return $this->safePaypalLink($a->approval_url);
        Checkout::update($a,['status'=>'creating']);
        try {
            $payload=['intent'=>'CAPTURE','purchase_units'=>[['reference_id'=>'default','description'=>'Acquisto Farmacia19',
                'custom_id'=>'F19-CREDIT-'.$a->request_id,'payee'=>['merchant_id'=>config('services.paypal_checkout.merchant_id')],
                'amount'=>['currency_code'=>'EUR','value'=>Balance::decimal((int)$a->due_cents)]]]];
            // In the normal JS SDK flow, the SDK owns approval navigation.
            // Retain hosted redirects for older clients/explicit direct submissions.
            if(!$sdk)$payload['payment_source']=['paypal'=>['experience_context'=>['brand_name'=>'Farmacia19','user_action'=>'PAY_NOW','shipping_preference'=>'NO_SHIPPING',
                'return_url'=>route('f19.credit.paypal.return',$a->request_id),'cancel_url'=>\Illuminate\Support\Facades\URL::signedRoute('f19.credit.paypal.cancel',['id'=>$a->request_id])]]];
            $remote=$this->paypalHttp()->withHeaders(['PayPal-Request-Id'=>$a->request_id,'Prefer'=>'return=representation'])
                ->post($this->paypalBase().'/v2/checkout/orders',$payload)->throw()->json();
            $remoteId=$remote['id']??null;
            $link=collect($remote['links']??[])->first(fn($l)=>in_array($l['rel']??null,['payer-action','approve'],true))['href']??null;
            if(!is_string($remoteId)||!preg_match('/^[A-Za-z0-9-]{1,100}$/D',$remoteId))throw new \RuntimeException('ID PayPal non valido.');
            $link=$sdk && $link===null?null:$this->safePaypalLink($link);
            Checkout::update($a,['paypal_order_id'=>$remoteId,'approval_url'=>$link,'status'=>'awaiting']);
            return $link;
        }catch(\Throwable $e){Checkout::update($a,['status'=>'uncertain']);throw $e;}
    }
    private function safePaypalLink($link):string {
        if(!is_string($link)||parse_url($link,PHP_URL_SCHEME)!=='https'||!in_array(strtolower((string)parse_url($link,PHP_URL_HOST)),['www.paypal.com','www.sandbox.paypal.com'],true))
            throw new \RuntimeException('Link PayPal non valido.');
        return $link;
    }
    private function validatePaypal(array $data,$a):void {
        $u=$data['purchase_units'][0]??[];
        if(($data['id']??null)!==$a->paypal_order_id||($data['intent']??null)!=='CAPTURE'||count($data['purchase_units']??[])!==1
            ||($u['custom_id']??null)!=='F19-CREDIT-'.$a->request_id||($u['payee']['merchant_id']??null)!==config('services.paypal_checkout.merchant_id')
            ||($u['amount']['currency_code']??null)!=='EUR'||Balance::cents($u['amount']['value']??0)!==(int)$a->due_cents)
            throw new \RuntimeException('Dati pagamento PayPal non corrispondenti.');
    }
    private function checkPaypal($a):void {
        if(!$a->paypal_order_id)return;
        $url=$this->paypalBase().'/v2/checkout/orders/'.rawurlencode($a->paypal_order_id);
        $remote=$this->paypalHttp()->get($url)->throw()->json();$this->validatePaypal($remote,$a);
        $declined=false;
        if(($remote['status']??null)==='APPROVED') {
            if($a->capture_started_at && now()->diffInMinutes(\Illuminate\Support\Carbon::parse($a->capture_started_at),true)>300) return;
            Checkout::update($a,['status'=>'capturing','capture_started_at'=>$a->capture_started_at??now()]);
            try {
                $response=$this->paypalHttp()->withHeaders(['PayPal-Request-Id'=>$a->capture_key,'Prefer'=>'return=representation'])
                    ->withBody('{}','application/json')->post($url.'/capture');
                // A definitive processor decline is safe to abandon only after checking the authoritative order.
                $declined=$response->status()===422&&collect($response->json('details')??[])->contains(fn($d)=>($d['issue']??null)==='INSTRUMENT_DECLINED');
                if(!$response->successful()&&!$declined)$response->throw();
                $remote=$this->paypalHttp()->get($url)->throw()->json();$this->validatePaypal($remote,$a);
            } catch(\Throwable $e) {Checkout::update($a,['status'=>'uncertain']);throw $e;}
        }
        $captures=$remote['purchase_units'][0]['payments']['captures']??[];$c=$captures[0]??[];
        if(($declined&&($remote['status']??null)==='APPROVED'&&count($captures)===0)
            ||(($remote['status']??null)==='VOIDED'&&count($captures)===0)
            ||(count($captures)===1&&in_array($c['status']??null,['DECLINED','FAILED'],true))) {
            Checkout::update($a,['status'=>'awaiting','capture_started_at'=>null]);
            Checkout::release(Checkout::get($a->request_id));
            return;
        }
        if(($remote['status']??null)==='COMPLETED'&&count($captures)===1&&($c['status']??null)==='COMPLETED'
            &&is_string($c['id']??null)&&$c['id']!==''&&($c['amount']['currency_code']??null)==='EUR'
            &&Balance::cents($c['amount']['value']??0)===(int)$a->due_cents) {
            Checkout::update($a,['paypal_capture_id'=>$c['id'],'status'=>'paid_pending_order','verified_at'=>now()]);
            $this->finalize(Checkout::get($a->request_id));
        }
    }
    public function paypalCancel(Request $r,string $id) {
        abort_unless($r->hasValidSignature(),403);
        $a=$this->mine($r,$id);abort_unless($a->method==='paypal',404);
        return $this->cancel($r,$id);
    }
    public function paypalReturn(Request $r,string $id) {
        $a=$this->mine($r,$id);
        abort_unless($a->method==='paypal'&&$a->paypal_order_id&&(string)$r->query('token','')===$a->paypal_order_id,403);
        return $this->verify($r,$id);
    }
    public function verify(Request $r,string $id) {
        $a=$this->mine($r,$id);
        if($r->filled('paypal_order_id'))abort_unless($a->method==='paypal'&&(string)$r->input('paypal_order_id')===$a->paypal_order_id,403);
        $lock=$this->lock((int)$a->user_id);
        if(!$lock->get())return $this->result($a)->with('error','Pagamento in verifica.');
        try {
            $a=$this->mine($r,$id);
            if($a->status!=='cancelled'&&!$a->order_id&&($a->status==='paid_pending_order'||!(int)$a->due_cents||in_array($a->method,['bank_transfer','cash_on_delivery'],true)))$this->finalize($a);
            elseif($a->status!=='cancelled'&&!$a->order_id&&$a->method==='paypal')$this->checkPaypal($a);
            elseif($a->status==='awaiting'&&$a->method==='stripe'&&!$a->verified_at&&$this->nexiNotFound($a))Checkout::release($a);
        }catch(\Throwable $e){report($e);return $this->result($a)->with('error','Pagamento da verificare. Non ripetere l’addebito.');}
        finally{$lock->release();}
        return $this->result($a);
    }
    // Nexi's hosted page appends fields to url_back.
    // The signed URL binds the attempt; the server inquiry, not the browser, establishes absence of payment.
    private function matchesNexiBack(Request $r,$a):bool {
        return in_array((string)$r->query('esito',''),['ANNULLO','ERRORE','KO'],true)
            && (string)$r->query('codTrans','')===$a->cod_trans
            && $this->nexiReturnFieldsMatch($r,$a);
    }
    private function nexiReturnFieldsMatch(Request $r,$a):bool {
        return (!$r->has('esito')||in_array((string)$r->query('esito',''),['ANNULLO','ERRORE','KO'],true))
            && (!$r->has('codTrans')||(string)$r->query('codTrans','')===$a->cod_trans)
            && (!$r->has('divisa')||(string)$r->query('divisa','')==='EUR')
            && (!$r->has('importo')||(ctype_digit((string)$r->query('importo',''))&&(int)$r->query('importo')===(int)$a->due_cents))
            && (!$r->has('alias')||(string)$r->query('alias','')===(string)(config('services.nexi.alias')?:env('XPAY_ALIAS')));
    }
    public function nexiBack(Request $r,string $id) {
        $a=$this->mine($r,$id);
        abort_unless($a->method==='stripe',404);
        // The signed URL has no merchant query parameters, only its signature.
        // Gateway-added fields are untrusted; the signed server inquiry is decisive.
        $extra=array_values(array_diff(array_keys($r->query()),['signature','expires']));
        if(!$r->hasValidSignatureWhileIgnoring($extra))return $this->result($a)->with('error','Ritorno Nexi da verificare.');
        if(!$this->nexiReturnFieldsMatch($r,$a))
            return $this->result($a)->with('error','Ritorno Nexi da verificare.');
        return $this->cancel($r,$id);
    }
    public function status(Request $r,string $id) {
        $a=$this->mine($r,$id);
        if($a->order_id){$r->session()->forget('prescriber_id');return $this->done($a);}
        if($a->status==='cancelled')return $this->cancelled($a);
        // Compatibility with url_back issued before this update.
        if($a->method==='stripe'&&$this->matchesNexiBack($r,$a))return $this->cancel($r,$id);
        // The status URL remains compatible with existing callbacks and saved browser links.
        // Preserve the message through the additional redirect.
        $r->session()->keep(['error','success']);
        return redirect()->route('cart.shop_checkout')->header('Cache-Control','private, no-store');
    }
    public function cancel(Request $r,string $id) {
        $a=$this->mine($r,$id);$lock=$this->lock((int)$a->user_id);
        if(!$lock->get())return $this->result($a)->with('error','Pagamento in verifica.');
        try {
            $a=$this->mine($r,$id);
            if($a->order_id||$a->status==='cancelled')return $this->result($a);
            // PayPal is CAPTURE; only our server can capture, and the same lock prevents a competing capture.
            if(($a->method==='paypal'||in_array($a->method,['bank_transfer','cash_on_delivery'],true))&&!$a->capture_started_at&&!$a->verified_at) Checkout::release($a);
            elseif($a->method==='stripe'&&!$a->verified_at && $this->nexiNotFound($a)) Checkout::release($a);
            else return $this->result($a)->with('error','Esito non ancora definitivo. Non ripetere il pagamento; verifica con l’assistenza.');
        } catch(\Throwable $e){report($e);return $this->result($a)->with('error','Impossibile confermare l’annullamento.');}
        finally{$lock->release();}
        $a=Checkout::get($a->request_id);
        if($a->status==='cancelled')return $this->cancelled($a);
        return $this->result($a);
    }
    private function nexiNotFound($a):bool {
        // Use the same signed inquiry convention as the existing app checkout. No release on timeout.
        $alias=(string)(config('services.nexi.alias')?:env('XPAY_ALIAS'));$secret=(string)(config('services.nexi.secret')?:env('XPAY_SECRET'));
        if(!$alias||!$secret||parse_url((string)(config('services.nexi.base_url')?:env('NEXI_BASE_URL')),PHP_URL_HOST)!=='ecommerce.nexi.it')return false;
        $ts=(string)round(microtime(true)*1000);
        $body=Http::acceptJson()->asJson()->timeout(12)->post('https://ecommerce.nexi.it/ecomm/api/bo/situazioneOrdine',[
            'apiKey'=>$alias,'codiceTransazione'=>$a->cod_trans,'timeStamp'=>$ts,
            'mac'=>sha1('apiKey='.$alias.'codiceTransazione='.$a->cod_trans.'timeStamp='.$ts.$secret)])->throw()->json();
        $esito=(string)($body['esito']??'');$op=(string)($body['idOperazione']??'');$rt=(string)($body['timeStamp']??'');$mac=(string)($body['mac']??'');
        return $op!==''&&$rt!==''&&preg_match('/^[a-f0-9]{40}$/iD',$mac)
            &&hash_equals(sha1('esito='.$esito.'idOperazione='.$op.'timeStamp='.$rt.$secret),strtolower($mac))
            &&$esito==='KO'&&(string)($body['errore']['codice']??'')==='2';
    }
}
