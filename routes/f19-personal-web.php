<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Services\F19PersonalStatistics;
// Cached guest interfaces must never grant the expanded account-specific scope.
Route::get('/statistics-personal/guest-preference', function(Request $r) {
    return response()->json(['available'=>false,'enabled'=>false,'version'=>config('f19-analytics.personal_version')])->header('Cache-Control','private, no-store');
})->middleware('throttle:120,1');
Route::post('/statistics-personal/guest-preference', function(Request $r) {
    abort_if($r->user(),409);
    $data=$r->validate(['enabled'=>'required|boolean']);
    $r->session()->forget(F19PersonalStatistics::GUEST_KEY);
    abort_if($data['enabled'],409);
    return response()->json(['available'=>false,'enabled'=>false,'version'=>config('f19-analytics.personal_version')])->header('Cache-Control','private, no-store');
})->middleware('throttle:20,1');
Route::middleware('auth')->group(function () {
    Route::get('/settings/statistics-privacy', fn()=>redirect('/privacy-policy#cookie-policy'));
    Route::post('/settings/statistics-privacy', function(Request $r) {
        abort_unless($r->user()->role==='user' && !$r->user()->deleted_at,403);
        $data=$r->validate(['enabled'=>'required|boolean','version'=>'required|string|max:32']);
        abort_if($data['enabled'],409);
        F19PersonalStatistics::change((int)$r->user()->id,false,$data['version']);
        return redirect('/privacy-policy#cookie-policy');
    })->middleware('throttle:20,1');
    Route::get('/statistics-personal/status', function(Request $r) {
        abort_unless($r->user()->role==='user' && !$r->user()->deleted_at,403);
        return response()->json(F19PersonalStatistics::status((int)$r->user()->id))->header('Cache-Control','private, no-store');
    })->middleware('throttle:120,1');
    Route::post('/statistics-personal/claim', function(Request $r) {
        abort_unless($r->user()->role==='user' && !$r->user()->deleted_at,403);
        $data=$r->validate(['account'=>'required|integer']);
        abort_unless((int)$data['account']===(int)$r->user()->id,409);
        $r->session()->forget(F19PersonalStatistics::GUEST_KEY);
        return response()->json(\Illuminate\Support\Arr::only(F19PersonalStatistics::status((int)$r->user()->id),['available','enabled','version','scope']))->header('Cache-Control','private, no-store');
    })->middleware('throttle:20,1');
    Route::get('/statistics-personal/preference', function(Request $r) {
        abort_unless($r->user()->role==='user' && !$r->user()->deleted_at,403);
        $data=$r->validate(['account'=>'required|integer']);
        abort_unless((int)$data['account']===(int)$r->user()->id,409);
        return response()->json(\Illuminate\Support\Arr::only(F19PersonalStatistics::status((int)$r->user()->id),['available','enabled','version','scope']))->header('Cache-Control','private, no-store');
    })->middleware('throttle:120,1');
    Route::post('/statistics-personal/preference', function(Request $r) {
        abort_unless($r->user()->role==='user' && !$r->user()->deleted_at,403);
        $data=$r->validate(['account'=>'required|integer','enabled'=>'required|boolean','version'=>'required|string|max:32','scope'=>'nullable|string|max:32']);
        abort_unless((int)$data['account']===(int)$r->user()->id,409);
        $status=F19PersonalStatistics::change((int)$r->user()->id,(bool)$data['enabled'],$data['version'],$data['scope']??null);
        $r->session()->forget(F19PersonalStatistics::GUEST_KEY);
        return response()->json(\Illuminate\Support\Arr::only($status,['available','enabled','version','scope']))->header('Cache-Control','private, no-store');
    })->middleware('throttle:20,1');
    Route::post('/statistics-personal/event', function(Request $r) {
        abort_unless($r->user()->role==='user' && !$r->user()->deleted_at,403);
        if (strlen($r->getContent())<=3000) F19PersonalStatistics::record((int)$r->user()->id,$r->only(['token','generation']),'web');
        return response()->noContent()->header('Cache-Control','private,no-store');
    })->middleware('throttle:120,1');
});
