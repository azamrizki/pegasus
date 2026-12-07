<?php

namespace Modules\Operator\Actions;

use App\Models\Operator;

/**
 * Saves an operator's attributes, role and direct permissions.
 */
final class UpdateOperator
{
    /**
     * Fill and save the attributes (a password, when given, is hashed by the model cast), then
     * replace the roles and the direct permissions.
     *
     * @param  array<string, mixed>  $attributes
     * @param  list<string>  $roles
     * @param  list<string>  $permissions
     */
    public function handle(Operator $operator, array $attributes, array $roles, array $permissions): Operator
    {
        $operator->fill($attributes)->save();

        $operator->syncRoles($roles);
        $operator->syncPermissions($permissions);

        return $operator;
    }
}
