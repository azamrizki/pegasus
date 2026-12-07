<?php

use App\Models\Operator;
use Inertia\Inertia;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['app.locale' => 'id', 'app.supported_locales' => ['id', 'en']]);
});

it('shows the preferences page with the theme choices', function () {
    $this->actingAs(Operator::factory()->create())
        ->get(route('settings.preferences.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('settings/Preferences')
            ->where('themes', ['light', 'dark', 'system']));
});

it('stores the locale, applies it on the next page and refreshes the translations once prop', function () {
    $operator = Operator::factory()->create();

    $this->actingAs($operator)
        ->from(route('settings.profile'))
        ->put(route('settings.preferences'), ['locale' => 'en'])
        ->assertRedirect(route('settings.profile'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('locale', 'en');

    expect($operator->operatorPreferences()->where('key', 'locale')->value('value'))->toBe('en');

    /** The redirect's Inertia visit still holds the Indonesian catalog: the new key makes the server send English. */
    $this->withHeaders([
        'X-Inertia' => 'true',
        'X-Inertia-Version' => (string) Inertia::getVersion(),
        'X-Inertia-Except-Once-Props' => 'translations.id',
    ])
        ->get(route('settings.profile'))
        ->assertOk()
        ->assertJsonPath('props.locale', 'en')
        ->assertJsonPath('props.translations.common.save', trans('messages.common.save', [], 'en'))
        ->assertJsonPath('props.userPreferences.locale', 'en');
});

it('stores the theme alone without touching the locale', function () {
    $operator = Operator::factory()->create();

    $this->actingAs($operator)
        ->put(route('settings.preferences'), ['theme' => 'dark'])
        ->assertSessionHasNoErrors()
        ->assertSessionMissing('locale');

    expect($operator->operatorPreferences()->pluck('value', 'key')->all())->toBe(['theme' => 'dark']);
});

it('refuses unknown values and an empty request', function (array $payload, string $field) {
    $operator = Operator::factory()->create();

    $this->actingAs($operator)
        ->put(route('settings.preferences'), $payload)
        ->assertSessionHasErrors($field);

    expect($operator->operatorPreferences()->count())->toBe(0);
})->with([
    'unsupported locale' => [['locale' => 'fr'], 'locale'],
    'unknown theme' => [['theme' => 'neon'], 'theme'],
    'nothing sent' => [[], 'locale'],
]);
