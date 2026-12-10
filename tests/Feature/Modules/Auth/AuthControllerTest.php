<?php

use App\Models\Operator;
use App\Models\OperatorLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use PragmaRX\Google2FA\Google2FA;

/**
 * Post the login form.
 *
 * @param  array<string, mixed>  $extra
 */
function attemptLogin(string $username, string $password = 'password', array $extra = []): TestResponse
{
    return test()->post(route('auth.login.store'), ['username' => $username, 'password' => $password] + $extra);
}

/**
 * Audit rows of one event, optionally for one operator.
 *
 * @return list<OperatorLog>
 */
function loginLogs(string $event, ?int $operatorId = null): array
{
    return OperatorLog::query()->where('event', $event)->when($operatorId, fn ($query) => $query->where('operator_id', $operatorId))->get()->all();
}

beforeEach(function () {
    $this->freezeTime();
});

describe('showLogin', function () {
    it('shows the login page to guests', function () {
        $this->get(route('auth.login'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth::Login'));
    });

    it('offers the sign-up link only while registration is open', function (bool $enabled) {
        config(['auth.registration.enabled' => $enabled]);

        $this->get(route('auth.login'))
            ->assertInertia(fn (Assert $page) => $page->where('canRegister', $enabled));
    })->with([true, false]);

    it('sends signed-in operators away from the login page', function () {
        $this->actingAs(Operator::factory()->create())
            ->get(route('auth.login'))
            ->assertRedirect(route('home'));
    });
});

describe('login', function () {
    it('signs in with a username, resets the counter and writes one login row', function () {
        $operator = Operator::factory()->create(['login_attempt' => 2]);

        attemptLogin(strtoupper($operator->username))->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($operator);
        $operator->refresh();
        expect($operator->login_attempt)->toBe(0)
            ->and($operator->last_login?->toDateTimeString())->toBe(now()->toDateTimeString())
            ->and($operator->status)->toBe('online')
            ->and(loginLogs('login', $operator->id))->toHaveCount(1)
            ->and(loginLogs('login_failed'))->toBeEmpty();
    });

    it('returns to the page the guest wanted', function () {
        $operator = Operator::factory()->create();

        $this->get(route('changelog'))->assertRedirect(route('auth.login'));

        attemptLogin($operator->username)->assertRedirect(route('changelog'));
    });

    it('records the remember choice on the login row', function () {
        $operator = Operator::factory()->create();

        attemptLogin($operator->username, extra: ['remember' => true]);

        expect(loginLogs('login', $operator->id)[0]->context['remember'] ?? null)->toBeTrue();
    });

    it('refuses a sign-in and logs the reason', function (Closure $operator, string $password, string $field, string $message, string $reason) {
        $operator = $operator();

        attemptLogin($operator->username, $password)->assertSessionHasErrors([$field => $message]);

        $this->assertGuest();
        $rows = loginLogs('login_failed');
        expect($rows)->toHaveCount(1)
            ->and($rows[0]->operator_id)->toBe($operator->id)
            ->and($rows[0]->context)->toMatchArray(['reason' => $reason, 'username' => $operator->username])
            ->and(loginLogs('login'))->toBeEmpty();
    })->with([
        'wrong password' => [fn () => Operator::factory()->create(), 'nope', 'password', 'Invalid credentials. Attempts: 1', 'invalid_password'],
        'blocked' => [fn () => Operator::factory()->blocked()->create(), 'password', 'username', 'Your account is blocked. Please contact administrator.', 'blocked'],
        'inactive' => [fn () => Operator::factory()->inactive()->create(), 'password', 'username', 'Operator is inactive. Please contact administrator.', 'inactive'],
        'over the limit' => [fn () => Operator::factory()->create(['login_attempt' => Operator::MAX_LOGIN_ATTEMPTS]), 'password', 'username', 'Login attempt exceeded. Account blocked.', 'attempts_exceeded'],
    ]);

    it('refuses an unknown username without an audit row', function () {
        attemptLogin('ghost', 'secret-password')->assertSessionHasErrors(['username' => 'The provided credentials were not found.']);

        expect(OperatorLog::query()->count())->toBe(0);
    });

    it('blocks the account on the sixth wrong password', function () {
        $operator = Operator::factory()->create();

        foreach (range(1, 5) as $attempt) {
            attemptLogin($operator->username, 'nope')->assertSessionHasErrors(['password' => "Invalid credentials. Attempts: {$attempt}"]);
        }

        attemptLogin($operator->username, 'nope')->assertSessionHasErrors(['username' => 'Login attempt exceeded. Account blocked.']);

        $operator->refresh();
        expect($operator->blocked)->toBeTrue()
            ->and($operator->blocked_reason)->toBe('Login attempt exceeded')
            ->and($operator->login_attempt)->toBe(6);
    });

    it('shows the rejections in the session locale', function () {
        $operator = Operator::factory()->create();

        $this->withSession(['locale' => 'id']);

        attemptLogin($operator->username, 'wrong')->assertSessionHasErrors(['password' => 'Identitas tidak valid. Percobaan: 1']);
        attemptLogin('ghost', 'wrong')->assertSessionHasErrors(['username' => 'Identitas yang dimasukkan tidak ditemukan.']);
    });

    it('holds an operator enrolled in 2FA at the challenge without signing in', function () {
        $operator = Operator::factory()->create(['login_attempt' => 2, 'totp_secret' => app(Google2FA::class)->generateSecretKey(), 'totp_enabled' => true, 'totp_confirmed_at' => now()]);

        attemptLogin($operator->username, extra: ['remember' => true])->assertRedirect(route('auth.two-factor'));

        $this->assertGuest();
        $operator->refresh();
        expect($operator->login_attempt)->toBe(3)
            ->and($operator->last_login)->toBeNull()
            ->and(session('2fa:id'))->toBe($operator->id)
            ->and(session('2fa:remember'))->toBeTrue()
            ->and(loginLogs('login'))->toBeEmpty();
    });

    it('upgrades an outdated password hash only after a correct password', function (string $password, bool $rehashed) {
        $operator = Operator::factory()->create();
        $outdated = password_hash('password', PASSWORD_BCRYPT, ['cost' => 4]);
        Operator::query()->whereKey($operator->id)->toBase()->update(['password' => $outdated]);
        config(['hashing.bcrypt.rounds' => 10]);
        app('hash')->forgetDrivers();

        attemptLogin($operator->username, $password);

        $stored = $operator->fresh()?->password;
        expect($stored !== $outdated)->toBe($rehashed);
    })->with([
        'correct password' => ['password', true],
        'wrong password' => ['wrong-password', false],
    ]);

    it('never stores the submitted password', function () {
        $operator = Operator::factory()->create();

        attemptLogin($operator->username, 'hunter2-wrong');
        attemptLogin('ghost', 'hunter2-wrong');

        expect(OperatorLog::query()->get()->toJson())->not->toContain('hunter2-wrong');
    });

    it('refuses the eleventh attempt even with the right password, without counting it', function () {
        $operator = Operator::factory()->create();
        $key = 'login:'.strtolower($operator->username).'|127.0.0.1';

        foreach (range(1, 10) as $hit) {
            RateLimiter::hit($key, 60);
        }

        attemptLogin($operator->username)->assertSessionHasErrors(['username' => __('auth.throttle', ['seconds' => 60])]);

        $this->assertGuest();
        expect($operator->fresh()?->login_attempt)->toBe(0)
            ->and(OperatorLog::query()->where('context->reason', 'throttled')->count())->toBe(1);

        $this->postJson(route('auth.login.store'), ['username' => $operator->username, 'password' => 'password'])
            ->assertTooManyRequests()
            ->assertJsonValidationErrors('username');
    });

    it('writes exactly one throttled row for a burst of attempts', function () {
        $operator = Operator::factory()->create();

        foreach (range(1, 15) as $attempt) {
            attemptLogin($operator->username, 'nope');
        }

        $reasons = collect(loginLogs('login_failed', $operator->id))->countBy(fn (OperatorLog $log) => $log->context['reason'] ?? null)->all();
        expect($reasons)->toBe(['invalid_password' => 5, 'attempts_exceeded' => 1, 'blocked' => 4, 'throttled' => 1]);
    });

    it('rate-limits each username and IP pair on its own', function () {
        $operator = Operator::factory()->create();
        $other = Operator::factory()->create();

        foreach (range(1, 10) as $hit) {
            RateLimiter::hit('login:'.strtolower($operator->username).'|127.0.0.1', 60);
        }

        attemptLogin($other->username)->assertRedirect(route('home'));
        $this->post(route('auth.logout'));

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2']);
        attemptLogin($operator->username)->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($operator);
    });

    it('clears the limit after a correct password', function () {
        $operator = Operator::factory()->create();
        $key = 'login:'.strtolower($operator->username).'|127.0.0.1';

        attemptLogin($operator->username, 'nope');
        attemptLogin($operator->username, 'nope');
        expect(RateLimiter::attempts($key))->toBe(2);

        attemptLogin($operator->username)->assertRedirect(route('home'));

        expect(RateLimiter::attempts($key))->toBe(0);
    });

    it('does not use up the allowance on Precognition requests', function () {
        $operator = Operator::factory()->create();

        foreach (range(1, 20) as $request) {
            $this->withHeaders(['Precognition' => 'true'])
                ->post(route('auth.login.store'), ['username' => $operator->username, 'password' => 'nope'])
                ->assertNoContent();
        }

        expect(RateLimiter::attempts('login:'.strtolower($operator->username).'|127.0.0.1'))->toBe(0)
            ->and($operator->fresh()?->login_attempt)->toBe(0);

        $this->flushHeaders();
        attemptLogin($operator->username)->assertRedirect(route('home'));
    });

    it('rejects a form without username and password', function () {
        $this->post(route('auth.login.store'), [])->assertSessionHasErrors(['username', 'password']);
    });

    it('does not count a session restored from the remember cookie as a new sign-in', function () {
        $operator = Operator::factory()->create(['remember_token' => 'remember-token-1234567890']);
        $recaller = $operator->id.'|remember-token-1234567890|'.Auth::guard('web')->hashPasswordForCookie($operator->getAuthPassword());

        $this->withCookie(Auth::guard('web')->getRecallerName(), $recaller)->get(route('home'))->assertOk();

        expect(Auth::guard('web')->viaRemember())->toBeTrue()
            ->and(loginLogs('login'))->toBeEmpty();
    });
});

describe('logout', function () {
    it('signs out, marks the operator offline and writes one logout row', function () {
        $operator = Operator::factory()->create();

        attemptLogin($operator->username);
        $this->post(route('auth.logout'))->assertRedirect(route('auth.login'));

        $this->assertGuest();
        expect($operator->fresh()?->status)->toBe('offline')
            ->and(loginLogs('logout', $operator->id))->toHaveCount(1);
    });
});

describe('showPasscode', function () {
    it('shows the passcode page', function () {
        $this->get(route('auth.passcode'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth::Passcode'));
    });
});

describe('passcode', function () {
    it('refuses every passcode while none is configured', function () {
        $this->post(route('auth.passcode.store'), ['passcode' => 'anything'])
            ->assertSessionHasErrors(['passcode' => __('messages.auth.passcode.invalid')]);

        expect(session()->has('passcode'))->toBeFalse();
    });

    it('accepts the configured passcode and continues to the login form', function () {
        config(['auth.passcode' => 'open-sesame']);

        $this->post(route('auth.passcode.store'), ['passcode' => 'open-sesame'])->assertRedirect(route('auth.login'));

        expect(session('passcode'))->toBeTrue();
    });

    it('rate-limits passcodes per IP without audit rows', function () {
        config(['auth.passcode' => 'open-sesame']);

        foreach (range(1, 5) as $attempt) {
            $this->post(route('auth.passcode.store'), ['passcode' => 'wrong'])->assertSessionHasErrors(['passcode' => __('messages.auth.passcode.invalid')]);
        }

        $this->post(route('auth.passcode.store'), ['passcode' => 'open-sesame'])->assertSessionHasErrors(['passcode' => __('auth.throttle', ['seconds' => 60])]);

        expect(session()->has('passcode'))->toBeFalse()
            ->and(OperatorLog::query()->count())->toBe(0);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
            ->post(route('auth.passcode.store'), ['passcode' => 'open-sesame'])
            ->assertRedirect(route('auth.login'));
    });
});
