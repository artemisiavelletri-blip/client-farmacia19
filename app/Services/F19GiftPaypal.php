<?php
namespace App\Services;

use Illuminate\Support\Facades\{DB,Http,Cache};
use Illuminate\Support\Carbon;

class F19GiftPaypal
{
    private function base():string {return config('services.paypal_checkout.mode')==='live'?'https://api-m.paypal.com':'https://api-m.sandbox.paypal.com';}
    private function http(){
        if(!F19BalancePaypal::configured())F19GiftCards::fail('PayPal non disponibile.');
        $token=Http::asForm()->withBasicAuth(config('services.paypal_checkout.client_id'),config('services.paypal_checkout.client_secret'))
            ->timeout(15)->post($this->base().'/v1/oauth2/token',['grant_type'=>'client_credentials'])->throw()->json('access_token');
        if(!is_string($token)||$token==='')throw new \RuntimeException('Token PayPal non disponibile.');
        return Http::withToken($token)->acceptJson()->timeout(25);
    }
    private function validateRemote(array $remote,object $g):void{
        $u=$remote['purchase_units'][0]??[];
        if(($remote['id']??null)!==$g->paypal_order_id||($remote['intent']??null)!=='CAPTURE'||count($remote['purchase_units']??[])!==1
            ||($u['custom_id']??null)!=='F19-GIFT-'.$g->id||($u['payee']['merchant_id']??null)!==config('services.paypal_checkout.merchant_id')
            ||($u['amount']['currency_code']??null)!=='EUR'||F19GiftCards::amount($u['amount']['value']??'')!==(int)$g->amount_cents)
            throw new \RuntimeException('Dati PayPal non corrispondenti.');
    }
    private function safeLink($link):string{
        if(!is_string($link)||parse_url($link,PHP_URL_SCHEME)!=='https'||!in_array(strtolower((string)parse_url($link,PHP_URL_HOST)),['www.paypal.com','www.sandbox.paypal.com'],true))
            throw new \RuntimeException('Link PayPal non valido.');
        return $link;
    }
    public function start(object $g):?string{
        $lock=Cache::lock('f19-gift-paypal-'.$g->id,180);
        if(!$lock->get())return null;
        try{
            $g=F19GiftCards::table()->where('id',$g->id)->first();
            if($g->status!=='pending'||$g->method!=='paypal')return null;
            if($g->paypal_order_id)return $this->safeLink($g->paypal_approval_url);
            if(Carbon::parse($g->paypal_started_at)->lt(now()->subHours(4)))return null;
            $remote=$this->http()->withHeaders(['PayPal-Request-Id'=>$g->paypal_create_key,'Prefer'=>'return=representation'])
                ->post($this->base().'/v2/checkout/orders',[
                    'intent'=>'CAPTURE','purchase_units'=>[['reference_id'=>'default','description'=>'Gift Card Farmacia19','custom_id'=>'F19-GIFT-'.$g->id,
                    'payee'=>['merchant_id'=>config('services.paypal_checkout.merchant_id')],'amount'=>['currency_code'=>'EUR','value'=>F19GiftCards::decimal($g->amount_cents)]]],
                    'payment_source'=>['paypal'=>['experience_context'=>['brand_name'=>'Farmacia19','user_action'=>'PAY_NOW','shipping_preference'=>'NO_SHIPPING',
                    'return_url'=>route('f19.gift.paypal.return',$g->reference),'cancel_url'=>route('f19.gift.status',$g->reference)]]]
                ])->throw()->json();
            $remoteId=$remote['id']??null;
            if(!is_string($remoteId)||!preg_match('/^[A-Za-z0-9-]{1,100}$/D',$remoteId))throw new \RuntimeException('ID PayPal non valido.');
            $link=$this->safeLink(collect($remote['links']??[])->first(fn($l)=>in_array($l['rel']??null,['payer-action','approve'],true))['href']??null);
            F19GiftCards::table()->where('id',$g->id)->where('status','pending')->update(['paypal_order_id'=>$remoteId,'paypal_approval_url'=>$link,'updated_at'=>now()]);
            return $link;
        }finally{$lock->release();}
    }
    public function complete(object $g,?string $token=null):bool{
        $lock=Cache::lock('f19-gift-paypal-'.$g->id,180);
        if(!$lock->get())return false;
        try{
            $g=F19GiftCards::table()->where('id',$g->id)->first();
            if($g->status==='paid'||$g->status==='redeemed')return true;
            if($g->status!=='pending'||$g->method!=='paypal'||!$g->paypal_order_id||($token!==null&&!hash_equals($g->paypal_order_id,$token)))return false;
            $url=$this->base().'/v2/checkout/orders/'.rawurlencode($g->paypal_order_id);
            $remote=$this->http()->get($url)->throw()->json();$this->validateRemote($remote,$g);
            if(($remote['status']??null)==='APPROVED'&&empty($remote['purchase_units'][0]['payments']['captures'])){
                if($g->paypal_capture_started_at&&Carbon::parse($g->paypal_capture_started_at)->lt(now()->subHours(4)))return false;
                F19GiftCards::table()->where('id',$g->id)->update(['paypal_capture_started_at'=>$g->paypal_capture_started_at??now()]);
                $this->http()->withHeaders(['PayPal-Request-Id'=>$g->paypal_capture_key,'Prefer'=>'return=representation'])
                    ->withBody('{}','application/json')->post($url.'/capture')->throw();
                $remote=$this->http()->get($url)->throw()->json();$this->validateRemote($remote,$g);
            }
            $captures=$remote['purchase_units'][0]['payments']['captures']??[];$c=$captures[0]??[];
            if(($remote['status']??null)!=='COMPLETED'||count($captures)!==1||($c['status']??null)!=='COMPLETED'
                ||empty($c['id'])||($c['amount']['currency_code']??null)!=='EUR'||F19GiftCards::amount($c['amount']['value']??'')!==(int)$g->amount_cents)return false;
            F19GiftCards::paid($g->id,'PP-'.$c['id']);return true;
        }finally{$lock->release();}
    }
}
