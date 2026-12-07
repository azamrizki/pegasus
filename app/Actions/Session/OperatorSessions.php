<?php

namespace App\Actions\Session;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Reads one operator's rows in the session table (database session driver).
 */
final class OperatorSessions
{
    /**
     * Every session row of the operator, in no particular order.
     *
     * @return list<array{id: string, ip_address: string|null, user_agent: string|null, last_activity: int}>
     */
    public function handle(int $operatorId): array
    {
        $rows = $this->table()
            ->where('user_id', $operatorId)
            ->get(['id', 'ip_address', 'user_agent', 'last_activity']);

        $sessions = [];

        foreach ($rows as $row) {
            $sessions[] = [
                'id' => $row->id,
                'ip_address' => is_string($row->ip_address) ? $row->ip_address : null,
                'user_agent' => is_string($row->user_agent) ? $row->user_agent : null,
                'last_activity' => (int) $row->last_activity,
            ];
        }

        return $sessions;
    }

    /**
     * The configured session table on the configured session connection.
     */
    private function table(): Builder
    {
        $connection = config('session.connection');

        return DB::connection(is_string($connection) ? $connection : null)->table(config()->string('session.table', 'sessions'));
    }
}
