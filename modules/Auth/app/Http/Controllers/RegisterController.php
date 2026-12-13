<?php

namespace Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Auth\Http\Requests\RegisterRequest;
use Modules\Auth\Services\RegistrationService;

/**
 * Self sign-up, open only while `auth.registration.enabled` is on (EnsureRegistrationIsEnabled).
 */
class RegisterController extends Controller
{
    public function __construct(
        private readonly RegistrationService $registrationService,
    ) {}

    /**
     * Show the sign-up form.
     */
    public function create(): Response
    {
        return Inertia::render('Auth::Register');
    }

    /**
     * Create the operator, sign it in and enter the app like a login does.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $this->registrationService
            ->register($request->registrationData(), $request);

        return redirect()->intended(route('home'));
    }
}
