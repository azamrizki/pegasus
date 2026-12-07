<?php

use App\Models\Operator;
use App\Support\TableSort;

/**
 * The ORDER BY clauses TableSort put on a fresh operator query.
 *
 * @param  array<string, mixed>  $filters
 * @return list<array{column: string, direction: string}>
 */
function operatorOrders(array $filters, string $defaultDir = 'asc'): array
{
    $query = TableSort::apply(Operator::query(), $filters, ['username', 'created_at', 'id'], 'created_at', $defaultDir);

    return array_map(fn (array $order): array => ['column' => $order['column'], 'direction' => $order['direction']], $query->getQuery()->orders ?? []);
}

it('orders by a whitelisted column and direction with the primary key as tiebreak', function () {
    expect(operatorOrders(['sortColumn' => 'username', 'sortDir' => 'DESC']))->toBe([
        ['column' => 'operators.username', 'direction' => 'desc'],
        ['column' => 'operators.id', 'direction' => 'desc'],
    ]);
});

it('falls back to the default column for a column outside the whitelist', function (mixed $column) {
    expect(operatorOrders(['sortColumn' => $column, 'sortDir' => 'asc']))->toBe([
        ['column' => 'operators.created_at', 'direction' => 'asc'],
        ['column' => 'operators.id', 'direction' => 'asc'],
    ]);
})->with([
    'unknown column' => 'password; drop table operators',
    'hidden column' => 'password',
    'not a string' => [['username']],
    'missing' => null,
]);

it('falls back to the default direction for anything but asc or desc', function (mixed $dir) {
    expect(operatorOrders(['sortColumn' => 'username', 'sortDir' => $dir], 'desc'))->toBe([
        ['column' => 'operators.username', 'direction' => 'desc'],
        ['column' => 'operators.id', 'direction' => 'desc'],
    ]);
})->with([
    'sideways' => 'sideways',
    'not a string' => [['asc']],
    'missing' => null,
]);

it('adds no tiebreak when sorting by the primary key itself', function () {
    expect(operatorOrders(['sortColumn' => 'id', 'sortDir' => 'asc']))->toBe([
        ['column' => 'operators.id', 'direction' => 'asc'],
    ]);
});
