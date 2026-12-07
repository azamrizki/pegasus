<?php

use App\Models\Operator;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

it('shows the password page', function () {
    $this->actingAs(Operator::factory()->create())
        ->get(route('settings.password'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('settings/Password'));
});

it('changes the password and keeps the operator signed in', function () {
    $operator = Operator::factory()->create();

    $this->actingAs($operator)
        ->from(route('settings.password'))
        ->put(route('settings.password.update'), [
            'current_password' => 'password',
            'password' => 'N3w-Passw0rd!long',
            'password_confirmation' => 'N3w-Passw0rd!long',
        ])
        ->assertRedirect(route('settings.password'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    expect(Hash::check('N3w-Passw0rd!long', (string) $operator->fresh()?->password))->toBeTrue();

    $this->get(route('settings.password'))->assertOk();
});

it('refuses a wrong current password or a mismatched confirmation', function (array $payload, string $field) {
    $operator = Operator::factory()->create();

    $this->actingAs($operator)
        ->put(route('settings.password.update'), $payload)
        ->assertSessionHasErrors($field);

    expect(Hash::check('password', (string) $operator->fresh()?->password))->toBeTrue();
})->with([
    'wrong current password' => [['current_password' => 'wrong', 'password' => 'secret-123', 'password_confirmation' => 'secret-123'], 'current_password'],
    'mismatched confirmation' => [['current_password' => 'password', 'password' => 'secret-123', 'password_confirmation' => 'other-123'], 'password'],
    'missing new password' => [['current_password' => 'password'], 'password'],
]);
