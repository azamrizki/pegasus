<?php

use App\Models\Operator;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->freezeTime();

    Route::middleware(['web', 'auth', 'pin.confirm'])->delete('/_test/sensitive', fn () => 'done');
});

it('lets an operator without a PIN through', function () {
    $this->actingAs(Operator::factory()->create())
        ->delete('/_test/sensitive')
        ->assertOk()
        ->assertSee('done');
});

it('refuses an operator with a PIN who did not confirm it', function () {
    $this->actingAs(Operator::factory()->create(['pin' => '123456']))
        ->from('/somewhere')
        ->delete('/_test/sensitive')
        ->assertRedirect('/somewhere')
        ->assertSessionHas('error', 'Confirm this action with your PIN first.');
});

it('answers a JSON call without a confirmation with a 423', function () {
    $this->actingAs(Operator::factory()->create(['pin' => '123456']))
        ->deleteJson('/_test/sensitive')
        ->assertStatus(423)
        ->assertJson(['message' => 'Confirm this action with your PIN first.']);
});

it('lets one request through per confirmation', function () {
    $this->actingAs(Operator::factory()->create(['pin' => '123456']));

    $this->postJson(route('auth.pin.confirm'), ['pin' => '123456'])->assertNoContent();

    $this->delete('/_test/sensitive')->assertOk();
    $this->delete('/_test/sensitive')->assertSessionHas('error');
});

it('refuses a confirmation that expired', function () {
    $this->actingAs(Operator::factory()->create(['pin' => '123456']));

    $this->postJson(route('auth.pin.confirm'), ['pin' => '123456'])->assertNoContent();
    $this->travel(121)->seconds();

    $this->delete('/_test/sensitive')->assertSessionHas('error');
});
