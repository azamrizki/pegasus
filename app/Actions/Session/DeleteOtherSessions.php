<?php

namespace App\Actions\Session;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Query\Builder;

/**
 * Deletes every session row of one operator except the given one.
 */
final class DeleteOtherSessions
{
    public function __construct(
        private readonly ConnectionResolverInterface $connectionResolverInterface,
        private readonly ConfigRepository $configRepository,
    ) {}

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
        $connection = $this->configRepository
            ->get('session.connection');
        $table = $this->configRepository
            ->string('session.table', 'sessions');

        return $this->connectionResolverInterface
            ->connection(is_string($connection) ? $connection : null)
            ->table($table);
    }
}
