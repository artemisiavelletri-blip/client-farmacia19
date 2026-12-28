<?php

use App\Http\Controllers\AdminCartOperationsController;
use Illuminate\Support\Facades\Route;

// Load this file only from routes/web.php, which already applies the web middleware (CSRF).
Route::match(['get', 'post'], '/products/cart-operations', [AdminCartOperationsController::class, 'index'])
    ->middleware('auth')
    ->name('f19.cart-operations');

Route::post('/products/cart-operations/coupon', [AdminCartOperationsController::class, 'coupon'])
    ->middleware('auth')->name('f19.cart-operations.coupon');

Route::get('/products/internal-preview/{id}', [\App\Http\Controllers\AdminProductPreviewController::class, 'show'])
    ->whereNumber('id')->middleware('auth')->name('f19.products.preview');
