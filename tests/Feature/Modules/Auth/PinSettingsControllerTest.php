<?php

use App\Models\Operator;
use App\Services\PinService;
use App\Services\PreferenceService;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

it('sends guests to the login page', function (string $method, string $route) {
    $this->{$method}(route($route))->assertRedirect(route('auth.login'));
})->with([
    'show' => ['get', 'settings.pin'],
    'update' => ['put', 'settings.pin.update'],
    'destroy' => ['delete', 'settings.pin.destroy'],
    'lock after' => ['put', 'settings.pin.lock-after'],
]);

describe('show', function () {
    it('shows whether a PIN is set and the auto-lock choice', function () {
        $operator = Operator::factory()->create(['pin' => '123456']);
        app(PreferenceService::class)->set($operator, PinService::LOCK_AFTER, '15');

        $this->actingAs($operator)
            ->get(route('settings.pin'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('settings/Pin')
                ->where('hasPin', true)
                ->where('lockAfter', 15)
                ->where('lockAfterOptions', PinService::LOCK_AFTER_OPTIONS));
    });
});

describe('update', function () {
    it('sets the PIN hashed after checking the password', function () {
        $operator = Operator::factory()->create();

        $this->actingAs($operator)
            ->put(route('settings.pin.update'), ['current_password' => 'password', 'pin' => '246810', 'pin_confirmation' => '246810'])
            ->assertRedirect(route('settings.pin'))
            ->assertSessionHas('success', 'PIN saved.');

        $pin = (string) $operator->fresh()?->pin;
        expect($pin)->not->toBe('246810')
            ->and(Hash::check('246810', $pin))->toBeTrue();
    });

    it('refuses invalid input', function (array $input, string $field) {
        $operator = Operator::factory()->create();

        $this->actingAs($operator)
            ->put(route('settings.pin.update'), $input + ['current_password' => 'password', 'pin' => '246810', 'pin_confirmation' => '246810'])
            ->assertSessionHasErrors($field);

        expect($operator->fresh()?->pin)->toBeNull();
    })->with([
        'wrong password' => [['current_password' => 'nope'], 'current_password'],
        'five digits' => [['pin' => '24681', 'pin_confirmation' => '24681'], 'pin'],
        'letters' => [['pin' => 'abcdef', 'pin_confirmation' => 'abcdef'], 'pin'],
        'confirmation differs' => [['pin_confirmation' => '111111'], 'pin'],
    ]);
});

describe('destroy', function () {
    it('removes the PIN after checking the password', function () {
        $operator = Operator::factory()->create(['pin' => '123456']);

        $this->actingAs($operator)
            ->delete(route('settings.pin.destroy'), ['password' => 'nope'])
            ->assertSessionHasErrors('password');

        expect($operator->fresh()?->pin)->not->toBeNull();

        $this->delete(route('settings.pin.destroy'), ['password' => 'password'])
            ->assertRedirect(route('settings.pin'))
            ->assertSessionHas('success', 'PIN removed.');

        expect($operator->fresh()?->pin)->toBeNull();
    });
});

describe('lockAfter', function () {
    it('stores one of the allowed delays', function () {
        $operator = Operator::factory()->create(['pin' => '123456']);

        $this->actingAs($operator)
            ->put(route('settings.pin.lock-after'), ['lock_after' => 30])
            ->assertRedirect(route('settings.pin'));

        expect(app(PinService::class)->lockAfter($operator))->toBe(30);

        $this->put(route('settings.pin.lock-after'), ['lock_after' => 7])->assertSessionHasErrors('lock_after');
    });
});
