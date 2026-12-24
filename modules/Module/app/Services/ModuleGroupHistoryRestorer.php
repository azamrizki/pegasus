<?php

namespace Modules\Module\Services;

use App\Contracts\HistoryRestorer;
use App\Models\Operator;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Support\Arr;
use Modules\Module\Http\Requests\ModuleGroupRequest;

/**
 * Puts a menu group's label and active switch back from its history (`log-history.restore`): validated with the
 * edit form's rules, saved through {@see ModuleGroupService::restoreAttributes()} like the edit form. The place in
 * the menu is never restored.
 */
final readonly class ModuleGroupHistoryRestorer implements HistoryRestorer
{
    /** The attributes a restore may set back. */
    public const FIELDS = ['label', 'active'];

    public function __construct(
        private ModuleGroupService $moduleGroupService,
        private ValidationFactory $validationFactory,
    ) {}

    /**
     * {@inheritDoc}
     */
    public function fields(): array
    {
        return self::FIELDS;
    }

    /**
     * {@inheritDoc}
     */
    public function current(Operator $actor, int $id): ?array
    {
        return $this->moduleGroupService
            ->historyValues($id, self::FIELDS);
    }

    /**
     * {@inheritDoc}
     */
    public function restore(Operator $actor, int $id, array $values): void
    {
        $validated = $this->validationFactory
            ->make($values, Arr::only(ModuleGroupRequest::attributeRules(), array_keys($values)))
            ->validate();

        $this->moduleGroupService
            ->restoreAttributes($id, $validated);
    }
}
