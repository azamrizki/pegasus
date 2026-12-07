<?php

namespace Modules\Module\Actions;

use App\Models\Module;
use App\Models\ModuleGroup;
use Illuminate\Database\ConnectionInterface;

/**
 * Writes a new sibling order for groups or menu entries.
 */
final class SaveMenuOrder
{
    public function __construct(
        private readonly ConnectionInterface $connectionInterface,
    ) {}

    /**
     * Number the ids 1, 2, 3, ... in the given order, in one transaction. Plain updates skip the
     * model events, so the caller writes one audit row and drops the menu cache itself.
     *
     * @param  'group'|'module'|'child'  $scope
     * @param  list<int>  $ids
     */
    public function handle(string $scope, array $ids): void
    {
        $model = $scope === 'group' ? ModuleGroup::class : Module::class;

        $this->connectionInterface
            ->transaction(function () use ($model, $ids): void {
                foreach ($ids as $index => $id) {
                    $model::query()->whereKey($id)->update(['order' => $index + 1]);
                }
            });
    }
}
