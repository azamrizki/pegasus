<?php

namespace App\Actions\Session;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Query\Builder;

/**
 * Deletes every session row of one operator except the given ones.
 */
final class DeleteOtherSessions
{
    public function __construct(
        private readonly ConnectionResolverInterface $connectionResolverInterface,
        private readonly ConfigRepository $configRepository,
    ) {}

    /**
     * Delete the operator's session rows other than `$keepSessionIds`.
     *
     * @param  list<string>  $keepSessionIds
     */
    public function handle(int $operatorId, array $keepSessionIds): void
    {
        $this->table()
            ->where('user_id', $operatorId)
            ->whereNotIn('id', $keepSessionIds)
            ->delete();
    }

    /**
     * The configured session table on the configured session connection.
     */
    private function table(): Builder
    {
        $connection = $this->configRepository
            ->get('session.connection');
        $table = $this->configRepository
            ->string('session.table', 'sessions');

        return $this->connectionResolverInterface
            ->connection(is_string($connection) ? $connection : null)
            ->table($table);
    }
}
