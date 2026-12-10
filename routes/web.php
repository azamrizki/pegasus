<?php

use App\Http\Controllers\ApiController;
use App\Http\Controllers\ChangelogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoFormController;
use App\Http\Controllers\DemoTableController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UploadController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('home');
    Route::inertia('/demo', 'Demo')->name('demo');
    Route::get('/demo/table', [DemoTableController::class, 'index'])->name('demo.table');
    Route::get('/demo/table/table', [DemoTableController::class, 'table'])->name('demo.table.rows');
    Route::get('/demo/form', [DemoFormController::class, 'index'])->name('demo.form');
    Route::post('/demo/form', [DemoFormController::class, 'store'])->name('demo.form.store');
    Route::post('/demo/form/wizard', [DemoFormController::class, 'wizard'])->name('demo.form.wizard');
    Route::inertia('/components', 'components/Index')->name('components');
    Route::get('/changelog', [ChangelogController::class, 'index'])->name('changelog');

    /** Direct uploads: sign a PUT URL to the bucket for one file of a form (App\Services\UploadService). */
    Route::post('/uploads/presign', [UploadController::class, 'presign'])->middleware('throttle:60,1,uploads')->name('uploads.presign');

    /**
     * The operator's own settings. Two-factor management (`settings.two-factor*`) is registered by
     * the Auth module. A write gets its own name: Laravel's route cache refuses two routes sharing one.
     */
    Route::prefix('settings')->name('settings.')->controller(SettingsController::class)->group(function () {
        Route::redirect('/', '/settings/profile')->name('index');

        Route::get('profile', 'profile')->name('profile');
        Route::put('profile', 'updateProfile')->name('profile.update');
        Route::delete('account', 'destroyAccount')->name('account.destroy');

        Route::get('password', 'password')->name('password');
        Route::put('password', 'updatePassword')->name('password.update');

        Route::get('preferences', 'preferences')->name('preferences.edit');
        Route::put('preferences', 'updatePreferences')->name('preferences');

        Route::get('sessions', 'sessions')->name('sessions');

        /** Signing devices out is password-confirmed and has its own rate-limit bucket. */
        Route::middleware('throttle:6,1,sessions')->group(function () {
            Route::delete('sessions', 'destroyOtherSessions')->name('sessions.destroy-others');
            Route::delete('sessions/{key}', 'destroySession')->where('key', '[a-f0-9]{64}')->name('sessions.destroy');
        });
    });
});

Route::inertia('/welcome', 'Welcome')->name('welcome');

Route::get('/api/lang.json', [ApiController::class, 'lang'])->name('api.lang');
Route::get('/api/modules.json', [ApiController::class, 'modules'])->middleware('auth')->name('api.modules');
Route::get('/api/dashboard/chart', [DashboardController::class, 'chart'])->middleware('auth')->name('api.dashboard.chart');
