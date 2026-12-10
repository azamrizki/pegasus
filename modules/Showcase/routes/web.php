<?php

use Illuminate\Support\Facades\Route;
use Modules\Showcase\Http\Controllers\ShowcaseBlockController;
use Modules\Showcase\Http\Controllers\ShowcaseController;
use Modules\Showcase\Http\Controllers\ShowcaseFormController;
use Modules\Showcase\Http\Controllers\ShowcaseTableController;

/**
 * Showcase: the live reference of the frontend library. Every route, the posts included, is gated by
 * `showcase.read`: the example forms are validated but nothing is stored.
 */
Route::name('showcase.')
    ->prefix('showcase')
    ->middleware(['auth', 'can:showcase.read'])
    ->group(function () {
        Route::get('/', [ShowcaseController::class, 'index'])->name('index');
        Route::get('elements', [ShowcaseController::class, 'elements'])->name('elements');
        Route::post('elements', [ShowcaseController::class, 'submit'])->name('elements.submit');

        Route::get('forms', [ShowcaseFormController::class, 'index'])->name('forms');
        Route::post('forms', [ShowcaseFormController::class, 'store'])->name('forms.store');
        Route::post('forms/wizard', [ShowcaseFormController::class, 'wizard'])->name('forms.wizard');

        Route::get('table', [ShowcaseTableController::class, 'index'])->name('table');
        Route::get('table/rows', [ShowcaseTableController::class, 'rows'])->name('table.rows');

        Route::get('blocks', [ShowcaseBlockController::class, 'index'])->name('blocks');

        Route::get('ui', [ShowcaseController::class, 'ui'])->name('ui');
    });
