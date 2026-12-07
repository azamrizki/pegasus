<?php

use App\Models\Operator;
use App\Models\OperatorLog;
use Inertia\Testing\AssertableInertia as Assert;

it('shows the profile page under the settings header', function () {
    $this->actingAs(Operator::factory()->create())
        ->get(route('settings.profile'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('settings/Profile')
            ->where('canDeleteAccount', true)
            ->where('pageHeader.icon', 'tabler:settings'));
});

it('redirects /settings to the profile page', function () {
    $this->actingAs(Operator::factory()->create())
        ->get('/settings')
        ->assertRedirect('/settings/profile');
});

it('updates the profile and audits the change', function () {
    $operator = Operator::factory()->create(['username' => 'jane']);

    $this->actingAs($operator)
        ->from(route('settings.profile'))
        ->put(route('settings.profile.update'), [
            'fullname' => '  Jane Doe ',
            'email' => 'jane@example.com',
            'phone' => '',
            'username' => 'hijack',
        ])
        ->assertRedirect(route('settings.profile'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    $operator->refresh();
    expect($operator->fullname)->toBe('Jane Doe')
        ->and($operator->email)->toBe('jane@example.com')
        ->and($operator->phone)->toBeNull()
        ->and($operator->username)->toBe('jane')
        ->and(OperatorLog::query()->where('event', 'updated')->where('subject_id', $operator->id)->exists())->toBeTrue();
});

it('keeps the operator\'s own email valid and refuses another operator\'s', function () {
    $operator = Operator::factory()->create(['email' => 'me@example.com']);
    Operator::factory()->create(['email' => 'taken@example.com']);

    $this->actingAs($operator)
        ->put(route('settings.profile.update'), ['fullname' => 'Me', 'email' => 'me@example.com'])
        ->assertSessionHasNoErrors();

    $this->put(route('settings.profile.update'), ['fullname' => 'Me', 'email' => 'taken@example.com'])
        ->assertSessionHasErrors('email');

    expect($operator->fresh()?->email)->toBe('me@example.com');
});

it('validates the profile form', function (array $payload, string $field) {
    $this->actingAs(Operator::factory()->create())
        ->put(route('settings.profile.update'), $payload)
        ->assertSessionHasErrors($field);
})->with([
    'missing name' => [['fullname' => ''], 'fullname'],
    'name too short' => [['fullname' => 'J'], 'fullname'],
    'invalid email' => [['fullname' => 'Jane', 'email' => 'not-an-email'], 'email'],
    'phone too long' => [['fullname' => 'Jane', 'phone' => str_repeat('1', 26)], 'phone'],
]);

it('deletes the operator\'s own account with the password and signs them out', function () {
    $operator = Operator::factory()->create();

    $this->actingAs($operator)
        ->delete(route('settings.account.destroy'), ['password' => 'password'])
        ->assertRedirect(route('auth.login'))
        ->assertSessionHas('success');

    $this->assertGuest();
    expect($operator->fresh()?->trashed())->toBeTrue();
});

it('refuses to delete the account with a wrong password', function () {
    $operator = Operator::factory()->create();

    $this->actingAs($operator)
        ->delete(route('settings.account.destroy'), ['password' => 'wrong'])
        ->assertSessionHasErrors('password');

    $this->assertAuthenticatedAs($operator);
    expect($operator->fresh()?->trashed())->toBeFalse();
});

it('refuses to delete a protected account', function () {
    $operator = Operator::factory()->create(['can_delete' => false]);

    $this->actingAs($operator)
        ->get(route('settings.profile'))
        ->assertInertia(fn (Assert $page) => $page->where('canDeleteAccount', false));

    $this->delete(route('settings.account.destroy'), ['password' => 'password'])
        ->assertSessionHasErrors('password');

    $this->assertAuthenticatedAs($operator);
    expect($operator->fresh()?->trashed())->toBeFalse();
});

it('sends guests to the login page', function (string $method, string $route) {
    $this->{$method}(route($route))->assertRedirect(route('auth.login'));
})->with([
    ['get', 'settings.profile'],
    ['put', 'settings.profile.update'],
    ['delete', 'settings.account.destroy'],
    ['get', 'settings.password'],
    ['put', 'settings.password.update'],
    ['get', 'settings.preferences.edit'],
    ['put', 'settings.preferences'],
    ['get', 'settings.sessions'],
    ['delete', 'settings.sessions.destroy-others'],
]);
