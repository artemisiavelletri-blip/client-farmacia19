<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Services\F19PersonalStatistics;
use App\Http\Middleware\Farmacia19ApiToken;
Route::prefix('v1/account/personal-statistics')->middleware([Farmacia19ApiToken::class,'throttle:120,1'])->group(function () {
    Route::get('/', function(Request $r) {
        abort_unless($r->user()->role==='user' && !$r->user()->deleted_at,403);
        $status=F19PersonalStatistics::status((int)$r->user()->id);
        // Until Flutter shows the new consent notice, it cannot grant or collect the expanded scope.
        $status['available']=false;
        $status['products']=[]; $status['terms']=[];
        return response()->json($status)->header('Cache-Control','private,no-store');
    });
    Route::post('/', function(Request $r) {
        abort_unless($r->user()->role==='user' && !$r->user()->deleted_at,403);
        $data=$r->validate(['enabled'=>'required|boolean','version'=>'required|string|max:32']);
        abort_if($data['enabled'],409);
        $status=F19PersonalStatistics::change((int)$r->user()->id,false,$data['version']);
        $status['available']=false;
        return response()->json($status)->header('Cache-Control','private,no-store');
    });
    Route::post('/event', function(Request $r) {
        abort_unless($r->user()->role==='user' && !$r->user()->deleted_at,403);
        if (strlen($r->getContent())<=1024) F19PersonalStatistics::record($r->user()->id,$r->only(['event','dimension','generation']),'app');
        return response()->noContent()->header('Cache-Control','private,no-store');
    });
});
