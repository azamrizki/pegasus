<?php

use App\Models\Operator;
use App\Models\Role;
use Inertia\Testing\AssertableInertia as Assert;
use PragmaRX\Google2FA\Google2FA;

/**
 * An operator whose role requires 2FA and who has not enrolled yet.
 */
function operatorOwingTwoFactor(): Operator
{
    return Operator::factory()->withRole(Role::factory()->requiresTwoFactor()->create()->name)->create();
}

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

it('requires a signed-in operator', function () {
    $this->get(route('auth.two-factor.setup'))->assertRedirect(route('auth.login'));
    $this->post(route('auth.two-factor.setup.store'), ['code' => '000000'])->assertRedirect(route('auth.login'));
});
