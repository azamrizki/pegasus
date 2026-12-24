<?php

namespace App\Actions\Impersonation;

use App\Models\Operator;

/**
 * Looks up the operator on either side of an impersonation: the target being signed in as, or the
 * impersonator being switched back to.
 */
final class FindOperatorForImpersonation
{
    /**
     * The operator with this id, archived rows included (the caller refuses them), or null.
     */
    public function handle(int $id): ?Operator
    {
        return Operator::withTrashed()->find($id);
    }
}
