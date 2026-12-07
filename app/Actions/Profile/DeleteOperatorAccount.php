<?php

namespace App\Actions\Profile;

use App\Models\Operator;

/**
 * Archives the account of an operator who deletes it themselves.
 */
final class DeleteOperatorAccount
{
    /**
     * Soft-delete the operator, so an administrator can still restore the account.
     */
    public function handle(Operator $operator): void
    {
        $operator->delete();
    }
}
