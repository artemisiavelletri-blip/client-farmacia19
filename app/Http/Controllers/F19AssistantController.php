<?php
namespace App\Http\Controllers;

use App\Services\F19Assistant\{Settings,Classifier,Catalog,Conversation,Notice,Access,NamedProductQuery};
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
    public function message(Request $request,Classifier $classifier,Catalog $catalog) {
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
            $m=trim($data['message']);
            if($blocked=Conversation::privateOrMedical($m)) return response()->json(['text'=>$blocked,'products'=>[],'remember'=>false]);
            // Commercial pregnancy-test lookups are deterministic and never leave the site.
            // Avoid keeping a potentially sensitive product query in conversation history/filters.
            if (NamedProductQuery::pregnancyTestLookup($m)) {
                $request->session()->forget('f19_assistant_filters');
                $known=$catalog->findNamed('test gravidanza');
                $cards=$known['products']??[];
                $text=!$cards ? 'Non ho trovato test di gravidanza nel catalogo.'
                    : (($known['unavailable']??false)
                        ? 'Ho trovato questi test di gravidanza, al momento non acquistabili:'
                        : 'Ecco i test di gravidanza che ho trovato nel catalogo:');
                return response()->json(['text'=>$text,'products'=>$cards,'remember'=>false]);
            }
            if($topics=Conversation::topics($m)) return response()->json(Conversation::answerTopics($topics,$s)+['remember'=>true]);
            // Explicit existing product names are verified locally before an AI call.
            if ($named=$catalog->findNamed($m)) {
                $request->session()->put('f19_assistant_filters',$named['filter']);
                $text=$named['unavailable']
                    ? 'Ho trovato il prodotto nel catalogo, ma al momento non è acquistabile.'
                    : (in_array(false,array_column($named['products'],'available'),true)
                        ? 'Ho trovato questi prodotti nel nostro catalogo:'
                        : 'Sì, ho trovato questi prodotti disponibili nel nostro catalogo:');
                return response()->json(['text'=>$text,'products'=>$named['products'],'remember'=>true]);
            }
            $ctx=(array)$request->session()->get('f19_assistant_filters',[]);
            $filter=$classifier->classify($m,$ctx,$s);
            if($filter['intent']!=='catalog') return response()->json(Conversation::answer($filter['intent'],$s)+['remember'=>!in_array($filter['intent'],['medical','other'],true)]);
            if(Conversation::privateOrMedical($filter['query'].' '.$filter['brand']))return response()->json(['text'=>Conversation::MEDICAL,'remember'=>false]);
            if($filter['query']===''&&$filter['brand']===''&&!$filter['offers']&&!$filter['new_only'])return response()->json(['text'=>'Quale tipo di prodotto o brand stai cercando?','remember'=>true]);
            if($filter['max_price']>0&&$filter['min_price']>$filter['max_price'])return response()->json(['text'=>'Indica un intervallo di prezzo valido.','remember'=>true]);
            $request->session()->put('f19_assistant_filters',$filter);
            $result=$catalog->search($filter);
            $list=$result['products'];
            $text=$list?($result['similar']?'Ho trovato questi prodotti simili disponibili:':'Ecco alcuni prodotti disponibili che corrispondono alla ricerca:'):'Non ho trovato prodotti disponibili con questi filtri. Prova a cambiare brand, nome o budget.';
            if($filter['max_price']>0)$text.=' Budget massimo: € '.number_format($filter['max_price'],2,',','.').'.';
            return response()->json(['text'=>$text,'products'=>$list,'remember'=>true]);
        } catch(\Throwable $e) {
            // Non registrare input, risposta dell'API, chiave o stack con dati personali.
            $reason=$e->getMessage()==='budget_limit'?'Ho raggiunto il limite di utilizzo. Puoi comunque usare la ricerca del sito.':'Non riesco a completare la ricerca in questo momento. Riprova oppure usa la ricerca del sito.';
            return response()->json(['text'=>$reason,'products'=>[]],503);
        }
    }
}
