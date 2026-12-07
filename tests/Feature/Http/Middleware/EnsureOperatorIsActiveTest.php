<?php

use App\Http\Middleware\EnsureOperatorIsActive;
use App\Models\Operator;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware([StartSession::class, EnsureOperatorIsActive::class])->get('/_test/dashboard', fn () => 'dashboard');
    Route::get('/_test/sign-in', fn () => 'sign-in')->name('auth.login');
    Route::getRoutes()->refreshNameLookups();
});

it('lets an active operator through', function () {
    $this->actingAs(Operator::factory()->create())->get('/_test/dashboard')->assertOk()->assertContent('dashboard');

    $this->assertAuthenticated();
});

it('signs out an operator who no longer qualifies and sends them to the sign-in page', function (Closure $makeOperator, string $message) {
    $operator = $makeOperator();

    $response = $this->actingAs($operator)->get('/_test/dashboard');

    $response->assertRedirect(route('auth.login'))->assertSessionHas('error', __($message));
    $this->assertGuest();
})->with([
    'blocked' => [fn () => Operator::factory()->blocked()->create(), 'auth.blocked'],
    'inactive' => [fn () => Operator::factory()->inactive()->create(), 'auth.inactive'],
    'trashed' => [fn () => tap(Operator::factory()->create())->delete(), 'auth.inactive'],
]);

it('returns 401 with the reason to a JSON request', function () {
    $this->actingAs(Operator::factory()->blocked()->create())
        ->getJson('/_test/dashboard')
        ->assertUnauthorized()
        ->assertExactJson(['message' => __('auth.blocked')]);

    $this->assertGuest();
});
