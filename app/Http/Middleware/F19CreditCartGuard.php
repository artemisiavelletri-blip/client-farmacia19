<?php
namespace App\Http\Middleware;
use App\Services\F19CreditCheckout;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class F19CreditCartGuard
{
    // Attach only to cart mutation routes. Checkout itself already owns the same lock.
    public static function attach():void {
        $actions=[
            'App\\Http\\Controllers\\CartController@add',
            'App\\Http\\Controllers\\CartController@remove',
            'App\\Http\\Controllers\\CartController@updateQuantity',
            'App\\Http\\Controllers\\ProductController@addCoupon',
            'App\\Http\\Controllers\\ProductController@removeCoupon',
            'App\\Http\\Controllers\\Api\\Farmacia19CartController@add',
            'App\\Http\\Controllers\\Api\\Farmacia19CartController@update',
            'App\\Http\\Controllers\\Api\\Farmacia19CartController@remove',
            'App\\Http\\Controllers\\Api\\Farmacia19CartCouponController@addCoupon',
            'App\\Http\\Controllers\\Api\\Farmacia19CartCouponController@removeCoupon',
        ];
        foreach(\Illuminate\Support\Facades\Route::getRoutes()->getRoutes() as $route)
            if(in_array($route->getActionName(),$actions,true)&&!in_array(self::class,$route->middleware(),true))$route->middleware(self::class);
    }
    public function handle(Request $r,Closure $next) {
        $uid=(int)$r->user()?->id;
        if(!$uid||!F19CreditCheckout::ready())return $next($r);
        $lock=Cache::lock('farmacia19:checkout:user:'.$uid,180);
        if(!$lock->get())return response()->json(['message'=>'Un pagamento è in elaborazione.'],409);
        try {
            if(F19CreditCheckout::active($uid))return response()->json(['message'=>'Pagamento in corso: verifica o annulla il pagamento prima di modificare il carrello.'],409);
            return $next($r);
        }finally{$lock->release();}
    }
}
