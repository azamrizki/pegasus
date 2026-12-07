<?php

namespace App\Actions\Dashboard;

use App\Models\OperatorLog;
use Illuminate\Database\Eloquent\Collection;

/**
 * The latest audit events for the dashboard's activity feed.
 */
final class RecentActivity
{
    /**
     * The newest audit rows with the operator who caused them.
     *
     * @return Collection<int, OperatorLog>
     */
    public function handle(int $limit): Collection
    {
        return OperatorLog::query()
            ->with('operator:id,username,fullname')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['id', 'operator_id', 'event', 'subject_type', 'created_at']);
    }
}
