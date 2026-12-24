<?php

namespace App\Services;

use App\Actions\Impersonation\FindOperatorForImpersonation;
use App\Models\Operator;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use LogicException;

/**
 * "Sign in as this operator": a superadmin sees the app as another operator, with that operator's
 * permissions, until it switches back or {@see self::minutes()} pass.
 *
 * The switch is not a sign-in. The session guard is pointed at the target directly (no `Login` event,
 * so no `login` audit row, no last-login stamp, no 2FA or PIN challenge), and the session keeps
 * {@see self::SESSION_KEY}: the impersonator's id, name and username, the start time and the
 * session's password hash from before the switch. The session id rotates on start and on leave; the
 * CSRF token stays, so the next request of the open page still passes. Starting and ending write the
 * `impersonated` and `impersonation_ended` audit rows under the impersonator; every row written in
 * between carries `impersonator_id` in its context ({@see ActivityLogService::log()}).
 *
 * @phpstan-type ImpersonationState array{id: int, name: string, username: string, started_at: int, password_hash: string|null}
 */
final readonly class ImpersonationService
{
    /** Session key holding the {@see ImpersonationState} while an impersonation runs. */
    public const SESSION_KEY = 'impersonation';

    /** The guard operators sign in through. */
    public const GUARD = 'web';

    /** Ended by the "Back to …" button. */
    public const REASON_LEFT = 'left';

    /** Ended because {@see self::minutes()} passed. */
    public const REASON_EXPIRED = 'expired';

    /** Ended because the operator signed out, which signs the impersonator out too. */
    public const REASON_LOGOUT = 'logout';

    public function __construct(
        private FindOperatorForImpersonation $findOperatorForImpersonation,
        private RbacService $rbacService,
        private ActivityLogService $activityLogService,
        private AuthFactory $authFactory,
        private ConfigRepository $configRepository,
        private Translator $translator,
        private DisplayTimezoneService $displayTimezoneService,
    ) {}

    /**
     * Whether the actor may sign in as the target: the actor is a superadmin, the target is somebody
     * else, not a superadmin, active, not blocked and not archived.
     */
    public function canImpersonate(Operator $actor, Operator $target): bool
    {
        $actorIsSuperAdmin = $this->rbacService
            ->isSuperAdmin($actor);

        if (! $actorIsSuperAdmin || $actor->is($target) || ! $target->active || $target->blocked || $target->trashed()) {
            return false;
        }

        $targetIsSuperAdmin = $this->rbacService
            ->isSuperAdmin($target);

        return ! $targetIsSuperAdmin;
    }

    /**
     * Sign the actor in as the operator with this id: audit it, point the guard at the target and
     * rotate the session id. No nesting: an impersonated session must switch back first.
     *
     * @throws AuthorizationException
     * @throws ModelNotFoundException<Operator>
     */
    public function start(Operator $actor, int $targetId, Request $request): Operator
    {
        $target = $this->findOperatorForImpersonation
            ->handle($targetId);

        if ($target === null) {
            throw (new ModelNotFoundException)->setModel(Operator::class, [$targetId]);
        }

        if ($this->state($request) !== null) {
            throw new AuthorizationException($this->translate('messages.impersonate.errors.nested'));
        }

        $allowed = $this->canImpersonate($actor, $target);

        if (! $allowed) {
            throw new AuthorizationException($this->translate('messages.impersonate.errors.notAllowed'));
        }

        $session = $request->session();
        $passwordHash = $session->get($this->passwordHashKey());

        $this->activityLogService
            ->log('impersonated', $target, null, null, ['minutes' => $this->minutes()], $actor->id);

        $this->switchTo($target);
        $session->put(self::SESSION_KEY, [
            'id' => $actor->id,
            'name' => $actor->fullname ?: $actor->username,
            'username' => $actor->username,
            'started_at' => now()->getTimestamp(),
            'password_hash' => is_string($passwordHash) ? $passwordHash : null,
        ]);

        /** AuthenticateSession stores the target's hash at the end of this request. */
        $session->forget([$this->passwordHashKey(), PinService::CONFIRMED_AT, PinService::LOCKED, PinService::UNLOCK_ATTEMPTS]);
        $session->migrate(true);

        return $target;
    }

    /**
     * End the impersonation and switch back to the impersonator. When the impersonator was deleted,
     * archived, blocked or deactivated meanwhile, or its password changed (the session's old hash no
     * longer matches), the session is signed out entirely instead.
     *
     * @param  self::REASON_*  $reason
     * @return bool False when the session was signed out; true when it is back on the impersonator,
     *              or was not impersonating at all.
     */
    public function leave(Request $request, string $reason = self::REASON_LEFT): bool
    {
        $state = $this->state($request);

        if ($state === null) {
            return true;
        }

        $session = $request->session();
        $target = $request->user();
        $session->forget(self::SESSION_KEY);

        $impersonator = $this->findOperatorForImpersonation
            ->handle($state['id']);

        $this->activityLogService
            ->log('impersonation_ended', $target instanceof Operator ? $target : null, null, null, ['reason' => $reason], $state['id']);

        $session->forget([PinService::CONFIRMED_AT, PinService::LOCKED, PinService::UNLOCK_ATTEMPTS]);

        if ($impersonator === null || ! $this->mayReturnTo($impersonator, $state['password_hash'])) {
            $this->signOut($request, $impersonator);

            return false;
        }

        $this->switchTo($impersonator);

        if ($state['password_hash'] !== null) {
            $session->put($this->passwordHashKey(), $state['password_hash']);
        } else {
            $session->forget($this->passwordHashKey());
        }

        $session->migrate(true);

        return true;
    }

    /**
     * Whether the session is impersonating.
     */
    public function active(Request $request): bool
    {
        return $this->state($request) !== null;
    }

    /**
     * The superadmin signed in as the current operator, or null when the session is not impersonating
     * (or the impersonator no longer exists).
     */
    public function impersonator(Request $request): ?Operator
    {
        $state = $this->state($request);

        if ($state === null) {
            return null;
        }

        return $this->findOperatorForImpersonation
            ->handle($state['id']);
    }

    /**
     * Keep an impersonation independent of the target's password: forget the password hash
     * AuthenticateSession stored for this session, so it stores the current one again instead of
     * signing the session out when the target changes its password or signs out its other devices.
     * The superadmin's own hash, kept in the state, is still checked when switching back.
     */
    public function detachFromTargetPassword(Request $request): void
    {
        if ($this->state($request) === null) {
            return;
        }

        $request->session()->forget($this->passwordHashKey());
    }

    /**
     * Whether the impersonation ran longer than {@see self::minutes()}.
     */
    public function expired(Request $request): bool
    {
        $state = $this->state($request);

        return $state !== null && now()->getTimestamp() - $state['started_at'] >= $this->minutes() * 60;
    }

    /**
     * The impersonator as shared with the page (`auth.impersonator`), or null: its display name and
     * username, the start time as ISO-8601 and, formatted by the backend, as HH:MM in the display timezone
     * (`since`).
     *
     * @return array{name: string, username: string, started_at: string, since: string}|null
     */
    public function shared(Request $request): ?array
    {
        $state = $this->state($request);

        if ($state === null) {
            return null;
        }

        $startedAt = now()->setTimestamp($state['started_at']);

        return [
            'name' => $state['name'],
            'username' => $state['username'],
            'started_at' => $startedAt->toIso8601String(),
            'since' => $this->displayTimezoneService
                ->format($startedAt, 'H:i'),
        ];
    }

    /**
     * Minutes an impersonation lasts (`auth.impersonation.minutes`, at least 1).
     */
    public function minutes(): int
    {
        $minutes = $this->configRepository
            ->get('auth.impersonation.minutes', 60);

        return max(1, is_numeric($minutes) ? (int) $minutes : 60);
    }

    /**
     * The impersonation state of the session, or null when it is not impersonating.
     *
     * @return ImpersonationState|null
     */
    private function state(Request $request): ?array
    {
        if (! $request->hasSession()) {
            return null;
        }

        $state = $request->session()->get(self::SESSION_KEY);

        if (! is_array($state) || ! is_int($state['id'] ?? null) || ! is_int($state['started_at'] ?? null)) {
            return null;
        }

        return [
            'id' => $state['id'],
            'name' => is_string($state['name'] ?? null) ? $state['name'] : '',
            'username' => is_string($state['username'] ?? null) ? $state['username'] : '',
            'started_at' => $state['started_at'],
            'password_hash' => is_string($state['password_hash'] ?? null) ? $state['password_hash'] : null,
        ];
    }

    /**
     * Whether the session may go back to the impersonator: still live, active and not blocked, and
     * its password unchanged since the switch (the check AuthenticateSession would have made).
     */
    private function mayReturnTo(Operator $impersonator, ?string $passwordHash): bool
    {
        if ($impersonator->trashed() || ! $impersonator->active || $impersonator->blocked) {
            return false;
        }

        if ($passwordHash === null) {
            return true;
        }

        $current = $impersonator->getAuthPassword();

        return hash_equals($this->guard()->hashPasswordForCookie($current), $passwordHash)
            || hash_equals($current, $passwordHash);
    }

    /**
     * Point the session guard at the operator without signing in: no `Login` event, no remember
     * cookie, no session rotation (the caller rotates it).
     */
    private function switchTo(Operator $operator): void
    {
        $guard = $this->guard();
        $guard->getSession()->put($guard->getName(), $operator->getAuthIdentifier());
        $guard->setUser($operator);
    }

    /**
     * Sign the whole session out. A still existing impersonator is signed out the normal way (its
     * `logout` row, its remember cookie dropped); without one the guard is cleared quietly.
     */
    private function signOut(Request $request, ?Operator $impersonator): void
    {
        $guard = $this->guard();

        if ($impersonator !== null) {
            $guard->setUser($impersonator);
            $guard->logout();
        } else {
            $guard->forgetUser();
            $guard->getCookieJar()->queue($guard->getCookieJar()->forget($guard->getRecallerName()));
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    /**
     * The session guard operators sign in through.
     */
    private function guard(): SessionGuard
    {
        $guard = $this->authFactory
            ->guard(self::GUARD);

        if (! $guard instanceof SessionGuard) {
            throw new LogicException('Impersonation needs the session guard.');
        }

        return $guard;
    }

    /**
     * Session key under which AuthenticateSession keeps the operator's password hash.
     */
    private function passwordHashKey(): string
    {
        return 'password_hash_'.self::GUARD;
    }

    /**
     * Translate a key for the active locale.
     */
    private function translate(string $key): string
    {
        $line = $this->translator
            ->get($key);

        return is_string($line) ? $line : $key;
    }
}
