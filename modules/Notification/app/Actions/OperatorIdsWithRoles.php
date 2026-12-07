<?php

namespace Modules\Notification\Actions;

use App\Models\Operator;

/**
 * Resolves role names to the operators holding them.
 */
final class OperatorIdsWithRoles
{
    /**
     * Ids of the operators holding any of the roles, each once, archived ones excluded.
     *
     * @param  list<string>  $roles
     * @return list<int>
     */
    public function handle(array $roles): array
    {
        if ($roles === []) {
            return [];
        }

        $operators = Operator::query()
            ->role($roles)
            ->orderBy('operators.id')
            ->distinct()
            ->get(['operators.id']);

        return array_values(array_unique($operators->map(fn (Operator $operator): int => $operator->id)->all()));
    }
}
