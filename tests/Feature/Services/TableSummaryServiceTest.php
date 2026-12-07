<?php

use App\Models\Operator;
use App\Services\TableSummaryService;
use Illuminate\Database\Eloquent\Builder;

/**
 * The operator table query the summary is built from: archive switch, search on the username
 * and the active filter, each skipped when missing.
 *
 * @return Closure(array<string, mixed>): Builder<Operator>
 */
function summaryOperatorQuery(): Closure
{
    return fn (array $filters): Builder => Operator::query()
        ->when($filters['archive'] ?? false, fn (Builder $query) => $query->onlyTrashed())
        ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->whereLike('username', "%{$search}%"))
        ->when(isset($filters['active']), fn (Builder $query) => $query->where('active', $filters['active']))
        ->orderBy('username');
}

/**
 * The summary for the given filters.
 *
 * @param  array<string, mixed>  $filters
 * @param  list<string>  $sums
 * @return array{unfiltered: int|null, totals: stdClass}
 */
function operatorSummary(array $filters, array $sums = []): array
{
    return app(TableSummaryService::class)->summary(summaryOperatorQuery(), $filters, $sums);
}

beforeEach(function () {
    Operator::factory()->create(['username' => 'alice', 'login_attempt' => 1]);
    Operator::factory()->create(['username' => 'alfred', 'login_attempt' => 2]);
    Operator::factory()->inactive()->create(['username' => 'bob', 'login_attempt' => 4]);
    Operator::factory()->create(['username' => 'archived-al', 'login_attempt' => 8])->delete();
});

it('leaves unfiltered null when no search or filter is active', function () {
    $summary = operatorSummary(['search' => null, 'archive' => false, 'active' => null, 'sortColumn' => 'username', 'sortDir' => 'desc']);

    expect($summary['unfiltered'])->toBeNull();
});

it('treats an empty string as no filter', function () {
    expect(operatorSummary(['search' => '', 'active' => null])['unfiltered'])->toBeNull();
});

it('counts every row without search and filters when one is active', function (array $filters) {
    expect(operatorSummary($filters)['unfiltered'])->toBe(3);
})->with([
    'search' => [['search' => 'al', 'archive' => false]],
    'filter' => [['active' => true]],
    'false filter' => [['active' => false]],
]);

it('keeps the archive switch in the unfiltered count', function () {
    expect(operatorSummary(['search' => 'zzz', 'archive' => true])['unfiltered'])->toBe(1);
});

it('sums the requested columns over the filtered rows', function () {
    $summary = operatorSummary(['search' => 'al', 'archive' => false], ['login_attempt']);

    expect((array) $summary['totals'])->toBe(['login_attempt' => 3]);
});

it('encodes no totals as a JSON object', function () {
    expect(json_encode(operatorSummary(['search' => 'al'])))->toBe('{"unfiltered":3,"totals":{}}');
});

it('rejects a sum column that is not a plain identifier', function () {
    operatorSummary([], ['login_attempt; drop table operators']);
})->throws(InvalidArgumentException::class);
