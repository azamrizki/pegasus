<?php

use App\Models\Operator;
use App\Models\OperatorLog;
use App\Models\Role;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Post the sign-up form; `$overrides` replaces fields of a valid payload.
 *
 * @param  array<string, mixed>  $overrides
 */
function attemptRegister(array $overrides = []): TestResponse
{
    return test()->post(route('auth.register.store'), [
        'name' => 'Jane Doe',
        'username' => 'jane',
        'email' => 'jane@example.com',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
        ...$overrides,
    ]);
}

beforeEach(function () {
    Role::findOrCreate('operator');
    config(['auth.registration.enabled' => true, 'auth.registration.role' => 'operator']);
});

describe('create', function () {
    it('shows the sign-up page while registration is open', function () {
        $this->get(route('auth.register'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth::Register'));
    });

    it('answers 404 while registration is closed', function () {
        config(['auth.registration.enabled' => false]);

        $this->get(route('auth.register'))->assertNotFound();
        attemptRegister()->assertNotFound();

        expect(Operator::query()->count())->toBe(0);
    });

    it('sends signed-in operators away', function () {
        $this->actingAs(Operator::factory()->create())
            ->get(route('auth.register'))
            ->assertRedirect(route('home'));
    });
});

describe('store', function () {
    it('creates an active operator with the sign-up role, signs it in and audits it', function () {
        attemptRegister(['username' => 'Jane'])->assertRedirect(route('home'));

        $operator = Operator::query()->where('username', 'jane')->firstOrFail();

        $this->assertAuthenticatedAs($operator);
        expect($operator->fullname)->toBe('Jane Doe')
            ->and($operator->email)->toBe('jane@example.com')
            ->and($operator->active)->toBeTrue()
            ->and($operator->getRoleNames()->all())->toBe(['operator'])
            ->and(OperatorLog::query()->where('event', 'registered')->where('operator_id', $operator->id)->count())->toBe(1)
            ->and(OperatorLog::query()->where('event', 'login')->where('operator_id', $operator->id)->count())->toBe(1);
    });

    it('gives the role configured in auth.registration.role', function () {
        Role::findOrCreate('member');
        config(['auth.registration.role' => 'member']);

        attemptRegister()->assertRedirect(route('home'));

        expect(Operator::query()->where('username', 'jane')->firstOrFail()->getRoleNames()->all())->toBe(['member']);
    });

    it('rejects an invalid sign-up', function (array $overrides, string $field) {
        attemptRegister($overrides)->assertSessionHasErrors($field);

        $this->assertGuest();
        expect(Operator::query()->count())->toBe(0);
    })->with([
        'missing name' => [['name' => ''], 'name'],
        'short username' => [['username' => 'ab'], 'username'],
        'username with spaces' => [['username' => 'jane doe'], 'username'],
        'invalid email' => [['email' => 'not-an-email'], 'email'],
        'short password' => [['password' => '123', 'password_confirmation' => '123'], 'password'],
        'unconfirmed password' => [['password_confirmation' => 'different'], 'password'],
    ]);

    it('rejects a username or email already taken', function (array $existing, array $overrides, string $field) {
        Operator::factory()->create($existing);

        attemptRegister($overrides)->assertSessionHasErrors($field);

        $this->assertGuest();
        expect(Operator::query()->count())->toBe(1);
    })->with([
        'username' => [['username' => 'jane'], ['username' => 'JANE'], 'username'],
        'email' => [['email' => 'jane@example.com'], [], 'email'],
    ]);

    it('answers a Precognition request for one field without creating anything', function () {
        Operator::factory()->create(['username' => 'jane']);

        $this->withHeaders(['Precognition' => 'true', 'Precognition-Validate-Only' => 'username'])
            ->postJson(route('auth.register.store'), ['username' => 'jane'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('username');

        expect(Operator::query()->count())->toBe(1);
    });
});
