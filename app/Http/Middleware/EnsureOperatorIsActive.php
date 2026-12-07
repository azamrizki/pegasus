<?php

namespace App\Http\Middleware;

use App\Models\Operator;
use Closure;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends the session of an operator who was blocked, deactivated or deleted
 * after signing in.
 */
class EnsureOperatorIsActive
{
    public function __construct(
        private readonly AuthFactory $authFactory,
    ) {}

    /**
     * Re-check operator standing on every authenticated request.
     *
     * The login controller screens `blocked` / `active` / soft-delete once, but
     * a "remember me" cookie revives a session for up to 400 days without ever
     * passing through it, so an operator blocked or deactivated after sign-in
     * would keep full access until that cookie expired. Any live session whose
     * operator no longer qualifies is terminated here instead.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $operator = $request->user();

        if (! $operator instanceof Operator) {
            return $next($request);
        }

        $reason = match (true) {
            $operator->blocked => __('auth.blocked'),
            ! $operator->active, $operator->trashed() => __('auth.inactive'),
            default => null,
        };

        if ($reason === null) {
            return $next($request);
        }

        $this->authFactory
            ->guard('web')
            ->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['message' => $reason], 401);
        }

        return redirect()->route('auth.login')->with('error', $reason);
    }
}
