<?php

use App\Models\OperatorLog;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->freezeTime();
});

it('shows the passcode page', function () {
    $this->get(route('auth.passcode'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Auth::Passcode'));
});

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
