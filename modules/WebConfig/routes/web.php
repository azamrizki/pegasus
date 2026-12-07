<?php

use Illuminate\Support\Facades\Route;
use Modules\WebConfig\Http\Controllers\WebConfigController;

/**
 * Web Config: one page, each card saving its own keys through the same PUT.
 */
Route::name('web-config.')
    ->prefix('web-config')
    ->controller(WebConfigController::class)
    ->middleware('auth')
    ->group(function () {
        Route::get('/', 'index')->name('index')->middleware('can:web-config.read');
        Route::put('/', 'update')->name('update')->middleware('can:web-config.update');
    });
