<?php

use App\Models\Operator;
use App\Services\PinService;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A signed-in operator who set the PIN 123456.
 */
function operatorWithPin(): Operator
{
    $operator = Operator::factory()->create(['pin' => '123456']);
    test()->actingAs($operator);

    return $operator;
}

it('sends guests to the login page', function (string $method, string $route) {
    $this->{$method}(route($route))->assertRedirect(route('auth.login'));
})->with([
    'confirm' => ['post', 'auth.pin.confirm'],
    'lock screen' => ['get', 'auth.lock'],
    'lock' => ['post', 'auth.lock.store'],
    'unlock' => ['post', 'auth.lock.unlock'],
]);

describe('confirm', function () {
    it('accepts the right PIN and stamps the session', function () {
        operatorWithPin();

        $this->postJson(route('auth.pin.confirm'), ['pin' => '123456'])->assertNoContent();

        expect(session(PinService::CONFIRMED_AT))->toBeInt();
    });

    it('refuses a wrong or malformed PIN', function (string $pin, string $message) {
        operatorWithPin();

        $this->postJson(route('auth.pin.confirm'), ['pin' => $pin])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pin' => $message]);

        expect(session()->has(PinService::CONFIRMED_AT))->toBeFalse();
    })->with([
        'wrong' => ['654321', 'The PIN is incorrect.'],
        'too short' => ['1234', 'must be 6 digits'],
        'not digits' => ['12345a', 'must be 6 digits'],
    ]);

    it('rate-limits wrong PINs per operator and IP', function () {
        operatorWithPin();

        foreach (range(1, 5) as $attempt) {
            $this->postJson(route('auth.pin.confirm'), ['pin' => '000000'])->assertUnprocessable();
        }

        $this->postJson(route('auth.pin.confirm'), ['pin' => '123456'])->assertTooManyRequests();
    });
});

describe('lock', function () {
    it('locks the screen and remembers the page to return to', function () {
        operatorWithPin();

        $this->post(route('auth.lock.store'), ['url' => '/operator?page=2'])->assertRedirect(route('auth.lock'));

        expect(session(PinService::LOCKED))->toBeTrue()
            ->and(session('url.intended'))->toBe('/operator?page=2');
    });

    it('refuses an operator without a PIN', function () {
        $this->actingAs(Operator::factory()->create())
            ->from('/operator')
            ->post(route('auth.lock.store'))
            ->assertRedirect('/operator')
            ->assertSessionHas('error', 'Set a PIN in Settings to lock the screen.');

        expect(session()->has(PinService::LOCKED))->toBeFalse();
    });

    it('locks in place for the overlay of an open page', function () {
        operatorWithPin();

        $this->postJson(route('auth.lock.store'))->assertNoContent();

        expect(session(PinService::LOCKED))->toBeTrue();
    });

    it('refuses the overlay of an operator without a PIN', function () {
        $this->actingAs(Operator::factory()->create())
            ->postJson(route('auth.lock.store'))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Set a PIN in Settings to lock the screen.');

        expect(session()->has(PinService::LOCKED))->toBeFalse();
    });

    it('refuses a return address off this site', function (string $url) {
        operatorWithPin();

        $this->post(route('auth.lock.store'), ['url' => $url])->assertSessionHasErrors('url');
    })->with([
        'absolute' => ['https://evil.test/'],
        'protocol relative' => ['//evil.test/'],
        'backslash' => ['/\\evil.test/'],
    ]);
});

describe('show', function () {
    it('shows the lock screen only while locked', function () {
        operatorWithPin();

        $this->get(route('auth.lock'))->assertRedirect(route('home'));

        $this->withSession([PinService::LOCKED => true])
            ->get(route('auth.lock'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth::Lock'));
    });
});

describe('unlock', function () {
    it('unlocks with the right PIN and returns to the remembered page', function () {
        operatorWithPin();
        $this->withSession([PinService::LOCKED => true, 'url.intended' => '/operator']);

        $this->post(route('auth.lock.unlock'), ['pin' => '123456'])->assertRedirect('/operator');

        expect(session()->has(PinService::LOCKED))->toBeFalse();
    });

    it('counts wrong PINs and signs the operator out on the last one', function () {
        operatorWithPin();
        $this->withSession([PinService::LOCKED => true]);

        foreach (range(1, 4) as $attempt) {
            $this->post(route('auth.lock.unlock'), ['pin' => '000000'])
                ->assertSessionHasErrors(['pin' => 'The PIN is incorrect. '.(5 - $attempt).' attempts left before you are signed out.']);
        }

        $this->assertAuthenticated();

        $this->post(route('auth.lock.unlock'), ['pin' => '000000'])
            ->assertRedirect(route('auth.login'))
            ->assertSessionHasErrors(['username' => 'Too many wrong PINs. You were signed out.']);

        $this->assertGuest();
    });

    it('unlocks the overlay and tells where to go on', function () {
        operatorWithPin();
        $this->withSession([PinService::LOCKED => true, 'url.intended' => '/operator']);

        $this->postJson(route('auth.lock.unlock'), ['pin' => '123456'])
            ->assertOk()
            ->assertJsonPath('redirect', url('/operator'));

        expect(session()->has(PinService::LOCKED))->toBeFalse();
    });

    it('answers the overlay with errors, then a sign-out on the last wrong PIN', function () {
        operatorWithPin();
        $this->withSession([PinService::LOCKED => true, PinService::UNLOCK_ATTEMPTS => 3]);

        $this->postJson(route('auth.lock.unlock'), ['pin' => '000000'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.pin.0', 'The PIN is incorrect. 1 attempts left before you are signed out.');

        $this->postJson(route('auth.lock.unlock'), ['pin' => '000000'])
            ->assertUnauthorized()
            ->assertJsonPath('redirect', route('auth.login'));

        $this->assertGuest();
    });
});
