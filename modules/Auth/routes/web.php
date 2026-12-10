<?php

use Illuminate\Support\Facades\Route;
use Modules\Auth\Http\Controllers\AuthController;
use Modules\Auth\Http\Controllers\PinController;
use Modules\Auth\Http\Controllers\PinSettingsController;
use Modules\Auth\Http\Controllers\RegisterController;
use Modules\Auth\Http\Controllers\TwoFactorController;
use Modules\Auth\Http\Controllers\TwoFactorSettingsController;
use Modules\Auth\Http\Middleware\EnsureRegistrationIsEnabled;

/**
 * Sign-in screens. Operators are created by an administrator; self sign-up exists only while
 * `auth.registration.enabled` is on (404 otherwise). There is no password reset. A form POST gets its
 * own `.store` name: Laravel's route cache refuses two routes sharing one name.
 */
Route::name('auth.')->prefix('auth')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->name('login.store');

        Route::middleware(EnsureRegistrationIsEnabled::class)->group(function () {
            Route::get('/register', [RegisterController::class, 'create'])->name('register');
            Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
        });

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

        /** The confirm dialog of sensitive actions posts the PIN here (JSON) before the action itself. */
        Route::post('/pin/confirm', [PinController::class, 'confirm'])->name('pin.confirm');

        /** Lock screen: EnsureScreenUnlocked lets every `auth.lock*` route through. */
        Route::get('/lock', [PinController::class, 'show'])->name('lock');
        Route::post('/lock', [PinController::class, 'lock'])->name('lock.store');
        Route::post('/lock/unlock', [PinController::class, 'unlock'])->name('lock.unlock');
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

/**
 * The PIN on the operator's settings page: set or change, remove, and the auto-lock delay.
 */
Route::middleware('auth')->prefix('settings/pin')->name('settings.')->controller(PinSettingsController::class)->group(function () {
    Route::get('/', 'show')->name('pin');
    Route::put('/', 'update')->name('pin.update');
    Route::delete('/', 'destroy')->name('pin.destroy');
    Route::put('/lock', 'lockAfter')->name('pin.lock-after');
});
