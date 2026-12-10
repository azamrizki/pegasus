<?php

namespace App\Services;

use App\Actions\ActivityLog\CreateActivityLog;
use App\Actions\ActivityLog\RecentLoginAttempts;
use App\Models\OperatorLog;
use App\Support\UserAgent;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * The audit trail: who did what to which record, from where, with
 * before/after snapshots, stored in `operator_logs`.
 */
final readonly class ActivityLogService
{
    /** How many sign-in attempts {@see self::loginHistory()} returns. */
    public const LOGIN_HISTORY_LIMIT = 20;

    public function __construct(
        private CreateActivityLog $createActivityLog,
        private RecentLoginAttempts $recentLoginAttempts,
        private AuthFactory $authFactory,
        private Request $request,
        private LoggerInterface $loggerInterface,
    ) {}

    /**
     * Write one audit row. Writes without an operator (seeders, migrations,
     * queue workers, tinker) are skipped so the trail reflects what operators
     * did. A failing write is logged and swallowed: auditing never breaks the
     * request it describes.
     *
     * @param  string  $event  Canonical event name: login, created, updated, deleted, exported, ...
     * @param  array<string, mixed>|null  $before  Attribute snapshot before the change.
     * @param  array<string, mixed>|null  $after  Attribute snapshot after the change.
     * @param  array<string, mixed>  $context  Extra metadata.
     * @param  int|null  $operatorId  Defaults to the authenticated operator.
     */
    public function log(
        string $event,
        ?Model $subject = null,
        ?array $before = null,
        ?array $after = null,
        array $context = [],
        ?int $operatorId = null,
    ): ?OperatorLog {
        $operatorId ??= $this->authFactory
            ->guard()
            ->id();

        if ($operatorId === null) {
            return null;
        }

        $ip = $this->request
            ->ip();
        $userAgent = $this->request
            ->userAgent();

        try {
            return $this->createActivityLog
                ->handle([
                    'operator_id' => (int) $operatorId,
                    'ip' => $ip,
                    'user_agent' => $userAgent,
                    'event' => $event,
                    'subject_type' => $subject?->getMorphClass(),
                    'subject_id' => $subject?->getKey(),
                    'before' => $before,
                    'after' => $after,
                    'context' => $context ?: null,
                ]);
        } catch (Throwable $exception) {
            $this->loggerInterface
                ->error('Activity log write failed: '.$exception->getMessage(), ['event' => $event, 'exception' => $exception]);

            return null;
        }
    }

    /**
     * Record one failed sign-in of an existing operator. Only the username and
     * the reason are kept, never the password or the submitted 2FA code.
     *
     * @param  string  $reason  invalid_password | invalid_2fa | invalid_pin | blocked | inactive | attempts_exceeded | throttled
     */
    public function loginFailed(Model $operator, string $reason, string $username): ?OperatorLog
    {
        return $this->log('login_failed', null, null, null, [
            'reason' => $reason,
            'username' => mb_substr($username, 0, 191),
            'guard' => 'web',
        ], (int) $operator->getKey());
    }

    /**
     * Recent sign-in attempts of one operator for the Security tab. Attempts on
     * unknown usernames carry no operator and never appear here.
     *
     * @return list<array{id: int, created_at: string|null, ip_address: string|null, browser: string|null, os: string|null, status: 'success'|'failed', reason: string|null}>
     */
    public function loginHistory(int $operatorId): array
    {
        $attempts = $this->recentLoginAttempts
            ->handle($operatorId, self::LOGIN_HISTORY_LIMIT)
            ->all();

        return array_map($this->loginAttempt(...), array_values($attempts));
    }

    /**
     * One row of the login history.
     *
     * @return array{id: int, created_at: string|null, ip_address: string|null, browser: string|null, os: string|null, status: 'success'|'failed', reason: string|null}
     */
    private function loginAttempt(OperatorLog $log): array
    {
        $succeeded = $log->event === 'login';
        $reason = $log->context['reason'] ?? null;

        return [
            'id' => $log->id,
            'created_at' => $log->created_at?->format('Y-m-d H:i:s'),
            'ip_address' => $log->ip,
            ...UserAgent::parse($log->user_agent),
            'status' => $succeeded ? 'success' : 'failed',
            'reason' => ! $succeeded && is_string($reason) ? $reason : null,
        ];
    }
}
