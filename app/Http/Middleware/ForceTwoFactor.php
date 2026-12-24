<?php

namespace App\Http\Middleware;

use App\Models\Operator;
use App\Services\ImpersonationService;
use App\Services\RbacService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Locks signed-in operators out of the dashboard until they enrol in 2FA,
 * when any of their roles has `requires_2fa` set.
 */
class ForceTwoFactor
{
    public function __construct(
        private readonly RbacService $rbacService,
        private readonly ImpersonationService $impersonationService,
    ) {}

    /**
     * Redirect an un-enrolled operator of a 2FA role to the enrolment page.
     * Enrolled operators (`totp_confirmed_at` set), JSON/XHR calls (the SPA
     * boot fetches and the enrolment wizard itself), the enrolment page and
     * logout pass straight through, and so does a superadmin signed in as the
     * operator (impersonation never enrols anybody).
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $operator = $request->user();

        if (! $operator instanceof Operator
            || $operator->totp_confirmed_at !== null
            || $request->expectsJson()
            || $request->routeIs('auth.two-factor.setup*', 'auth.logout')) {
            return $next($request);
        }

        $isImpersonating = $this->impersonationService
            ->active($request);

        if ($isImpersonating) {
            return $next($request);
        }

        $requiresTwoFactor = $this->rbacService
            ->requiresTwoFactor($operator);

        if ($requiresTwoFactor) {
            return redirect()->route('auth.two-factor.setup');
        }

        return $next($request);
    }
}
