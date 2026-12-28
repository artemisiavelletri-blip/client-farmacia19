<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CityController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\TrackingController;
use App\Services\Track123Service;

use App\Http\Controllers\GoogleMerchantController;


use App\Models\Product;
use App\Models\Category;
use App\Models\User;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Promotion;

use Google\Client;

use Illuminate\Http\Request;
use App\Services\Google\GmailService;

use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\CategoryProductsController;
use App\Http\Controllers\Api\ProductSearchController;
use App\Http\Controllers\Api\ProductGroupController;
use App\Http\Controllers\Api\RelatedProductsController;
use App\Http\Controllers\Api\ProductDetailController;

Route::middleware('doctor')->group(function () {

    Route::post('/app/payment-method/nexi/start', [\App\Http\Controllers\Api\Farmacia19NexiAppController::class, 'start'])->name('farmacia19.nexi.app.start');
    Route::match(['GET','POST'], '/app/payment-method/nexi/callback', [\App\Http\Controllers\Api\Farmacia19NexiAppController::class, 'callback'])->name('farmacia19.nexi.app.callback');
    Route::get('/app/payment-method/complete', [\App\Http\Controllers\Api\Farmacia19NexiAppController::class, 'complete'])->name('farmacia19.nexi.app.complete');

    Route::get('/app/nexi/pay/{codTrans}', [\App\Http\Controllers\Api\Farmacia19NexiCheckoutController::class, 'pay'])
    ->name('farmacia19.nexi.app.pay');

    Route::match(['GET', 'POST'], '/app/nexi/callback', [\App\Http\Controllers\Api\Farmacia19NexiCheckoutController::class, 'callback'])
    ->name('farmacia19.nexi.checkout.callback');

    Route::get('/app/nexi/return/{codTrans}', [\App\Http\Controllers\Api\Farmacia19NexiCheckoutController::class, 'returned'])
        ->name('farmacia19.nexi.app.return');

    Route::get('/refresh-csrf', function () {
        return response()->json(['token' => csrf_token()]);
    });

    Route::redirect(
        '/instagram',
        'https://muse.ai/s/farmacia19-link-axb6yxlixrxnxvhxc/Mhd9LUqgrFM4TDJbHXFRaYBWAp8bo9VX2wmr0FHI2iw',
        302
    );

    Route::get('/login', function () {
        if (request()->filled('redirect')) {

            $redirect = request()->query('redirect');

            // Evita redirect verso siti esterni
            if (str_starts_with($redirect, '/')) {
                session(['url.intended' => $redirect]);
            }
        }
        return view('auth.login');
    });
    Route::post('/login', [UserController::class, 'login'])->name('login');
    Route::get('/auth/google', [\App\Http\Controllers\Auth\GoogleLoginController::class, 'redirect'])->middleware('throttle:20,1')->name('google.redirect');
    Route::get('/auth/google/callback', [\App\Http\Controllers\Auth\GoogleLoginController::class, 'callback'])->middleware('throttle:30,1')->name('google.callback');
    Route::get('/auth/google/confirm', [\App\Http\Controllers\Auth\GoogleLoginController::class, 'confirm'])->name('google.confirm');
    Route::post('/auth/google/confirm', [\App\Http\Controllers\Auth\GoogleLoginController::class, 'complete'])->middleware('throttle:5,1')->name('google.complete');


    Route::get('/paypal/app/return', function (Request $request) {
        return response(
            '<!DOCTYPE html>
            <html lang="it">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport"
                      content="width=device-width, initial-scale=1">
                <title>Farmacia19 - PayPal</title>
            </head>
            <body style="font-family:Arial;text-align:center;padding:35px">
                <h2>Autorizzazione PayPal completata</h2>
                <p>Il pagamento deve ancora essere verificato.</p>
                <p>Torna nell’app Farmacia19 e premi
                <strong>Verifica pagamento</strong>.</p>
                <p>Non effettuare un secondo pagamento.</p>
            </body>
            </html>'
        );
    });

    Route::get('/paypal/app/cancel', function () {
        return response(
            '<!DOCTYPE html>
            <html lang="it">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport"
                      content="width=device-width, initial-scale=1">
                <title>Farmacia19 - PayPal</title>
            </head>
            <body style="font-family:Arial;text-align:center;padding:35px">
                <h2>Procedura PayPal interrotta</h2>
                <p>Torna nell’app Farmacia19.</p>
                <p>Verifica lo stato prima di avviare un altro pagamento.</p>
            </body>
            </html>'
        );
    });

    Route::get('/work', function () {
        return view('work');
    })->name('work');

    Route::post('/store-intended-url', function (\Illuminate\Http\Request $request) {
        session(['url.intended' => $request->url]);

        return response()->json([
            'success' => true
        ]);
    });


    Route::get('/oauth/google/callback', function (Request $request) {

        $client = new Client();

        $client->setAuthConfig(storage_path('app/google/client_secret.json'));

        $client->setRedirectUri(config('app.url') . '/oauth/google/callback');

        $token = $client->fetchAccessTokenWithAuthCode($request->get('code'));

        dd($token);
    });


    Route::get('/google-merchant.xml', [GoogleMerchantController::class, 'feed'])
        ->name('google.merchant.feed');

//Route::middleware('auth')->group(function () {
    
    Route::get('/', [DashboardController::class, 'index'])->name('index');

    Route::get('/register', function () {
        if (request()->filled('redirect')) {

            $redirect = request()->query('redirect');

            // Evita redirect verso siti esterni
            if (str_starts_with($redirect, '/')) {
                session(['url.intended' => $redirect]);
            }
        }
        return view('auth.register');
    });


    Route::get('/contact-complete', [DashboardController::class, 'contactComplete'])->name('contact-complete');

    Route::get('/reset-password/{token}', [UserController::class, 'resetToken'])->name('resetToken');
    Route::post('/send-reset-email', [UserController::class, 'sendResetEmail'])->name('sendResetEmail');
    Route::post('/reset-password', [UserController::class, 'resetPassword'])->name('resetPassword');

    Route::get('/terms-of-service', function () {
        return view('quick_links.terms-of-service');
    });

    Route::get('/terms-of-sell', function () {
        return view('quick_links.terms-of-sell');
    });

    Route::get('/cards/esito.php', function () {
        return view('cards.esito');
    });

    Route::get('/modalita-costi-spedizione', function () {
        return view('quick_links.modalita-costi-spedizione');
    });

    Route::get('/pagamenti-accettati', function () {
        return view('quick_links.pagamenti-accettati');
    });

    Route::get('/privacy-policy', function () {
        return view('quick_links.privacy-policy');
    });

    Route::get('/returns-policy', function () {
        return view('quick_links.returns-policy');
    });

    Route::get('/forgot-password', function () {
        return view('auth.forgot-password');
    });

    Route::get('/shop-single/{id}', [ProductController::class, 'shop_single'])->name('shop_single');

    Route::get('/shop-grid/{token}', [ProductController::class, 'shop_grid_category'])->name('shop_grid_category');

    Route::get('/shop-search', [ProductController::class, 'shop_search'])->name('shop_search');

    Route::get('/shop-search/{type}', [ProductController::class, 'shop_search'])->name('shop_search_type');

    Route::middleware('auth')->group(function () {

        Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
        Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
        Route::get('/cart/pagamento', [CheckoutController::class, 'pagamento'])->name('cart.pagamento');

        Route::delete('/cart/remove/{id}', [CartController::class, 'remove'])->name('cart.remove');

        Route::get('/shop-cart', [CartController::class, 'shop_cart'])->name('cart.shop_cart');
        Route::get('/shop-checkout', [CartController::class, 'shop_checkout'])->name('cart.shop_checkout');
        Route::post('/shop-checkout/prepare-nexi', [\App\Http\Controllers\CheckoutDetailsController::class, 'prepareNexi'])->name('cart.prepare_nexi');
        Route::post('/shop-checkout/details', [\App\Http\Controllers\CheckoutDetailsController::class, 'store'])->name('cart.checkout_details');
        Route::get('/shop-checkout-complete', [CartController::class, 'shop_checkout_complete'])->name('cart.shop_checkout_complete');

        Route::post('/cart/update-quantity/{cartItem}', [CartController::class, 'updateQuantity'])->name('cart.updateQuantity');

        Route::get('/order-list', [OrderController::class, 'index'])->name('index');
        Route::get('/order-detail/{id}', [OrderController::class, 'orderDetail'])->name('orderDetail');

        Route::group(['prefix'=>'settings','as'=>'settings'], function(){

            Route::get('/billing-address', [UserController::class, 'billing_address'])->name('billing_address');
            Route::get('/shipping-address', [UserController::class, 'shipping_address'])->name('shipping_address');

            Route::get('/user-profile', function () {
                return view('auth.user-profile');
            });

            Route::post('/edit-user-profile', [UserController::class, 'edit_user_profile'])->name('edit_user_profile');
            Route::post('/update-password', [UserController::class, 'updatePassword'])->name('updatePassword');

            
            Route::get('/order-delete/{id}', [OrderController::class, 'orderDelete'])->name('orderDelete');

            Route::get('/edit-address/billing', [UserController::class, 'edit_billing_address'])->name('edit_billing_address');
            Route::get('/edit-address/shipping/{id}', [UserController::class, 'edit_shipping_address'])->name('edit_shipping_address');
            Route::get('/create-address/shipping', [UserController::class, 'create_shipping_address'])->name('create_shipping_address');

            Route::post('/edit-address/billing', [UserController::class, 'edit_billing_address_private'])->name('edit_billing_address_private');
            Route::post('/edit-address/shipping', [UserController::class, 'edit_shipping_address_post'])->name('edit_shipping_address_post');
            Route::post('/create-address/shipping', [UserController::class, 'create_shipping_address_post'])->name('create_shipping_address_post');

            Route::delete('/delete-address/delete/{id}', [UserController::class, 'destroy'])->name('delete-address.destroy');


            Route::get('/payment-method', [UserController::class, 'payment_method'])->name('payment_method');

            Route::get('/add-payment', function () {
                return view('auth.add-payment');
            });

        });
        Route::get('/payment-method/store', [PaymentMethodController::class, 'store'])->name('payment-method.store');
        Route::delete('/payment-method/delete/{paymentMethod}', [PaymentMethodController::class, 'destroy'])->name('payment-method.destroy');
        Route::get('/logout', [UserController::class, 'logout'])->name('logout');

        Route::post('/payment/order', [CheckoutController::class, 'checkout'])->name('checkout');
        
        Route::post('/add-coupon', [ProductController::class, 'addCoupon'])->name('addCoupon');
        Route::post('/remove-coupon', [ProductController::class, 'removeCoupon'])->name('removeCoupon');

        Route::get('/refund-request/{id}',[OrderController::class, 'refundRequest'])->name('refund-request');
        Route::post('/refund-request/{id}',[OrderController::class, 'refundRequestPost'])->name('refund-request-post');
        Route::post('/refund-request/tracking/{token}',[OrderController::class, 'refundRequestTracking'])->name('refund-request-tracking');

        Route::get('/paypal/pay/{order}', [CheckoutController::class,'createPayment'])->name('paypal.pay');

        Route::get('/paypal/success', [CheckoutController::class,'success'])->name('paypal.success');

        Route::get('/paypal/cancel', function(){
            return redirect()->route('cart.shop_checkout')->with('error','Pagamento annullato');
        })->name('paypal.cancel');

        Route::post('/delete-account', [UserController::class, 'delete_account'])->name('delete-account');

        Route::get('/coupon', function () {

            $promotion = Promotion::with([
                'product',
                'category',
                'subcategory',
                'brand'
            ])
            ->where('active', 1)
            ->where('user', 1)

            ->where(function ($query) {

                $query->whereNull('end_date')
                      ->orWhere('end_date', '>=', now());

            })

            ->paginate(10);


            return view('coupon.list', [
                'promotion' => $promotion
            ]);

        });

        Route::post('/coupon/get', [UserController::class, 'getCoupon'])
        ->name('coupon.get');
    });


    Route::get('/cities/search', [CityController::class, 'search'])->name('cities.search');
    Route::post('/register', [UserController::class, 'register'])->name('register');

    Route::get('/track', [TrackingController::class, 'track']);
    Route::get('/contact', [DashboardController::class, 'contact'])->name('contact');
    Route::post('/sendRequestContact', [DashboardController::class, 'sendRequestContact'])->name('sendRequestContact');
    Route::get('/brand', [DashboardController::class, 'brand'])->name('brand');
    });
//});

// Farmacia19: consenso cookie, route web con CSRF.
require __DIR__ . '/f19-cookie-consent.php';

// Farmacia19: consenso individuale e preferenze ospite.
require __DIR__ . '/f19-personal-web.php';


// Farmacia19: Assistente AI V3.
require __DIR__.'/f19-assistant.php';

require __DIR__."/f19-order-balance.php";

// Farmacia19: Gift Card.
require __DIR__ . '/f19-gift-cards.php';
