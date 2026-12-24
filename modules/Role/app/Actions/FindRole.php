<?php

namespace Modules\Role\Actions;

use App\Models\Role;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Reads one role by id.
 */
final class FindRole
{
    /**
     * The role with this id.
     *
     * @throws ModelNotFoundException<Role>
     */
    public function handle(int $id): Role
    {
        return Role::query()->findOrFail($id);
    }
}
