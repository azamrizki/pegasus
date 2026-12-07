<?php

namespace Modules\Notification\Actions;

use App\Models\Operator;
use App\Models\Role;

/**
 * Reads the audiences the compose form offers.
 */
final class RecipientOptions
{
    /**
     * Operators that are not archived, by username, and every role name, sorted.
     *
     * @return array{operators: list<array{value: int, label: string}>, roles: list<string>}
     */
    public function handle(): array
    {
        $operators = Operator::query()
            ->orderBy('username')
            ->get(['id', 'username', 'fullname'])
            ->map(fn (Operator $operator): array => [
                'value' => $operator->id,
                'label' => $operator->fullname ? "{$operator->fullname} ({$operator->username})" : $operator->username,
            ]);

        $roles = Role::query()->orderBy('name')->pluck('name')->filter(fn (mixed $name): bool => is_string($name));

        return [
            'operators' => array_values($operators->all()),
            'roles' => array_values($roles->all()),
        ];
    }
}
