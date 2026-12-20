<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Cache\RateLimiter;
use App\Services\F19AnonymousStatistics;
Route::post('/v1/anonymous-statistics', function(Request $request) {
    $reply=fn($state,$code)=>response()->json(['status'=>$state],$code)->header('Cache-Control','no-store');
    if (!config('f19-analytics.enabled')) return $reply('disabled',503);
    if (strlen($request->getContent())>1024) return $reply('invalid',422);
    try {
        $limiter=new RateLimiter(Cache::store('file'));
        $key='f19-stat:'.hash_hmac('sha256',(string)$request->ip(),(string)config('app.key'));
        if ($limiter->tooManyAttempts($key,120)) return $reply('rate_limited',429);
        $limiter->hit($key,60);
        $payload=json_decode($request->getContent(),true);
        if (!is_array($payload)) return $reply('invalid',422);
        if (!F19AnonymousStatistics::record($payload)) return $reply('not_queued',503);
    } catch (\Throwable $e) { return $reply('unavailable',503); }
    return $reply('queued',202);
});
