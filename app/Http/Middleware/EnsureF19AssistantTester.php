<?php
namespace App\Http\Middleware;

use App\Services\F19Assistant\Access;
use Closure;
use Illuminate\Http\Request;

class EnsureF19AssistantTester
{
    public function handle(Request $request, Closure $next)
    {
        if (!Access::allows($request->user())) {
            return response()->json(['enabled'=>false, 'text'=>'Assistente non disponibile.'], 403, ['Cache-Control'=>'no-store']);
        }
        return $next($request);
    }
}
