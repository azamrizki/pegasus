<?php

namespace App\Http\Middleware;

use App\Models\Operator;
use App\Services\SettingService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the Web Config access rules: IP blacklist, IP whitelist and
 * maintenance mode.
 */
class EnforceWebConfig
{
    /**
     * Paths that stay open to everyone: the error page boots the frontend,
     * which needs the message catalogue to render at all.
     *
     * @var list<string>
     */
    protected array $except = ['api/lang.json'];

    public function __construct(
        private readonly SettingService $settingService,
    ) {}

    /**
     * Apply the Web Config access rules, in order:
     *
     * 1. An IP on the blacklist is refused (403).
     * 2. A non-empty access whitelist refuses every IP outside it (403).
     * 3. Maintenance mode answers 503 to everyone except the maintenance
     *    whitelist, operators allowed to edit the Web Config, and the sign-in
     *    routes those operators need to get back in and switch it off.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is(...$this->except)) {
            return $next($request);
        }

        $config = $this->settingService
            ->all();
        $ip = $request->ip();

        $isBlacklisted = $this->settingService
            ->matches($ip, $config['access_blacklist']);

        abort_if($isBlacklisted, 403);

        $isWhitelisted = $this->settingService
            ->matches($ip, $config['access_whitelist']);

        abort_if($config['access_whitelist'] !== [] && ! $isWhitelisted, 403);

        abort_if($config['maintenance'] && ! $this->bypassesMaintenance($request, $ip, $config['maintenance_whitelist']), 503);

        return $next($request);
    }

    /**
     * Whether the request may pass while maintenance mode is on.
     *
     * @param  list<string>  $whitelist
     */
    protected function bypassesMaintenance(Request $request, ?string $ip, array $whitelist): bool
    {
        $operator = $request->user();

        $isWhitelisted = $this->settingService
            ->matches($ip, $whitelist);

        return $request->routeIs('auth.*')
            || $isWhitelisted
            || ($operator instanceof Operator && $operator->can('web-config.update'));
    }
}
