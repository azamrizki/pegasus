<?php

namespace Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Operator;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Auth\Http\Requests\TwoFactorCodeRequest;
use Modules\Auth\Services\TwoFactorService;

/**
 * The 2FA challenge at sign-in and the forced enrollment page.
 */
class TwoFactorController extends Controller
{
    public function __construct(
        private readonly TwoFactorService $twoFactorService,
    ) {}

    /**
     * Show the challenge, reached after a correct password when the operator has confirmed 2FA.
     */
    public function challenge(Request $request): Response|RedirectResponse
    {
        if (! $this->twoFactorService->hasPendingChallenge($request)) {
            return redirect()->route('auth.login');
        }

        return Inertia::render('Auth::TwoFactor');
    }

    /**
     * Check the code and complete the sign-in.
     */
    public function verify(TwoFactorCodeRequest $request): RedirectResponse
    {
        if (! $this->twoFactorService->verify($request->string('code')->toString(), $request)) {
            return redirect()->route('auth.login');
        }

        return redirect()->intended(route('home'));
    }

    /**
     * Show the enrollment page; the ForceTwoFactor middleware sends operators of a 2FA role here.
     */
    public function setup(#[CurrentUser] Operator $operator): Response|RedirectResponse
    {
        if ($this->twoFactorService->isEnrolled($operator)) {
            return redirect()->route('home');
        }

        return Inertia::render('Auth::TwoFactorSetup', $this->twoFactorService->enrollment($operator));
    }

    /**
     * Confirm the enrollment with the first authenticator code, then enter the dashboard.
     */
    public function confirm(TwoFactorCodeRequest $request, #[CurrentUser] Operator $operator): RedirectResponse
    {
        $this->twoFactorService->confirm($operator, $request->string('code')->toString(), $request);

        return redirect()->route('home')->with('success', __('messages.auth.2fa.setup.confirmed'));
    }
}
