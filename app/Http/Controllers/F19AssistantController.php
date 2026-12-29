<?php
namespace App\Http\Controllers;

use App\Services\F19Assistant\{Settings,Reply,Notice,Access};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class F19AssistantController extends Controller {
    public function status(Request $request) {
        try {$s=Settings::get();}catch(\Throwable){$s=null;}
        $allowed=$s&&Access::allows($request->user(),$s);
        if (!$allowed) Notice::end($request);
        return response()->json(['enabled'=>$allowed,'welcome'=>$allowed?($s->welcome??''):'',
            'noticeAccepted'=>$allowed&&Notice::accepted($request),'conversationId'=>$allowed?Notice::conversationId($request):null],200,['Cache-Control'=>'no-store']);
    }
    public function begin(Request $request) {
        $request->validate(['notice'=>'required|accepted']);
        $s=Settings::get();
        if(!$s||!Access::allows($request->user(),$s)){Notice::end($request);return response()->json(['text'=>'Assistente non disponibile.'],403,['Cache-Control'=>'no-store']);}
        if(!Notice::accepted($request))Notice::start($request);
        return response()->json(['noticeAccepted'=>true,'conversationId'=>Notice::conversationId($request)],200,['Cache-Control'=>'no-store']);
    }
    public function end(Request $request) {
        Notice::end($request);
        return response()->json(['noticeAccepted'=>false],200,['Cache-Control'=>'no-store']);
    }
    public function message(Request $request,Reply $reply) {
        if(!Notice::accepted($request))return response()->json(['noticeRequired'=>true,'text'=>'Leggi l’informativa e avvia la conversazione prima di usare l’assistente.'],428,['Cache-Control'=>'no-store']);
        $data=$request->validate(['message'=>'required|string|max:350','reset'=>'sometimes|boolean']);
        try {
            $s=Settings::get();
            if(!$s||!Access::allows($request->user(),$s)){Notice::end($request);return response()->json(['text'=>'Assistente non disponibile.'],403,['Cache-Control'=>'no-store']);}
            // Existing route throttles remain active. Guests are limited by
            // both server session and IP, so new sessions cannot reset the IP limit.
            $user=$request->user();
            $secret=(string)config('app.key');
            $keys=$user!==null
                ? ['f19-assistant-user:'.hash('sha256',(string)$user->getAuthIdentifier())]
                : ['f19-assistant-guest:'.hash_hmac('sha256',$request->session()->getId(),$secret),
                   'f19-assistant-guest-ip:'.hash_hmac('sha256',(string)$request->ip(),$secret)];
            $limit=max(1,min(20,(int)($s->per_user_minute_limit??12)));
            foreach($keys as $key) if(RateLimiter::tooManyAttempts($key,$limit))
                return response()->json(['text'=>'Attendi un minuto prima di continuare.'],429);
            foreach($keys as $key) RateLimiter::hit($key,60);
            if(!empty($data['reset']))$request->session()->forget('f19_assistant_filters');
            $result=$reply->respond(trim($data['message']),
                (array)$request->session()->get('f19_assistant_filters',[]),$s);
            if($result['context']) $request->session()->put('f19_assistant_filters',$result['context']);
            else $request->session()->forget('f19_assistant_filters');
            return response()->json($result['body'])->header('Cache-Control','private, no-store');
        } catch(\Throwable $e) {
            // Non registrare input, risposta dell'API, chiave o stack con dati personali.
            $reason=$e->getMessage()==='budget_limit'?'Ho raggiunto il limite di utilizzo. Puoi comunque usare la ricerca del sito.':'Non riesco a completare la ricerca in questo momento. Riprova oppure usa la ricerca del sito.';
            return response()->json(['text'=>$reason,'products'=>[]],503);
        }
    }
}
