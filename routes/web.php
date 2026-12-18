<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CheckoutController;
use App\Http\Middleware\IdentifyAnonymousClient;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\api\PublicController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\OTPController;
use App\Http\Controllers\AccountController;
use App\Http\Middleware\EnsureCustomerAuthenticated;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use App\Http\Controllers\SitemapController;

  Route::name('page.')->controller(HomeController::class)->group(function () {
        Route::get('/', 'home')->name('home');
        Route::get('privacy', 'privacy')->name('privacy');
        Route::get('order-tracking', 'orderTracking')->name('orderTracking');
        Route::get('about-us', 'aboutUs')->name('about_us');
        Route::get('search_page', 'search_page')->name('search_page');
    });
    
Route::middleware(IdentifyAnonymousClient::class)->group(function () {

    Route::view('return-policy', 'site.pages.return-policy')->name('page.return_policy');
    Route::view('purchase-terms', 'site.pages.purchase-terms')->name('page.purchase_terms');

    Route::prefix('auth')->controller(AuthController::class)->name('auth.')->group(function () {
        Route::get('login', 'loginView')->name('login-view');
        Route::Post('login', 'login')->name('login');
        Route::get('register', 'registerView')->name('register-view');
        Route::post('register', 'register')->name('register');
        Route::post('logout', 'logout')->name('logout');
    });

    Route::name('page.')->controller(HomeController::class)->group(function () {
        Route::get('/', 'home')->name('home');
        Route::get('privacy', 'privacy')->name('privacy');
        Route::get('order-tracking', 'orderTracking')->name('orderTracking');
        Route::get('about-us', 'aboutUs')->name('about_us');
        Route::get('search_page', 'search_page')->name('search_page');
    });

    Route::middleware(EnsureCustomerAuthenticated::class)->prefix('account')->controller(AccountController::class)->name('account.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/orders/{order}', 'show')->name('orders.show');
    });

    Route::prefix('products')->controller(ProductController::class)->name('products.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/show/{slug}', 'product')->name('show');
        Route::get('/category/{slug}', 'category')->name('categories');
        Route::get('/tags/{slug}', 'tag')->name('tag');
        Route::get('/testtt', 'tests');
    });

    Route::middleware(\App\Http\Middleware\LockCart::class)->prefix('cart')->controller(CartController::class)->name('cart.')->group(function () {

        Route::get('mycart', 'mycart')->name('mycart');
        Route::delete('/item/{item}/delete', 'deleteFromCart')->name('deleteFromCart');
        Route::post('/clear', 'clear')->name('clear');
        Route::post('finalize', 'finalize')->name('finalize');
        Route::post('coupon/apply', 'couponApply')->name('coupon.apply');
        Route::post('/update-quantity/{item}', 'updateQuantity')->name('updateQuantity');
        Route::post('/api/add', 'addToCartAjax')->name('addToCartAjax');
        Route::get('/item-count', 'getItemCount')->name('itemCount');
        Route::get('/factor-status/{transaction}', 'FactorStatus')->middleware(EnsureCustomerAuthenticated::class)->name('factor-status');
    });
    Route::prefix('posts')->controller(PostController::class)->name('posts.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/show/{slug}', 'show')->name('show');
        Route::get('/tag/{slug}', 'tag')->name('tag');
    });

    Route::controller(CheckoutController::class)->prefix('checkout')->group(function () {
        Route::get('/pay/{order_id}/{provider}', 'redirectToGateway')->name('payment.redirect');
        // A bank POST may omit SameSite session cookies. Do not replace the
        // customer's session or anonymous identity while verifying a payment.
        Route::any('/payment/callback/{our_token}', 'paymentCallback')->name('payment.callback')->withoutMiddleware([
            VerifyCsrfToken::class,
            IdentifyAnonymousClient::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        ]);
    });
});

Route::prefix('api')->group(function () {
    Route::get('cities', [PublicController::class, 'getCities']);
    Route::get('products/search', [PublicController::class, 'searchProducts'])
        ->middleware('throttle:60,1')->name('api.products.search');
    Route::post('/send-otp', [OTPController::class, 'send'])
        ->middleware('throttle:5,1')->name('otp.send');
});

Route::get('sitemap/generation', [SitemapController::class, 'generate'])->middleware('throttle:5,1')->name('sitemap.generation');
Route::get('sitemap.xml', [SitemapController::class, 'show'])->name('sitemap.show');
