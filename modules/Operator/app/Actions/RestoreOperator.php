<?php

namespace Modules\Operator\Actions;

use App\Models\Operator;

/**
 * Brings an archived operator back.
 */
final class RestoreOperator
{
    /**
     * Clear the soft-delete stamp.
     */
    public function handle(Operator $operator): void
    {
        $operator->restore();
    }
}
