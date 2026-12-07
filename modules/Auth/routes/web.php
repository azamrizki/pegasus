<?php

use Illuminate\Support\Facades\Route;
use Modules\Auth\Http\Controllers\AuthController;
use Modules\Auth\Http\Controllers\TwoFactorController;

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
