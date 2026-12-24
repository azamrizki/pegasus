<?php

use App\Models\Operator;
use App\Services\DisplayTimezoneService;
use App\Services\PreferenceService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Showcase\Support\ShowcaseTransactions;

beforeEach(function () {
    Carbon::setTestNow('2026-12-07 12:00:00');
    $this->actingAs(Operator::factory()->withPermissions(['showcase.read'])->create());
});

it('shows the table page with the summary card figures', function () {
    $this->get(route('showcase.table'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Showcase::Table')
            ->has('stats.deposits', fn (Assert $figure) => $figure->hasAll(['amount', 'count', 'previous']))
            ->has('stats.withdrawals')
            ->has('stats.net')
            ->has('stats.pending', fn (Assert $figure) => $figure->hasAll(['amount', 'count', 'oldest'])));
});

it('generates the same rows on every call, within the last 30 days', function () {
    $today = CarbonImmutable::today();
    $rows = ShowcaseTransactions::rows($today);

    expect($rows)->toHaveCount(ShowcaseTransactions::COUNT)
        ->and(ShowcaseTransactions::rows($today))->toBe($rows)
        ->and(collect($rows)->min('requested_at'))->toBeGreaterThanOrEqual($today->subDays(29)->toDateTimeString())
        ->and(collect($rows)->max('requested_at'))->toBeLessThanOrEqual($today->endOfDay()->toDateTimeString());
});

it('answers one page of rows with an empty summary count when nothing is filtered', function () {
    $this->getJson(route('showcase.table.rows', ['perPage' => 10]))
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.total', ShowcaseTransactions::COUNT)
        ->assertJsonPath('data.per_page', 10)
        ->assertJsonCount(10, 'data.data')
        ->assertJsonPath('summary.unfiltered', null)
        ->assertJsonPath('summary.totals.amount', collect(ShowcaseTransactions::rows(CarbonImmutable::today()))->sum('amount'));
});

it('filters by status, type, bank and amount, and counts the rows without filters', function () {
    $response = $this->getJson(route('showcase.table.rows', [
        'status' => 'pending',
        'type' => 'withdraw',
        'bank' => 'BCA',
        'amount_min' => 200000,
        'perPage' => 500,
    ]))->assertOk();

    $rows = collect($response->json('data.data'));

    expect($rows)->not->toBeEmpty()
        ->and($rows->every(fn (array $row): bool => $row['status'] === 'pending' && $row['type'] === 'withdraw' && $row['bank'] === 'BCA' && $row['amount'] >= 200000))->toBeTrue()
        ->and($response->json('summary.unfiltered'))->toBe(ShowcaseTransactions::COUNT)
        ->and($response->json('summary.totals.amount'))->toBe($rows->sum('amount'));
});

it('keeps only the rows of the chosen period', function () {
    $rows = collect($this->getJson(route('showcase.table.rows', ['period' => 'today', 'perPage' => 500]))->json('data.data'));

    expect($rows)->not->toBeEmpty()
        ->and($rows->every(fn (array $row): bool => str_starts_with($row['requested_at'], '2026-12-07')))->toBeTrue();
});

it('searches by reference, player and account number', function () {
    $row = ShowcaseTransactions::rows(CarbonImmutable::today())[0];

    $this->getJson(route('showcase.table.rows', ['search' => strtolower($row['ref'])]))
        ->assertOk()
        ->assertJsonPath('data.data.0.ref', $row['ref']);

    $this->getJson(route('showcase.table.rows', ['search' => str_replace(' ', '', $row['account'])]))
        ->assertOk()
        ->assertJsonPath('data.data.0.account', $row['account']);
});

it('sorts by a whitelisted column and falls back to the newest request', function () {
    $amounts = collect($this->getJson(route('showcase.table.rows', ['sortColumn' => 'amount', 'sortDir' => 'asc', 'perPage' => 50]))->json('data.data'))->pluck('amount');

    expect($amounts->all())->toBe($amounts->sort()->values()->all());

    $dates = collect($this->getJson(route('showcase.table.rows', ['sortColumn' => 'password', 'perPage' => 50]))->json('data.data'))->pluck('requested_at');

    expect($dates->all())->toBe($dates->sortDesc()->values()->all());
});

it('rejects an unknown filter value', function () {
    $this->getJson(route('showcase.table.rows', ['status' => 'stolen']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('status');
});

it('sends guests to the login page', function (string $route) {
    auth()->logout();

    $this->get(route($route))->assertRedirect(route('auth.login'));
})->with(['showcase.table', 'showcase.table.rows']);

it('refuses an operator without showcase.read', function (string $route) {
    $this->actingAs(Operator::factory()->create());

    $this->getJson(route($route))->assertForbidden();
})->with(['showcase.table', 'showcase.table.rows']);

it('counts its days in the operator\'s display timezone', function () {
    config(['app.timezone' => 'Asia/Jakarta']);
    /** 23:00 in Jakarta is already the 8th in Tokyo. */
    Carbon::setTestNow(CarbonImmutable::parse('2026-12-07 23:00:00', 'Asia/Jakarta'));
    $operator = Operator::factory()->withPermissions(['showcase.read'])->create();
    app(PreferenceService::class)->set($operator, 'timezone', 'Asia/Tokyo');
    app(DisplayTimezoneService::class)->forget();
    $today = CarbonImmutable::today('Asia/Tokyo');
    $expected = collect(ShowcaseTransactions::rows($today))
        ->filter(fn (array $row): bool => $row['requested_at'] >= $today->toDateTimeString())
        ->count();

    expect($today->toDateString())->toBe('2026-12-08');

    $this->actingAs($operator)
        ->getJson(route('showcase.table.rows', ['period' => 'today', 'perPage' => 100]))
        ->assertOk()
        ->assertJsonPath('data.total', $expected);
});
