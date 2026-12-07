<?php

namespace Modules\Operator\Actions;

use App\Models\Operator;

/**
 * Archives a live operator, or deletes an archived one for good.
 */
final class DeleteOperator
{
    /**
     * Soft-delete a live row; force-delete one already in the archive.
     *
     * @return bool True when the row was deleted permanently.
     */
    public function handle(Operator $operator): bool
    {
        if ($operator->trashed()) {
            $operator->forceDelete();

            return true;
        }

        $operator->delete();

        return false;
    }
}
