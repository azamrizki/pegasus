<?php

namespace Modules\Module\Services;

use App\Models\ModuleGroup;
use App\Services\TableExportService;
use App\Services\TableSummaryService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Arr;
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
 *
 * @phpstan-import-type Summary from TableSummaryService
 *
 * @phpstan-type GroupData array{label: string, active: bool}
 */
final readonly class ModuleGroupService
{
    public function __construct(
        private ModuleGroupTableQuery $moduleGroupTableQuery,
        private PaginateTable $paginateTable,
        private FindModuleGroup $findModuleGroup,
        private ModuleGroupAliasTaken $moduleGroupAliasTaken,
        private ModuleGroupHasModules $moduleGroupHasModules,
        private NextModuleGroupOrder $nextModuleGroupOrder,
        private CreateModuleGroup $createModuleGroup,
        private UpdateModuleGroup $updateModuleGroup,
        private DeleteMenuEntry $deleteMenuEntry,
        private RestoreMenuEntry $restoreMenuEntry,
        private TableExportService $tableExportService,
        private TableSummaryService $tableSummaryService,
    ) {}

    /**
     * One page of the DataTable.
     *
     * @param  TableFilters  $filters
     * @return LengthAwarePaginator<int, ModuleGroup>
     */
    public function table(array $filters, int $perPage): LengthAwarePaginator
    {
        $query = $this->moduleGroupTableQuery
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
            ->summary(fn (array $queryFilters): Builder => $this->moduleGroupTableQuery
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
        $query = $this->moduleGroupTableQuery
            ->handle($filters);

        return $this->tableExportService
            ->download('module-group', $query, [
                'messages.moduleGroup.columns.label' => fn (ModuleGroup $group): string => $group->label,
                'messages.moduleGroup.columns.alias' => fn (ModuleGroup $group): string => $group->alias,
                'messages.moduleGroup.columns.modules' => fn (ModuleGroup $group): int => (int) $group->getAttribute('modules_count'),
                'messages.moduleGroup.columns.order' => fn (ModuleGroup $group): int => $group->order,
                'messages.moduleGroup.columns.active' => fn (ModuleGroup $group): string => $this->tableExportService
                    ->activeText($group->active),
            ], $format);
    }

    /**
     * The values of the edit form of a live group.
     *
     * @return array{id: int, alias: string, label: string, active: bool}
     */
    public function editable(int $id): array
    {
        $group = $this->findModuleGroup
            ->handle($id);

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
        $alias = $this->availableAlias($data['label']);
        $order = $this->nextModuleGroupOrder
            ->handle();

        return $this->createModuleGroup
            ->handle([
                'alias' => $alias,
                'label' => Str::title($data['label']),
                'active' => $data['active'],
                'order' => $order,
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
        $group = $this->findModuleGroup
            ->handle($id);

        $this->updateModuleGroup
            ->handle($group, [
                'alias' => $this->availableAlias($data['label'], $group->id),
                'label' => Str::title($data['label']),
                'active' => $data['active'],
            ]);
    }

    /**
     * The present values of the given attributes of a live group, for a restore from its history; null when it
     * is missing or archived.
     *
     * @param  list<string>  $fields
     * @return array<string, mixed>|null
     */
    public function historyValues(int $id, array $fields): ?array
    {
        try {
            $group = $this->findModuleGroup
                ->handle($id);
        } catch (ModelNotFoundException) {
            return null;
        }

        return Arr::only($group->attributesToArray(), $fields);
    }

    /**
     * Put the label or the active flag back from the group's history: the given values over the present ones,
     * saved through {@see self::update()} (alias from the label, unique alias).
     *
     * @param  array<string, mixed>  $values  Already validated with the edit form's rules.
     *
     * @throws ValidationException
     * @throws ModelNotFoundException<ModuleGroup>
     */
    public function restoreAttributes(int $id, array $values): void
    {
        $form = $this->editable($id);
        $label = $values['label'] ?? null;

        $this->update($id, [
            'label' => is_string($label) && trim($label) !== '' ? trim($label) : $form['label'],
            'active' => array_key_exists('active', $values) ? (bool) $values['active'] : $form['active'],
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
        $group = $this->findModuleGroup
            ->handle($id, null);

        if (! $group->trashed()) {
            $this->deleteMenuEntry
                ->handle($group, false);

            return 'archived';
        }

        $hasModules = $this->moduleGroupHasModules
            ->handle($group);

        if ($hasModules) {
            return 'has_modules';
        }

        $this->deleteMenuEntry
            ->handle($group, true);

        return 'deleted';
    }

    /**
     * Bring an archived group back.
     */
    public function restore(int $id): void
    {
        $group = $this->findModuleGroup
            ->handle($id, true);

        $this->restoreMenuEntry
            ->handle($group);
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

        $aliasTaken = $this->moduleGroupAliasTaken
            ->handle($alias, $exceptId);

        if ($aliasTaken) {
            throw ValidationException::withMessages(['label' => __('messages.moduleGroup.validation.labelTaken')]);
        }

        return $alias;
    }
}
