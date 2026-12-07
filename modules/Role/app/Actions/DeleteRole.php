<?php

namespace Modules\Role\Actions;

use App\Models\Role;

/**
 * Removes a role.
 */
final class DeleteRole
{
    /**
     * Delete the role; its permission and operator links go with it.
     */
    public function handle(Role $role): void
    {
        $role->delete();
    }
}
