<?php

use App\Http\Controllers\Api\FilterController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Http\Request;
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

// Returns the signed-in user. 'auth:sanctum' rejects requests without a valid token (401).
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
