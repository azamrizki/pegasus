<?php

use App\Models\Operator;
use App\Services\PreferenceService;
use Inertia\Testing\AssertableInertia as Assert;

it('shares the operator, its abilities and preferences', function () {
    $operator = Operator::factory()->withPermissions(['operator.read'])->create();
    app(PreferenceService::class)->set($operator, 'theme', 'dark');

    $this->actingAs($operator)
        ->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.id', $operator->id)
            ->where('auth.user.username', $operator->username)
            ->missing('auth.user.blocked_reason')
            ->where('auth.can', ['operator.read' => true])
            ->where('userPreferences', ['theme' => 'dark'])
            ->where('locale', app()->getLocale())
            ->where('locales', config('app.supported_locales'))
            ->where('app.version', config('app.version'))
            ->has('flash')
            ->where('sidebarOpen', true));
});

it('shares no operator, abilities or preferences with guests', function () {
    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user', null)
            ->where('auth.can', [])
            ->where('userPreferences', []));
});

it('shares flash messages from the session', function () {
    $this->withSession(['success' => 'Saved.'])
        ->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('flash.success', 'Saved.')
            ->where('flash.error', null));
});
