<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

final class F19OptionalAppToken {
    public function handle(Request $r, Closure $next) {
        if (!$r->bearerToken()) {
            // A cookie login must not implicitly turn a native guest call into an account call.
            $r->setUserResolver(fn()=>null);
            return $next($r);
        }
        return app(Farmacia19ApiToken::class)->handle($r,function(Request $r) use($next){
            abort_unless($r->user()?->role==='user' && $r->user()->deleted_at===null,403);
            return $next($r);
        });
    }
}
