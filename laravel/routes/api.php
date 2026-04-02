<?php

use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Travel System — API Routes
|--------------------------------------------------------------------------
| 前綴：/api/v1
| 全部開放（後續加上 auth:sanctum 保護）
*/

Route::prefix('v1')->group(function () {

    // ── Dashboard 監控面板 ──────────────────────────────────
    Route::prefix('dashboard')->group(function () {
        Route::get('/stats',            [DashboardController::class, 'stats']);
        Route::get('/crawler-calendar', [DashboardController::class, 'crawlerCalendar']);
        Route::get('/token-trend',      [DashboardController::class, 'tokenTrend']);
        Route::get('/logs',             [DashboardController::class, 'logs']);
    });

    // ── 商品管理 ───────────────────────────────────────────
    Route::prefix('products')->group(function () {
        Route::get('/',                 [ProductController::class, 'index']);
        Route::get('/destinations',     [ProductController::class, 'destinations']);
        Route::get('/{code}',           [ProductController::class, 'show']);
        Route::patch('/{code}/override',[ProductController::class, 'override']);
    });
});
