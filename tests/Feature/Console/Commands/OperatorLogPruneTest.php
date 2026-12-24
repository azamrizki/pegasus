<?php

use App\Models\OperatorLog;

/**
 * An audit row of this event written this many days ago.
 */
function operatorLogAged(string $event, int $days): OperatorLog
{
    return OperatorLog::query()->create(['event' => $event, 'created_at' => now()->subDays($days)]);
}

/**
 * The events still stored, sorted.
 *
 * @return list<string>
 */
function operatorLogEvents(): array
{
    return OperatorLog::query()->orderBy('event')->orderBy('id')->pluck('event')->all();
}

it('deletes the sign-in rows past their retention and keeps record changes forever by default', function () {
    config(['history.retention' => ['auth_days' => 90, 'record_days' => null]]);
    operatorLogAged('login', 91);
    operatorLogAged('login_failed', 120);
    operatorLogAged('logout', 30);
    operatorLogAged('updated', 2000);

    $this->artisan('model:prune', ['--model' => [OperatorLog::class]])->assertSuccessful();

    expect(operatorLogEvents())->toBe(['logout', 'updated']);
});

it('deletes the record changes past their retention once one is set', function () {
    config(['history.retention' => ['auth_days' => 90, 'record_days' => 365]]);
    operatorLogAged('updated', 400);
    operatorLogAged('created', 100);

    $this->artisan('model:prune', ['--model' => [OperatorLog::class]])->assertSuccessful();

    expect(operatorLogEvents())->toBe(['created']);
});

it('keeps every row when no retention is set', function () {
    config(['history.retention' => ['auth_days' => null, 'record_days' => null]]);
    operatorLogAged('login', 5000);
    operatorLogAged('deleted', 5000);

    $this->artisan('model:prune', ['--model' => [OperatorLog::class]])->assertSuccessful();

    expect(operatorLogEvents())->toBe(['deleted', 'login']);
});
