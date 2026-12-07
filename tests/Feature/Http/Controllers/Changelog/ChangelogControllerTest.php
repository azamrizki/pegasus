<?php

use App\Models\Operator;
use App\Support\Changelog;
use App\Support\Version;
use Inertia\Testing\AssertableInertia as Assert;

it('shows the releases of CHANGELOG.md and the running build', function () {
    $this->actingAs(Operator::factory()->create())
        ->get(route('changelog'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Changelog')
            ->where('releases', Changelog::releases())
            ->where('current', Version::payload())
            ->where('pageHeader.icon', 'tabler:history'));
});

it('ships a changelog whose newest release is the current version', function () {
    $releases = Changelog::releases();

    expect($releases)->not->toBeEmpty()
        ->and($releases[0]['version'])->toBe(Version::number())
        ->and($releases[0]['sections'])->not->toBeEmpty();
});

it('sends guests to the login page', function () {
    $this->get(route('changelog'))->assertRedirect(route('auth.login'));
});
