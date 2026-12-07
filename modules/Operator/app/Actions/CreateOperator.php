<?php

namespace Modules\Operator\Actions;

use App\Models\Operator;

/**
 * Inserts an operator with its role and direct permissions.
 */
final class CreateOperator
{
    /**
     * Create the row (the password is hashed by the model cast), then give it the roles and
     * direct permissions.
     *
     * @param  array{username: string, password: string, fullname: string|null, email: string|null, phone: string|null, active: bool}  $attributes
     * @param  list<string>  $roles
     * @param  list<string>  $permissions
     */
    public function handle(array $attributes, array $roles, array $permissions): Operator
    {
        $operator = Operator::query()->create($attributes);

        $operator->syncRoles($roles);
        $operator->syncPermissions($permissions);

        return $operator;
    }
}
