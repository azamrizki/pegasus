<?php

namespace App\Http\Middleware;

use App\Models\Operator;
use App\Services\DisplayTimezoneService;
use App\Services\ImpersonationService;
use App\Services\PinService;
use App\Services\PreferenceService;
use App\Services\RbacService;
use App\Support\LangCatalog;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Middleware;
use Inertia\OnceProp;

/**
 * Shares the props every page needs. The module tree is served by the
 * ApiController and fetched by the sidebar, so it is intentionally absent
 * here. The current locale's message catalog travels as a once prop.
 */
class HandleInertiaRequests extends Middleware
{
    /**
     * Operator attributes sent to the browser as `auth.user`.
     *
     * @var list<string>
     */
    private const OPERATOR_ATTRIBUTES = [
        'id',
        'username',
        'fullname',
        'email',
        'phone',
        'active',
        'blocked',
        'status',
        'last_login',
        'last_seen',
        'totp_enabled',
        'totp_confirmed_at',
        'created_at',
        'updated_at',
    ];

    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    public function __construct(
        private readonly RbacService $rbacService,
        private readonly PreferenceService $preferenceService,
        private readonly ImpersonationService $impersonationService,
        private readonly PinService $pinService,
        private readonly DisplayTimezoneService $displayTimezoneService,
        private readonly LangCatalog $langCatalog,
        private readonly ConfigRepository $configRepository,
        private readonly Application $application,
    ) {}

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * `auth.can` mirrors the Gate::before superadmin bypass: a superadmin
     * receives the whole catalogue, so the UI never hides a page the backend
     * would serve. `auth.pin` says whether the operator set a PIN (the confirm
     * dialog asks for it, the screen can be locked); while a superadmin is signed
     * in as the operator it is the superadmin's PIN that the confirm dialog asks
     * for. The hash never leaves.
     * `auth.impersonator` names the superadmin signed in as this operator
     * (the banner above the topbar), null otherwise.
     * `platform` tells keyboard shortcuts apart: `apple` (macOS, iOS: ⌘) or
     * `other` (Windows, Linux: Ctrl), so even the server render shows the
     * right keys (useShortcut, KbdShortcut).
     * `timezone` is the display timezone the backend formats dates in (the
     * operator's preference, else the Web Config default, else `app.timezone`),
     * for the few widgets that tell the time in the browser (the sidebar clock).
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $operator = $user instanceof Operator ? $user : null;
        $locale = $this->application
            ->getLocale();
        $config = $this->configRepository
            ->get(['app.name', 'app.supported_locales', 'app.version', 'app.commit', 'app.released_at']);
        $impersonator = $this->impersonationService
            ->shared($request);
        $pinHolder = $operator === null ? null : $this->pinService
            ->holder($operator, $request);
        $hasPin = $pinHolder !== null && $this->pinService
            ->hasPin($pinHolder);

        return [
            ...parent::share($request),
            'name' => $config['app.name'],
            'auth' => [
                'user' => $operator ? Arr::only($operator->toArray(), self::OPERATOR_ATTRIBUTES) : null,
                'pin' => $hasPin,
                'impersonator' => $impersonator,
                'can' => fn (): array => $this->rbacService
                    ->abilities($operator),
            ],
            'flash' => [
                'success' => $this->flash($request, 'success'),
                'error' => $this->flash($request, 'error'),
                'warning' => $this->flash($request, 'warning'),
                'info' => $this->flash($request, 'info'),
            ],
            'userPreferences' => fn (): array => $operator
                ? $this->preferenceService
                    ->all($operator)
                : [],
            'locale' => $locale,
            'locales' => $config['app.supported_locales'] ?? [],
            'app' => [
                'version' => $config['app.version'],
                'commit' => $config['app.commit'],
                'released_at' => $config['app.released_at'],
            ],
            'sidebarOpen' => $request->cookie('sidebar_state') !== 'false',
            'platform' => $this->platform($request),
            'timezone' => fn (): string => $this->displayTimezoneService
                ->timezone(),
        ];
    }

    /**
     * `apple` when the browser runs on macOS or iOS (the ⌘ key), else
     * `other`. Chromium names the platform in Sec-CH-UA-Platform; every
     * browser names it in the User-Agent.
     */
    private function platform(Request $request): string
    {
        $hint = trim((string) $request->header('Sec-CH-UA-Platform'), '"');
        $agent = (string) $request->userAgent();
        $isApple = in_array($hint, ['macOS', 'iOS'], true)
            || preg_match('/Macintosh|Mac OS X|iPhone|iPad|iPod/', $agent) === 1;

        return $isApple ? 'apple' : 'other';
    }

    /**
     * Define the props that are shared once and remembered across navigations.
     *
     * `translations` is the `messages` catalog of the current locale, without
     * the scoped groups of `app.scoped_translations` the route does not need.
     * Its once key carries the locale and those groups, so the client keeps
     * the catalog between visits and the server sends it again only after the
     * locale or the groups change. `ui` is the
     * layout configuration of `config/ui.php` (sidebar and auth screens).
     *
     * @return array<string, callable|OnceProp>
     */
    public function shareOnce(Request $request): array
    {
        $locale = $this->application
            ->getLocale();
        $routeName = $request->route()?->getName();
        $scopes = $this->langCatalog
            ->scopesFor($routeName);
        $onceKey = implode('.', ['translations', $locale, ...$scopes]);

        return [
            ...parent::shareOnce($request),
            'translations' => Inertia::once(fn (): array => $this->langCatalog
                ->forLocale($locale, $scopes))->as($onceKey),
            'ui' => Inertia::once(fn (): array => $this->uiConfig()),
        ];
    }

    /**
     * The layout options of `config/ui.php`, each one falling back to its
     * default when the configured value is not one the frontend knows.
     *
     * @return array{sidebar: array{variant: string, collapsible: string, side: string}, auth: array{layout: string, image_side: string}}
     */
    private function uiConfig(): array
    {
        $config = $this->configRepository
            ->get(['ui.sidebar.variant', 'ui.sidebar.collapsible', 'ui.sidebar.side', 'ui.auth.layout', 'ui.auth.image_side']);

        return [
            'sidebar' => [
                'variant' => $this->option($config['ui.sidebar.variant'], ['sidebar', 'floating', 'inset']),
                'collapsible' => $this->option($config['ui.sidebar.collapsible'], ['icon', 'offcanvas', 'none']),
                'side' => $this->option($config['ui.sidebar.side'], ['left', 'right']),
            ],
            'auth' => [
                'layout' => $this->option($config['ui.auth.layout'], ['image', 'split', 'card', 'muted', 'simple', 'showcase']),
                'image_side' => $this->option($config['ui.auth.image_side'], ['left', 'right']),
            ],
        ];
    }

    /**
     * The configured value when it is one of the allowed ones, else the first.
     *
     * @param  list<string>  $allowed
     */
    private function option(mixed $value, array $allowed): string
    {
        return is_string($value) && in_array($value, $allowed, true) ? $value : $allowed[0];
    }

    /**
     * One flash message from the session, or null.
     */
    private function flash(Request $request, string $key): ?string
    {
        $message = $request->hasSession() ? $request->session()->get($key) : null;

        return is_string($message) ? $message : null;
    }
}
