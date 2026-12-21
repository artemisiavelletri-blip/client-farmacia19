<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Services\F19PersonalStatistics;
// Guest selection is stored in the Laravel session only, never in the personal history.
Route::get('/statistics-personal/guest-preference', function(Request $r) {
    abort_if($r->user(),409);
    return response()->json([
        'available'=>(bool)config('f19-analytics.personal_enabled'),
        'enabled'=>F19PersonalStatistics::validGuestChoice($r->session()->get(F19PersonalStatistics::GUEST_KEY)),
        'version'=>config('f19-analytics.personal_version'),
    ])->header('Cache-Control','private, no-store');
})->middleware('throttle:120,1');
Route::post('/statistics-personal/guest-preference', function(Request $r) {
    abort_if($r->user(),409);
    $data=$r->validate(['enabled'=>'required|boolean','version'=>'required|string|max:32']);
    if ($data['enabled']) {
        abort_unless(config('f19-analytics.personal_enabled') && $data['version']===config('f19-analytics.personal_version'),409);
        $r->session()->put(F19PersonalStatistics::GUEST_KEY,['version'=>$data['version'],'chosen_at'=>now()->timestamp]);
    } else {
        $r->session()->forget(F19PersonalStatistics::GUEST_KEY);
    }
    return response()->json([
        'available'=>(bool)config('f19-analytics.personal_enabled'),
        'enabled'=>(bool)$data['enabled'],
        'version'=>config('f19-analytics.personal_version'),
    ])->header('Cache-Control','private, no-store');
})->middleware('throttle:20,1');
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
    Route::post('/statistics-personal/claim', function(Request $r) {
        abort_unless($r->user()->role==='user' && !$r->user()->deleted_at,403);
        $data=$r->validate(['account'=>'required|integer']);
        abort_unless((int)$data['account']===(int)$r->user()->id,409);
        $status=F19PersonalStatistics::claimGuest((int)$r->user()->id,$r->session()->get(F19PersonalStatistics::GUEST_KEY));
        $r->session()->forget(F19PersonalStatistics::GUEST_KEY);
        return response()->json(\Illuminate\Support\Arr::only($status,['available','enabled','version']))->header('Cache-Control','private, no-store');
    })->middleware('throttle:20,1');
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
        $r->session()->forget(F19PersonalStatistics::GUEST_KEY);
        return response()->json(\Illuminate\Support\Arr::only($status,['available','enabled','version']))->header('Cache-Control','private, no-store');
    })->middleware('throttle:20,1');
    Route::post('/statistics-personal/event', function(Request $r) {
        abort_unless($r->user()->role==='user' && !$r->user()->deleted_at,403);
        if (strlen($r->getContent())<=1024) F19PersonalStatistics::record($r->user()->id,$r->only(['event','dimension','generation']),'web');
        return response()->noContent()->header('Cache-Control','private,no-store');
    })->middleware('throttle:120,1');
});
