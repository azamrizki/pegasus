<?php

use App\Http\Middleware\SetLocale;
use App\Models\Operator;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    config(['app.locale' => 'en', 'app.supported_locales' => ['id', 'en']]);

    Route::middleware([StartSession::class, SetLocale::class])->get('/_test/locale', fn () => app()->getLocale());
});

it('uses the operator preference over the session override', function () {
    $operator = Operator::factory()->create();
    $operator->operatorPreferences()->create(['key' => 'locale', 'value' => 'id']);

    $this->actingAs($operator)->withSession(['locale' => 'en'])->get('/_test/locale')->assertOk()->assertContent('id');
});

it('uses the session override when the operator has no preference', function () {
    $this->withSession(['locale' => 'id'])->get('/_test/locale')->assertOk()->assertContent('id');
});

it('falls back to the default locale when nothing is set', function () {
    $this->get('/_test/locale')->assertOk()->assertContent('en');
});

it('falls back to the default locale for an unsupported preference', function () {
    $operator = Operator::factory()->create();
    $operator->operatorPreferences()->create(['key' => 'locale', 'value' => 'fr']);

    $this->actingAs($operator)->withSession(['locale' => 'id'])->get('/_test/locale')->assertOk()->assertContent('en');
});
