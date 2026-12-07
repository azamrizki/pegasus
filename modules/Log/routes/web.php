<?php

use Illuminate\Support\Facades\Route;
use Modules\Log\Http\Controllers\LogViewerController;
use Modules\Log\Http\Controllers\OperatorLogController;

/**
 * Operator log: the audit trail DataTable, its JSON rows and its export.
 */
Route::name('log-operator.')
    ->prefix('log-operator')
    ->controller(OperatorLogController::class)
    ->middleware('auth')
    ->group(function () {
        Route::get('/', 'index')->name('index')->middleware('can:log-operator.read');
        Route::get('/table', 'table')->name('table')->middleware('can:log-operator.read');
        Route::get('/export', 'export')->name('export')->middleware('can:log-operator.read');
    });

/**
 * Log viewer: read-only browser for the `storage/logs/*.log` files.
 */
Route::name('log-viewer.')
    ->prefix('log-viewer')
    ->controller(LogViewerController::class)
    ->middleware(['auth', 'can:log-viewer.read'])
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/content', 'content')->name('content');
    });
