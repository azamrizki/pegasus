<?php

namespace Modules\Module\Actions;

use App\Models\Module;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Looks up one menu entry by id.
 */
final class FindModule
{
    /**
     * The entry with this id: a live one, an archived one (`$trashed` true) or either (`$trashed` null).
     *
     * @throws ModelNotFoundException<Module>
     */
    public function handle(int $id, ?bool $trashed = false): Module
    {
        return Module::query()
            ->when($trashed === true, fn ($query) => $query->onlyTrashed())
            ->when($trashed === null, fn ($query) => $query->withTrashed())
            ->findOrFail($id);
    }
}
