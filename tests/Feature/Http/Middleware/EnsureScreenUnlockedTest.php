<?php

use App\Models\Operator;
use App\Services\PinService;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(['web', 'auth'])->get('/_test/page', fn () => 'page');
});

it('sends a locked session to the lock screen and remembers the page', function () {
    $this->actingAs(Operator::factory()->create(['pin' => '123456']))
        ->withSession([PinService::LOCKED => true])
        ->get('/_test/page')
        ->assertRedirect(route('auth.lock'))
        ->assertSessionHas('url.intended', url('/_test/page'));
});

it('answers a JSON call of a locked session with a 423', function () {
    $this->actingAs(Operator::factory()->create(['pin' => '123456']))
        ->withSession([PinService::LOCKED => true])
        ->getJson('/_test/page')
        ->assertStatus(423);
});

it('lets a locked session reach the lock screen and sign out', function () {
    $this->actingAs(Operator::factory()->create(['pin' => '123456']))
        ->withSession([PinService::LOCKED => true]);

    $this->get(route('auth.lock'))->assertOk();
    $this->post(route('auth.logout'))->assertRedirect(route('auth.login'));
    $this->assertGuest();
});

it('never keeps an operator without a PIN locked', function () {
    $this->actingAs(Operator::factory()->create())
        ->withSession([PinService::LOCKED => true])
        ->get('/_test/page')
        ->assertOk();
});
