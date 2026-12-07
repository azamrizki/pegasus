<?php

use App\Models\Operator;
use App\Models\Role;
use Illuminate\Support\Facades\Hash;

it('creates a superadmin from the options', function () {
    Role::findOrCreate('superadmin');

    $this->artisan('operator:create', [
        '--fullname' => 'Root User',
        '--username' => 'Root',
        '--email' => 'root@example.com',
        '--password' => 'secret123',
    ])
        ->expectsQuestion('Role', 'superadmin')
        ->expectsOutputToContain('Operator created: Root User (root)')
        ->assertSuccessful();

    $operator = Operator::query()->where('username', 'root')->firstOrFail();

    expect(Hash::check('secret123', $operator->password))->toBeTrue()
        ->and($operator->active)->toBeTrue()
        ->and($operator->getRoleNames()->all())->toBe(['superadmin']);
});

it('asks for every value not given as an option', function () {
    Role::findOrCreate('viewer');

    $this->artisan('operator:create')
        ->expectsQuestion('Full name', 'Jane Doe')
        ->expectsQuestion('Username', 'jane')
        ->expectsQuestion('Email (optional)', '')
        ->expectsQuestion('Password', 'secret123')
        ->expectsQuestion('Role', 'viewer')
        ->assertSuccessful();

    $operator = Operator::query()->where('username', 'jane')->firstOrFail();

    expect($operator->email)->toBeNull()
        ->and($operator->getRoleNames()->all())->toBe(['viewer']);
});

it('fails without creating anything when a value is invalid', function (array $options) {
    Role::findOrCreate('superadmin');
    Operator::factory()->create(['username' => 'taken']);

    $this->artisan('operator:create', [
        '--fullname' => 'Someone',
        '--username' => 'someone',
        '--password' => 'secret123',
        '--email' => 'someone@example.com',
        '--role' => 'superadmin',
        ...$options,
    ])->assertFailed();

    expect(Operator::query()->where('username', 'someone')->exists())->toBeFalse();
})->with([
    'taken username' => [['--username' => 'Taken']],
    'short password' => [['--password' => '123']],
    'unknown role' => [['--role' => 'ghost']],
]);
