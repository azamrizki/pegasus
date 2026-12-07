<?php

namespace App\Actions\Session;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Query\Builder;

/**
 * Reads one operator's rows in the session table (database session driver).
 */
final class OperatorSessions
{
    public function __construct(
        private readonly ConnectionResolverInterface $connectionResolverInterface,
        private readonly ConfigRepository $configRepository,
    ) {}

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
        $connection = $this->configRepository
            ->get('session.connection');
        $table = $this->configRepository
            ->string('session.table', 'sessions');

        return $this->connectionResolverInterface
            ->connection(is_string($connection) ? $connection : null)
            ->table($table);
    }
}
