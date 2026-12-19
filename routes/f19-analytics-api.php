<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Cache\RateLimiter;
use App\Services\F19AnonymousStatistics;
Route::post('/v1/anonymous-statistics', function(Request $request) {
    $reply=fn()=>response()->noContent()->header('Cache-Control','no-store');
    if (!config('f19-analytics.enabled') || strlen($request->getContent())>1024) return $reply();
    try {
        // Operational anti-abuse only: file cache, never MySQL or statistics tables.
        $limiter=new RateLimiter(Cache::store('file'));
        $key='f19-stat:'.hash_hmac('sha256',(string)$request->ip(),(string)config('app.key'));
        if ($limiter->tooManyAttempts($key,120)) return $reply();
        $limiter->hit($key,60);
        $payload=json_decode($request->getContent(),true);
        if (is_array($payload)) F19AnonymousStatistics::record($payload);
    } catch (\Throwable $e) { /* statistics are best effort */ }
    return $reply();
});
