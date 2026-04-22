<?php

use Illuminate\Support\Facades\Route;

/*
 * 所有非 /api 請求交由 Vue Router 處理
 * Blade 模板：resources/views/app.blade.php
 */
Route::get('/{any?}', fn () => view('app'))->where('any', '.*');
