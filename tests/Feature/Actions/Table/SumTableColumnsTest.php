<?php

use App\Actions\Table\SumTableColumns;
use App\Models\Operator;

it('sums each column over every matching row', function () {
    Operator::factory()->create(['login_attempt' => 2]);
    Operator::factory()->create(['login_attempt' => 3]);
    Operator::factory()->inactive()->create(['login_attempt' => 40]);

    $query = Operator::query()->with('roles')->where('active', true)->orderBy('username')->limit(1);

    expect(app(SumTableColumns::class)->handle($query, ['login_attempt', 'id']))
        ->toHaveKey('login_attempt', 5)
        ->toHaveKey('id', Operator::query()->where('active', true)->sum('id'));
});

it('returns 0 for a query without rows', function () {
    $query = Operator::query()->where('active', false);

    expect(app(SumTableColumns::class)->handle($query, ['login_attempt']))->toBe(['login_attempt' => 0]);
});

it('returns an empty map without querying when no column is asked', function () {
    expect(app(SumTableColumns::class)->handle(Operator::query(), []))->toBe([]);
});

it('rejects a column that is not a plain identifier', function (string $column) {
    app(SumTableColumns::class)->handle(Operator::query(), [$column]);
})->throws(InvalidArgumentException::class)->with([
    'qualified' => 'operators.id',
    'expression' => 'id) + (1',
    'leading digit' => '1id',
    'empty' => '',
]);
