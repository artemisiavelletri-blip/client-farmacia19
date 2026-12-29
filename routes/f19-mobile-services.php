<?php
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\{Farmacia19ApiToken,F19OptionalAppToken};
use App\Http\Controllers\Api\{F19MobileAssistantController as Chat,F19MobileGiftController as Gift,F19MobileBridgeController as Bridge};

Route::prefix('v1')->group(function(){
    Route::prefix('assistant')->middleware(F19OptionalAppToken::class)->group(function(){
        Route::get('/status',[Chat::class,'status'])->middleware('throttle:60,1');
        Route::post('/begin',[Chat::class,'begin'])->middleware('throttle:10,1');
        Route::post('/message',[Chat::class,'message'])->middleware('throttle:20,1');
        Route::post('/end',[Chat::class,'end'])->middleware('throttle:10,1');
    });
    Route::middleware(Farmacia19ApiToken::class)->group(function(){
        Route::get('/account/gift-cards',[Gift::class,'index'])->middleware('throttle:30,1');
        Route::post('/account/gift-cards/redeem',[Gift::class,'redeem'])->middleware('throttle:5,1');
        Route::post('/app/secure-bridge',[Bridge::class,'create'])->middleware('throttle:6,1');
    });
    // Real web session and CSRF verification are used for the browser handoff.
    Route::middleware(['web','throttle:12,1'])->group(function(){
        Route::get('/app/continue',[Bridge::class,'page'])->name('f19.mobile.bridge.page');
        Route::post('/app/continue',[Bridge::class,'consume'])->name('f19.mobile.bridge.consume');
    });
});
