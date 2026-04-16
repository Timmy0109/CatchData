<?php

use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Travel System — API Routes
|--------------------------------------------------------------------------
| 前綴：/api/v1
| Rate Limit：60 req/min（throttle:api 預設）
*/

Route::prefix('v1')->middleware('throttle:60,1')->group(function () {

    // ── Dashboard 監控面板 ──────────────────────────────────
    Route::prefix('dashboard')->group(function () {
        Route::get('/stats',            [DashboardController::class, 'stats']);
        Route::get('/crawler-calendar', [DashboardController::class, 'crawlerCalendar']);
        Route::get('/token-trend',      [DashboardController::class, 'tokenTrend']);
        Route::get('/logs',             [DashboardController::class, 'logs'])->name('dashboard.logs');
    });

    // ── 商品管理 ───────────────────────────────────────────
    Route::prefix('products')->group(function () {
        Route::get('/',                  [ProductController::class, 'index'])->name('products.index');
        Route::get('/destinations',      [ProductController::class, 'destinations'])->name('products.destinations');
        Route::get('/{code}',            [ProductController::class, 'show'])->name('products.show');
        Route::patch('/{code}/override', [ProductController::class, 'override'])->name('products.override');
    });
});
