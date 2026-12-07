<?php

namespace Modules\Log\Actions;

use App\Models\Operator;
use App\Models\OperatorLog;
use Illuminate\Support\Collection;

/**
 * Reads the operators that have rows in the operator log, for the table's operator filter.
 */
final class OperatorLogAuthors
{
    /**
     * Every operator with at least one log row, archived ones included, by username.
     *
     * @return Collection<int, Operator>
     */
    public function handle(): Collection
    {
        return Operator::withTrashed()
            ->whereIn('id', OperatorLog::query()->select('operator_id')->whereNotNull('operator_id'))
            ->orderBy('username')
            ->get(['id', 'username', 'fullname']);
    }
}
