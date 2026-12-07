<?php

namespace Modules\Module\Actions;

use App\Models\ModuleGroup;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Looks up one menu group by id.
 */
final class FindModuleGroup
{
    /**
     * The group with this id: a live one, an archived one (`$trashed` true) or either (`$trashed` null).
     *
     * @throws ModelNotFoundException<ModuleGroup>
     */
    public function handle(int $id, ?bool $trashed = false): ModuleGroup
    {
        return ModuleGroup::query()
            ->when($trashed === true, fn ($query) => $query->onlyTrashed())
            ->when($trashed === null, fn ($query) => $query->withTrashed())
            ->findOrFail($id);
    }
}
