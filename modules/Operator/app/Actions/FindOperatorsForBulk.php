<?php

namespace Modules\Operator\Actions;

use App\Models\Operator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Loads the rows a bulk action targets.
 */
final class FindOperatorsForBulk
{
    /**
     * The operators with these ids, archived ones included, with their roles; the acting
     * operator is left out so nobody deactivates or deletes their own account in bulk.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Operator>
     */
    public function handle(array $ids, int $exceptId): Collection
    {
        return Operator::withTrashed()
            ->with('roles:id,name')
            ->whereKey($ids)
            ->whereKeyNot($exceptId)
            ->get();
    }
}
