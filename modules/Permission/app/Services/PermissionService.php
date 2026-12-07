<?php

namespace Modules\Permission\Services;

use App\Models\Permission;
use App\Services\ActivityLogService;
use App\Services\RbacService;
use App\Services\TableExportService;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Permission\Actions\CreatePermission;
use Modules\Permission\Actions\DeletePermission;
use Modules\Permission\Actions\PaginatePermissions;
use Modules\Permission\Actions\PermissionTableQuery;
use Modules\Permission\Actions\UpdatePermission;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The permission catalogue: list, export, create, rename and delete. Every change flushes the RBAC caches,
 * so gates and grant scopes see it on the next check, and is written to the audit trail.
 *
 * @phpstan-type TableFilters array{search: string|null, action: string|null, sortColumn: string|null, sortDir: string|null}
 */
final readonly class PermissionService
{
    /** Module slug: export file name and audit context. */
    public const SLUG = 'permission';

    public function __construct(
        private RbacService $rbac,
        private TableExportService $tableExport,
        private ActivityLogService $activityLog,
        private ConnectionInterface $db,
        private PermissionTableQuery $permissionTableQuery,
        private PaginatePermissions $paginatePermissions,
        private CreatePermission $createPermission,
        private UpdatePermission $updatePermission,
        private DeletePermission $deletePermission,
    ) {}

    /**
     * One page of the permission table.
     *
     * @param  TableFilters  $filters
     * @return LengthAwarePaginator<int, Permission>
     */
    public function table(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->paginatePermissions->handle($this->permissionTableQuery->handle($filters), $perPage);
    }

    /**
     * Every permission the table currently matches (same search, action filter and sort, no paging) as
     * CSV or XLSX.
     *
     * @param  TableFilters  $filters
     */
    public function export(array $filters, string $format): StreamedResponse
    {
        return $this->tableExport->download(self::SLUG, $this->permissionTableQuery->handle($filters), [
            'messages.common.name' => fn (Permission $permission): string => $permission->name,
            'messages.permission.columns.guard' => fn (Permission $permission): string => $permission->guard_name,
        ], $format);
    }

    /**
     * The edit form's data.
     *
     * @return array{permission: array{id: int, name: string}}
     */
    public function editForm(Permission $permission): array
    {
        return ['permission' => ['id' => $permission->id, 'name' => $permission->name]];
    }

    /**
     * Create a permission and audit it.
     */
    public function create(string $name): Permission
    {
        $permission = $this->db->transaction(fn (): Permission => $this->createPermission->handle($name));

        $this->rbac->forgetCache();
        $this->activityLog->log('created', $permission, null, $this->snapshot($permission));

        return $permission;
    }

    /**
     * Rename a permission and audit it. Route middleware spells permission names out in code, so a renamed
     * permission no longer opens the routes the old name gated.
     */
    public function update(Permission $permission, string $name): void
    {
        $before = $this->snapshot($permission);

        $this->db->transaction(fn () => $this->updatePermission->handle($permission, $name));

        $this->rbac->forgetCache();
        $this->activityLog->log('updated', $permission, $before, $this->snapshot($permission));
    }

    /**
     * Delete a permission and audit it.
     */
    public function delete(Permission $permission): void
    {
        $before = $this->snapshot($permission);

        $this->db->transaction(fn () => $this->deletePermission->handle($permission));

        $this->rbac->forgetCache();
        $this->activityLog->log('deleted', $permission, $before);
    }

    /**
     * The audited state of a permission.
     *
     * @return array{name: string, guard_name: string}
     */
    private function snapshot(Permission $permission): array
    {
        return ['name' => $permission->name, 'guard_name' => $permission->guard_name];
    }
}
