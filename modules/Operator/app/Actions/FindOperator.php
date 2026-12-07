<?php

namespace Modules\Operator\Actions;

use App\Models\Operator;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Looks up one operator by id, live or archived.
 */
final class FindOperator
{
    /**
     * The operator with this id. `$archivedOnly` limits the lookup to soft-deleted rows; otherwise
     * live and archived rows are both found.
     *
     * @throws ModelNotFoundException<Operator>
     */
    public function handle(int $id, bool $archivedOnly = false): Operator
    {
        if ($archivedOnly) {
            return Operator::onlyTrashed()->findOrFail($id);
        }

        return Operator::withTrashed()->findOrFail($id);
    }
}
