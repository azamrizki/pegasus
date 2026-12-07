<?php

namespace App\Http\Middleware;

use App\Models\Operator;
use App\Services\PreferenceService;
use App\Services\RbacService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Middleware;

/**
 * Shares the props every page needs. The module tree and the message catalogs
 * are served by the ApiController and fetched once at boot, so they are
 * intentionally absent here.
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
        private readonly RbacService $rbac,
        private readonly PreferenceService $preferences,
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
     * would serve.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $operator = $user instanceof Operator ? $user : null;

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $operator ? Arr::only($operator->toArray(), self::OPERATOR_ATTRIBUTES) : null,
                'can' => fn (): array => $this->rbac->abilities($operator),
            ],
            'flash' => [
                'success' => $this->flash($request, 'success'),
                'error' => $this->flash($request, 'error'),
                'warning' => $this->flash($request, 'warning'),
                'info' => $this->flash($request, 'info'),
            ],
            'userPreferences' => fn (): array => $operator ? $this->preferences->all($operator) : [],
            'locale' => app()->getLocale(),
            'locales' => config('app.supported_locales', []),
            'app' => [
                'version' => config('app.version'),
                'commit' => config('app.commit'),
                'released_at' => config('app.released_at'),
            ],
            'sidebarOpen' => $request->cookie('sidebar_state') !== 'false',
        ];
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
