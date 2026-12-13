<?php

namespace Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Auth\Http\Requests\LoginRequest;
use Modules\Auth\Http\Requests\PasscodeRequest;
use Modules\Auth\Services\AuthService;
use Modules\Auth\Services\RegistrationService;

/**
 * Sign-in by username and password, sign-out, and the passcode gate.
 */
class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly RegistrationService $registrationService,
    ) {}

    /**
     * Show the login form, with the sign-up link while registration is open.
     */
    public function showLogin(): Response
    {
        $canRegister = $this->registrationService
            ->enabled();

        return Inertia::render('Auth::Login', ['canRegister' => $canRegister]);
    }

    /**
     * Check the credentials, then enter the dashboard or continue to the 2FA challenge.
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $signedIn = $this->authService
            ->attempt(
                $request->string('username')->toString(),
                $request->string('password')->toString(),
                $request->boolean('remember'),
                $request,
            );

        if (! $signedIn) {
            return redirect()->route('auth.two-factor');
        }

        return redirect()->intended(route('home'));
    }

    /**
     * Sign out and return to the login form.
     */
    public function logout(Request $request): RedirectResponse
    {
        $this->authService
            ->logout($request);

        return redirect()->route('auth.login');
    }

    /**
     * Show the passcode form.
     */
    public function showPasscode(): Response
    {
        return Inertia::render('Auth::Passcode');
    }

    /**
     * Check the passcode, then continue to the login form.
     */
    public function passcode(PasscodeRequest $request): RedirectResponse
    {
        $this->authService
            ->verifyPasscode($request->string('passcode')->toString(), $request);

        return redirect()->route('auth.login');
    }
}
