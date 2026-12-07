<?php

namespace App\Actions\Session;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Deletes one row of the session table, signing that device out.
 */
final class DeleteSession
{
    /**
     * Delete the session row with the given id.
     */
    public function handle(string $sessionId): void
    {
        $this->table()->where('id', $sessionId)->delete();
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
