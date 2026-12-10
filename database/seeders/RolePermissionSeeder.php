<?php

namespace Database\Seeders;

use App\Models\Module;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

/**
 * Seeds the permissions declared by the menu entries and the default roles holding them.
 */
class RolePermissionSeeder extends Seeder
{
    /**
     * Slugs used when the `modules` table is still empty, for example when this
     * seeder runs on its own against a fresh database. Once {@see ModuleSeeder}
     * has run, the menu entries are the source of truth.
     *
     * @var list<string>
     */
    protected array $fallbackSlugs = [
        'operator',
        'role',
        'permission',
        'module',
        'module-group',
        'log-operator',
        'log-viewer',
        'horizon',
        'file-manager',
        'web-config',
        'notification',
        'showcase',
    ];

    /**
     * Slugs that own permissions but have no menu entry to derive them from.
     *
     * @var list<string>
     */
    protected array $extraSlugs = [];

    /**
     * Create the CRUD permissions of every module, then the roles `superadmin`
     * (everything) and `operator` (read-only).
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = collect($this->slugs())
            ->crossJoin(['read', 'create', 'update', 'delete'])
            ->map(fn (array $pair): string => implode('.', $pair))
            ->each(fn (string $name) => Permission::findOrCreate($name));

        /** Model events are off while seeding, so Spatie's cache is not flushed on create. */
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::findOrCreate('superadmin')->syncPermissions($permissions->all());
        Role::findOrCreate('operator')->syncPermissions($permissions->filter(fn (string $name) => str_ends_with($name, '.read'))->all());
    }

    /**
     * Permission slugs derived from the menu entries seeded by ModuleSeeder:
     * `['operator.read']` on the Operators entry yields `operator`, so a module
     * declares its permissions in exactly one place.
     *
     * @return list<string>
     */
    protected function slugs(): array
    {
        $slugs = Module::query()
            ->get(['permission'])
            ->flatMap(fn (Module $module): array => $module->permission?->getArrayCopy() ?? [])
            ->map(fn (string $name): string => Str::beforeLast($name, '.'))
            ->filter()
            ->all();

        return array_values(array_unique([...($slugs ?: $this->fallbackSlugs), ...$this->extraSlugs]));
    }
}
