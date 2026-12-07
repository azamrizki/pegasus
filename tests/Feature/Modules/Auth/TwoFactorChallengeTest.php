<?php

use App\Models\Operator;
use App\Models\OperatorLog;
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
 * Failed sign-in rows of the operator with this reason.
 */
function challengeFailures(Operator $operator, string $reason): int
{
    return OperatorLog::query()->where('event', 'login_failed')->where('operator_id', $operator->id)->where('context->reason', $reason)->count();
}

beforeEach(function () {
    $this->freezeTime();
});

it('shows the challenge only while one is pending', function () {
    $this->get(route('auth.two-factor'))->assertRedirect(route('auth.login'));

    operatorOnChallenge();

    $this->get(route('auth.two-factor'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Auth::TwoFactor'));
});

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
