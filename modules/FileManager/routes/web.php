<?php

use Illuminate\Support\Facades\Route;
use Modules\FileManager\Http\Controllers\FileManagerController;

/**
 * Public proxy: streams objects of the `bucket` disk through this app's domain at
 * `/assets/<path>`. No sign-in: any object is publicly readable by its path.
 */
Route::get('/assets/{path}', [FileManagerController::class, 'serve'])
    ->where('path', '.+')
    ->name('file-manager.assets');

/**
 * The file browser. The listing and uploads answer JSON; folder, rename and delete
 * redirect back with a flash message.
 */
Route::name('file-manager.')
    ->prefix('file-manager')
    ->controller(FileManagerController::class)
    ->middleware('auth')
    ->group(function () {
        Route::get('/', 'index')->name('index')->middleware('can:file-manager.read');
        Route::get('/list', 'list')->name('list')->middleware('can:file-manager.read');
        Route::get('/download', 'download')->name('download')->middleware('can:file-manager.read');
        Route::post('/', 'store')->name('store')->middleware('can:file-manager.create');
        Route::post('/folder', 'folder')->name('folder')->middleware('can:file-manager.create');
        Route::patch('/rename', 'rename')->name('rename')->middleware('can:file-manager.update');
        Route::delete('/', 'destroy')->name('destroy')->middleware(['can:file-manager.delete', 'pin.confirm']);
    });
