<?php
use App\Http\Controllers\F19GiftCardController as C;
use Illuminate\Support\Facades\Route;

Route::get('/gift-card',[C::class,'index'])->name('f19.gift.index');
Route::post('/gift-card/acquista',[C::class,'purchase'])->middleware('throttle:6,1')->name('f19.gift.purchase');
Route::get('/gift-card/esito/{ref}',[C::class,'status'])->whereUuid('ref')->middleware('throttle:30,1')->name('f19.gift.status');
Route::get('/gift-card/paypal/return/{ref}',[C::class,'paypalReturn'])->whereUuid('ref')->middleware('throttle:20,1')->name('f19.gift.paypal.return');
Route::post('/gift-card/verifica/{ref}',[C::class,'verify'])->whereUuid('ref')->middleware('throttle:6,1')->name('f19.gift.verify');
Route::match(['GET','POST'],'/gift-card/nexi/callback',[C::class,'nexiCallback'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->middleware('throttle:120,1')->name('f19.gift.nexi.callback');
Route::middleware('auth')->group(function(){
    Route::get('/settings/gift-cards',[C::class,'account'])->name('f19.gift.account');
    Route::post('/settings/gift-cards/redeem',[C::class,'redeem'])->middleware('throttle:5,1')->name('f19.gift.redeem');
});
