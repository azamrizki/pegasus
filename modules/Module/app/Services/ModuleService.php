<?php

namespace Modules\Module\Services;

use App\Actions\Rbac\ModuleGroupTree;
use App\Actions\Rbac\PermissionsByName;
use App\Models\Module;
use App\Models\ModuleGroup;
use App\Models\Permission;
use App\Services\ActivityLogService;
use App\Services\MenuService;
use App\Services\RbacService;
use App\Services\TableExportService;
use App\Services\TableSummaryService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Module\Actions\ConvertModuleToParent;
use Modules\Module\Actions\CountReorderableEntries;
use Modules\Module\Actions\CreateModule;
use Modules\Module\Actions\DeleteMenuEntry;
use Modules\Module\Actions\FindModule;
use Modules\Module\Actions\ModuleAliasTaken;
use Modules\Module\Actions\ModuleGroupOptions;
use Modules\Module\Actions\ModuleHasChildren;
use Modules\Module\Actions\ModuleTableQuery;
use Modules\Module\Actions\NextModuleOrder;
use Modules\Module\Actions\PaginateTable;
use Modules\Module\Actions\ParentModuleOptions;
use Modules\Module\Actions\RestoreMenuEntry;
use Modules\Module\Actions\SaveMenuOrder;
use Modules\Module\Actions\UpdateModule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menu entries: the DataTable and its export, the create and edit forms (with the permission
 * namespace a new routed entry is given), archiving, and the sidebar order of groups, entries
 * and sub-menus. The model events write the audit rows and drop the menu cache; plain bulk
 * updates (the order) do both here.
 *
 * @phpstan-type TableFilters array{search: string|null, active: bool|null, archive: bool, sortColumn: string|null, sortDir: string|null}
 *
 * @phpstan-import-type Summary from TableSummaryService
 *
 * @phpstan-type ModuleData array{parent_id: int|null, module_groups_id: int|null, name: string, label: string, icon: string|null, url: string|null, route_name: string|null, permission: list<string>, external: bool, active: bool}
 * @phpstan-type Option array{id: int, label: string}
 * @phpstan-type SortItem array{id: int, label: string, icon: string|null}
 */
final readonly class ModuleService
{
    public function __construct(
        private ModuleTableQuery $moduleTableQuery,
        private PaginateTable $paginateTable,
        private FindModule $findModule,
        private ModuleGroupOptions $moduleGroupOptions,
        private ParentModuleOptions $parentModuleOptions,
        private PermissionsByName $permissionsByName,
        private NextModuleOrder $nextModuleOrder,
        private ModuleAliasTaken $moduleAliasTaken,
        private ModuleHasChildren $moduleHasChildren,
        private CreateModule $createModule,
        private UpdateModule $updateModule,
        private ConvertModuleToParent $convertModuleToParent,
        private DeleteMenuEntry $deleteMenuEntry,
        private RestoreMenuEntry $restoreMenuEntry,
        private ModuleGroupTree $moduleGroupTree,
        private CountReorderableEntries $countReorderableEntries,
        private SaveMenuOrder $saveMenuOrder,
        private RbacService $rbacService,
        private TableExportService $tableExportService,
        private TableSummaryService $tableSummaryService,
        private ActivityLogService $activityLogService,
        private MenuService $menuService,
        private ConnectionInterface $connectionInterface,
    ) {}

    /**
     * One page of the DataTable.
     *
     * @param  TableFilters  $filters
     * @return LengthAwarePaginator<int, Module>
     */
    public function table(array $filters, int $perPage): LengthAwarePaginator
    {
        $query = $this->moduleTableQuery
            ->handle($filters);

        return $this->paginateTable
            ->handle($query, $perPage);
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
            ->summary(fn (array $queryFilters): Builder => $this->moduleTableQuery
                ->handle($queryFilters), $filters);
    }

    /**
     * Every row the DataTable matches (same search, filter, archive and sort, no paging) as a
     * CSV or XLSX download with the table's columns.
     *
     * @param  TableFilters  $filters
     */
    public function export(array $filters, string $format): StreamedResponse
    {
        $query = $this->moduleTableQuery
            ->handle($filters);

        return $this->tableExportService
            ->download('module', $query, [
                'messages.module.columns.label' => fn (Module $module): string => $module->label,
                'messages.module.columns.name' => fn (Module $module): string => $module->name,
                'messages.module.columns.icon' => fn (Module $module): ?string => $module->icon,
                'messages.module.columns.group' => fn (Module $module): ?string => $this->placementLabel($module),
                'messages.module.columns.url' => fn (Module $module): ?string => $module->url,
                'messages.module.columns.order' => fn (Module $module): int => $module->order,
                'messages.module.columns.active' => fn (Module $module): string => $this->tableExportService
                    ->activeText($module->active),
            ], $format);
    }

    /**
     * The choices of the create and edit forms. The edited entry is left out of the parents.
     *
     * @return array{groupOptions: list<Option>, parentOptions: list<Option>, permissionOptions: list<string>}
     */
    public function formOptions(?int $exceptId = null): array
    {
        $groups = $this->moduleGroupOptions
            ->handle();
        $parents = $this->parentModuleOptions
            ->handle($exceptId);
        $permissions = $this->permissionsByName
            ->handle();

        return [
            'groupOptions' => array_values($groups->map(fn (ModuleGroup $group): array => ['id' => $group->id, 'label' => $group->label])->all()),
            'parentOptions' => array_values($parents->map(fn (Module $module): array => ['id' => $module->id, 'label' => $module->label])->all()),
            'permissionOptions' => array_values($permissions->map(fn (Permission $permission): string => $permission->name)->all()),
        ];
    }

    /**
     * The values of the edit form of a live entry.
     *
     * @return array{id: int, parent_id: int|null, module_groups_id: int|null, name: string, alias: string|null, label: string, icon: string|null, url: string|null, route_name: string|null, permission: list<string>, external: bool, active: bool}
     */
    public function editable(int $id): array
    {
        $module = $this->findModule
            ->handle($id);

        return [
            'id' => $module->id,
            'parent_id' => $module->parent_id,
            'module_groups_id' => $module->module_groups_id,
            'name' => $module->name,
            'alias' => $module->alias,
            'label' => $module->label,
            'icon' => $module->icon,
            'url' => $module->url,
            'route_name' => $module->route_name,
            'permission' => array_values($module->permission?->getArrayCopy() ?? []),
            'external' => $module->external,
            'active' => $module->active,
        ];
    }

    /**
     * Create an entry at the end of its branch. A sub-menu turns its parent into a plain
     * container; a routed entry with no permission picked gets its own `<alias>.*` namespace,
     * handed to superadmin.
     *
     * @param  ModuleData  $data
     * @return array{module: Module, provisioned: bool}
     *
     * @throws ValidationException
     */
    public function create(array $data): array
    {
        $alias = $this->availableAlias($data['name']);
        [$parentId, $groupId] = $this->placement($data);

        $module = $this->connectionInterface
            ->transaction(function () use ($data, $alias, $parentId, $groupId): Module {
                $order = $this->nextModuleOrder
                    ->handle($parentId, $groupId);
                $module = $this->createModule
                    ->handle([
                        ...$data,
                        'parent_id' => $parentId,
                        'module_groups_id' => $groupId,
                        'alias' => $alias,
                        'label' => Str::title($data['label']),
                        'order' => $order,
                    ]);

                if ($parentId !== null) {
                    $this->convertModuleToParent
                        ->handle($parentId);
                }

                return $module;
            });

        $provisioned = $this->rbacService
            ->provisionModulePermissions($module);

        return ['module' => $module, 'provisioned' => $provisioned];
    }

    /**
     * Save the edit form. An entry that moves to another branch goes to its end; one that stays
     * keeps its place. A parent cannot become a sub-menu, so the menu stays two levels deep.
     *
     * @param  ModuleData  $data
     *
     * @throws ValidationException
     */
    public function update(int $id, array $data): void
    {
        $module = $this->findModule
            ->handle($id);
        $alias = $this->availableAlias($data['name'], $module->id);
        [$parentId, $groupId] = $this->placement($data);

        if ($parentId !== null) {
            $hasChildren = $this->moduleHasChildren
                ->handle($module);

            if ($hasChildren) {
                throw ValidationException::withMessages(['parent_id' => __('messages.module.validation.parentHasChildren')]);
            }
        }

        $moved = $parentId !== $module->parent_id || $groupId !== $module->module_groups_id;

        $this->connectionInterface
            ->transaction(function () use ($module, $data, $alias, $parentId, $groupId, $moved): void {
                $order = $module->order;

                if ($moved) {
                    $order = $this->nextModuleOrder
                        ->handle($parentId, $groupId);
                }

                $this->updateModule
                    ->handle($module, [
                        ...$data,
                        'parent_id' => $parentId,
                        'module_groups_id' => $groupId,
                        'alias' => $alias,
                        'label' => Str::title($data['label']),
                        'order' => $order,
                    ]);

                if ($parentId !== null) {
                    $this->convertModuleToParent
                        ->handle($parentId);
                }
            });
    }

    /**
     * The present values of the given attributes of a live entry, for a restore from its history; null when it
     * is missing or archived.
     *
     * @param  list<string>  $fields
     * @return array<string, mixed>|null
     */
    public function historyValues(int $id, array $fields): ?array
    {
        try {
            $module = $this->findModule
                ->handle($id);
        } catch (ModelNotFoundException) {
            return null;
        }

        return Arr::only($module->attributesToArray(), $fields);
    }

    /**
     * Put attributes back from the entry's history: the given values over the present form values, saved
     * through {@see self::update()} (alias from the name, unique alias, same place in the menu).
     *
     * @param  array<string, mixed>  $values  Already validated with the edit form's rules.
     *
     * @throws ValidationException
     * @throws ModelNotFoundException<Module>
     */
    public function restoreAttributes(int $id, array $values): void
    {
        $form = $this->editable($id);
        $text = fn (string $field, ?string $present): ?string => array_key_exists($field, $values)
            ? (is_scalar($values[$field]) && trim((string) $values[$field]) !== '' ? trim((string) $values[$field]) : null)
            : $present;
        $flag = fn (string $field, bool $present): bool => array_key_exists($field, $values) ? (bool) $values[$field] : $present;

        $this->update($id, [
            'parent_id' => $form['parent_id'],
            'module_groups_id' => $form['module_groups_id'],
            'name' => $text('name', $form['name']) ?? $form['name'],
            'label' => $text('label', $form['label']) ?? $form['label'],
            'icon' => $text('icon', $form['icon']),
            'url' => $text('url', $form['url']),
            'route_name' => $text('route_name', $form['route_name']),
            'permission' => $form['permission'],
            'external' => $flag('external', $form['external']),
            'active' => $flag('active', $form['active']),
        ]);
    }

    /**
     * Archive a live entry, or permanently delete an archived one. A parent that still has
     * sub-menus (archived ones included) is never permanently deleted.
     *
     * @return 'archived'|'deleted'|'has_children'
     */
    public function destroy(int $id): string
    {
        $module = $this->findModule
            ->handle($id, null);

        if (! $module->trashed()) {
            $this->deleteMenuEntry
                ->handle($module, false);

            return 'archived';
        }

        $hasChildren = $this->moduleHasChildren
            ->handle($module);

        if ($hasChildren) {
            return 'has_children';
        }

        $this->deleteMenuEntry
            ->handle($module, true);

        return 'deleted';
    }

    /**
     * Bring an archived entry back.
     */
    public function restore(int $id): void
    {
        $module = $this->findModule
            ->handle($id, true);

        $this->restoreMenuEntry
            ->handle($module);
    }

    /**
     * The menu as the sort page draws it: groups, their top-level entries and each entry's
     * sub-menus, all in their current order.
     *
     * @return list<array{id: int, label: string, modules: list<array{id: int, label: string, icon: string|null, children: list<SortItem>}>}>
     */
    public function sortTree(): array
    {
        $groups = $this->moduleGroupTree
            ->handle();

        return array_values($groups->map(fn (ModuleGroup $group): array => [
            'id' => $group->id,
            'label' => $group->label,
            'modules' => array_values($group->modules->map(fn (Module $module): array => [
                ...$this->sortItem($module),
                'children' => array_values($module->children->map($this->sortItem(...))->all()),
            ])->all()),
        ])->all());
    }

    /**
     * Save a new sibling order for one level. Every id must belong to the named container, so
     * a crafted request can neither reorder across levels nor re-parent an entry.
     *
     * @param  'group'|'module'|'child'  $scope
     * @param  list<int>  $ids
     *
     * @throws ValidationException
     */
    public function reorder(string $scope, ?int $containerId, array $ids): void
    {
        $reorderableCount = $this->countReorderableEntries
            ->handle($scope, $containerId, $ids);

        if ($reorderableCount !== count($ids)) {
            throw ValidationException::withMessages(['ordered_ids' => __('messages.module.validation.reorderScope')]);
        }

        $this->saveMenuOrder
            ->handle($scope, $ids);
        $this->menuService
            ->forget();

        $this->activityLogService
            ->log('reordered', context: ['scope' => $scope, 'container_id' => $containerId, 'ordered_ids' => $ids]);
    }

    /**
     * Where the form puts the entry: under its parent (no group of its own), or at the top of a group.
     *
     * @param  ModuleData  $data
     * @return array{0: int|null, 1: int|null}
     */
    private function placement(array $data): array
    {
        return $data['parent_id'] !== null ? [$data['parent_id'], null] : [null, $data['module_groups_id']];
    }

    /**
     * The alias derived from the name (`Log Viewer` -> `log-viewer`), refused when empty or used
     * by another entry: it names the entry's permissions and its page header.
     *
     * @throws ValidationException
     */
    private function availableAlias(string $name, ?int $exceptId = null): string
    {
        $alias = Str::slug(Str::lower($name));

        if ($alias === '') {
            throw ValidationException::withMessages(['name' => __('messages.module.validation.nameInvalid')]);
        }

        $aliasTaken = $this->moduleAliasTaken
            ->handle($alias, $exceptId);

        if ($aliasTaken) {
            throw ValidationException::withMessages(['name' => __('messages.module.validation.aliasTaken', ['alias' => $alias])]);
        }

        return $alias;
    }

    /**
     * The group label of a top-level entry, or `under <parent>` for a sub-menu, as the table shows it.
     */
    private function placementLabel(Module $module): ?string
    {
        if ($module->group !== null) {
            return $module->group->label;
        }

        if ($module->parent === null) {
            return null;
        }

        $under = __('messages.module.columns.under');

        return str_replace('{label}', $module->parent->label, is_string($under) ? $under : '{label}');
    }

    /**
     * One row of the sort page.
     *
     * @return SortItem
     */
    private function sortItem(Module $module): array
    {
        return ['id' => $module->id, 'label' => $module->label, 'icon' => $module->icon];
    }
}
