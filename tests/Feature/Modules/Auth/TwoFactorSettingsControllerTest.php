<?php

use App\Models\Operator;
use App\Models\Role;
use Inertia\Testing\AssertableInertia as Assert;
use PragmaRX\Google2FA\Google2FA;

/**
 * The current authenticator code for the operator's stored secret.
 */
function settingsOtp(Operator $operator): string
{
    return app(Google2FA::class)->getCurrentOtp((string) $operator->fresh()?->totp_secret);
}

/**
 * An operator who already confirmed 2FA.
 */
function operatorWithTwoFactor(): Operator
{
    $operator = Operator::factory()->create();
    $operator->forceFill([
        'totp_secret' => app(Google2FA::class)->generateSecretKey(),
        'totp_recovery_codes' => ['AAAAA-BBBBB', 'CCCCC-DDDDD'],
        'totp_enabled' => true,
        'totp_confirmed_at' => now(),
    ])->save();

    return $operator;
}

it('sends guests to the login page', function (string $method, string $route) {
    $this->{$method}(route($route))->assertRedirect(route('auth.login'));
})->with([
    'show' => ['get', 'settings.two-factor'],
    'enable' => ['post', 'settings.two-factor.enable'],
    'confirm' => ['post', 'settings.two-factor.confirm'],
    'cancel' => ['delete', 'settings.two-factor.cancel'],
    'disable' => ['delete', 'settings.two-factor.disable'],
]);

describe('show', function () {
    it('shows 2FA as off with nothing pending', function () {
        $this->actingAs(Operator::factory()->create())
            ->get(route('settings.two-factor'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('settings/TwoFactor')
                ->where('enabled', false)
                ->where('required', false)
                ->where('setup', null)
                ->where('recoveryCodes', null)
                ->where('recoveryCodesLeft', 0));
    });
});

describe('enable', function () {
    it('starts over with a fresh secret when enabling again before confirming', function () {
        $operator = Operator::factory()->create();
        $this->actingAs($operator)->post(route('settings.two-factor.enable'));
        $first = $operator->fresh()?->totp_secret;

        $this->post(route('settings.two-factor.enable'));

        expect($operator->fresh()?->totp_secret)->not->toBe($first);
    });

    it('does not replace a confirmed secret when enabling again', function () {
        $operator = operatorWithTwoFactor();
        $secret = $operator->totp_secret;

        $this->actingAs($operator)->post(route('settings.two-factor.enable'));

        expect($operator->fresh()?->totp_secret)->toBe($secret);
    });
});

describe('confirm', function () {
    it('enables, confirms with the first code and shows the recovery codes once', function () {
        $operator = Operator::factory()->create();

        $this->actingAs($operator)
            ->post(route('settings.two-factor.enable'))
            ->assertRedirect(route('settings.two-factor'));

        $operator->refresh();
        expect($operator->totp_secret)->not->toBeNull()
            ->and($operator->totp_confirmed_at)->toBeNull();

        $this->get(route('settings.two-factor'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('enabled', false)
                ->where('setup.secret', $operator->totp_secret)
                ->where('setup.otpauthUri', fn (string $uri) => str_starts_with($uri, 'otpauth://totp/'))
                ->missing('setup.recoveryCodes')
                ->where('recoveryCodes', null));

        $this->post(route('settings.two-factor.confirm'), ['code' => settingsOtp($operator)])
            ->assertRedirect(route('settings.two-factor'))
            ->assertSessionHas('success');

        $operator->refresh();
        expect($operator->totp_enabled)->toBeTrue()
            ->and($operator->totp_confirmed_at)->not->toBeNull();

        $this->get(route('settings.two-factor'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('enabled', true)
                ->where('setup', null)
                ->where('recoveryCodes', $operator->totp_recovery_codes)
                ->where('recoveryCodesLeft', 8));

        $this->get(route('settings.two-factor'))
            ->assertInertia(fn (Assert $page) => $page->where('recoveryCodes', null));
    });

    it('refuses a wrong confirmation code', function () {
        $operator = Operator::factory()->create();
        $this->actingAs($operator)->post(route('settings.two-factor.enable'));

        $this->post(route('settings.two-factor.confirm'), ['code' => '000000'])
            ->assertSessionHasErrors('code');

        expect($operator->fresh()?->totp_confirmed_at)->toBeNull();
    });

    it('rate-limits confirmation codes per operator and IP', function () {
        $operator = Operator::factory()->create();
        $this->actingAs($operator)->post(route('settings.two-factor.enable'));

        foreach (range(1, 10) as $attempt) {
            $this->post(route('settings.two-factor.confirm'), ['code' => '000000'])->assertSessionHasErrors('code');
        }

        $this->post(route('settings.two-factor.confirm'), ['code' => settingsOtp($operator)])->assertSessionHasErrors('code');

        expect($operator->fresh()?->totp_confirmed_at)->toBeNull();
    });
});

describe('cancel', function () {
    it('cancels an unconfirmed enrollment but never a confirmed one', function () {
        $pending = Operator::factory()->create();
        $this->actingAs($pending)->post(route('settings.two-factor.enable'));

        $this->delete(route('settings.two-factor.cancel'))->assertRedirect(route('settings.two-factor'));
        expect($pending->fresh()?->totp_secret)->toBeNull();

        $enrolled = operatorWithTwoFactor();
        $this->actingAs($enrolled)->delete(route('settings.two-factor.cancel'));
        expect($enrolled->fresh()?->totp_confirmed_at)->not->toBeNull();
    });
});

describe('disable', function () {
    it('disables 2FA with the current password', function () {
        $operator = operatorWithTwoFactor();

        $this->actingAs($operator)
            ->delete(route('settings.two-factor.disable'), ['password' => 'password'])
            ->assertRedirect(route('settings.two-factor'))
            ->assertSessionHas('success');

        $operator->refresh();
        expect($operator->totp_enabled)->toBeFalse()
            ->and($operator->totp_confirmed_at)->toBeNull()
            ->and($operator->totp_secret)->toBeNull()
            ->and($operator->totp_recovery_codes)->toBeNull();
    });

    it('refuses to disable 2FA with a wrong password', function () {
        $operator = operatorWithTwoFactor();

        $this->actingAs($operator)
            ->delete(route('settings.two-factor.disable'), ['password' => 'wrong'])
            ->assertSessionHasErrors('password');

        expect($operator->fresh()?->totp_confirmed_at)->not->toBeNull();
    });

    it('refuses to disable 2FA while a role requires it', function () {
        $operator = operatorWithTwoFactor();
        $operator->assignRole(Role::factory()->requiresTwoFactor()->create());

        $this->actingAs($operator)
            ->get(route('settings.two-factor'))
            ->assertInertia(fn (Assert $page) => $page->where('required', true));

        $this->delete(route('settings.two-factor.disable'), ['password' => 'password'])
            ->assertSessionHasErrors('password');

        expect($operator->fresh()?->totp_confirmed_at)->not->toBeNull();
    });
});
