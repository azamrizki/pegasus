<?php

use App\Http\Middleware\ForceTwoFactor;
use App\Models\Operator;
use App\Models\Role;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(ForceTwoFactor::class)->group(function () {
        Route::get('/_test/dashboard', fn () => 'dashboard');
        Route::get('/_test/2fa-setup', fn () => 'setup')->name('auth.two-factor.setup');
    });

    Route::getRoutes()->refreshNameLookups();
});

it('sends an un-enrolled operator of a 2FA role to enrolment', function () {
    $role = Role::factory()->requiresTwoFactor()->create();

    $this->actingAs(Operator::factory()->withRole($role->name)->create())
        ->get('/_test/dashboard')
        ->assertRedirect(route('auth.two-factor.setup'));
});

it('lets the operator through', function (Closure $operator, array $headers) {
    $this->actingAs($operator())
        ->get('/_test/dashboard', $headers)
        ->assertOk()
        ->assertSee('dashboard');
})->with([
    'enrolled in 2FA' => [fn () => Operator::factory()->withRole(Role::factory()->requiresTwoFactor()->create()->name)->create(['totp_confirmed_at' => now()]), []],
    'no 2FA role' => [fn () => Operator::factory()->withPermissions(['operator.read'])->create(), []],
    'JSON request' => [fn () => Operator::factory()->withRole(Role::factory()->requiresTwoFactor()->create()->name)->create(), ['Accept' => 'application/json']],
]);

it('lets an un-enrolled operator reach the enrolment page', function () {
    $role = Role::factory()->requiresTwoFactor()->create();

    $this->actingAs(Operator::factory()->withRole($role->name)->create())
        ->get('/_test/2fa-setup')
        ->assertOk()
        ->assertSee('setup');
});

it('lets guests through', function () {
    $this->get('/_test/dashboard')->assertOk();
});
