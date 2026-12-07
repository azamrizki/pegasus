<?php

namespace App\Services;

use App\Actions\Rbac\FindOrCreatePermissions;
use App\Actions\Rbac\GivePermissionsToRole;
use App\Actions\Rbac\ModuleGroupTree;
use App\Actions\Rbac\OperatorDirectPermissionNames;
use App\Actions\Rbac\OperatorHasRole;
use App\Actions\Rbac\OperatorHasTwoFactorRole;
use App\Actions\Rbac\OperatorPermissionNames;
use App\Actions\Rbac\OperatorRoleNames;
use App\Actions\Rbac\PermissionCatalogue;
use App\Actions\Rbac\PermissionsByName;
use App\Actions\Rbac\RolePermissionNames;
use App\Actions\Rbac\RolesWithPermissions;
use App\Actions\Rbac\UpdateModulePermission;
use App\Models\Module;
use App\Models\Operator;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

/**
 * The single authority for "what may this actor hand out?", so the role and
 * operator forms cannot be used to grant more than the actor already holds.
 * Superadmin is unbounded, mirroring the Gate::before bypass.
 *
 * Grant scopes are memoized per actor on the instance; bind the service as
 * `scoped` so the memo lives for one request.
 */
final class RbacService
{
    /** The role that passes every gate and is never assignable by anyone else. */
    public const SUPERADMIN = 'superadmin';

    /** The actions a module's permission namespace is provisioned with. */
    public const MODULE_ACTIONS = ['read', 'create', 'update', 'delete'];

    /**
     * Permission names the actor may grant, keyed by actor id.
     *
     * @var array<int|string, Collection<int, string>>
     */
    private array $grantableMemo = [];

    /**
     * Roles the actor may assign, keyed by actor id.
     *
     * @var array<int|string, EloquentCollection<int, Role>>
     */
    private array $assignableMemo = [];

    public function __construct(
        private readonly PermissionCatalogue $permissionCatalogue,
        private readonly OperatorPermissionNames $operatorPermissionNames,
        private readonly OperatorHasRole $operatorHasRole,
        private readonly OperatorRoleNames $operatorRoleNames,
        private readonly OperatorDirectPermissionNames $operatorDirectPermissionNames,
        private readonly RolePermissionNames $rolePermissionNames,
        private readonly PermissionsByName $permissionsByName,
        private readonly RolesWithPermissions $rolesWithPermissions,
        private readonly FindOrCreatePermissions $findOrCreatePermissions,
        private readonly GivePermissionsToRole $givePermissionsToRole,
        private readonly UpdateModulePermission $updateModulePermission,
        private readonly ModuleGroupTree $moduleGroupTree,
        private readonly OperatorHasTwoFactorRole $operatorHasTwoFactorRole,
        private readonly PermissionRegistrar $permissionRegistrar,
        private readonly ConnectionInterface $connectionInterface,
    ) {}

    /**
     * Whether the actor is a superadmin: the single definition of the bypass condition.
     */
    public function isSuperAdmin(?Operator $actor): bool
    {
        if ($actor === null) {
            return false;
        }

        return $this->operatorHasRole
            ->handle($actor, self::SUPERADMIN);
    }

    /**
     * Every ability the actor holds, as a `name => true` map for the frontend.
     * A superadmin resolves to the whole catalogue because Gate::before grants
     * it everything regardless of what its role is synced with.
     *
     * @return array<string, bool>
     */
    public function abilities(?Operator $actor): array
    {
        return $this->grantablePermissionNames($actor)->mapWithKeys(fn (string $name): array => [$name => true])->all();
    }

    /**
     * Permission names the actor may attach to a role: its own set, or the
     * full catalogue for a superadmin.
     *
     * @return Collection<int, string>
     */
    public function grantablePermissionNames(?Operator $actor): Collection
    {
        if ($actor === null) {
            return new Collection;
        }

        return $this->grantableMemo[$actor->getKey()] ??= $this->resolveGrantablePermissionNames($actor);
    }

    /**
     * Permission rows (id, name) for a picker, restricted to what the actor may grant.
     *
     * @return EloquentCollection<int, Permission>
     */
    public function grantablePermissions(?Operator $actor): EloquentCollection
    {
        if ($this->isSuperAdmin($actor)) {
            return $this->permissionsByName
                ->handle();
        }

        if ($actor === null) {
            return new EloquentCollection;
        }

        $names = array_values($this->grantablePermissionNames($actor)->all());

        return $this->permissionsByName
            ->handle($names);
    }

    /**
     * Roles (id, name) the actor may assign: only those whose permission set
     * is a subset of the actor's own. `superadmin` is never assignable by
     * anyone else.
     *
     * @return EloquentCollection<int, Role>
     */
    public function assignableRoles(?Operator $actor): EloquentCollection
    {
        if ($actor === null) {
            return new EloquentCollection;
        }

        return $this->assignableMemo[$actor->getKey()] ??= $this->resolveAssignableRoles($actor);
    }

    /**
     * Whether the actor may edit a role. A role holding permissions the actor
     * lacks stays read-only: otherwise saving the form would silently strip
     * the permissions the picker never showed.
     */
    public function canManageRole(?Operator $actor, Role $role): bool
    {
        if ($this->isSuperAdmin($actor)) {
            return true;
        }

        if ($actor === null || $role->name === self::SUPERADMIN) {
            return false;
        }

        $required = $this->rolePermissionNames
            ->handle($role);

        return $this->holdsAll($this->grantablePermissionNames($actor), $required);
    }

    /**
     * Whether the actor may edit an operator. An operator holding a role the
     * actor cannot assign, or a direct permission the actor cannot grant, is
     * off-limits: nobody demotes a superadmin from a lesser account, and saving
     * the form cannot strip a grant the picker never showed.
     */
    public function canManageOperator(?Operator $actor, Operator $operator): bool
    {
        if ($this->isSuperAdmin($actor)) {
            return true;
        }

        if ($actor === null) {
            return false;
        }

        $assignable = $this->assignableRoles($actor)->map(fn (Role $role): string => $role->name);

        $roleNames = $this->operatorRoleNames
            ->handle($operator);

        if (! $this->holdsAll($assignable, $roleNames)) {
            return false;
        }

        $directPermissionNames = $this->operatorDirectPermissionNames
            ->handle($operator);

        return $this->holdsAll($this->grantablePermissionNames($actor), $directPermissionNames);
    }

    /**
     * Abort with a 403 when the actor may not edit the role.
     *
     * @throws AuthorizationException
     */
    public function ensureCanManageRole(Operator $actor, Role $role): void
    {
        if (! $this->canManageRole($actor, $role)) {
            throw new AuthorizationException('This role grants permissions you do not hold.');
        }
    }

    /**
     * Abort with a 403 when the actor may not edit the operator.
     *
     * @throws AuthorizationException
     */
    public function ensureCanManageOperator(Operator $actor, Operator $operator): void
    {
        if (! $this->canManageOperator($actor, $operator)) {
            throw new AuthorizationException('This operator outranks you or holds permissions you do not hold.');
        }
    }

    /**
     * Whether any role of the operator demands two-factor authentication.
     */
    public function requiresTwoFactor(Operator $operator): bool
    {
        return $this->operatorHasTwoFactorRole
            ->handle($operator);
    }

    /**
     * Give a freshly created menu entry its own permission namespace:
     * `<alias>.read/create/update/delete`, attached to superadmin, with the
     * menu pointed at `<alias>.read`. Skipped when the form already picked
     * permissions by hand, and for containers or external links that own no
     * route of their own.
     *
     * Names are never renamed afterwards: route middleware spells them out in
     * code (`can:<alias>.read`), so renaming here would leave the route gated
     * by a permission nobody holds.
     *
     * @param  list<string>  $actions
     * @return bool Whether permissions were created.
     */
    public function provisionModulePermissions(Module $module, array $actions = self::MODULE_ACTIONS): bool
    {
        $declared = $module->permission?->getArrayCopy() ?? [];
        $routed = $module->url || $module->route_name;

        if ($declared !== [] || $actions === [] || $module->external || ! $routed) {
            return false;
        }

        $names = array_map(fn (string $action): string => "{$module->alias}.{$action}", $actions);
        $menuPermission = in_array('read', $actions, true) ? "{$module->alias}.read" : $names[0];

        $this->connectionInterface
            ->transaction(function () use ($module, $names, $menuPermission): void {
                $this->findOrCreatePermissions
                    ->handle($names);
                $this->forgetCache();
                $this->givePermissionsToRole
                    ->handle(self::SUPERADMIN, $names);
                $this->updateModulePermission
                    ->handle($module, [$menuPermission]);
            });

        $this->forgetCache();

        return true;
    }

    /**
     * Sidebar-ordered rows for the permission matrix's "by module" view: one
     * row per group, menu, and sub-menu, each carrying the permission prefix
     * its entry declares. A container (or a menu that needs no permission)
     * carries `null` and renders as a header owning the rows below it.
     *
     * @return list<array{label: string, slug: string|null, depth: int}>
     */
    public function menuRows(): array
    {
        $rows = [];
        $groups = $this->moduleGroupTree
            ->handle();

        foreach ($groups as $group) {
            $rows[] = ['label' => $group->label, 'slug' => null, 'depth' => 0];

            foreach ($group->modules as $module) {
                $rows[] = ['label' => $module->label, 'slug' => $this->permissionSlug($module), 'depth' => 1];

                foreach ($module->children as $child) {
                    $rows[] = ['label' => $child->label, 'slug' => $this->permissionSlug($child), 'depth' => 2];
                }
            }
        }

        return $rows;
    }

    /**
     * The permission namespace a menu entry owns, read from the first name in
     * its `permission` array (`log-viewer.read` -> `log-viewer`).
     */
    public function permissionSlug(Module $module): ?string
    {
        $first = ($module->permission?->getArrayCopy() ?? [])[0] ?? null;

        return $first ? Str::beforeLast($first, '.') : null;
    }

    /**
     * Flush Spatie's permission cache (it keeps the catalogue for 24h) and the
     * grant scopes memoized on this instance.
     */
    public function forgetCache(): void
    {
        $this->permissionRegistrar
            ->forgetCachedPermissions();
        $this->grantableMemo = [];
        $this->assignableMemo = [];
    }

    /**
     * Uncached body of {@see self::grantablePermissionNames()}.
     *
     * @return Collection<int, string>
     */
    private function resolveGrantablePermissionNames(Operator $actor): Collection
    {
        if ($this->isSuperAdmin($actor)) {
            $names = $this->permissionCatalogue
                ->handle();

            return new Collection($names);
        }

        $names = $this->operatorPermissionNames
            ->handle($actor);

        return new Collection($names);
    }

    /**
     * Uncached body of {@see self::assignableRoles()}.
     *
     * @return EloquentCollection<int, Role>
     */
    private function resolveAssignableRoles(Operator $actor): EloquentCollection
    {
        $roles = $this->rolesWithPermissions
            ->handle();

        if (! $this->isSuperAdmin($actor)) {
            $held = $this->grantablePermissionNames($actor);

            $roles = $roles
                ->filter(fn (Role $role): bool => $role->name !== self::SUPERADMIN)
                ->filter(fn (Role $role): bool => $this->holdsAll($held, $this->rolePermissionNames
                    ->handle($role)));
        }

        return $roles->each(fn (Role $role): Role => $role->unsetRelation('permissions'))->values();
    }

    /**
     * Whether every required name is among the held ones.
     *
     * @param  Collection<int, string>  $held
     * @param  list<string>  $required
     */
    private function holdsAll(Collection $held, array $required): bool
    {
        $lookup = $held->flip();

        foreach ($required as $name) {
            if (! $lookup->has($name)) {
                return false;
            }
        }

        return true;
    }
}
