<?php

namespace App\Actions\Session;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Deletes every session row of one operator except the given one.
 */
final class DeleteOtherSessions
{
    /**
     * Delete the operator's session rows other than `$keepSessionId`.
     */
    public function handle(int $operatorId, string $keepSessionId): void
    {
        $this->table()
            ->where('user_id', $operatorId)
            ->where('id', '!=', $keepSessionId)
            ->delete();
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
