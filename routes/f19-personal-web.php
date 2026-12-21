<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Services\F19PersonalStatistics;
Route::middleware('auth')->group(function () {
    Route::get('/settings/statistics-privacy', function(Request $r) {
        abort_unless($r->user()->role==='user' && !$r->user()->deleted_at,403);
        return response()->view('auth.f19-statistics-privacy',['preference'=>F19PersonalStatistics::status($r->user()->id)])->header('Cache-Control','private, no-store');
    });
    Route::post('/settings/statistics-privacy', function(Request $r) {
        abort_unless($r->user()->role==='user' && !$r->user()->deleted_at,403);
        $data=$r->validate(['enabled'=>'required|boolean','version'=>'required|string|max:32']);
        F19PersonalStatistics::change($r->user()->id,(bool)$data['enabled'],$data['version']);
        return redirect('/settings/statistics-privacy')->with('success',$data['enabled']?'Consenso salvato.':'Consenso revocato e storico individuale eliminato.');
    })->middleware('throttle:20,1');
    Route::get('/statistics-personal/status', function(Request $r) {
        abort_unless($r->user()->role==='user' && !$r->user()->deleted_at,403);
        return response()->json(F19PersonalStatistics::status($r->user()->id))->header('Cache-Control','private, no-store');
    })->middleware('throttle:120,1');
    // Separate account preference: never infer personal consent from a cookie receipt.
    Route::get('/statistics-personal/preference', function(Request $r) {
        abort_unless($r->user()->role==='user' && !$r->user()->deleted_at,403);
        $data=$r->validate(['account'=>'required|integer']);
        abort_unless((int)$data['account']===(int)$r->user()->id,409);
        $status=F19PersonalStatistics::status((int)$r->user()->id);
        return response()->json(\Illuminate\Support\Arr::only($status,['available','enabled','version']))->header('Cache-Control','private, no-store');
    })->middleware('throttle:120,1');
    Route::post('/statistics-personal/preference', function(Request $r) {
        abort_unless($r->user()->role==='user' && !$r->user()->deleted_at,403);
        $data=$r->validate(['account'=>'required|integer','enabled'=>'required|boolean','version'=>'required|string|max:32']);
        abort_unless((int)$data['account']===(int)$r->user()->id,409);
        $status=F19PersonalStatistics::change((int)$r->user()->id,(bool)$data['enabled'],$data['version']);
        return response()->json(\Illuminate\Support\Arr::only($status,['available','enabled','version']))->header('Cache-Control','private, no-store');
    })->middleware('throttle:20,1');
    Route::post('/statistics-personal/event', function(Request $r) {
        abort_unless($r->user()->role==='user' && !$r->user()->deleted_at,403);
        if (strlen($r->getContent())<=1024) F19PersonalStatistics::record($r->user()->id,$r->only(['event','dimension','generation']),'web');
        return response()->noContent()->header('Cache-Control','private,no-store');
    })->middleware('throttle:120,1');
});
