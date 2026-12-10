<?php

use App\Models\Operator;
use App\Models\OperatorLog;
use App\Models\Role;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;
use PragmaRX\Google2FA\Google2FA;

/**
 * An operator enrolled in 2FA with two recovery codes, already past the password step.
 *
 * @return array{0: Operator, 1: string}
 */
function operatorOnChallenge(string $locale = 'en', bool $remember = false): array
{
    $secret = app(Google2FA::class)->generateSecretKey();
    $operator = Operator::factory()->create([
        'totp_secret' => $secret,
        'totp_enabled' => true,
        'totp_confirmed_at' => now(),
        'totp_recovery_codes' => ['ABCDE-FGHIJ', 'KLMNO-PQRST'],
    ]);

    test()->withSession(['locale' => $locale])
        ->post(route('auth.login.store'), ['username' => $operator->username, 'password' => 'password', 'remember' => $remember])
        ->assertRedirect(route('auth.two-factor'));

    return [$operator, $secret];
}

/**
 * An operator without an authenticator but with the PIN 123456, already past the password step.
 */
function operatorOnPinChallenge(): Operator
{
    $operator = Operator::factory()->create(['pin' => '123456']);

    test()->post(route('auth.login.store'), ['username' => $operator->username, 'password' => 'password'])
        ->assertRedirect(route('auth.two-factor'));

    return $operator;
}

/**
 * Failed sign-in rows of the operator with this reason.
 */
function challengeFailures(Operator $operator, string $reason): int
{
    return OperatorLog::query()->where('event', 'login_failed')->where('operator_id', $operator->id)->where('context->reason', $reason)->count();
}

/**
 * An operator whose role requires 2FA and who has not enrolled yet.
 */
function operatorOwingTwoFactor(): Operator
{
    return Operator::factory()->withRole(Role::factory()->requiresTwoFactor()->create()->name)->create();
}

beforeEach(function () {
    $this->freezeTime();
});

it('sends guests from the enrolment routes to the login page', function (string $method, string $route) {
    $this->{$method}(route($route))->assertRedirect(route('auth.login'));
})->with([
    'setup page' => ['get', 'auth.two-factor.setup'],
    'setup confirmation' => ['post', 'auth.two-factor.setup.store'],
]);

describe('challenge', function () {
    it('shows the challenge only while one is pending', function () {
        $this->get(route('auth.two-factor'))->assertRedirect(route('auth.login'));

        operatorOnChallenge();

        $this->get(route('auth.two-factor'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth::TwoFactor')->where('method', 'totp'));
    });

    it('asks for the PIN when the operator has no authenticator', function () {
        operatorOnPinChallenge();

        $this->get(route('auth.two-factor'))
            ->assertInertia(fn (Assert $page) => $page->component('Auth::TwoFactor')->where('method', 'pin'));
    });

    it('asks for the authenticator when the operator has both', function () {
        operatorOnChallenge();
        Operator::query()->firstOrFail()->forceFill(['pin' => '123456'])->save();

        $this->get(route('auth.two-factor'))
            ->assertInertia(fn (Assert $page) => $page->where('method', 'totp'));
    });
});

describe('verify with a PIN', function () {
    it('completes the sign-in with the PIN', function () {
        $operator = operatorOnPinChallenge();

        $this->post(route('auth.two-factor.store'), ['code' => '123456'])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($operator);
    });

    it('refuses a wrong PIN and counts it', function () {
        $operator = operatorOnPinChallenge();

        $this->post(route('auth.two-factor.store'), ['code' => '654321'])->assertSessionHasErrors(['code' => 'The PIN is incorrect.']);

        $this->assertGuest();
        expect($operator->fresh()?->login_attempt)->toBe(2)
            ->and(challengeFailures($operator, 'invalid_pin'))->toBe(1);
    });

    it('does not take the PIN from an operator who has an authenticator', function () {
        [$operator] = operatorOnChallenge();
        $operator->forceFill(['pin' => '123456'])->save();

        $this->post(route('auth.two-factor.store'), ['code' => '123456'])->assertSessionHasErrors('code');

        $this->assertGuest();
    });
});

describe('verify', function () {
    it('completes the sign-in with the current TOTP code', function () {
        [$operator, $secret] = operatorOnChallenge(remember: true);

        $this->post(route('auth.two-factor.store'), ['code' => app(Google2FA::class)->getCurrentOtp($secret)])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($operator);
        $operator->refresh();
        expect($operator->login_attempt)->toBe(0)
            ->and($operator->status)->toBe('online')
            ->and(session()->has('2fa:id'))->toBeFalse()
            ->and(OperatorLog::query()->where('event', 'login')->sole()->context['remember'] ?? null)->toBeTrue();
    });

    it('accepts a recovery code once', function () {
        [$operator] = operatorOnChallenge();

        $this->post(route('auth.two-factor.store'), ['code' => ' abcde-fghij '])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($operator);
        expect($operator->fresh()?->totp_recovery_codes)->toBe(['KLMNO-PQRST']);
    });

    it('refuses a wrong code, counts it and never stores it', function () {
        [$operator] = operatorOnChallenge();

        $this->post(route('auth.two-factor.store'), ['code' => '987654'])->assertSessionHasErrors(['code' => 'The two-factor authentication code is invalid.']);

        $this->assertGuest();
        expect($operator->fresh()?->login_attempt)->toBe(2)
            ->and(challengeFailures($operator, 'invalid_2fa'))->toBe(1)
            ->and(OperatorLog::query()->get()->toJson())->not->toContain('987654');
    });

    it('shows the wrong-code message in the session locale', function () {
        operatorOnChallenge('id');

        $this->post(route('auth.two-factor.store'), ['code' => '000000'])->assertSessionHasErrors(['code' => 'Kode autentikasi dua faktor tidak valid.']);
    });

    it('blocks the account once wrong codes pass the limit', function () {
        [$operator, $secret] = operatorOnChallenge();

        foreach (range(1, 4) as $attempt) {
            $this->post(route('auth.two-factor.store'), ['code' => '000000'])->assertSessionHasErrors('code');
        }

        expect($operator->fresh()?->blocked)->toBeFalse();

        $this->post(route('auth.two-factor.store'), ['code' => '000000'])
            ->assertRedirect(route('auth.login'))
            ->assertSessionHasErrors(['username' => 'Login attempt exceeded. Account blocked.']);

        $operator->refresh();
        expect($operator->blocked)->toBeTrue()
            ->and($operator->blocked_reason)->toBe('Login attempt exceeded')
            ->and(challengeFailures($operator, 'attempts_exceeded'))->toBe(1)
            ->and(session()->has('2fa:id'))->toBeFalse();

        $this->post(route('auth.two-factor.store'), ['code' => app(Google2FA::class)->getCurrentOtp($secret)])->assertRedirect(route('auth.login'));
        $this->assertGuest();
    });

    it('does not reset the count when the password is entered again', function () {
        [$operator] = operatorOnChallenge();

        $this->post(route('auth.two-factor.store'), ['code' => '000000']);
        $this->post(route('auth.two-factor.store'), ['code' => '000000']);
        $this->post(route('auth.login.store'), ['username' => $operator->username, 'password' => 'password'])->assertRedirect(route('auth.two-factor'));

        expect($operator->fresh()?->login_attempt)->toBe(4);
    });

    it('abandons the challenge when the operator was blocked or deactivated meanwhile', function (array $change, string $message, string $reason) {
        [$operator] = operatorOnChallenge();
        $operator->forceFill($change)->save();

        $this->post(route('auth.two-factor.store'), ['code' => 'ABCDE-FGHIJ'])
            ->assertRedirect(route('auth.login'))
            ->assertSessionHasErrors(['username' => $message]);

        $this->assertGuest();
        expect(session()->has('2fa:id'))->toBeFalse()
            ->and(challengeFailures($operator, $reason))->toBe(1)
            ->and($operator->fresh()?->totp_recovery_codes)->toBe(['ABCDE-FGHIJ', 'KLMNO-PQRST']);
    })->with([
        'blocked' => [['blocked' => true], 'Your account is blocked. Please contact administrator.', 'blocked'],
        'deactivated' => [['active' => false], 'Operator is inactive. Please contact administrator.', 'inactive'],
    ]);

    it('rate-limits codes per operator and IP with one throttled row', function () {
        [$operator, $secret] = operatorOnChallenge();
        $key = '2fa:'.$operator->id.'|127.0.0.1';

        foreach (range(1, 10) as $hit) {
            RateLimiter::hit($key, 60);
        }

        $code = app(Google2FA::class)->getCurrentOtp($secret);
        $this->post(route('auth.two-factor.store'), ['code' => $code])->assertSessionHasErrors(['code' => __('auth.throttle', ['seconds' => 60])]);
        $this->post(route('auth.two-factor.store'), ['code' => $code])->assertSessionHasErrors(['code' => __('auth.throttle', ['seconds' => 60])]);

        $this->assertGuest();
        expect(challengeFailures($operator, 'throttled'))->toBe(1)
            ->and($operator->fresh()?->login_attempt)->toBe(1);

        RateLimiter::clear($key);
        $this->post(route('auth.two-factor.store'), ['code' => $code])->assertRedirect(route('home'));

        expect(RateLimiter::attempts($key))->toBe(0);
    });
});

describe('setup', function () {
    it('locks an operator of a 2FA role out of the dashboard until they enroll', function () {
        $this->actingAs(operatorOwingTwoFactor())
            ->get(route('home'))
            ->assertRedirect(route('auth.two-factor.setup'));
    });

    it('starts the enrollment and keeps it across reloads', function () {
        $operator = operatorOwingTwoFactor();

        $first = $this->actingAs($operator)->get(route('auth.two-factor.setup'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth::TwoFactorSetup')
                ->where('otpauthUri', fn (string $uri) => str_starts_with($uri, 'otpauth://totp/'))
                ->has('recoveryCodes', 8))
            ->inertiaProps();

        $operator->refresh();
        expect($operator->totp_secret)->toBe($first['secret'])
            ->and($operator->totp_recovery_codes)->toBe($first['recoveryCodes'])
            ->and($operator->totp_enabled)->toBeFalse()
            ->and($operator->totp_confirmed_at)->toBeNull();

        $this->get(route('auth.two-factor.setup'))->assertInertia(fn (Assert $page) => $page->where('secret', $first['secret']));
    });
});

describe('confirm', function () {
    it('confirms the enrollment with the first code and lifts the gate', function () {
        $operator = operatorOwingTwoFactor();
        $this->actingAs($operator)->get(route('auth.two-factor.setup'));
        $secret = (string) $operator->fresh()?->totp_secret;

        $this->post(route('auth.two-factor.setup.store'), ['code' => app(Google2FA::class)->getCurrentOtp($secret)])
            ->assertRedirect(route('home'))
            ->assertSessionHas('success');

        $operator->refresh();
        expect($operator->totp_enabled)->toBeTrue()
            ->and($operator->totp_confirmed_at)->not->toBeNull();

        $this->get(route('home'))->assertOk();
        $this->get(route('auth.two-factor.setup'))->assertRedirect(route('home'));
    });

    it('refuses a wrong confirmation code in the session locale', function () {
        $operator = operatorOwingTwoFactor();
        $this->actingAs($operator)->withSession(['locale' => 'id'])->get(route('auth.two-factor.setup'));

        $this->post(route('auth.two-factor.setup.store'), ['code' => '000000'])
            ->assertSessionHasErrors(['code' => 'Kode autentikasi dua faktor tidak valid.']);

        expect($operator->fresh()?->totp_confirmed_at)->toBeNull();
    });
});
