<?php

namespace App\Services;

use App\Actions\Setting\SaveSettings;
use App\Actions\Setting\StoredSettings;
use DateTimeZone;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Foundation\Application;
use Symfony\Component\HttpFoundation\IpUtils;
use Throwable;

/**
 * Runtime settings edited on the Web Config page: maintenance state, the IP
 * access lists, and the default locale / timezone. Stored one key per row in
 * `settings` and read through a forever cache that every write through this
 * service drops.
 *
 * @phpstan-type WebConfig array{maintenance: bool, maintenance_whitelist: list<string>, access_whitelist: list<string>, access_blacklist: list<string>, locale: string|null, timezone: string|null}
 */
final readonly class SettingService
{
    /** Cache key holding the stored key => value map. */
    public const CACHE_KEY = 'web-config';

    /**
     * Every known key with its default, also the allow-list of keys
     * {@see self::set()} persists. A null `locale` / `timezone` keeps the value
     * from config/app.php.
     */
    public const DEFAULTS = [
        'maintenance' => false,
        'maintenance_whitelist' => [],
        'access_whitelist' => [],
        'access_blacklist' => [],
        'locale' => null,
        'timezone' => null,
    ];

    /** Keys that hold a list of IP addresses / CIDR ranges. */
    public const IP_LISTS = ['maintenance_whitelist', 'access_whitelist', 'access_blacklist'];

    public function __construct(
        private StoredSettings $storedSettings,
        private SaveSettings $saveSettings,
        private CacheRepository $cacheRepository,
        private ConfigRepository $configRepository,
        private Application $application,
    ) {}

    /**
     * The full settings map, stored values over defaults. A database that is
     * unreachable or not migrated yet yields the defaults and caches nothing,
     * so a fresh install or a dead connection never locks anyone out. Stored
     * values of the wrong type fall back to the default of their key.
     *
     * @return WebConfig
     */
    public function all(): array
    {
        try {
            $stored = $this->cacheRepository
                ->rememberForever(self::CACHE_KEY, fn (): array => $this->storedSettings
                    ->handle());
        } catch (Throwable) {
            $stored = [];
        }

        return [
            'maintenance' => is_bool($stored['maintenance'] ?? null) ? $stored['maintenance'] : self::DEFAULTS['maintenance'],
            'maintenance_whitelist' => $this->ipList($stored['maintenance_whitelist'] ?? null),
            'access_whitelist' => $this->ipList($stored['access_whitelist'] ?? null),
            'access_blacklist' => $this->ipList($stored['access_blacklist'] ?? null),
            'locale' => $this->nullableString($stored['locale'] ?? null),
            'timezone' => $this->nullableString($stored['timezone'] ?? null),
        ];
    }

    /**
     * One setting, or null for a key that is not one of {@see self::DEFAULTS}.
     */
    public function get(string $key): mixed
    {
        return $this->all()[$key] ?? null;
    }

    /**
     * Persist the given keys, one row each; unknown keys are ignored. The
     * cached map is dropped so the next read, the access middleware included,
     * sees the change immediately.
     *
     * @param  array<string, mixed>  $values
     */
    public function set(array $values): void
    {
        $known = array_intersect_key($values, self::DEFAULTS);

        if ($known === []) {
            return;
        }

        $this->saveSettings
            ->handle($known);

        $this->cacheRepository
            ->forget(self::CACHE_KEY);
    }

    /**
     * Recover from a lockout the Web Config page itself can no longer fix,
     * e.g. an operator's IP changed after it was whitelisted: switch
     * maintenance off and clear the access whitelist and blacklist. The
     * maintenance whitelist and the locale / timezone are left as they are.
     */
    public function reset(): void
    {
        $this->set([
            'maintenance' => false,
            'access_whitelist' => [],
            'access_blacklist' => [],
        ]);
    }

    /**
     * Lay the stored default locale and timezone over config/app.php. Meant to
     * run at boot, so web requests, queue workers and the scheduler share the
     * same values. A stored value that is no longer valid is skipped.
     */
    public function applyRuntime(): void
    {
        ['locale' => $locale, 'timezone' => $timezone] = $this->all();

        $supportedLocales = $this->configRepository
            ->get('app.supported_locales', []);

        if ($locale !== null && is_array($supportedLocales) && in_array($locale, $supportedLocales, true)) {
            $this->application
                ->setLocale($locale);
        }

        if ($timezone !== null && in_array($timezone, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)) {
            $this->configRepository
                ->set('app.timezone', $timezone);
            date_default_timezone_set($timezone);
        }
    }

    /**
     * Whether an IP falls inside any entry of a list of addresses / CIDR ranges.
     *
     * @param  list<string>  $list
     */
    public function matches(?string $ip, array $list): bool
    {
        return $ip !== null && $list !== [] && IpUtils::checkIp($ip, $list);
    }

    /**
     * Whether a value is a single IPv4/IPv6 address or a CIDR range.
     */
    public function isIpOrRange(string $value): bool
    {
        [$address, $bits] = array_pad(explode('/', $value, 2), 2, null);

        if (filter_var($address, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        return $bits === null || (ctype_digit($bits) && (int) $bits <= (str_contains($address, ':') ? 128 : 32));
    }

    /**
     * A stored IP list, keeping only its string entries.
     *
     * @return list<string>
     */
    private function ipList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, is_string(...)));
    }

    /**
     * A stored string, or null when it is missing, empty or not a string.
     */
    private function nullableString(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
