<?php

use Illuminate\Support\Facades\Route;
use Modules\Auth\Http\Controllers\AuthController;
use Modules\Auth\Http\Controllers\TwoFactorController;
use Modules\Auth\Http\Controllers\TwoFactorSettingsController;

/**
 * Sign-in screens. There is no registration and no password reset: operators are created by an
 * administrator. A form POST gets its own `.store` name: Laravel's route cache refuses two routes
 * sharing one name.
 */
Route::name('auth.')->prefix('auth')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->name('login.store');

        /** The challenge sits between a correct password and a completed sign-in, gated by the session. */
        Route::get('/2fa', [TwoFactorController::class, 'challenge'])->name('two-factor');
        Route::post('/2fa', [TwoFactorController::class, 'verify'])->name('two-factor.store');
    });

    Route::get('/passcode', [AuthController::class, 'showPasscode'])->name('passcode');
    Route::post('/passcode', [AuthController::class, 'passcode'])->name('passcode.store');

    Route::middleware('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        /** Forced enrollment: ForceTwoFactor lets every `auth.two-factor.setup*` route through. */
        Route::get('/2fa/setup', [TwoFactorController::class, 'setup'])->name('two-factor.setup');
        Route::post('/2fa/setup', [TwoFactorController::class, 'confirm'])->name('two-factor.setup.store');
    });
});

/**
 * Two-factor management on the operator's settings page. Confirming shares the sign-in's per
 * operator + IP code limit (AuthThrottle).
 */
Route::middleware('auth')->prefix('settings/two-factor')->name('settings.')->controller(TwoFactorSettingsController::class)->group(function () {
    Route::get('/', 'show')->name('two-factor');
    Route::post('/', 'enable')->name('two-factor.enable');
    Route::post('/confirm', 'confirm')->name('two-factor.confirm');
    Route::delete('/setup', 'cancel')->name('two-factor.cancel');
    Route::delete('/', 'disable')->name('two-factor.disable');
});
