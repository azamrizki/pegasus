<?php

use App\Models\Operator;
use App\Models\OperatorLog;
use App\Services\ActivityLogService;

const CHROME_ON_WINDOWS = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36';

it('skips the write without an authenticated operator', function () {
    $log = app(ActivityLogService::class)->log('exported', context: ['table' => 'operator']);

    expect($log)->toBeNull()
        ->and(OperatorLog::query()->count())->toBe(0);
});

it('writes who did what to which record from where', function () {
    $actor = Operator::factory()->create();
    $subject = Operator::factory()->create();
    $this->actingAs($actor);
    $this->app->instance('request', request()->duplicate(server: ['REMOTE_ADDR' => '10.0.0.7', 'HTTP_USER_AGENT' => CHROME_ON_WINDOWS]));

    $log = app(ActivityLogService::class)->log('updated', $subject, ['fullname' => 'Old'], ['fullname' => 'New'], ['source' => 'test']);

    expect($log->fresh())
        ->operator_id->toBe($actor->id)
        ->ip->toBe('10.0.0.7')
        ->user_agent->toBe(CHROME_ON_WINDOWS)
        ->event->toBe('updated')
        ->subject_type->toBe($subject->getMorphClass())
        ->subject_id->toBe($subject->id)
        ->before->getArrayCopy()->toBe(['fullname' => 'Old'])
        ->after->getArrayCopy()->toBe(['fullname' => 'New'])
        ->context->getArrayCopy()->toBe(['source' => 'test'])
        ->created_at->not->toBeNull();
});

it('records a failed sign-in for the operator without being signed in', function () {
    $operator = Operator::factory()->create();

    $log = app(ActivityLogService::class)->loginFailed($operator, 'invalid_password', str_repeat('u', 200));

    expect($log)
        ->operator_id->toBe($operator->id)
        ->event->toBe('login_failed')
        ->and($log->context->getArrayCopy())->toBe([
            'reason' => 'invalid_password',
            'username' => str_repeat('u', 191),
            'guard' => 'web',
        ]);
});

it('returns the latest sign-in attempts of one operator, newest first and capped', function () {
    $operator = Operator::factory()->create();
    $other = Operator::factory()->create();

    $this->travelTo(now()->subHour());
    OperatorLog::query()->create(['operator_id' => $operator->id, 'event' => 'login', 'created_at' => now()]);
    $this->travelBack();

    foreach (range(1, ActivityLogService::LOGIN_HISTORY_LIMIT - 1) as $i) {
        OperatorLog::query()->create(['operator_id' => $operator->id, 'event' => 'login', 'ip' => '10.0.0.1', 'user_agent' => CHROME_ON_WINDOWS, 'created_at' => now()->subMinutes(30 - $i)]);
    }
    $failed = OperatorLog::query()->create(['operator_id' => $operator->id, 'event' => 'login_failed', 'context' => ['reason' => 'invalid_2fa'], 'created_at' => now()]);
    OperatorLog::query()->create(['operator_id' => $operator->id, 'event' => 'updated', 'created_at' => now()]);
    OperatorLog::query()->create(['operator_id' => $other->id, 'event' => 'login', 'created_at' => now()]);

    $history = app(ActivityLogService::class)->loginHistory($operator->id);

    expect($history)->toHaveCount(ActivityLogService::LOGIN_HISTORY_LIMIT)
        ->and($history[0])->toBe([
            'id' => $failed->id,
            'created_at' => $failed->created_at->format('Y-m-d H:i:s'),
            'ip_address' => null,
            'browser' => null,
            'os' => null,
            'status' => 'failed',
            'reason' => 'invalid_2fa',
        ])
        ->and($history[1])->toMatchArray([
            'ip_address' => '10.0.0.1',
            'browser' => 'Chrome',
            'os' => 'Windows',
            'status' => 'success',
            'reason' => null,
        ]);
});
