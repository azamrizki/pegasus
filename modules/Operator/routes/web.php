<?php

use Illuminate\Support\Facades\Route;
use Modules\Operator\Http\Controllers\OperatorController;

/**
 * Operator accounts. `destroy` and `restore` take a plain id because they also reach archived
 * rows, which route model binding would not find.
 */
Route::name('operator.')
    ->prefix('operator')
    ->controller(OperatorController::class)
    ->middleware('auth')
    ->group(function () {
        Route::get('/', 'index')->name('index')->middleware('can:operator.read');
        Route::get('/table', 'table')->name('table')->middleware('can:operator.read');
        Route::get('/export', 'export')->name('export')->middleware('can:operator.read');
        Route::get('/create', 'create')->name('create')->middleware('can:operator.create');
        Route::post('/', 'store')->name('store')->middleware('can:operator.create');
        Route::patch('/bulk', 'bulk')->name('bulk')->middleware(['can:operator.update', 'pin.confirm']);
        Route::patch('/{id}/restore', 'restore')->name('restore')->whereNumber('id')->middleware('can:operator.delete');
        Route::delete('/{id}', 'destroy')->name('destroy')->whereNumber('id')->middleware(['can:operator.delete', 'pin.confirm']);

        Route::prefix('{operator}')->group(function () {
            Route::get('/edit', 'edit')->name('edit')->middleware('can:operator.update');
            Route::put('/', 'update')->name('update')->middleware('can:operator.update');
        });
    });
