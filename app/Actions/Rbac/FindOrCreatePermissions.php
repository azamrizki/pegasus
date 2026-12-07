<?php

namespace App\Actions\Rbac;

use App\Models\Permission;

/**
 * Makes sure a set of permissions exists.
 */
final class FindOrCreatePermissions
{
    /**
     * Create each named permission that does not exist yet.
     *
     * @param  list<string>  $names
     */
    public function handle(array $names): void
    {
        foreach ($names as $name) {
            Permission::findOrCreate($name);
        }
    }
}
