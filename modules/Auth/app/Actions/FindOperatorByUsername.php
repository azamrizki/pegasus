<?php

namespace Modules\Auth\Actions;

use App\Models\Operator;

/**
 * Looks up the operator a sign-in form names.
 */
final class FindOperatorByUsername
{
    /**
     * The operator with this exact username, or null. Soft-deleted operators are not found.
     */
    public function handle(string $username): ?Operator
    {
        return Operator::query()->where('username', $username)->first();
    }
}
