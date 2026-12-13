<?php

namespace App\Services;

use App\Actions\Menu\MenuGroups;
use App\Actions\Menu\MenuModules;
use App\Models\Module;
use App\Models\ModuleGroup;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Foundation\Application;

/**
 * The sidebar module tree served at `/api/modules.json`: module groups and a
 * flat module list the frontend nests by `parent_id`. Column lists are
 * whitelisted so no other column leaks. Cached under `modules:global`.
 */
final readonly class MenuService
{
    /** Cache key of the module tree. */
    public const CACHE_KEY = 'modules:global';

    /** Seconds the module tree stays cached. */
    public const CACHE_TTL = 3600;

    public function __construct(
        private MenuGroups $menuGroups,
        private MenuModules $menuModules,
        private CacheRepository $cacheRepository,
        private Application $application,
    ) {}

    /**
     * The module tree. Built fresh in the local environment, where menus
     * change while developing; cached everywhere else.
     *
     * @return array{module_groups: list<array<string, mixed>>, modules: list<array<string, mixed>>}
     */
    public function tree(): array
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
     * The page header of a module page: its menu label and icon. A string
     * title is appended as `Label > Title`; an array title replaces the
     * header for pages that have no menu entry (Settings, Changelog, ...).
     * A description, when given, is the line under the title; without one
     * the frontend derives it from the page's action (`pageHeader.index`).
     *
     * @param  string|array{label: string, icon?: string|null}|null  $title
     * @return array{label: string, icon: string|null, description?: string}|null
     */
    public function pageHeader(?string $alias, string|array|null $title = null, ?string $description = null): ?array
    {
        $extra = $description === null || $description === '' ? [] : ['description' => $description];

        if (is_array($title)) {
            return ['label' => $title['label'], 'icon' => $title['icon'] ?? null, ...$extra];
        }

        $module = $alias === null ? null : collect($this->tree()['modules'])->firstWhere('alias', $alias);

        if (! is_array($module) || ! is_string($module['label'] ?? null)) {
            return null;
        }

        $icon = $module['icon'] ?? null;

        return [
            'label' => $title === null || $title === '' ? $module['label'] : "{$module['label']} > {$title}",
            'icon' => is_string($icon) ? $icon : null,
            ...$extra,
        ];
    }

    /**
     * Drop the cached tree. Call it whenever a module or module group changes.
     */
    public function forget(): void
    {
        $this->cacheRepository
            ->forget(self::CACHE_KEY);
    }

    /**
     * Uncached body of {@see self::tree()}.
     *
     * @return array{module_groups: list<array<string, mixed>>, modules: list<array<string, mixed>>}
     */
    private function build(): array
    {
        $groups = $this->menuGroups
            ->handle()
            ->all();
        $modules = $this->menuModules
            ->handle()
            ->all();

        return [
            'module_groups' => array_values(array_map(fn (ModuleGroup $group): array => $group->toArray(), $groups)),
            'modules' => array_values(array_map(fn (Module $module): array => $module->toArray(), $modules)),
        ];
    }
}
