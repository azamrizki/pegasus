<?php

use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::inertia('/', 'Dashboard')->name('home');
    Route::inertia('/demo', 'Demo')->name('demo');
    Route::inertia('/components', 'components/Index')->name('components');
});

Route::inertia('/welcome', 'Welcome')->name('welcome');

Route::get('/api/lang.json', [ApiController::class, 'lang'])->name('api.lang');
Route::get('/api/modules.json', [ApiController::class, 'modules'])->middleware('auth')->name('api.modules');
