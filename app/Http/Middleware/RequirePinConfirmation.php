<?php

namespace App\Http\Middleware;

use App\Models\Operator;
use App\Services\PinService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The `pin.confirm` route middleware: a sensitive action of an operator who has a PIN only runs right
 * after the PIN was confirmed (the confirm dialog posts it first). Operators without a PIN pass. While a
 * superadmin is signed in as the operator, the superadmin's PIN is the one that counts.
 */
class RequirePinConfirmation
{
    public function __construct(
        private readonly PinService $pinService,
    ) {}

    /**
     * Use up the PIN confirmation, or refuse: back with an error flash, a 423 for JSON calls.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $operator = $request->user();

        if (! $operator instanceof Operator) {
            return $next($request);
        }

        $holder = $this->pinService
            ->holder($operator, $request);
        $hasPin = $this->pinService
            ->hasPin($holder);

        if (! $hasPin) {
            return $next($request);
        }

        $isConfirmed = $this->pinService
            ->consumeConfirmation($request);

        if ($isConfirmed) {
            return $next($request);
        }

        $message = __('messages.auth.pin.required');

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 423);
        }

        return back()->with('error', $message);
    }
}
