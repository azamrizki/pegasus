<?php

use Illuminate\Support\Facades\Route;
use Modules\Permission\Http\Controllers\PermissionController;

/**
 * Permission catalogue management. `/table` and `/export` feed the DataTable.
 */
Route::name('permission.')
    ->prefix('permissions')
    ->controller(PermissionController::class)
    ->middleware('auth')
    ->group(function () {
        Route::get('/', 'index')->name('index')->middleware('can:permission.read');
        Route::get('/table', 'table')->name('table')->middleware('can:permission.read');
        Route::get('/export', 'export')->name('export')->middleware('can:permission.read');
        Route::get('/create', 'create')->name('create')->middleware('can:permission.create');
        Route::post('/', 'store')->name('store')->middleware('can:permission.create');

        Route::prefix('{permission}')->group(function () {
            Route::get('/edit', 'edit')->name('edit')->middleware('can:permission.update');
            Route::put('/', 'update')->name('update')->middleware('can:permission.update');
            Route::delete('/', 'destroy')->name('destroy')->middleware(['can:permission.delete', 'pin.confirm']);
        });
    });
