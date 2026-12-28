<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class F19BalancePaypal
{
    private function base(): string {
        return config('services.paypal_checkout.mode')==='live'?'https://api-m.paypal.com':'https://api-m.sandbox.paypal.com';
    }
    public static function configured(): bool {
        return filled(config('services.paypal_checkout.client_id')) && filled(config('services.paypal_checkout.client_secret')) && filled(config('services.paypal_checkout.merchant_id'));
    }
    private function http() {
        if(!self::configured()) F19OrderBalance::fail('PayPal non configurato. Contatta l’assistenza.');
        $token=Http::asForm()->withBasicAuth(config('services.paypal_checkout.client_id'),config('services.paypal_checkout.client_secret'))
            ->timeout(15)->post($this->base().'/v1/oauth2/token',['grant_type'=>'client_credentials'])->throw()->json('access_token');
        if(!is_string($token)||$token==='') throw new \RuntimeException('Token PayPal non disponibile.');
        return Http::withToken($token)->acceptJson()->timeout(25);
    }
    private function locked(int $id,int $user) {
        $o=DB::table('orders')->where('id',$id)->where('user_id',$user)->lockForUpdate()->first();
        abort_unless($o,404);
        $b=DB::table('f19_order_balances')->where('order_id',$id)->where('user_id',$user)->lockForUpdate()->first();
        abort_unless($b,404);
        if($b->status==='settled') return [$o,$b];
        if(($b->selected_payment_method??null)!=='paypal' || F19OrderBalance::nexiPending($id)) F19OrderBalance::fail('Seleziona PayPal tra i metodi di pagamento.');
        if($o->status==='cancelled' || !in_array($o->status,['pending','processing'],true) || $b->status!=='due' || $b->due_cents<=0) F19OrderBalance::fail('Nessun saldo PayPal da pagare.');
        return [$o,$b];
    }
    private function update(int $id,array $data):void {
        DB::table('f19_order_balances')->where('id',$id)->where('status','due')->update($data+['updated_at'=>now()]);
    }
    private function validateRemote(array $remote,$b):void {
        $u=$remote['purchase_units'][0]??[];
        if (($remote['id']??null)!==$b->paypal_order_id || ($remote['intent']??null)!=='CAPTURE'
            || count($remote['purchase_units']??[])!==1 || ($u['custom_id']??null)!=='F19-BAL-'.$b->id
            || ($u['payee']['merchant_id']??null)!==config('services.paypal_checkout.merchant_id')
            || ($u['amount']['currency_code']??null)!=='EUR'
            || F19OrderBalance::cents($u['amount']['value']??0)!==(int)$b->due_cents)
            throw new \RuntimeException('Dati pagamento PayPal non corrispondenti.');
    }
    public function start(int $id,int $user):?string {
        if(!self::configured()) F19OrderBalance::fail('PayPal non configurato.');
        [$o,$b]=DB::transaction(function()use($id,$user){
            [$o,$b]=$this->locked($id,$user);
            if($b->status==='settled'||$b->paypal_order_id) return [$o,$b];
            if($b->paypal_started_at && now()->diffInMinutes(\Illuminate\Support\Carbon::parse($b->paypal_started_at),true)>300) F19OrderBalance::fail('Tentativo PayPal da verificare con assistenza.');
            if(!$b->paypal_create_key) {
                $this->update($b->id,['paypal_create_key'=>(string)Str::uuid(),'paypal_capture_key'=>(string)Str::uuid(),'paypal_started_at'=>now(),'paypal_state'=>'creating']);
                $b=DB::table('f19_order_balances')->where('id',$b->id)->first();
            }
            return [$o,$b];
        },3);
        if($b->status==='settled') return null;
        if($b->paypal_order_id) {
            $remote=$this->http()->get($this->base().'/v2/checkout/orders/'.rawurlencode($b->paypal_order_id))->throw()->json();
            $this->validateRemote($remote,$b);
            if(in_array($remote['status']??null,['APPROVED','COMPLETED'],true)) { $this->complete($id,$user);return null; }
            if(in_array($remote['status']??null,['CREATED','PAYER_ACTION_REQUIRED'],true)) return $this->safeLink($b->paypal_approval_url);
            F19OrderBalance::fail('Pagamento da verificare: non verrà creato un secondo addebito.');
        }
        try {
            $remote=$this->http()->withHeaders(['PayPal-Request-Id'=>$b->paypal_create_key,'Prefer'=>'return=representation'])
                ->post($this->base().'/v2/checkout/orders',[
                    'intent'=>'CAPTURE','purchase_units'=>[['reference_id'=>'default','description'=>'Saldo ordine Farmacia19 #'.$o->order_number,
                    'custom_id'=>'F19-BAL-'.$b->id,'payee'=>['merchant_id'=>config('services.paypal_checkout.merchant_id')],
                    'amount'=>['currency_code'=>'EUR','value'=>F19OrderBalance::decimal((int)$b->due_cents)]]],
                    'payment_source'=>['paypal'=>['experience_context'=>['brand_name'=>'Farmacia19','user_action'=>'PAY_NOW','shipping_preference'=>'NO_SHIPPING',
                    'return_url'=>route('f19.wallet.pay.return',$id),'cancel_url'=>url('/order-detail/'.$o->order_number)]]]
                ])->throw()->json();
            $remoteId=$remote['id']??null;
            $link=collect($remote['links']??[])->first(fn($l)=>in_array($l['rel']??null,['payer-action','approve'],true))['href']??null;
            if(!is_string($remoteId)||!preg_match('/^[A-Za-z0-9-]{1,100}$/D',$remoteId)) throw new \RuntimeException('ID PayPal non valido.');
            $link=$this->safeLink($link);
            $saved=DB::transaction(function()use($id,$user,$remoteId,$link){
                [$o,$b]=$this->locked($id,$user);
                if($b->status==='settled') return false;
                if($b->paypal_order_id && $b->paypal_order_id!==$remoteId) throw new \RuntimeException('Tentativo non corrispondente.');
                $this->update($b->id,['paypal_order_id'=>$remoteId,'paypal_approval_url'=>$link,'paypal_state'=>'created']);return true;
            },3);
            return $saved?$link:null;
        }catch(\Throwable $e){
            // Preserve the same creation UUID on uncertainty. Do not create another charge.
            $this->update($b->id,['paypal_state'=>'creation_uncertain']);
            throw $e;
        }
    }
    private function safeLink($link):string {
        $host=is_string($link)?strtolower((string)parse_url($link,PHP_URL_HOST)):'';
        if(!is_string($link)||parse_url($link,PHP_URL_SCHEME)!=='https'||!in_array($host,['www.paypal.com','www.sandbox.paypal.com'],true))
            throw new \RuntimeException('Link PayPal non valido.');
        return $link;
    }
    public function complete(int $id,int $user,?string $token=null):bool {
        [$o,$b]=DB::transaction(fn()=>$this->locked($id,$user),3);
        if($b->status==='settled')return true;
        if(!$b->paypal_order_id || ($token!==null && !hash_equals($b->paypal_order_id,$token))) F19OrderBalance::fail('Riferimento pagamento non valido.');
        $url=$this->base().'/v2/checkout/orders/'.rawurlencode($b->paypal_order_id);
        $remote=$this->http()->get($url)->throw()->json();$this->validateRemote($remote,$b);
        if(($remote['status']??null)==='APPROVED' && empty($remote['purchase_units'][0]['payments']['captures'])) {
            $capture=DB::transaction(function()use($id,$user){
                [$o,$b]=$this->locked($id,$user);
                if($b->status==='settled')return false;
                if($b->paypal_capture_started_at && now()->diffInMinutes(\Illuminate\Support\Carbon::parse($b->paypal_capture_started_at),true)>300) F19OrderBalance::fail('Verifica manuale del pagamento necessaria.');
                $this->update($b->id,['paypal_state'=>'capturing','paypal_capture_started_at'=>$b->paypal_capture_started_at??now()]);return true;
            },3);
            if($capture) {
                try {
                    $remote=$this->http()->withHeaders(['PayPal-Request-Id'=>$b->paypal_capture_key,'Prefer'=>'return=representation'])
                        ->withBody('{}','application/json')->post($url.'/capture')->throw()->json();
                    // GET authoritative order if response is incomplete.
                    $remote=$this->http()->get($url)->throw()->json();$this->validateRemote($remote,$b);
                }catch(\Throwable $e){$this->update($b->id,['paypal_state'=>'capture_uncertain']);throw $e;}
            } else return true;
        }
        $captures=$remote['purchase_units'][0]['payments']['captures']??[];
        $c=$captures[0]??[];
        if(($remote['status']??null)!=='COMPLETED'||count($captures)!==1||($c['status']??null)!=='COMPLETED'
            ||empty($c['id'])||($c['amount']['currency_code']??null)!=='EUR'||F19OrderBalance::cents($c['amount']['value']??0)!==(int)$b->due_cents) {
            if(!empty($captures))$this->update($b->id,['paypal_state'=>'capture_uncertain']);
            return false;
        }
        DB::transaction(function()use($id,$user,$c,$b){
            [$o,$current]=$this->locked($id,$user);
            if($current->status==='settled')return;
            if($current->paypal_order_id!==$b->paypal_order_id || (int)$current->due_cents!==(int)$b->due_cents)throw new \RuntimeException('Saldo modificato.');
            $this->update($current->id,['received_cents'=>$current->due_cents,'paypal_capture_id'=>$c['id'],'paypal_state'=>'completed','status'=>'settled','paid_at'=>now()]);
            DB::table('orders')->where('id',$id)->update(['payment_status'=>'paid','paid_at'=>now(),'updated_at'=>now()]);
        },3);
        return true;
    }
}
