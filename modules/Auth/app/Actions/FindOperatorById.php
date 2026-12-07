<?php

namespace Modules\Auth\Actions;

use App\Models\Operator;

/**
 * Looks up the operator a pending two-factor challenge belongs to.
 */
final class FindOperatorById
{
    /**
     * The operator with this id, or null. Soft-deleted operators are not found.
     */
    public function handle(int $id): ?Operator
    {
        return Operator::query()->find($id);
    }
}
