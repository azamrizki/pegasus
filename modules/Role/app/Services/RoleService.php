<?php

namespace Modules\Role\Services;

use App\Actions\Rbac\RolePermissionNames;
use App\Models\Operator;
use App\Models\Permission;
use App\Models\Role;
use App\Services\ActivityLogService;
use App\Services\RbacService;
use App\Services\TableExportService;
use App\Services\TableSummaryService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Modules\Role\Actions\CreateRole;
use Modules\Role\Actions\DeleteRole;
use Modules\Role\Actions\FindRole;
use Modules\Role\Actions\PaginateRoles;
use Modules\Role\Actions\PermissionActionTotals;
use Modules\Role\Actions\RoleTableQuery;
use Modules\Role\Actions\UpdateRole;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Role management under the RBAC containment rules: an operator only grants permissions he holds, never edits
 * or deletes a role granting more than he holds, and nobody edits or deletes the superadmin role, which always
 * holds everything.
 *
 * @phpstan-type TableFilters array{search: string|null, requires_2fa: bool|null, sortColumn: string|null, sortDir: string|null}
 *
 * @phpstan-import-type Summary from TableSummaryService
 *
 * @phpstan-type RoleData array{name: string, requires_2fa: bool, permissions: list<string>}
 * @phpstan-type PermissionSummary array<string, string>
 * @phpstan-type TableRow array{id: int, name: string, guard_name: string, requires_2fa: bool, operators_count: int, permissions_summary: PermissionSummary, active: bool, manageable: bool, created_at: string|null, updated_at: string|null}
 * @phpstan-type FormOptions array{permissions: list<array{value: string, label: string}>, modules: list<array{label: string, slug: string|null, depth: int}>}
 * @phpstan-type EditForm array{role: array{id: int, name: string, requires_2fa: bool, permissions: list<string>}, permissions: list<array{value: string, label: string}>, modules: list<array{label: string, slug: string|null, depth: int}>}
 */
final readonly class RoleService
{
    /** Module slug: export file name and audit context. */
    public const SLUG = 'role';

    public function __construct(
        private RbacService $rbacService,
        private TableExportService $tableExportService,
        private TableSummaryService $tableSummaryService,
        private ActivityLogService $activityLogService,
        private ConnectionInterface $connectionInterface,
        private Translator $translator,
        private RoleTableQuery $roleTableQuery,
        private PaginateRoles $paginateRoles,
        private PermissionActionTotals $permissionActionTotals,
        private RolePermissionNames $rolePermissionNames,
        private CreateRole $createRole,
        private UpdateRole $updateRole,
        private DeleteRole $deleteRole,
        private FindRole $findRole,
    ) {}

    /**
     * One page of the role table. Each row carries its operator count, a per-action permission summary
     * ("all" or how many it holds) and whether the actor may edit or delete it.
     *
     * @param  TableFilters  $filters
     * @return LengthAwarePaginator<int, TableRow>
     */
    public function table(Operator $actor, array $filters, int $perPage): LengthAwarePaginator
    {
        $query = $this->roleTableQuery
            ->handle($filters);
        $page = $this->paginateRoles
            ->handle($query, $perPage);
        $totals = $this->permissionActionTotals
            ->handle(RbacService::MODULE_ACTIONS);

        return $page->through(fn (Role $role): array => $this->tableRow($actor, $role, $totals));
    }

    /**
     * The summary of the same table view: the row count without search and filters (null when none
     * is active) and no column totals.
     *
     * @param  TableFilters  $filters
     * @return Summary
     */
    public function tableSummary(array $filters): array
    {
        return $this->tableSummaryService
            ->summary(fn (array $queryFilters): Builder => $this->roleTableQuery
                ->handle($queryFilters), $filters);
    }

    /**
     * Every role the table currently matches (same search, filter and sort, no paging) as CSV or XLSX,
     * with the same per-action permission summary.
     *
     * @param  TableFilters  $filters
     */
    public function export(array $filters, string $format): StreamedResponse
    {
        $totals = $this->permissionActionTotals
            ->handle(RbacService::MODULE_ACTIONS);
        $summary = fn (Role $role, string $action): string => $this->permissionSummary($role, $totals)[$action] ?? '0';
        $query = $this->roleTableQuery
            ->handle($filters);

        return $this->tableExportService
            ->download(self::SLUG, $query, [
                'messages.common.name' => fn (Role $role): string => $role->name,
                'messages.role.columns.operators' => fn (Role $role): int => $this->operatorsCount($role),
                'messages.role.columns.read' => fn (Role $role): string => $summary($role, 'read'),
                'messages.role.columns.create' => fn (Role $role): string => $summary($role, 'create'),
                'messages.role.columns.update' => fn (Role $role): string => $summary($role, 'update'),
                'messages.role.columns.delete' => fn (Role $role): string => $summary($role, 'delete'),
                'messages.role.columns.twofa' => fn (Role $role): string => $role->requires_2fa ? $this->translate('messages.common.required') : '',
                'messages.common.status' => fn (Role $role): string => $this->tableExportService
                    ->activeText(true),
                'messages.common.created' => fn (Role $role): mixed => $role->created_at,
            ], $format);
    }

    /**
     * The choices of the role form: the permissions the actor may grant and the sidebar rows of the
     * matrix's "by module" view. Offering more would make creating a role a one-step path to granting
     * oneself everything.
     *
     * @return FormOptions
     */
    public function formOptions(Operator $actor): array
    {
        $grantablePermissions = $this->rbacService
            ->grantablePermissions($actor);
        $permissions = array_values($grantablePermissions
            ->map(fn (Permission $permission): array => ['value' => $permission->name, 'label' => $permission->name])
            ->all());
        $menuRows = $this->rbacService
            ->menuRows();

        return ['permissions' => $permissions, 'modules' => $menuRows];
    }

    /**
     * The edit form: the role with its permission names, plus the form choices.
     *
     * @return EditForm
     *
     * @throws AuthorizationException When the role is superadmin or grants permissions the actor lacks.
     */
    public function editForm(Operator $actor, Role $role): array
    {
        $this->ensureEditable($actor, $role);

        return [
            'role' => [
                'id' => $role->id,
                'name' => $role->name,
                'requires_2fa' => $role->requires_2fa,
                'permissions' => $this->permissionNames($role),
            ],
            ...$this->formOptions($actor),
        ];
    }

    /**
     * Create a role and audit it.
     *
     * @param  RoleData  $data
     *
     * @throws AuthorizationException When a permission is outside what the actor may grant.
     */
    public function create(Operator $actor, array $data): Role
    {
        $this->ensureGrantable($actor, $data['permissions']);

        $role = $this->connectionInterface
            ->transaction(fn (): Role => $this->createRole
                ->handle($data['name'], $data['requires_2fa'], $data['permissions']));

        $this->rbacService
            ->forgetCache();
        $this->activityLogService
            ->log('created', $role, null, $this->snapshot($role));

        return $role;
    }

    /**
     * Update a role and audit the change.
     *
     * @param  RoleData  $data
     *
     * @throws AuthorizationException When the role is superadmin, grants permissions the actor lacks, or the
     *                                form asks for a permission outside what the actor may grant.
     */
    public function update(Operator $actor, Role $role, array $data): void
    {
        $this->ensureEditable($actor, $role);
        $this->ensureGrantable($actor, $data['permissions']);

        $before = $this->snapshot($role);

        $this->connectionInterface
            ->transaction(fn () => $this->updateRole
                ->handle($role, $data['name'], $data['requires_2fa'], $data['permissions']));

        $this->rbacService
            ->forgetCache();
        $role->unsetRelation('permissions');
        $this->activityLogService
            ->log('updated', $role, $before, $this->snapshot($role));
    }

    /**
     * The present values of the given attributes of a role the actor may edit, for a restore from its history;
     * null when it is missing, the superadmin role or grants more than the actor holds.
     *
     * @param  list<string>  $fields
     * @return array<string, mixed>|null
     */
    public function historyValues(Operator $actor, int $id, array $fields): ?array
    {
        try {
            $role = $this->findRole
                ->handle($id);
        } catch (ModelNotFoundException) {
            return null;
        }

        if (! $this->canEdit($actor, $role)) {
            return null;
        }

        return Arr::only(['name' => $role->name, 'requires_2fa' => $role->requires_2fa], $fields);
    }

    /**
     * Put the name and the 2FA requirement back from the role's history: the given values over the present
     * ones, saved through {@see self::update()} with the role's present permissions, so the same protections
     * and the same audit row apply.
     *
     * @param  array{name?: string, requires_2fa?: bool}  $values  Already validated with the role form's rules.
     *
     * @throws AuthorizationException When the role is superadmin or grants permissions the actor lacks.
     * @throws ModelNotFoundException<Role>
     */
    public function restoreAttributes(Operator $actor, int $id, array $values): void
    {
        $role = $this->findRole
            ->handle($id);

        $this->update($actor, $role, [
            'name' => trim($values['name'] ?? $role->name),
            'requires_2fa' => $values['requires_2fa'] ?? $role->requires_2fa,
            'permissions' => $this->permissionNames($role),
        ]);
    }

    /**
     * Delete a role and audit it. Operators holding it lose its permissions.
     *
     * @throws AuthorizationException When the role is superadmin or grants permissions the actor lacks.
     */
    public function delete(Operator $actor, Role $role): void
    {
        $this->ensureEditable($actor, $role);

        $before = $this->snapshot($role);

        $this->connectionInterface
            ->transaction(fn () => $this->deleteRole
                ->handle($role));

        $this->rbacService
            ->forgetCache();
        $this->activityLogService
            ->log('deleted', $role, $before);
    }

    /**
     * Whether the actor may edit or delete the role: never the superadmin role, otherwise RBAC containment.
     */
    public function canEdit(Operator $actor, Role $role): bool
    {
        if ($role->name === RbacService::SUPERADMIN) {
            return false;
        }

        return $this->rbacService
            ->canManageRole($actor, $role);
    }

    /**
     * Refuse to touch the superadmin role or a role granting more than the actor holds.
     *
     * @throws AuthorizationException
     */
    private function ensureEditable(Operator $actor, Role $role): void
    {
        if ($role->name === RbacService::SUPERADMIN) {
            throw new AuthorizationException($this->translate('messages.role.errors.superadmin'));
        }

        $this->rbacService
            ->ensureCanManageRole($actor, $role);
    }

    /**
     * Refuse permissions the actor may not grant. The form request already rejects them; this keeps the rule
     * true for every caller of the service.
     *
     * @param  list<string>  $permissions
     *
     * @throws AuthorizationException
     */
    private function ensureGrantable(Operator $actor, array $permissions): void
    {
        $grantable = $this->rbacService
            ->grantablePermissionNames($actor)
            ->all();
        $outside = array_diff($permissions, $grantable);

        if ($outside !== []) {
            throw new AuthorizationException($this->translate('messages.role.errors.notGrantable'));
        }
    }

    /**
     * One row of the role table JSON.
     *
     * @param  array<string, int>  $totals
     * @return TableRow
     */
    private function tableRow(Operator $actor, Role $role, array $totals): array
    {
        $dates = Arr::only($role->attributesToArray(), ['created_at', 'updated_at']);

        return [
            'id' => $role->id,
            'name' => $role->name,
            'guard_name' => $role->guard_name,
            'requires_2fa' => $role->requires_2fa,
            'operators_count' => $this->operatorsCount($role),
            'permissions_summary' => $this->permissionSummary($role, $totals),
            'active' => true,
            'manageable' => $this->canEdit($actor, $role),
            'created_at' => is_string($dates['created_at'] ?? null) ? $dates['created_at'] : null,
            'updated_at' => is_string($dates['updated_at'] ?? null) ? $dates['updated_at'] : null,
        ];
    }

    /**
     * Per-action summary of one role: "all" when it holds every permission of that action in the catalogue,
     * otherwise how many it holds.
     *
     * @param  array<string, int>  $totals
     * @return PermissionSummary
     */
    private function permissionSummary(Role $role, array $totals): array
    {
        $names = $this->permissionNames($role);
        $summary = [];

        foreach (RbacService::MODULE_ACTIONS as $action) {
            $held = count(array_filter($names, fn (string $name): bool => str_ends_with($name, ".{$action}")));
            $total = $totals[$action] ?? 0;
            $summary[$action] = $total > 0 && $held === $total ? 'all' : (string) $held;
        }

        return $summary;
    }

    /**
     * The `operators_count` the table query selected.
     */
    private function operatorsCount(Role $role): int
    {
        $count = $role->getAttribute('operators_count');

        return is_numeric($count) ? (int) $count : 0;
    }

    /**
     * The audited state of a role.
     *
     * @return array{name: string, requires_2fa: bool, permissions: list<string>}
     */
    private function snapshot(Role $role): array
    {
        return [
            'name' => $role->name,
            'requires_2fa' => $role->requires_2fa,
            'permissions' => $this->permissionNames($role),
        ];
    }

    /**
     * The role's permission names, sorted, for the edit form, the table summary and the audit snapshots.
     *
     * @return list<string>
     */
    private function permissionNames(Role $role): array
    {
        $names = $this->rolePermissionNames
            ->handle($role);
        sort($names);

        return $names;
    }

    /**
     * Translate a line for the active locale, falling back to the key.
     */
    private function translate(string $key): string
    {
        $line = $this->translator
            ->get($key);

        return is_string($line) ? $line : $key;
    }
}
