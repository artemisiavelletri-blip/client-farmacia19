<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Services\F19PersonalStatistics;
use App\Http\Middleware\Farmacia19ApiToken;
Route::prefix('v1/account/personal-statistics')->middleware([Farmacia19ApiToken::class,'throttle:120,1'])->group(function () {
    Route::get('/', function(Request $r) {
        abort_unless($r->user()->role==='user' && !$r->user()->deleted_at,403);
        return response()->json(F19PersonalStatistics::status($r->user()->id))->header('Cache-Control','private,no-store');
    });
    Route::post('/', function(Request $r) {
        abort_unless($r->user()->role==='user' && !$r->user()->deleted_at,403);
        $data=$r->validate(['enabled'=>'required|boolean','version'=>'required|string|max:32']);
        return response()->json(F19PersonalStatistics::change($r->user()->id,(bool)$data['enabled'],$data['version']))->header('Cache-Control','private,no-store');
    });
    Route::post('/event', function(Request $r) {
        abort_unless($r->user()->role==='user' && !$r->user()->deleted_at,403);
        if (strlen($r->getContent())<=1024) F19PersonalStatistics::record($r->user()->id,$r->only(['event','dimension','generation']),'app');
        return response()->noContent()->header('Cache-Control','private,no-store');
    });
});
