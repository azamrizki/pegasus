<?php

namespace App\Http\Middleware;

use App\Services\ImpersonationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends an impersonation that ran past `auth.impersonation.minutes` and switches the session back to
 * the superadmin before anything else of the request reads the signed-in operator. A running one is
 * detached from the target's password, so the target cannot end it by changing its password or by
 * signing out its other devices.
 */
class EndExpiredImpersonation
{
    public function __construct(
        private readonly ImpersonationService $impersonationService,
    ) {}

    /**
     * A page visit or form post is sent to the Operator page with a warning flash: the post was meant
     * for the impersonated operator, so it never runs as the superadmin. A JSON read goes on as the
     * superadmin (the warning waits for the next page), a JSON write gets a 409. When the
     * superadmin's own account is no longer usable, the session was signed out: back to the login.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $expired = $this->impersonationService
            ->expired($request);

        if (! $expired) {
            $this->impersonationService
                ->detachFromTargetPassword($request);

            return $next($request);
        }

        $restored = $this->impersonationService
            ->leave($request, ImpersonationService::REASON_EXPIRED);
        $message = $restored ? __('messages.impersonate.flash.expired') : __('messages.impersonate.flash.signedOut');

        if (! $restored) {
            return $request->expectsJson()
                ? response()->json(['message' => $message], 401)
                : redirect()->route('auth.login')->with('error', $message);
        }

        if (! $request->expectsJson()) {
            return redirect()->route('operator.index', status: 303)->with('warning', $message);
        }

        if (! $request->isMethodSafe()) {
            return response()->json(['message' => $message], 409);
        }

        $request->session()->flash('warning', $message);

        return $next($request);
    }
}
