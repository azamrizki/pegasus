<?php

namespace App\Actions\Rbac;

use App\Models\Permission;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads permission rows for a picker, ordered by name.
 */
final class PermissionsByName
{
    /**
     * The permissions with the given names, or every permission when `$names` is null.
     *
     * @param  list<string>|null  $names
     * @return Collection<int, Permission>
     */
    public function handle(?array $names = null): Collection
    {
        return Permission::query()
            ->when($names !== null, fn ($query) => $query->whereIn('name', $names ?? []))
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
