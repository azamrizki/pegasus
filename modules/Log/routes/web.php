<?php

use Illuminate\Support\Facades\Route;
use Modules\Log\Http\Controllers\LogViewerController;
use Modules\Log\Http\Controllers\OperatorLogController;
use Modules\Log\Http\Controllers\RecordHistoryController;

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
 * Record history: the audit rows about one record, paged by id, and the restore of values from one of them. The
 * permission depends on the record type (config/history.php: `<alias>.read`, plus `<alias>.update` to restore), so
 * RecordHistoryService checks it instead of a `can:` middleware.
 */
Route::name('log-history.')
    ->prefix('log-history')
    ->controller(RecordHistoryController::class)
    ->middleware('auth')
    ->group(function () {
        Route::get('/{subject}/{id}', 'show')->name('show')->where('subject', '[a-z0-9-]+')->whereNumber('id');
        Route::post('/{subject}/{id}/restore', 'restore')->name('restore')->where('subject', '[a-z0-9-]+')->whereNumber('id');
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
