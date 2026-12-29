<?php
namespace App\Http\Middleware;

use App\Services\F19Assistant\{Access,Notice};
use Closure;
use Illuminate\Http\Request;

class EnsureF19AssistantTester
{
    public function handle(Request $request, Closure $next)
    {
        if (!Access::allows($request->user())) {
            if ($request->hasSession()) Notice::end($request);
            return response()->json(['enabled'=>false, 'text'=>'Assistente non disponibile.'], 403, ['Cache-Control'=>'no-store']);
        }
        return $next($request);
    }
}
