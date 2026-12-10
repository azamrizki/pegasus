<?php

use Illuminate\Support\Facades\Route;
use Modules\Role\Http\Controllers\RoleController;

/**
 * Role management. `/table` and `/export` feed the DataTable; the superadmin role and roles granting
 * permissions the operator lacks are refused by RoleService, not here.
 */
Route::name('role.')
    ->prefix('roles')
    ->controller(RoleController::class)
    ->middleware('auth')
    ->group(function () {
        Route::get('/', 'index')->name('index')->middleware('can:role.read');
        Route::get('/table', 'table')->name('table')->middleware('can:role.read');
        Route::get('/export', 'export')->name('export')->middleware('can:role.read');
        Route::get('/create', 'create')->name('create')->middleware('can:role.create');
        Route::post('/', 'store')->name('store')->middleware('can:role.create');

        Route::prefix('{role}')->group(function () {
            Route::get('/edit', 'edit')->name('edit')->middleware('can:role.update');
            Route::put('/', 'update')->name('update')->middleware('can:role.update');
            Route::delete('/', 'destroy')->name('destroy')->middleware(['can:role.delete', 'pin.confirm']);
        });
    });
