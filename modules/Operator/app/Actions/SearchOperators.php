<?php

namespace Modules\Operator\Actions;

use App\Models\Operator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Finds live operators for the command palette: username, full name or email containing the term.
 */
final class SearchOperators
{
    /**
     * Up to `$limit` matching operators by username, with only the columns the palette shows.
     *
     * @return Collection<int, Operator>
     */
    public function handle(string $term, int $limit): Collection
    {
        return Operator::query()
            ->select(['id', 'username', 'fullname', 'email', 'active', 'blocked'])
            ->search($term)
            ->orderBy('username')
            ->limit($limit)
            ->get();
    }
}
