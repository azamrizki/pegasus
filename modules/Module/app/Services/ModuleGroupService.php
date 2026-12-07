<?php

namespace Modules\Module\Services;

use App\Models\ModuleGroup;
use App\Services\TableExportService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Module\Actions\CreateModuleGroup;
use Modules\Module\Actions\DeleteMenuEntry;
use Modules\Module\Actions\FindModuleGroup;
use Modules\Module\Actions\ModuleGroupAliasTaken;
use Modules\Module\Actions\ModuleGroupHasModules;
use Modules\Module\Actions\ModuleGroupTableQuery;
use Modules\Module\Actions\NextModuleGroupOrder;
use Modules\Module\Actions\PaginateTable;
use Modules\Module\Actions\RestoreMenuEntry;
use Modules\Module\Actions\UpdateModuleGroup;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menu groups (the sidebar headings): the DataTable and its export, the create and edit forms
 * and archiving. The model events write the audit rows and drop the menu cache.
 *
 * @phpstan-type TableFilters array{search: string|null, active: bool|null, archive: bool, sortColumn: string|null, sortDir: string|null}
 * @phpstan-type GroupData array{label: string, active: bool}
 */
final readonly class ModuleGroupService
{
    public function __construct(
        private ModuleGroupTableQuery $tableQuery,
        private PaginateTable $paginateTable,
        private FindModuleGroup $findGroup,
        private ModuleGroupAliasTaken $aliasTaken,
        private ModuleGroupHasModules $hasModules,
        private NextModuleGroupOrder $nextOrder,
        private CreateModuleGroup $createGroup,
        private UpdateModuleGroup $updateGroup,
        private DeleteMenuEntry $deleteEntry,
        private RestoreMenuEntry $restoreEntry,
        private TableExportService $export,
    ) {}

    /**
     * One page of the DataTable.
     *
     * @param  TableFilters  $filters
     * @return LengthAwarePaginator<int, ModuleGroup>
     */
    public function table(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->paginateTable->handle($this->tableQuery->handle($filters), $perPage);
    }

    /**
     * Every row the DataTable matches (same search, filter, archive and sort, no paging) as a
     * CSV or XLSX download with the table's columns.
     *
     * @param  TableFilters  $filters
     */
    public function export(array $filters, string $format): StreamedResponse
    {
        return $this->export->download('module-group', $this->tableQuery->handle($filters), [
            'messages.moduleGroup.columns.label' => fn (ModuleGroup $group): string => $group->label,
            'messages.moduleGroup.columns.alias' => fn (ModuleGroup $group): string => $group->alias,
            'messages.moduleGroup.columns.modules' => fn (ModuleGroup $group): int => (int) $group->getAttribute('modules_count'),
            'messages.moduleGroup.columns.order' => fn (ModuleGroup $group): int => $group->order,
            'messages.moduleGroup.columns.active' => fn (ModuleGroup $group): string => $this->export->activeText($group->active),
        ], $format);
    }

    /**
     * The values of the edit form of a live group.
     *
     * @return array{id: int, alias: string, label: string, active: bool}
     */
    public function editable(int $id): array
    {
        $group = $this->findGroup->handle($id);

        return ['id' => $group->id, 'alias' => $group->alias, 'label' => $group->label, 'active' => $group->active];
    }

    /**
     * Create a group at the end of the menu. Its alias is the slug of the label.
     *
     * @param  GroupData  $data
     *
     * @throws ValidationException
     */
    public function create(array $data): ModuleGroup
    {
        return $this->createGroup->handle([
            'alias' => $this->availableAlias($data['label']),
            'label' => Str::title($data['label']),
            'active' => $data['active'],
            'order' => $this->nextOrder->handle(),
        ]);
    }

    /**
     * Save the edit form; the group keeps its place in the menu.
     *
     * @param  GroupData  $data
     *
     * @throws ValidationException
     */
    public function update(int $id, array $data): void
    {
        $group = $this->findGroup->handle($id);

        $this->updateGroup->handle($group, [
            'alias' => $this->availableAlias($data['label'], $group->id),
            'label' => Str::title($data['label']),
            'active' => $data['active'],
        ]);
    }

    /**
     * Archive a live group, or permanently delete an archived one. A group that still holds
     * entries (archived ones included) is never permanently deleted.
     *
     * @return 'archived'|'deleted'|'has_modules'
     */
    public function destroy(int $id): string
    {
        $group = $this->findGroup->handle($id, null);

        if (! $group->trashed()) {
            $this->deleteEntry->handle($group, false);

            return 'archived';
        }

        if ($this->hasModules->handle($group)) {
            return 'has_modules';
        }

        $this->deleteEntry->handle($group, true);

        return 'deleted';
    }

    /**
     * Bring an archived group back.
     */
    public function restore(int $id): void
    {
        $this->restoreEntry->handle($this->findGroup->handle($id, true));
    }

    /**
     * The alias derived from the label (`Access Control` -> `access-control`), refused when
     * empty or used by another group.
     *
     * @throws ValidationException
     */
    private function availableAlias(string $label, ?int $exceptId = null): string
    {
        $alias = Str::slug($label);

        if ($alias === '') {
            throw ValidationException::withMessages(['label' => __('messages.moduleGroup.validation.labelInvalid')]);
        }

        if ($this->aliasTaken->handle($alias, $exceptId)) {
            throw ValidationException::withMessages(['label' => __('messages.moduleGroup.validation.labelTaken')]);
        }

        return $alias;
    }
}
