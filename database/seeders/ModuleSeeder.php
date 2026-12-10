<?php

namespace Database\Seeders;

use App\Models\Module;
use App\Models\ModuleGroup;
use Illuminate\Database\Seeder;

/**
 * Seeds the module groups and the sidebar menu entries.
 */
class ModuleSeeder extends Seeder
{
    /**
     * Seed the module groups and the nested sidebar menu. Safe to re-run: keyed on alias.
     *
     * Structure:
     *   Home
     *     - Dashboard
     *     - Showcase
     *     - File Manager
     *     - Web Config
     *   Access
     *     - Access (collapsible): Operators, Roles, Permissions
     *     - Module (collapsible): Modules, Module Groups
     *   Audit
     *     - Notifications
     *     - Log (collapsible): Viewer, Operator
     *     - Monitoring (collapsible): Horizon
     */
    public function run(): void
    {
        $groups = [
            'home' => ['label' => 'Home', 'order' => 1],
            'access' => ['label' => 'Access', 'order' => 2],
            'audit' => ['label' => 'Audit', 'order' => 3],
        ];

        $groupIds = [];

        foreach ($groups as $alias => $group) {
            $groupIds[$alias] = ModuleGroup::query()->updateOrCreate(['alias' => $alias], [...$group, 'active' => true])->id;
        }

        /**
         * One ordered list. `group` is the ModuleGroup alias of a top-level item,
         * `parent` the Module alias of a nested one; parents come before their
         * children. `name` defaults to `alias`; `url`, `route_name` and
         * `permission` default to null and [].
         */
        $modules = [
            /** Home */
            ['alias' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'tabler:layout-dashboard', 'url' => '/', 'route_name' => 'home', 'group' => 'home', 'order' => 1],
            ['alias' => 'showcase', 'label' => 'Showcase', 'icon' => 'tabler:components', 'url' => '/showcase', 'route_name' => 'showcase.index', 'permission' => ['showcase.read'], 'group' => 'home', 'order' => 2],
            ['alias' => 'file-manager', 'label' => 'File Manager', 'icon' => 'tabler:folder', 'url' => '/file-manager', 'route_name' => 'file-manager.index', 'permission' => ['file-manager.read'], 'group' => 'home', 'order' => 3],
            ['alias' => 'web-config', 'label' => 'Web Config', 'icon' => 'tabler:settings-cog', 'url' => '/web-config', 'route_name' => 'web-config.index', 'permission' => ['web-config.read'], 'group' => 'home', 'order' => 4],

            /** Access — collapsible parents */
            ['alias' => 'access-root', 'name' => 'access', 'label' => 'Access', 'icon' => 'tabler:shield-lock', 'group' => 'access', 'order' => 1],
            ['alias' => 'module-root', 'label' => 'Module', 'icon' => 'tabler:apps', 'group' => 'access', 'order' => 2],

            /** Access children */
            ['alias' => 'operator', 'label' => 'Operators', 'icon' => 'tabler:users', 'url' => '/operator', 'route_name' => 'operator.index', 'permission' => ['operator.read'], 'parent' => 'access-root', 'order' => 1],
            ['alias' => 'role', 'label' => 'Roles', 'icon' => 'tabler:user-shield', 'url' => '/roles', 'route_name' => 'role.index', 'permission' => ['role.read'], 'parent' => 'access-root', 'order' => 2],
            ['alias' => 'permission', 'label' => 'Permissions', 'icon' => 'tabler:key', 'url' => '/permissions', 'route_name' => 'permission.index', 'permission' => ['permission.read'], 'parent' => 'access-root', 'order' => 3],

            /** Module children */
            ['alias' => 'module', 'label' => 'Modules', 'icon' => 'tabler:apps', 'url' => '/module', 'route_name' => 'module.index', 'permission' => ['module.read'], 'parent' => 'module-root', 'order' => 1],
            ['alias' => 'module-group', 'label' => 'Module Groups', 'icon' => 'tabler:category', 'url' => '/module-group', 'route_name' => 'module-group.index', 'permission' => ['module-group.read'], 'parent' => 'module-root', 'order' => 2],

            /** Audit — collapsible parents */
            ['alias' => 'notification', 'label' => 'Notifications', 'icon' => 'tabler:bell', 'url' => '/notification', 'route_name' => 'notification.index', 'permission' => ['notification.read'], 'group' => 'audit', 'order' => 1],
            ['alias' => 'log-root', 'name' => 'log', 'label' => 'Log', 'icon' => 'tabler:logs', 'group' => 'audit', 'order' => 2],
            ['alias' => 'monitoring-root', 'label' => 'Monitoring', 'icon' => 'tabler:activity-heartbeat', 'group' => 'audit', 'order' => 3],

            /** Log children */
            ['alias' => 'log-viewer', 'label' => 'Viewer', 'icon' => 'tabler:file-text', 'url' => '/log-viewer', 'route_name' => 'log-viewer.index', 'permission' => ['log-viewer.read'], 'parent' => 'log-root', 'order' => 1],
            ['alias' => 'log-operator', 'label' => 'Operator', 'icon' => 'tabler:clipboard-list', 'url' => '/log-operator', 'route_name' => 'log-operator.index', 'permission' => ['log-operator.read'], 'parent' => 'log-root', 'order' => 2],

            /** Monitoring children */
            ['alias' => 'horizon', 'label' => 'Horizon', 'icon' => 'tabler:chart-line', 'url' => '/monitor/horizon', 'route_name' => 'monitor.horizon.index', 'permission' => ['horizon.read'], 'parent' => 'monitoring-root', 'order' => 1],
        ];

        /** Entries this seeder used to create whose page is gone: `demo` became the Showcase module. */
        Module::withTrashed()->whereIn('alias', ['demo'])->forceDelete();

        foreach ($modules as $module) {
            Module::query()->updateOrCreate(
                ['alias' => $module['alias']],
                [
                    'name' => $module['name'] ?? $module['alias'],
                    'label' => $module['label'],
                    'icon' => $module['icon'],
                    'url' => $module['url'] ?? null,
                    'route_name' => $module['route_name'] ?? null,
                    'module_groups_id' => isset($module['group']) ? $groupIds[$module['group']] : null,
                    'parent_id' => isset($module['parent']) ? Module::query()->where('alias', $module['parent'])->value('id') : null,
                    'permission' => $module['permission'] ?? [],
                    'order' => $module['order'],
                    'active' => true,
                ],
            );
        }
    }
}
