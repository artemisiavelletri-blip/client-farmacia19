<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\{F19GiftCards as Gift,F19OrderBalance as Balance,F19CreditCheckout};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,Cache,DB};

class F19MobileBridgeController extends Controller {
    public function create(Request $r){
        $v=$r->validate(['destination'=>'required|in:gift,credit_checkout']);
        $u=$r->user();abort_unless($u&&$u->role==='user'&&$u->deleted_at===null,403);
        if($v['destination']==='gift')abort_unless(Gift::visible(),403,'Acquisto Gift Card non disponibile.');
        else abort_unless(F19CreditCheckout::ready()&&Balance::balance((int)$u->id)>0,409,'Credito non disponibile.');
        $tokenId=(int)$r->attributes->get('farmacia19_api_token_id');
        abort_unless($tokenId>0,401);
        $ticket=bin2hex(random_bytes(32));
        Cache::put('f19-app-bridge:'.hash('sha256',$ticket),['uid'=>(int)$u->id,'token_id'=>$tokenId,'destination'=>$v['destination']],now()->addMinutes(2));
        // Fragment is not transmitted with the HTTP GET or written into its request path.
        return response()->json(['path'=>route('f19.mobile.bridge.page',[],false).'#'.$ticket])->header('Cache-Control','private, no-store');
    }
    public function page(){
        return response()->view('f19-app.bridge')->header('Cache-Control','private, no-store')
            ->header('Referrer-Policy','no-referrer')->header('X-Frame-Options','DENY');
    }
    public function consume(Request $r){
        $v=$r->validate(['ticket'=>['required','regex:/^[a-f0-9]{64}$/D']]);
        $key='f19-app-bridge:'.hash('sha256',$v['ticket']);
        $lock=Cache::lock($key.':lock',10);abort_unless($lock->get(),409);
        try{
            $record=Cache::pull($key);
            abort_unless(is_array($record),403,'Collegamento scaduto. Torna all’app e riprova.');
            $u=User::where('id',$record['uid'])->where('role','user')->whereNull('deleted_at')->first();
            abort_unless($u&&DB::table('farmacia19_api_tokens')->where('id',$record['token_id'])
                ->where('user_id',$u->id)->where('expires_at','>',now())->exists(),403);
            // Do not silently overwrite a different account already logged into this browser.
            if(Auth::check()&&(int)Auth::id()!==(int)$u->id)abort(409,'Nel browser è aperto un altro account. Esci dal sito e riprova dall’app.');
            if(!Auth::check())Auth::login($u);
            $r->session()->regenerate();
            if($record['destination']==='gift'){
                abort_unless(Gift::visible(),403);
                return redirect()->route('f19.gift.index')->header('Cache-Control','no-store')->header('Referrer-Policy','no-referrer');
            }
            abort_unless($record['destination']==='credit_checkout'&&F19CreditCheckout::ready(),403);
            return redirect()->route('cart.shop_checkout')->header('Cache-Control','no-store')->header('Referrer-Policy','no-referrer');
        }finally{$lock->release();}
    }
}
