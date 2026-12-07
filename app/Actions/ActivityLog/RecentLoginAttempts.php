<?php

namespace App\Actions\ActivityLog;

use App\Models\OperatorLog;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads the sign-in rows of the `operator_logs` audit trail.
 */
final class RecentLoginAttempts
{
    /**
     * The latest successful and failed sign-ins of one operator, newest first.
     *
     * @return Collection<int, OperatorLog>
     */
    public function handle(int $operatorId, int $limit): Collection
    {
        return OperatorLog::query()
            ->where('operator_id', $operatorId)
            ->whereIn('event', ['login', 'login_failed'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['id', 'ip', 'user_agent', 'event', 'context', 'created_at']);
    }
}
