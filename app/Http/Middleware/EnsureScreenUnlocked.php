<?php

namespace App\Http\Middleware;

use App\Models\Operator;
use App\Services\PinService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps a locked session on the lock screen until the operator enters their PIN.
 */
class EnsureScreenUnlocked
{
    public function __construct(
        private readonly PinService $pinService,
    ) {}

    /**
     * Send a locked session to the lock screen, remembering the page it asked for; JSON calls get a 423.
     * Guests, the lock screen itself and logout pass straight through.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $operator = $request->user();

        if (! $operator instanceof Operator || $request->routeIs('auth.lock*', 'auth.logout')) {
            return $next($request);
        }

        $isLocked = $this->pinService
            ->isLocked($operator, $request);

        if (! $isLocked) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => __('messages.auth.lock.locked')], 423);
        }

        return redirect()->guest(route('auth.lock'));
    }
}
