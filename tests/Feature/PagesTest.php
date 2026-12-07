<?php

use Inertia\Testing\AssertableInertia as Assert;

it('renders the page for each starter route', function (string $route, string $component) {
    $this->get(route($route))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    'dashboard' => ['home', 'Dashboard'],
    'demo' => ['demo', 'Demo'],
    'components showcase' => ['components', 'components/Index'],
    'login' => ['auth.login', 'auth/Login'],
    'welcome' => ['welcome', 'Welcome'],
]);
