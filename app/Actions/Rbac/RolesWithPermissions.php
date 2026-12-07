<?php

namespace App\Actions\Rbac;

use App\Models\Role;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads every role with the names of the permissions it grants.
 */
final class RolesWithPermissions
{
    /**
     * Every role ordered by name, with `permissions` (id, name) loaded.
     *
     * @return Collection<int, Role>
     */
    public function handle(): Collection
    {
        return Role::query()->with('permissions:id,name')->orderBy('name')->get(['id', 'name']);
    }
}
