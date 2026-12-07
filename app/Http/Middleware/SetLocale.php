<?php

namespace App\Http\Middleware;

use App\Models\Operator;
use App\Services\PreferenceService;
use Closure;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the locale of the request: the operator's preference, a session
 * override, or the application default.
 */
class SetLocale
{
    public function __construct(
        private readonly PreferenceService $preferenceService,
        private readonly ConfigRepository $configRepository,
        private readonly Application $application,
    ) {}

    /**
     * Resolve the active locale for the request and apply it.
     *
     * Resolution order: the authenticated operator's stored `locale`
     * preference, then a session override (set by the switcher before login
     * is required), then the application default (`config('app.locale')`).
     * Unsupported values fall back to the default so a stale preference can
     * never leave the app in an untranslated state.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $supported = $this->configRepository
            ->get('app.supported_locales', []);
        $default = $this->configRepository
            ->get('app.locale');
        $operator = $request->user();

        $preferredLocale = null;

        if ($operator instanceof Operator) {
            $preferredLocale = $this->preferenceService
                ->get($operator, 'locale');
        }

        $locale = $preferredLocale
            ?? ($request->hasSession() ? $request->session()->get('locale') : null)
            ?? $default;

        if (! is_array($supported) || ! in_array($locale, $supported, true)) {
            $locale = $default;
        }

        if (is_string($locale)) {
            $this->application
                ->setLocale($locale);
        }

        return $next($request);
    }
}
