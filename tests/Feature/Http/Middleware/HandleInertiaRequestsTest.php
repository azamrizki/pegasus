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
            ->missing('auth.user.pin')
            ->where('auth.pin', false)
            ->where('auth.can', ['operator.read' => true])
            ->where('userPreferences', ['theme' => 'dark'])
            ->where('locale', app()->getLocale())
            ->where('locales', config('app.supported_locales'))
            ->where('app.version', config('app.version'))
            ->has('flash')
            ->where('sidebarOpen', true));
});

it('shares no operator, abilities or preferences with guests', function () {
    $this->get(route('auth.login'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user', null)
            ->where('auth.can', [])
            ->where('userPreferences', []));
});

it('shares flash messages from the session', function () {
    $this->withSession(['success' => 'Saved.'])
        ->get(route('auth.login'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('flash.success', 'Saved.')
            ->where('flash.error', null));
});

it('shares the messages catalog of the current locale as a once prop keyed by the locale', function () {
    $response = $this->withSession(['locale' => 'id'])->get(route('auth.login'));

    $response->assertInertia(fn (Assert $page) => $page
        ->where('translations.common.save', trans('messages.common.save', [], 'id')));

    expect($response->viewData('page')['onceProps'])->toHaveKey('translations.id', ['prop' => 'translations', 'expiresAt' => null]);
});

it('skips the catalog the client already holds and resends it after the locale changes', function () {
    $this->get(route('auth.login'));
    $headers = ['X-Inertia' => 'true', 'X-Inertia-Version' => (string) Inertia\Inertia::getVersion()];

    $this->withHeaders([...$headers, 'X-Inertia-Except-Once-Props' => 'translations.en'])
        ->get(route('auth.login'))
        ->assertOk()
        ->assertJsonMissingPath('props.translations');

    $this->withSession(['locale' => 'id'])
        ->withHeaders([...$headers, 'X-Inertia-Except-Once-Props' => 'translations.en'])
        ->get(route('auth.login'))
        ->assertOk()
        ->assertJsonPath('props.translations.common.save', trans('messages.common.save', [], 'id'));
});

it('leaves the scoped translation groups out of pages whose route does not need them', function () {
    $response = $this->get(route('auth.login'));

    $response->assertInertia(fn (Assert $page) => $page
        ->has('translations.common')
        ->missing('translations.showcase'));

    expect($response->viewData('page')['onceProps'])->toHaveKey('translations.en');
});

it('adds the scoped translation groups on the routes that need them, under their own once key', function () {
    $operator = Operator::factory()->withPermissions(['showcase.read'])->create();

    $response = $this->actingAs($operator)->get(route('showcase.index'));

    $response->assertInertia(fn (Assert $page) => $page
        ->has('translations.common')
        ->where('translations.showcase.nav.sections', trans('messages.showcase.nav.sections')));

    expect($response->viewData('page')['onceProps'])->toHaveKey('translations.en.showcase');
});

it('shares the platform the keyboard shortcuts are shown for', function (array $headers, string $platform) {
    $this->withHeaders($headers)
        ->get(route('auth.login'))
        ->assertInertia(fn (Assert $page) => $page->where('platform', $platform));
})->with([
    'macOS user agent' => [['User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36'], 'apple'],
    'iPad user agent' => [['User-Agent' => 'Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X)'], 'apple'],
    'macOS client hint' => [['Sec-CH-UA-Platform' => '"macOS"', 'User-Agent' => 'Mozilla/5.0'], 'apple'],
    'Windows' => [['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'], 'other'],
    'Linux' => [['User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64)'], 'other'],
]);

it('shares whether the operator set a PIN, never the PIN itself', function () {
    $operator = Operator::factory()->create(['pin' => '123456']);

    $this->actingAs($operator)
        ->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.pin', true)
            ->missing('auth.user.pin'));
});

it('shares the layout options of config/ui.php once, replacing unknown values with the defaults', function () {
    config([
        'ui.sidebar' => ['variant' => 'inset', 'collapsible' => 'offcanvas', 'side' => 'sideways'],
        'ui.auth' => ['layout' => 'split', 'image_side' => 'right'],
    ]);

    $response = $this->get(route('auth.login'));

    $response->assertInertia(fn (Assert $page) => $page
        ->where('ui.sidebar', ['variant' => 'inset', 'collapsible' => 'offcanvas', 'side' => 'left'])
        ->where('ui.auth', ['layout' => 'split', 'image_side' => 'right']));

    expect($response->viewData('page')['onceProps'])->toHaveKey('ui');
});
