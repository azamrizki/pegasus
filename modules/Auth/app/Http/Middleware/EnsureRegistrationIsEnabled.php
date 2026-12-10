<?php

namespace Modules\Auth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Auth\Services\RegistrationService;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Hides the sign-up routes (404) while `auth.registration.enabled` is off, before the form
 * request validates anything (Precognition included).
 */
class EnsureRegistrationIsEnabled
{
    public function __construct(
        private readonly RegistrationService $registrationService,
    ) {}

    /**
     * Answer 404 unless guests may sign up.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $enabled = $this->registrationService
            ->enabled();

        if (! $enabled) {
            throw new NotFoundHttpException;
        }

        return $next($request);
    }
}
