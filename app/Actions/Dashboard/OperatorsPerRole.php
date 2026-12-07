<?php

namespace App\Actions\Dashboard;

use App\Models\Role;

/**
 * How many live operators hold each role, for the role-distribution donut.
 */
final class OperatorsPerRole
{
    /**
     * Every role with its operator count, largest first, then by name.
     *
     * @return list<array{name: string, count: int}>
     */
    public function handle(): array
    {
        return array_values(Role::query()
            ->withCount('users')
            ->orderByDesc('users_count')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Role $role): array => [
                'name' => $role->name,
                'count' => (int) $role->getAttribute('users_count'),
            ])
            ->all());
    }
}
