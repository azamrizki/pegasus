<?php

namespace App\Support;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Support\Str;

/**
 * The UI message catalogs, one per supported locale, read from
 * `lang/<locale>/messages.php`. The frontend ships no message strings of its
 * own: HandleInertiaRequests shares the current locale's catalog as the
 * `translations` once prop, leaving out the scoped groups the current route
 * does not need, and `/api/lang.json` serves all of them. Cached
 * under `lang:global`; touches no database.
 */
final readonly class LangCatalog
{
    /** Cache key of the catalogs. */
    public const CACHE_KEY = 'lang:global';

    /** Seconds the catalogs stay cached. */
    public const CACHE_TTL = 3600;

    public function __construct(
        private Translator $translator,
        private ConfigRepository $configRepository,
        private CacheRepository $cacheRepository,
        private Application $application,
    ) {}

    /**
     * Messages keyed by locale. Built fresh in the local environment, where
     * the lang files change while developing; cached everywhere else.
     *
     * @return array<string, array<array-key, mixed>>
     */
    public function all(): array
    {
        $isLocal = $this->application
            ->environment('local');

        if ($isLocal) {
            return $this->build();
        }

        return $this->cacheRepository
            ->remember(self::CACHE_KEY, self::CACHE_TTL, $this->build(...));
    }

    /**
     * The catalog of one locale without the scoped groups of
     * `app.scoped_translations`, except the ones named in `$include`.
     *
     * @param  list<string>  $include
     * @return array<array-key, mixed>
     */
    public function forLocale(string $locale, array $include = []): array
    {
        $catalogs = $this->all();
        $excluded = array_diff(array_keys($this->scopes()), $include);

        return array_diff_key($catalogs[$locale] ?? [], array_flip($excluded));
    }

    /**
     * The scoped groups a route needs, sorted, by matching its name against
     * the patterns of `app.scoped_translations`.
     *
     * @return list<string>
     */
    public function scopesFor(?string $routeName): array
    {
        if ($routeName === null) {
            return [];
        }

        $groups = [];

        foreach ($this->scopes() as $group => $patterns) {
            $matches = Str::is($patterns, $routeName);

            if ($matches) {
                $groups[] = $group;
            }
        }

        sort($groups);

        return $groups;
    }

    /**
     * Drop the cached catalogs.
     */
    public function forget(): void
    {
        $this->cacheRepository
            ->forget(self::CACHE_KEY);
    }

    /**
     * The `app.scoped_translations` map: group => route name patterns.
     *
     * @return array<string, list<string>>
     */
    private function scopes(): array
    {
        $scopes = $this->configRepository
            ->get('app.scoped_translations', []);

        return is_array($scopes) ? $scopes : [];
    }

    /**
     * Uncached body of {@see self::all()}. A locale without a messages file
     * gets an empty catalog: the translator returns the key string then.
     *
     * @return array<string, array<array-key, mixed>>
     */
    private function build(): array
    {
        $catalogs = [];
        $locales = $this->configRepository
            ->get('app.supported_locales', []);

        if (! is_array($locales)) {
            return $catalogs;
        }

        foreach ($locales as $locale) {
            if (! is_string($locale)) {
                continue;
            }

            $messages = $this->translator
                ->get('messages', [], $locale);
            $catalogs[$locale] = is_array($messages) ? $messages : [];
        }

        return $catalogs;
    }
}
