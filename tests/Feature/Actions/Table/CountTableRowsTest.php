<?php

use App\Actions\Table\CountTableRows;
use App\Models\Operator;
use App\Models\Role;

it('counts the rows the query matches, ignoring order and eager loads', function () {
    Operator::factory()->count(3)->create();
    Operator::factory()->inactive()->create();

    $query = Operator::query()->with('roles')->where('active', true)->orderBy('username');

    expect(app(CountTableRows::class)->handle($query))->toBe(3);
});

it('counts a grouped query by its groups', function () {
    Operator::factory()->count(2)->create(['fullname' => 'Same Name']);
    Operator::factory()->create(['fullname' => 'Other Name']);

    $query = Operator::query()->select('fullname')->groupBy('fullname')->orderBy('fullname');

    expect(app(CountTableRows::class)->handle($query))->toBe(2);
});

it('counts a query with a relation count select', function () {
    Role::factory()->count(2)->create();

    expect(app(CountTableRows::class)->handle(Role::query()->withCount('users')))->toBe(2);
});

it('leaves the given builder untouched', function () {
    Operator::factory()->count(2)->create();
    $query = Operator::query()->orderBy('username');

    app(CountTableRows::class)->handle($query);

    expect($query->getQuery()->orders)->toHaveCount(1);
});
