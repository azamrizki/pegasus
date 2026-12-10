<?php

use Illuminate\Support\Facades\Route;
use Modules\Notification\Http\Controllers\NotificationController;
use Modules\Notification\Http\Controllers\NotificationFeedController;

/**
 * Notification monitoring and broadcasting. `/table` and `/export` feed the DataTable, `/stats` refreshes the
 * delivery figures, `/{notification}` returns the read receipts of one notification as JSON.
 */
Route::name('notification.')
    ->prefix('notification')
    ->controller(NotificationController::class)
    ->middleware('auth')
    ->group(function () {
        Route::get('/', 'index')->name('index')->middleware('can:notification.read');
        Route::get('/table', 'table')->name('table')->middleware('can:notification.read');
        Route::get('/export', 'export')->name('export')->middleware('can:notification.read');
        Route::get('/stats', 'stats')->name('stats')->middleware('can:notification.read');
        Route::get('/create', 'create')->name('create')->middleware('can:notification.create');
        Route::post('/', 'store')->name('store')->middleware('can:notification.create');
        Route::get('/{notification}', 'show')->name('show')->whereNumber('notification')->middleware('can:notification.read');
        Route::delete('/{notification}', 'destroy')->name('destroy')->whereNumber('notification')->middleware(['can:notification.delete', 'pin.confirm']);
    });

/**
 * The bell menu: the signed-in operator's own notifications. No permission beyond being signed in; every
 * query is scoped to what the operator may see.
 */
Route::prefix('api/notifications')
    ->controller(NotificationFeedController::class)
    ->middleware('auth')
    ->group(function () {
        Route::get('/', 'index')->name('api.notifications');
        Route::get('/feed', 'feed')->name('api.notifications.feed');
        Route::post('/read-all', 'readAll')->name('api.notifications.read-all');
        Route::post('/{notification}/read', 'read')->name('api.notifications.read')->whereNumber('notification');
    });
