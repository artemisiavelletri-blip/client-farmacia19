<?php
use App\Http\Controllers\F19WalletController as C;
use Illuminate\Support\Facades\Route;
Route::middleware(['auth'])->group(function(){
    Route::get('/settings/wallet',[C::class,'index'])->name('f19.wallet.index');
    Route::post('/shop-checkout/wallet',[C::class,'checkout'])->middleware('throttle:10,1')->name('f19.wallet.checkout');
    Route::post('/order-balance/{id}/paypal',[C::class,'start'])->whereNumber('id')->middleware('throttle:12,1')->name('f19.wallet.pay');
    Route::get('/order-balance/{id}/paypal-return',[C::class,'returned'])->whereNumber('id')->middleware('throttle:15,1')->name('f19.wallet.pay.return');
    Route::post('/order-balance/{id}/verify',[C::class,'returned'])->whereNumber('id')->middleware('throttle:12,1')->name('f19.wallet.pay.verify');
    Route::post('/order-balance/{id}/cancel',[C::class,'cancel'])->whereNumber('id')->name('f19.wallet.cancel');
});

Route::post('/order-balance/{id}/select',[\App\Http\Controllers\F19AmendmentPaymentController::class,'select'])
    ->whereNumber('id')->middleware(['auth','throttle:10,1'])->name('f19.balance.select');
Route::match(['GET','POST'],'/order-balance/nexi/callback',[\App\Http\Controllers\F19AmendmentPaymentController::class,'callback'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->middleware('throttle:60,1')->name('f19.balance.nexi.callback');

Route::middleware(['auth','throttle:20,1'])->group(function(){
    Route::post('/checkout/credit/paypal-create',[\App\Http\Controllers\F19CreditCheckoutController::class,'start'])->name('f19.credit.paypal.create');
    Route::get('/checkout/credit/{id}',[\App\Http\Controllers\F19CreditCheckoutController::class,'status'])->whereUuid('id')->name('f19.credit.status');
    Route::get('/checkout/credit/{id}/nexi-back',[\App\Http\Controllers\F19CreditCheckoutController::class,'nexiBack'])->whereUuid('id')->name('f19.credit.nexi.back');
    Route::get('/checkout/credit/{id}/paypal-return',[\App\Http\Controllers\F19CreditCheckoutController::class,'paypalReturn'])->whereUuid('id')->name('f19.credit.paypal.return');
    Route::get('/checkout/credit/{id}/paypal-cancel',[\App\Http\Controllers\F19CreditCheckoutController::class,'paypalCancel'])->whereUuid('id')->name('f19.credit.paypal.cancel');
    Route::post('/checkout/credit/{id}/verify',[\App\Http\Controllers\F19CreditCheckoutController::class,'verify'])->whereUuid('id')->name('f19.credit.verify');
    Route::post('/checkout/credit/{id}/cancel',[\App\Http\Controllers\F19CreditCheckoutController::class,'cancel'])->whereUuid('id')->name('f19.credit.cancel');
});
Route::match(['GET','POST'],'/checkout/credit/nexi/callback',[\App\Http\Controllers\F19CreditCheckoutController::class,'nexiCallback'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->middleware('throttle:60,1')->name('f19.credit.nexi.callback');
\App\Http\Middleware\F19CreditCartGuard::attach();
