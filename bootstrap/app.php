<?php

use App\Http\Middleware\EndExpiredImpersonation;
use App\Http\Middleware\EnforceWebConfig;
use App\Http\Middleware\EnsureOperatorIsActive;
use App\Http\Middleware\EnsureScreenUnlocked;
use App\Http\Middleware\ForceTwoFactor;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RequirePinConfirmation;
use App\Http\Middleware\SetLocale;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        /** The sidebar writes this cookie from the browser, so it is never encrypted. */
        $middleware->encryptCookies(except: ['sidebar_state']);

        $middleware->web(append: [
            /** First, so everything after it (locale, shared props, gates) sees the operator the session is back on. */
            EndExpiredImpersonation::class,
            SetLocale::class,
            HandleInertiaRequests::class,
            EnforceWebConfig::class,
            AddLinkHeadersForPreloadedAssets::class,
            HandlePrecognitiveRequests::class,
            EnsureOperatorIsActive::class,
            /** Signs out a session whose password hash went stale (logoutOtherDevices); no-op for guests. */
            AuthenticateSession::class,
            ForceTwoFactor::class,
            EnsureScreenUnlocked::class,
        ]);

        /**
         * Laravel sorts the auth middleware ahead of the rest of the group; the impersonation check must run
         * before them, so an expired one is already back on the superadmin and a running one is detached from
         * the target's password before AuthenticateSession compares it.
         */
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: EndExpiredImpersonation::class);

        /** Sensitive routes (deletes, bulk changes) ask for the PIN of operators who set one. */
        $middleware->alias(['pin.confirm' => RequirePinConfirmation::class]);

        $middleware->redirectGuestsTo(fn (): string => route('auth.login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        /**
         * Themed error screens: a 4xx/5xx renders the Inertia `Error` page so it
         * carries the app's look. JSON callers keep their machine-readable body,
         * and while APP_DEBUG is on the 5xx stack-trace page still wins.
         *
         * If Inertia itself cannot render (shared props reach the database, so a
         * dead connection takes it down too), fall back to `$response`, which
         * carries the standalone Blade page in resources/views/errors: it needs
         * no build, no session and no database.
         */
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            $status = $response->getStatusCode();

            if ($status < 400 || $request->expectsJson() || ($status >= 500 && config('app.debug'))) {
                return $response;
            }

            $key = in_array($status, [400, 401, 403, 404, 405, 419, 429, 500, 502, 503], true) ? $status : 'generic';

            try {
                return Inertia::render('Error', ['error' => ['status' => $status, 'message' => __("messages.errors.{$key}.title")]])
                    ->toResponse($request)
                    ->setStatusCode($status);
            } catch (Throwable) {
                return $response;
            }
        });
    })->create();
