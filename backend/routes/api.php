<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\FilterController;
use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\StripePaymentGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// Every route in this file is automatically prefixed with /api.

// Health check: proves the whole chain (frontend -> API -> database) works.
Route::get('/health', function () {
    try {
        // Cheapest possible query: just asks Postgres for its version.
        $version = DB::selectOne('select version() as v')->v;

        return response()->json([
            'status' => 'ok',
            'database' => 'ok',
            'db_version' => $version,
            // Which payment gateway checkout uses (no secrets, just the name).
            'payment_gateway' => app(PaymentGateway::class) instanceof StripePaymentGateway ? 'stripe_test' : 'fake',
            'time' => now()->toIso8601String(),
        ]);
    } catch (Throwable $e) {
        // Don't leak connection details to the browser; they go to the log.
        report($e);

        return response()->json([
            'status' => 'degraded',
            'database' => 'unreachable',
        ], 503);
    }
});

// Catalog (public).
Route::get('/filters', FilterController::class);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{slug}', [ProductController::class, 'show']);

// Homepage (public): the layout, then one endpoint per block.
Route::prefix('home')->group(function () {
    Route::get('/', [HomeController::class, 'layout']);
    Route::get('/banners', [HomeController::class, 'banners']);
    Route::get('/platforms', [HomeController::class, 'platforms']);
    Route::get('/best-sellers', [HomeController::class, 'bestSellers']);
    Route::get('/deals', [HomeController::class, 'deals']);
});

// Cart (public: the cart itself lives in the browser; this prices it).
Route::post('/cart/quote', [CartController::class, 'quote'])->middleware('throttle:60,1');

// Orders and checkout (signed-in users only).
Route::middleware('auth:sanctum')->prefix('orders')->group(function () {
    Route::get('/', [OrderController::class, 'index']);
    Route::post('/', [OrderController::class, 'store'])->middleware('throttle:20,1');
    // whereUuid: "/orders/abc" -> 404 instead of a Postgres "invalid uuid" 500.
    Route::get('/{order}', [OrderController::class, 'show'])->whereUuid('order');
    Route::post('/{order}/pay', [OrderController::class, 'pay'])->whereUuid('order')->middleware('throttle:10,1');
});

// Authentication (Sanctum bearer tokens). 'throttle:x' uses the rate limiters
// defined in AppServiceProvider; too many attempts -> 429.
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('/demo-account', [AuthController::class, 'demoAccount']);

    // 'auth:sanctum' rejects requests without a valid, unexpired token (401).
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});
