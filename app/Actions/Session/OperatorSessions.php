<?php

namespace App\Actions\Session;

use App\Services\ImpersonationService;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\Encrypter;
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
        private readonly Encrypter $encrypter,
    ) {}

    /**
     * Every session row of the operator, in no particular order. `impersonated` marks a session in which
     * a superadmin is signed in as the operator ({@see ImpersonationService}).
     *
     * @return list<array{id: string, ip_address: string|null, user_agent: string|null, last_activity: int, impersonated: bool}>
     */
    public function handle(int $operatorId): array
    {
        $rows = $this->table()
            ->where('user_id', $operatorId)
            ->get(['id', 'ip_address', 'user_agent', 'last_activity', 'payload']);

        $sessions = [];

        foreach ($rows as $row) {
            $sessions[] = [
                'id' => $row->id,
                'ip_address' => is_string($row->ip_address) ? $row->ip_address : null,
                'user_agent' => is_string($row->user_agent) ? $row->user_agent : null,
                'last_activity' => (int) $row->last_activity,
                'impersonated' => is_string($row->payload) && $this->isImpersonated($row->payload),
            ];
        }

        return $sessions;
    }

    /**
     * Whether the stored payload holds an impersonation. It is decoded the way the session store writes
     * it: base64, encrypted when `session.encrypt` is on, then JSON or PHP-serialized per `session.serialization`.
     */
    private function isImpersonated(string $payload): bool
    {
        $data = base64_decode($payload, true);

        if ($data === false) {
            return false;
        }

        $encrypted = $this->configRepository
            ->get('session.encrypt');

        if ($encrypted) {
            try {
                $data = $this->encrypter
                    ->decrypt($data);
            } catch (DecryptException) {
                return false;
            }

            if (! is_string($data)) {
                return false;
            }
        }

        $serialization = $this->configRepository
            ->get('session.serialization');
        $attributes = $serialization === 'json'
            ? json_decode($data, true)
            : @unserialize($data, ['allowed_classes' => false]);

        return is_array($attributes) && isset($attributes[ImpersonationService::SESSION_KEY]);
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
