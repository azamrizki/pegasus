<?php

namespace App\Actions\Session;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Query\Builder;

/**
 * Deletes one row of the session table, signing that device out.
 */
final class DeleteSession
{
    public function __construct(
        private readonly ConnectionResolverInterface $connectionResolverInterface,
        private readonly ConfigRepository $configRepository,
    ) {}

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
        $connection = $this->configRepository
            ->get('session.connection');
        $table = $this->configRepository
            ->string('session.table', 'sessions');

        return $this->connectionResolverInterface
            ->connection(is_string($connection) ? $connection : null)
            ->table($table);
    }
}
