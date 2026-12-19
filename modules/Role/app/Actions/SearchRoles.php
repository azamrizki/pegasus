<?php

namespace Modules\Role\Actions;

use App\Models\Role;
use Illuminate\Database\Eloquent\Collection;

/**
 * Finds roles for the command palette by name, with their permission and operator counts.
 */
final class SearchRoles
{
    /**
     * Up to `$limit` roles whose name contains the term, by name, with a `permissions_count` and an `operators_count`.
     *
     * @return Collection<int, Role>
     */
    public function handle(string $term, int $limit): Collection
    {
        return Role::query()
            ->select(['id', 'name'])
            ->withCount(['permissions', 'users as operators_count'])
            ->whereLike('name', "%{$term}%")
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }
}
