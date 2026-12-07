<?php

namespace App\Actions\Notification;

use App\Models\Operator;

/**
 * Reads the operators a role-targeted notification goes to.
 */
final class OperatorIdsWithRole
{
    /**
     * Ids of the operators holding the given role, archived ones excluded.
     * An unknown role name throws Spatie's RoleDoesNotExist.
     *
     * @return list<int>
     */
    public function handle(string $role): array
    {
        $operators = Operator::query()
            ->role($role)
            ->orderBy('operators.id')
            ->get(['operators.id']);

        return array_values($operators->map(fn (Operator $operator): int => $operator->id)->all());
    }
}
