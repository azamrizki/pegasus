<?php

namespace Modules\Operator\Actions;

use App\Models\Operator;

/**
 * Reads what an operator is granted: its roles and the permissions given to it directly.
 */
final class OperatorAccess
{
    /**
     * The operator's role names and direct permission names (permissions it holds only through
     * a role are left out), each sorted.
     *
     * @return array{roles: list<string>, permissions: list<string>}
     */
    public function handle(Operator $operator): array
    {
        $operator->loadMissing(['roles:id,name', 'permissions:id,name']);

        return [
            'roles' => $this->names($operator->roles->pluck('name')->all()),
            'permissions' => $this->names($operator->permissions->pluck('name')->all()),
        ];
    }

    /**
     * Keep the string names, sorted.
     *
     * @param  array<mixed>  $names
     * @return list<string>
     */
    private function names(array $names): array
    {
        $names = array_values(array_filter($names, is_string(...)));
        sort($names);

        return $names;
    }
}
