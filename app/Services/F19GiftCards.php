<?php
namespace App\Services;

use Illuminate\Support\Facades\{DB,Schema,Crypt,Cache};
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class F19GiftCards
{
    public static function settings() {
        return Cache::remember('f19-gift-settings-v1',30,fn()=>Schema::hasTable('f19_gift_settings')
            ? DB::table('f19_gift_settings')->where('id',1)->first() : null);
    }
    public static function visible():bool {
        $s=self::settings();
        return (bool)($s&&($s->enabled||($s->test_user_id&&auth()->check()&&(int)auth()->id()===(int)$s->test_user_id&&auth()->user()->role==='user'&&auth()->user()->deleted_at===null)));
    }
    public static function table() { return DB::table('f19_gift_cards'); }
    public static function fail(string $message): never {
        throw ValidationException::withMessages(['gift'=>$message]);
    }
    public static function money(int $c): string { return number_format($c/100,2,',','.').' €'; }
    public static function decimal(int $c): string { return number_format($c/100,2,'.',''); }
    public static function amount($value):int {
        $v=str_replace(',','.',trim((string)$value));
        if(!preg_match('/^\d{1,4}(?:\.\d{1,2})?$/D',$v)) self::fail('Inserisci un importo valido, con al massimo due decimali.');
        [$eu,$ct]=array_pad(explode('.',$v,2),2,'');
        return (int)$eu*100+(int)str_pad($ct,2,'0');
    }
    public static function normalizedCode(string $code):string {
        return strtoupper(preg_replace('/[^a-zA-Z0-9]/','',$code));
    }
    public static function paid(int $id,string $reference):void {
        DB::transaction(function()use($id,$reference){
            $g=self::table()->where('id',$id)->lockForUpdate()->first();
            abort_unless($g,404);
            if(in_array($g->status,['paid','redeemed'],true)){
                if($g->payment_reference!==$reference) throw new \RuntimeException('Riferimento pagamento incoerente.');
                return;
            }
            abort_unless($g->status==='pending'||($g->status==='failed'&&$g->nexi_transaction&&$reference==='NX-'.$g->nexi_transaction),409);
            self::table()->where('id',$id)->update(['status'=>'paid','paid_at'=>now(),'payment_reference'=>$reference,'updated_at'=>now()]);
        },3);
    }
    // Code generation occurs only after payment; admin gifts use status paid with method manual.
    public static function prepareCode(int $id): ?object {
        return DB::transaction(function()use($id){
            $g=self::table()->where('id',$id)->lockForUpdate()->first();
            if(!$g || $g->status!=='paid' || Carbon::parse($g->deliver_at)->isFuture())return null;
            if($g->expires_at && Carbon::parse($g->expires_at)->isPast())return null;
            if(!$g->code_hash){
                $raw=strtoupper(bin2hex(random_bytes(16)));
                $code='F19-'.implode('-',str_split($raw,4));
                self::table()->where('id',$id)->update(['code_hash'=>hash('sha256',self::normalizedCode($code)),
                    'code_encrypted'=>Crypt::encryptString($code),'expires_at'=>$g->valid_days?now()->addDays($g->valid_days):null,'updated_at'=>now()]);
                $g=self::table()->where('id',$id)->first();
            }
            return $g;
        },3);
    }
    public static function deliver(int $id):bool {
        $lock=Cache::lock('f19-gift-send-'.$id,180);
        if(!$lock->get())return false;
        try{
            $g=self::prepareCode($id);
            if(!$g || $g->sent_at)return false;
            if($g->delivery_attempt_at && Carbon::parse($g->delivery_attempt_at)->gt(now()->subMinutes(5)))return false;
            self::table()->where('id',$id)->update(['delivery_attempt_at'=>now()]);
            $code=Crypt::decryptString($g->code_encrypted);
            if(!app(\App\Services\Google\GmailService::class)->sendEmail($g->recipient_email,'Hai ricevuto una Gift Card Farmacia19','emails.f19-gift-recipient',['gift'=>$g,'code'=>$code]))return false;
            self::table()->where('id',$id)->update(['sent_at'=>now(),'updated_at'=>now()]);
            return true;
        }finally{$lock->release();}
    }
    public static function notifyBuyer(int $id):void {
        $lock=Cache::lock('f19-gift-buyer-'.$id,180);
        if(!$lock->get())return;
        try{
            $g=self::table()->where('id',$id)->first();
            if(!$g || !in_array($g->status,['paid','redeemed'],true) || $g->method==='manual' || $g->sender_notified_at)return;
            if($g->sender_attempt_at && Carbon::parse($g->sender_attempt_at)->gt(now()->subMinutes(5)))return;
            self::table()->where('id',$id)->update(['sender_attempt_at'=>now()]);
            if(app(\App\Services\Google\GmailService::class)->sendEmail($g->sender_email,'Conferma acquisto Gift Card Farmacia19','emails.f19-gift-buyer',['gift'=>$g]))
                self::table()->where('id',$id)->update(['sender_notified_at'=>now()]);
        }finally{$lock->release();}
    }
    public static function redeem(int $uid,string $code):void {
        $hash=hash('sha256',self::normalizedCode($code));
        DB::transaction(function()use($uid,$hash){
            $user=DB::table('users')->where('id',$uid)->where('role','user')->whereNull('deleted_at')->lockForUpdate()->first();
            abort_unless($user,403);
            $g=self::table()->where('code_hash',$hash)->lockForUpdate()->first();
            if(!$g || $g->status!=='paid' || ! $g->paid_at || Carbon::parse($g->deliver_at)->isFuture()
                || ($g->expires_at && Carbon::parse($g->expires_at)->isPast()))self::fail('Codice non valido, già utilizzato o scaduto.');
            F19OrderBalance::ledger($uid,null,(int)$g->amount_cents,'gift_card','Riscatto Gift Card Farmacia19','gift-'.$g->id);
            self::table()->where('id',$g->id)->update(['status'=>'redeemed','redeemed_by'=>$uid,'redeemed_at'=>now(),'code_encrypted'=>null,'updated_at'=>now()]);
        },3);
    }
}
