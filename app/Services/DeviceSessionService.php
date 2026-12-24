<?php

namespace App\Services;

use App\Actions\Session\DeleteOtherSessions;
use App\Actions\Session\DeleteSession;
use App\Actions\Session\OperatorSessions;
use App\Models\Operator;
use App\Support\UserAgent;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Http\Request;
use LogicException;

/**
 * The signed-in operator's own rows in the `sessions` table (database session
 * driver), shown on the Security tab and revocable one by one or all at once.
 *
 * The raw session id never leaves the server: each row is addressed by an
 * HMAC of its id, which cannot be turned back into a session cookie.
 *
 * A session in which a superadmin is signed in as the operator
 * ({@see ImpersonationService}) is listed but belongs to the superadmin: the
 * operator can neither revoke it nor sign it out with the others.
 *
 * The last activity is shown in the display timezone ({@see DisplayTimezoneService}).
 */
final readonly class DeviceSessionService
{
    public function __construct(
        private OperatorSessions $operatorSessions,
        private DeleteSession $deleteSession,
        private DeleteOtherSessions $deleteOtherSessions,
        private AuthFactory $authFactory,
        private ConfigRepository $configRepository,
        private DisplayTimezoneService $displayTimezoneService,
    ) {}

    /**
     * Sessions of the operator behind the request, most recent activity first.
     * Empty when the app does not store sessions in the database.
     *
     * @return list<array{key: string, ip_address: string|null, browser: string|null, os: string|null, last_activity: string|null, is_current: bool, impersonated: bool}>
     *
     * @throws AuthenticationException
     */
    public function forRequest(Request $request): array
    {
        $driver = $this->configRepository
            ->get('session.driver');

        if ($driver !== 'database') {
            return [];
        }

        $operator = $this->operator($request);
        $currentId = $request->session()->getId();
        $rows = $this->operatorSessions
            ->handle($operator->id);
        $sessions = [];

        foreach ($rows as $row) {
            $isCurrent = hash_equals($currentId, $row['id']);

            /** The stored stamp of this device lags one request behind: this request is its activity. */
            $lastActivity = $isCurrent ? time() : $row['last_activity'];

            $sessions[] = [
                'key' => $this->key($row['id']),
                'ip_address' => $row['ip_address'],
                ...UserAgent::parse($row['user_agent']),
                'last_activity' => $lastActivity > 0
                    ? $this->displayTimezoneService
                        ->formatTimestamp($lastActivity)
                    : null,
                'is_current' => $isCurrent,
                'impersonated' => $row['impersonated'],
                'timestamp' => $lastActivity,
            ];
        }

        usort($sessions, fn (array $a, array $b): int => $b['timestamp'] <=> $a['timestamp']);

        return array_map(fn (array $session): array => [
            'key' => $session['key'],
            'ip_address' => $session['ip_address'],
            'browser' => $session['browser'],
            'os' => $session['os'],
            'last_activity' => $session['last_activity'],
            'is_current' => $session['is_current'],
            'impersonated' => $session['impersonated'],
        ], $sessions);
    }

    /**
     * Sign out one other device of the operator. Aborts 404 for a key that is
     * not one of the operator's sessions, 403 for the current device and for a
     * superadmin's impersonation session.
     *
     * @throws AuthenticationException
     */
    public function revoke(Request $request, string $key): void
    {
        $operator = $this->operator($request);
        $sessionId = null;
        $impersonated = false;
        $rows = $this->operatorSessions
            ->handle($operator->id);

        foreach ($rows as $row) {
            if (hash_equals($this->key($row['id']), $key)) {
                $sessionId = $row['id'];
                $impersonated = $row['impersonated'];

                break;
            }
        }

        abort_if($sessionId === null, 404);
        abort_if($impersonated || hash_equals($request->session()->getId(), $sessionId), 403);

        $this->deleteSession
            ->handle($sessionId);

        $this->rotateRememberToken($operator);
    }

    /**
     * Sign out every device of the operator except the current one and any
     * superadmin's impersonation session. The password must already be
     * validated as the operator's current password.
     *
     * @throws AuthenticationException
     */
    public function revokeOthers(Request $request, string $password): void
    {
        $operator = $this->operator($request);
        $guard = $this->guard();

        /** Rehashes the password, so `auth.session` also ends other sessions kept outside the table. */
        $operator->withoutActivityLog(function () use ($guard, $password): void {
            $guard->logoutOtherDevices($password);
        });

        $keep = [$request->session()->getId()];
        $rows = $this->operatorSessions
            ->handle($operator->id);

        foreach ($rows as $row) {
            if ($row['impersonated']) {
                $keep[] = $row['id'];
            }
        }

        $this->deleteOtherSessions
            ->handle($operator->id, $keep);

        $this->rotateRememberToken($operator);
    }

    /**
     * Opaque, stable identifier of a session row.
     */
    public function key(string $sessionId): string
    {
        $appKey = $this->configRepository
            ->get('app.key');

        return hash_hmac('sha256', $sessionId, is_string($appKey) ? $appKey : '');
    }

    /**
     * Laravel keeps one "remember me" token per account, so a signed-out device
     * could log straight back in with its cookie. Cycling the token voids every
     * remember cookie of the operator; the current device, if it had one, gets
     * a fresh cookie so it stays remembered.
     *
     * The guard's own cycle/queue helpers are protected, hence the bound closure.
     * The write skips the audit log: `remember_token` is hidden and the
     * revocation itself is the meaningful event.
     */
    private function rotateRememberToken(Operator $operator): void
    {
        $guard = $this->guard();

        $operator->withoutActivityLog(function (Operator $operator) use ($guard): void {
            (function () use ($operator): void {
                $this->cycleRememberToken($operator);

                if ($this->recaller()) {
                    $this->queueRecallerCookie($operator);
                }
            })->call($guard);
        });
    }

    /**
     * The operator signed in on the request.
     *
     * @throws AuthenticationException
     */
    private function operator(Request $request): Operator
    {
        $operator = $request->user();

        if (! $operator instanceof Operator) {
            throw new AuthenticationException;
        }

        return $operator;
    }

    /**
     * The session guard operators sign in through.
     */
    private function guard(): SessionGuard
    {
        $guard = $this->authFactory
            ->guard('web');

        if (! $guard instanceof SessionGuard) {
            throw new LogicException('The web guard must be a session guard.');
        }

        return $guard;
    }
}
