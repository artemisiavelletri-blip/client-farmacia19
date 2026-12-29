<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\F19Assistant\{Access,Settings,Notice,Reply};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Cache,RateLimiter};

class F19MobileAssistantController extends Controller
{
    private function json(array $data,int $status=200) {
        return response()->json($data,$status,['Cache-Control'=>'private, no-store']);
    }
    private function identity(Request $r):string {
        return $r->user()?'account:'.$r->user()->getAuthIdentifier().':'.$r->attributes->get('farmacia19_api_token_id'):'guest';
    }
    private function settings(Request $r):object {
        $s=Settings::get();
        abort_unless($s&&Access::allows($r->user(),$s),403,'Assistente non disponibile.');
        return $s;
    }
    private function key(string $id):string {return 'f19-app-chat:'.hash('sha256',$id);}
    private function validRecord($record,Request $r):bool {
        return is_array($record)&&($record['owner']??null)===$this->identity($r)
            &&($record['notice']??null)===Notice::VERSION;
    }
    public function status(Request $r) {
        try {$s=Settings::get();}catch(\Throwable){$s=null;}
        $allowed=$s&&Access::allows($r->user(),$s);
        $id=(string)$r->header('X-F19-Conversation','');
        $record=$allowed&&preg_match('/^[a-f0-9]{64}$/D',$id)?Cache::get($this->key($id)):null;
        $valid=$allowed&&$this->validRecord($record,$r);
        return $this->json(['enabled'=>$allowed,'welcome'=>$allowed?$s->welcome:'','noticeAccepted'=>$valid]);
    }
    public function begin(Request $r) {
        $this->settings($r);
        $r->validate(['notice'=>'required|accepted']);
        $id=bin2hex(random_bytes(32));
        $old=(string)$r->header('X-F19-Conversation','');
        if(preg_match('/^[a-f0-9]{64}$/D',$old)&&$this->validRecord(Cache::get($this->key($old)),$r))Cache::forget($this->key($old));
        Cache::put($this->key($id),['owner'=>$this->identity($r),'notice'=>Notice::VERSION,'filters'=>[]],now()->addHours(2));
        return $this->json(['noticeAccepted'=>true,'conversation'=>$id]);
    }
    public function end(Request $r) {
        $id=(string)$r->header('X-F19-Conversation','');
        if(preg_match('/^[a-f0-9]{64}$/D',$id)&&$this->validRecord(Cache::get($this->key($id)),$r)){
            $lock=Cache::lock($this->key($id).':lock',30);
            if(!$lock->get())return $this->json(['text'=>'Attendi la risposta in corso.'],409);
            try{Cache::forget($this->key($id));}finally{$lock->release();}
        }
        return $this->json(['noticeAccepted'=>false]);
    }
    public function message(Request $r,Reply $reply) {
        try {
            $s=$this->settings($r);
            $v=$r->validate(['message'=>'required|string|max:350','reset'=>'sometimes|boolean']);
            $id=(string)$r->header('X-F19-Conversation','');
            if(!preg_match('/^[a-f0-9]{64}$/D',$id))return $this->json(['noticeRequired'=>true,'text'=>'Avvia la conversazione.'],428);
            $key=$this->key($id);
            $lock=Cache::lock($key.':lock',45);
            if(!$lock->get())return $this->json(['text'=>'Attendi la risposta in corso.'],409);
            try{
                $record=Cache::get($key);
                if(!$this->validRecord($record,$r))return $this->json(['noticeRequired'=>true,'text'=>'Avvia la conversazione.'],428);
                $secret=(string)config('app.key');
                $keys=$r->user()?['f19-assistant-user:'.hash('sha256',(string)$r->user()->getAuthIdentifier())]:
                    ['f19-assistant-guest-ip:'.hash_hmac('sha256',(string)$r->ip(),$secret),'f19-assistant-app-guest:'.hash('sha256',$id)];
                $limit=max(1,min(20,(int)($s->per_user_minute_limit??12)));
                foreach($keys as $k)if(RateLimiter::tooManyAttempts($k,$limit))return $this->json(['text'=>'Attendi un minuto prima di continuare.'],429);
                foreach($keys as $k)RateLimiter::hit($k,60);
                $result=$reply->respond(trim($v['message']),empty($v['reset'])?(array)($record['filters']??[]):[],$s);
                $record['filters']=$result['context'];
                Cache::put($key,$record,now()->addHours(2));
                return $this->json($result['body']);
            }finally{$lock->release();}
        }catch(\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface|\Illuminate\Validation\ValidationException $e){throw $e;}
        catch(\Throwable $e){
            return $this->json(['text'=>$e->getMessage()==='budget_limit'?'Ho raggiunto il limite di utilizzo. Puoi usare la ricerca dell’app.':'Non riesco a completare la ricerca in questo momento.','products'=>[]],503);
        }
    }
}
