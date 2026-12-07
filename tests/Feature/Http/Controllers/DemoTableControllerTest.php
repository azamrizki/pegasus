<?php

use App\Models\Operator;
use App\Support\DemoTransactions;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Carbon::setTestNow('2026-12-07 12:00:00');
    $this->actingAs(Operator::factory()->create());
});

it('shows the demo page with the summary card figures', function () {
    $this->get(route('demo.table'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('DemoTable')
            ->has('stats.deposits', fn (Assert $figure) => $figure->hasAll(['amount', 'count', 'previous']))
            ->has('stats.withdrawals')
            ->has('stats.net')
            ->has('stats.pending', fn (Assert $figure) => $figure->hasAll(['amount', 'count', 'oldest']))
            ->where('pageHeader.icon', 'tabler:table'));
});

it('generates the same rows on every call, within the last 30 days', function () {
    $today = CarbonImmutable::today();
    $rows = DemoTransactions::rows($today);

    expect($rows)->toHaveCount(DemoTransactions::COUNT)
        ->and(DemoTransactions::rows($today))->toBe($rows)
        ->and(collect($rows)->min('requested_at'))->toBeGreaterThanOrEqual($today->subDays(29)->toDateTimeString())
        ->and(collect($rows)->max('requested_at'))->toBeLessThanOrEqual($today->endOfDay()->toDateTimeString());
});

it('answers one page of rows with an empty summary count when nothing is filtered', function () {
    $this->getJson(route('demo.table.rows', ['perPage' => 10]))
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.total', DemoTransactions::COUNT)
        ->assertJsonPath('data.per_page', 10)
        ->assertJsonCount(10, 'data.data')
        ->assertJsonPath('summary.unfiltered', null)
        ->assertJsonPath('summary.totals.amount', collect(DemoTransactions::rows(CarbonImmutable::today()))->sum('amount'));
});

it('filters by status, type, bank and amount, and counts the rows without filters', function () {
    $response = $this->getJson(route('demo.table.rows', [
        'status' => 'pending',
        'type' => 'withdraw',
        'bank' => 'BCA',
        'amount_min' => 200000,
        'perPage' => 500,
    ]))->assertOk();

    $rows = collect($response->json('data.data'));

    expect($rows)->not->toBeEmpty()
        ->and($rows->every(fn (array $row): bool => $row['status'] === 'pending' && $row['type'] === 'withdraw' && $row['bank'] === 'BCA' && $row['amount'] >= 200000))->toBeTrue()
        ->and($response->json('summary.unfiltered'))->toBe(DemoTransactions::COUNT)
        ->and($response->json('summary.totals.amount'))->toBe($rows->sum('amount'));
});

it('keeps only the rows of the chosen period', function () {
    $rows = collect($this->getJson(route('demo.table.rows', ['period' => 'today', 'perPage' => 500]))->json('data.data'));

    expect($rows)->not->toBeEmpty()
        ->and($rows->every(fn (array $row): bool => str_starts_with($row['requested_at'], '2026-12-07')))->toBeTrue();
});

it('searches by reference, player and account number', function () {
    $row = DemoTransactions::rows(CarbonImmutable::today())[0];

    $this->getJson(route('demo.table.rows', ['search' => strtolower($row['ref'])]))
        ->assertOk()
        ->assertJsonPath('data.data.0.ref', $row['ref']);

    $this->getJson(route('demo.table.rows', ['search' => str_replace(' ', '', $row['account'])]))
        ->assertOk()
        ->assertJsonPath('data.data.0.account', $row['account']);
});

it('sorts by a whitelisted column and falls back to the newest request', function () {
    $amounts = collect($this->getJson(route('demo.table.rows', ['sortColumn' => 'amount', 'sortDir' => 'asc', 'perPage' => 50]))->json('data.data'))->pluck('amount');

    expect($amounts->all())->toBe($amounts->sort()->values()->all());

    $dates = collect($this->getJson(route('demo.table.rows', ['sortColumn' => 'password', 'perPage' => 50]))->json('data.data'))->pluck('requested_at');

    expect($dates->all())->toBe($dates->sortDesc()->values()->all());
});

it('rejects an unknown filter value', function () {
    $this->getJson(route('demo.table.rows', ['status' => 'stolen']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('status');
});

it('sends guests to the login page', function (string $route) {
    auth()->logout();

    $this->get(route($route))->assertRedirect(route('auth.login'));
})->with(['demo.table', 'demo.table.rows']);
