<?php

namespace Modules\Auth\Actions;

use App\Models\Operator;

/**
 * Inserts the operator a guest signed up as, active, with the sign-up role.
 */
final class CreateRegisteredOperator
{
    /**
     * Create the row (the password is hashed by the model cast), then give it the role.
     *
     * @param  array{username: string, password: string, fullname: string, email: string}  $attributes
     */
    public function handle(array $attributes, string $role): Operator
    {
        $operator = Operator::query()->create([...$attributes, 'active' => true]);

        $operator->syncRoles([$role]);

        return $operator;
    }
}
