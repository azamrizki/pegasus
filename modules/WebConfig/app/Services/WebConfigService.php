<?php

namespace Modules\WebConfig\Services;

use App\Services\DisplayTimezoneService;
use App\Services\SettingService;
use DateTimeZone;
use Illuminate\Contracts\Config\Repository as ConfigRepository;

/**
 * Use cases of the Web Config page: what the page shows, saving a card, and the guard that keeps an operator
 * from locking himself out through the IP access lists. Storage, caching and the audit rows (the Setting
 * model logs every create and update) belong to the global {@see SettingService}.
 *
 * @phpstan-type PageConfig array{maintenance: bool, maintenance_whitelist: list<string>, access_whitelist: list<string>, access_blacklist: list<string>, locale: string, timezone: string}
 * @phpstan-type PageProps array{config: PageConfig, clientIp: string|null, timezones: list<string>, storageTimezone: string}
 * @phpstan-type Settings array{maintenance?: bool, maintenance_whitelist?: list<string>, access_whitelist?: list<string>, access_blacklist?: list<string>, locale?: string, timezone?: string}
 */
final readonly class WebConfigService
{
    public function __construct(
        private SettingService $settingService,
        private DisplayTimezoneService $displayTimezoneService,
        private ConfigRepository $configRepository,
    ) {}

    /**
     * The page props. Locale and timezone are sent as their effective values: the stored override, or
     * config/app.php when none is stored. The timezone is only the default display timezone of operators who
     * did not pick one; `storageTimezone` (`app.timezone`) is the one data is stored in, whatever is chosen
     * here. The caller's IP lets the page show it next to the access lists.
     *
     * @return PageProps
     */
    public function page(?string $clientIp): array
    {
        $stored = $this->settingService
            ->all();

        return [
            'config' => [
                'maintenance' => $stored['maintenance'],
                'maintenance_whitelist' => $stored['maintenance_whitelist'],
                'access_whitelist' => $stored['access_whitelist'],
                'access_blacklist' => $stored['access_blacklist'],
                'locale' => $stored['locale'] ?? $this->configString('app.locale'),
                'timezone' => $stored['timezone'] ?? $this->configString('app.timezone'),
            ],
            'clientIp' => $clientIp,
            'timezones' => DateTimeZone::listIdentifiers(),
            'storageTimezone' => $this->configString('app.timezone'),
        ];
    }

    /**
     * Save the keys one card submitted. The settings cache is dropped, so the access middleware applies the
     * change from the next request on; so is the memoized display timezone.
     *
     * @param  Settings  $values
     */
    public function update(array $values): void
    {
        $this->settingService
            ->set($values);

        $this->displayTimezoneService
            ->forget();
    }

    /**
     * The locales the default language may be set to.
     *
     * @return list<string>
     */
    public function supportedLocales(): array
    {
        $locales = $this->configRepository
            ->get('app.supported_locales', []);

        return is_array($locales) ? array_values(array_filter($locales, is_string(...))) : [];
    }

    /**
     * Whether a value is a single IP address or a CIDR range.
     */
    public function isIpOrRange(string $value): bool
    {
        return $this->settingService
            ->isIpOrRange($value);
    }

    /**
     * The access lists among the submitted values that would lock the caller out: his own IP on the
     * blacklist, or a non-empty whitelist that leaves his IP outside. `php artisan web-config:reset` stays
     * the way back when it happens anyway (e.g. the caller's IP changes later).
     *
     * @param  array<string, mixed>  $values
     * @return array<string, string> Field name => translation key of the error.
     */
    public function lockoutErrors(?string $ip, array $values): array
    {
        $errors = [];

        if (array_key_exists('access_blacklist', $values)) {
            $isBlacklisted = $this->settingService
                ->matches($ip, $this->ipList($values['access_blacklist']));

            if ($isBlacklisted) {
                $errors['access_blacklist'] = 'messages.webConfig.validation.selfBlacklisted';
            }
        }

        $whitelist = $this->ipList($values['access_whitelist'] ?? []);

        if (array_key_exists('access_whitelist', $values) && $whitelist !== []) {
            $isWhitelisted = $this->settingService
                ->matches($ip, $whitelist);

            if (! $isWhitelisted) {
                $errors['access_whitelist'] = 'messages.webConfig.validation.selfNotWhitelisted';
            }
        }

        return $errors;
    }

    /**
     * The string entries of a submitted IP list.
     *
     * @return list<string>
     */
    private function ipList(mixed $value): array
    {
        return is_array($value) ? array_values(array_filter($value, is_string(...))) : [];
    }

    /**
     * A config value as a string, empty when it is not one.
     */
    private function configString(string $key): string
    {
        $value = $this->configRepository
            ->get($key);

        return is_string($value) ? $value : '';
    }
}
