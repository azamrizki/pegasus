<?php

use App\Models\Operator;
use Inertia\Testing\AssertableInertia as Assert;

it('renders the page for each starter route to a signed-in operator', function (string $route, string $component) {
    $this->actingAs(Operator::factory()->create())
        ->get(route($route))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    'dashboard' => ['home', 'Dashboard'],
    'demo' => ['demo', 'Demo'],
    'table demo' => ['demo.table', 'DemoTable'],
    'components showcase' => ['components', 'components/Index'],
    'welcome' => ['welcome', 'Welcome'],
]);

it('sends guests to the login page', function (string $route) {
    $this->get(route($route))->assertRedirect(route('auth.login'));
})->with(['home', 'demo', 'components']);

it('shows the welcome and login pages to guests', function (string $route, string $component) {
    $this->get(route($route))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    'welcome' => ['welcome', 'Welcome'],
    'login' => ['auth.login', 'Auth::Login'],
]);
