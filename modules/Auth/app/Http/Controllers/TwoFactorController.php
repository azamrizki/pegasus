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
     * Show the challenge, reached after a correct password when the operator has confirmed 2FA or set a
     * PIN; `method` tells the page which one to ask for.
     */
    public function challenge(Request $request): Response|RedirectResponse
    {
        $method = $this->twoFactorService
            ->challengeMethod($request);

        if ($method === null) {
            return redirect()->route('auth.login');
        }

        return Inertia::render('Auth::TwoFactor', ['method' => $method]);
    }

    /**
     * Check the code (or PIN) and complete the sign-in.
     */
    public function verify(TwoFactorCodeRequest $request): RedirectResponse
    {
        $verified = $this->twoFactorService
            ->verify($request->string('code')->toString(), $request);

        if (! $verified) {
            return redirect()->route('auth.login');
        }

        return redirect()->intended(route('home'));
    }

    /**
     * Show the enrollment page; the ForceTwoFactor middleware sends operators of a 2FA role here.
     */
    public function setup(#[CurrentUser] Operator $operator): Response|RedirectResponse
    {
        $isEnrolled = $this->twoFactorService
            ->isEnrolled($operator);

        if ($isEnrolled) {
            return redirect()->route('home');
        }

        $enrollment = $this->twoFactorService
            ->enrollment($operator);

        return Inertia::render('Auth::TwoFactorSetup', $enrollment);
    }

    /**
     * Confirm the enrollment with the first authenticator code, then enter the dashboard.
     */
    public function confirm(TwoFactorCodeRequest $request, #[CurrentUser] Operator $operator): RedirectResponse
    {
        $this->twoFactorService
            ->confirm($operator, $request->string('code')->toString(), $request);

        return redirect()->route('home')->with('success', __('messages.auth.2fa.setup.confirmed'));
    }
}
