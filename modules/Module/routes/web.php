<?php

use Illuminate\Support\Facades\Route;
use Modules\Module\Http\Controllers\ModuleController;
use Modules\Module\Http\Controllers\ModuleGroupController;

/**
 * Sidebar menu management: menu entries (`/module`), their groups (`/module-group`) and the
 * drag-and-drop order of both. Each route is gated by the `<alias>.<action>` permission the
 * ModuleSeeder and RolePermissionSeeder provision.
 */
Route::name('module.')->prefix('module')->controller(ModuleController::class)->middleware('auth')->group(function () {
    Route::get('/', 'index')->name('index')->middleware('can:module.read');
    Route::get('/table', 'table')->name('table')->middleware('can:module.read');
    Route::get('/export', 'export')->name('export')->middleware('can:module.read');
    Route::get('/sort', 'sort')->name('sort')->middleware('can:module.read');
    Route::patch('/reorder', 'reorder')->name('reorder')->middleware('can:module.update');
    Route::get('/create', 'create')->name('create')->middleware('can:module.create');
    Route::post('/', 'store')->name('store')->middleware('can:module.create');
    Route::get('/{id}/edit', 'edit')->name('edit')->middleware('can:module.update')->whereNumber('id');
    Route::put('/{id}', 'update')->name('update')->middleware('can:module.update')->whereNumber('id');
    Route::patch('/{id}/restore', 'restore')->name('restore')->middleware('can:module.delete')->whereNumber('id');
    Route::delete('/{id}', 'destroy')->name('destroy')->middleware(['can:module.delete', 'pin.confirm'])->whereNumber('id');
});

Route::name('module-group.')->prefix('module-group')->controller(ModuleGroupController::class)->middleware('auth')->group(function () {
    Route::get('/', 'index')->name('index')->middleware('can:module-group.read');
    Route::get('/table', 'table')->name('table')->middleware('can:module-group.read');
    Route::get('/export', 'export')->name('export')->middleware('can:module-group.read');
    Route::get('/create', 'create')->name('create')->middleware('can:module-group.create');
    Route::post('/', 'store')->name('store')->middleware('can:module-group.create');
    Route::get('/{id}/edit', 'edit')->name('edit')->middleware('can:module-group.update')->whereNumber('id');
    Route::put('/{id}', 'update')->name('update')->middleware('can:module-group.update')->whereNumber('id');
    Route::patch('/{id}/restore', 'restore')->name('restore')->middleware('can:module-group.delete')->whereNumber('id');
    Route::delete('/{id}', 'destroy')->name('destroy')->middleware(['can:module-group.delete', 'pin.confirm'])->whereNumber('id');
});
