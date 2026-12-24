<?php

namespace Modules\Module\Services;

use App\Contracts\HistoryRestorer;
use App\Models\Operator;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Support\Arr;
use Modules\Module\Http\Requests\ModuleRequest;

/**
 * Puts a menu entry's name, label, icon, URL, route name and switches back from its history
 * (`log-history.restore`): validated with the edit form's rules, saved through
 * {@see ModuleService::restoreAttributes()} like the edit form. The parent, the group, the place in the menu and
 * the permissions are never restored.
 */
final readonly class ModuleHistoryRestorer implements HistoryRestorer
{
    /** The attributes a restore may set back. */
    public const FIELDS = ['name', 'label', 'icon', 'url', 'route_name', 'external', 'active'];

    public function __construct(
        private ModuleService $moduleService,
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
        return $this->moduleService
            ->historyValues($id, self::FIELDS);
    }

    /**
     * {@inheritDoc}
     */
    public function restore(Operator $actor, int $id, array $values): void
    {
        $validated = $this->validationFactory
            ->make($values, Arr::only(ModuleRequest::attributeRules(), array_keys($values)))
            ->validate();

        $this->moduleService
            ->restoreAttributes($id, $validated);
    }
}
