<?php

use App\Models\Operator;
use App\Models\OperatorLog;
use App\Models\Role;
use App\Services\DisplayTimezoneService;
use App\Services\PreferenceService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

describe('index', function () {
    it('shows the operator stats, the role split and the latest activity', function () {
        $this->travelTo(now()->setTime(12, 0));
        $actor = Operator::factory()->withRole('manager')->create(['fullname' => 'Ada Admin', 'status' => 'online']);
        Operator::factory()->withRole('manager')->blocked()->create(['created_at' => now()->subDay()]);
        Operator::factory()->inactive()->create(['created_at' => now()->subDays(10)]);
        Operator::factory()->create()->delete();
        Role::factory()->create(['name' => 'auditor']);
        OperatorLog::query()->create(['operator_id' => $actor->id, 'event' => 'login', 'created_at' => now()->subMinute()]);
        OperatorLog::query()->create(['operator_id' => $actor->id, 'event' => 'updated', 'subject_type' => Operator::class, 'subject_id' => $actor->id, 'created_at' => now()]);

        $this->actingAs($actor)
            ->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Dashboard')
                ->where('stats', [
                    'total_users' => 3,
                    'active_users' => 1,
                    'blocked' => 1,
                    'online_now' => 1,
                    'new_today' => 1,
                    'new_yesterday' => 1,
                    'new_week' => 2,
                ])
                ->where('roles', [['name' => 'manager', 'count' => 2], ['name' => 'auditor', 'count' => 0]])
                ->where('activity.0.event', 'updated')
                ->where('activity.0.subject', 'Operator')
                ->where('activity.0.actor', 'Ada Admin')
                ->where('activity.0.at', now()->format('Y-m-d H:i:s'))
                ->where('activity.1.event', 'login')
                ->where('ranges', ['7d', '30d', '90d']));
    });

    it('sends fourteen days of series for the stat card sparklines', function () {
        $this->travelTo(now()->setTime(12, 0));
        $actor = Operator::factory()->create(['created_at' => now()->subDays(30)]);
        Operator::factory()->create(['created_at' => now()->subHour()]);
        Operator::factory()->count(2)->create(['created_at' => now()->subDays(3)]);
        $other = Operator::factory()->create(['created_at' => now()->subDays(20)]);
        foreach ([[$actor, 0], [$actor, 0], [$other, 0], [$actor, 1]] as [$who, $daysAgo]) {
            OperatorLog::query()->create(['operator_id' => $who->id, 'event' => 'login', 'created_at' => now()->subDays($daysAgo)->subMinutes(5)]);
        }
        OperatorLog::query()->create(['operator_id' => $actor->id, 'event' => 'updated', 'subject_type' => Operator::class, 'subject_id' => $other->id, 'created_at' => now()->subMinute()]);
        OperatorLog::query()->create(['operator_id' => $actor->id, 'event' => 'logout', 'created_at' => now()->subMinute()]);

        $this->actingAs($actor)
            ->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('trends.days', 14)
                ->where('trends.days.13', now()->format('Y-m-d'))
                ->where('trends.days.0', now()->subDays(13)->format('Y-m-d'))
                ->where('trends.signups', [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 2, 0, 0, 1])
                ->where('trends.total', [2, 2, 2, 2, 2, 2, 2, 2, 2, 2, 4, 4, 4, 5])
                ->where('trends.sign_ins.13', 2)
                ->where('trends.sign_ins.12', 1)
                ->where('trends.changes.13', 1)
                ->where('trends.changes.12', 0));
    });

    it('caches the stats for a minute', function () {
        $actor = Operator::factory()->create();

        $this->actingAs($actor)->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('stats.total_users', 1));

        Operator::factory()->create();

        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('stats.total_users', 1));

        Cache::flush();

        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('stats.total_users', 2));
    });

    it('sends guests to the login page', function () {
        $this->get(route('home'))->assertRedirect(route('auth.login'));
    });
});

describe('display timezone', function () {
    beforeEach(function () {
        config(['app.timezone' => 'Asia/Jakarta']);
        /** 23:00 in Jakarta is already 01:00 of the next day in Tokyo. */
        $this->travelTo(CarbonImmutable::parse('2026-12-10 23:00:00', 'Asia/Jakarta'));
        $this->actor = Operator::factory()->create(['created_at' => CarbonImmutable::parse('2026-11-01 08:00:00', 'Asia/Jakarta')]);
        Operator::factory()->create(['created_at' => CarbonImmutable::parse('2026-12-10 22:30:00', 'Asia/Jakarta')]);
        Operator::factory()->create(['created_at' => CarbonImmutable::parse('2026-12-10 21:00:00', 'Asia/Jakarta')]);
    });

    /**
     * Give the actor a display timezone of their own.
     */
    function dashboardTimezone(Operator $operator, string $timezone): void
    {
        app(PreferenceService::class)->set($operator, 'timezone', $timezone);
        app(DisplayTimezoneService::class)->forget();
    }

    it('counts today and yesterday in the operator\'s display timezone', function () {
        $this->actingAs($this->actor)->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page->where('stats.new_today', 2)->where('stats.new_yesterday', 0));

        dashboardTimezone($this->actor, 'Asia/Tokyo');

        $this->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page->where('stats.new_today', 1)->where('stats.new_yesterday', 1));
    });

    it('puts each signup on its day in the operator\'s display timezone', function () {
        $jakarta = $this->actingAs($this->actor)->getJson(route('api.dashboard.chart', ['range' => '7d']))->assertOk()->json();

        expect($jakarta[6])->toBe(['date' => '2026-12-10', 'count' => 2])
            ->and($jakarta[5])->toBe(['date' => '2026-12-09', 'count' => 0]);

        dashboardTimezone($this->actor, 'Asia/Tokyo');

        $tokyo = $this->getJson(route('api.dashboard.chart', ['range' => '7d']))->assertOk()->json();

        expect($tokyo[6])->toBe(['date' => '2026-12-11', 'count' => 1])
            ->and($tokyo[5])->toBe(['date' => '2026-12-10', 'count' => 1])
            ->and(array_sum(array_column($tokyo, 'count')))->toBe(2);
    });
    it('counts distinct sign-ins per day of the operator\'s display timezone', function () {
        foreach (['22:30:00', '22:45:00', '21:00:00'] as $time) {
            OperatorLog::query()->create(['operator_id' => $this->actor->id, 'event' => 'login', 'created_at' => CarbonImmutable::parse("2026-12-10 {$time}", 'Asia/Jakarta')]);
        }

        dashboardTimezone($this->actor, 'Asia/Tokyo');

        $this->actingAs($this->actor)->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('trends.days.13', '2026-12-11')
                ->where('trends.sign_ins.13', 1)
                ->where('trends.sign_ins.12', 1)
                ->where('trends.signups.13', 1)
                ->where('trends.signups.12', 1));
    });
});

describe('chart', function () {
    it('returns one chart point per day of the range, today last', function () {
        $this->travelTo(now()->setTime(12, 0));
        $actor = Operator::factory()->create(['created_at' => now()->subDays(40)]);
        Operator::factory()->count(2)->create(['created_at' => now()->subHour()]);
        Operator::factory()->create(['created_at' => now()->subDays(2)]);
        Operator::factory()->create(['created_at' => now()->subDays(8)]);

        $week = $this->actingAs($actor)->getJson(route('api.dashboard.chart', ['range' => '7d']))->assertOk()->json();

        expect($week)->toHaveCount(7)
            ->and($week[6])->toBe(['date' => now()->format('Y-m-d'), 'count' => 2])
            ->and($week[4])->toBe(['date' => now()->subDays(2)->format('Y-m-d'), 'count' => 1])
            ->and($week[0]['date'])->toBe(now()->subDays(6)->format('Y-m-d'))
            ->and(array_sum(array_column($week, 'count')))->toBe(3);

        $month = $this->getJson(route('api.dashboard.chart', ['range' => '30d']))->assertOk()->json();

        expect($month)->toHaveCount(30)
            ->and(array_sum(array_column($month, 'count')))->toBe(4);
    });

    it('defaults the chart to seven days', function () {
        $this->actingAs(Operator::factory()->create())
            ->getJson(route('api.dashboard.chart'))
            ->assertOk()
            ->assertJsonCount(7);
    });

    it('returns 422 for an unknown range', function () {
        $this->actingAs(Operator::factory()->create())
            ->getJson(route('api.dashboard.chart', ['range' => '1y']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('range');
    });

    it('returns 401 to guests', function () {
        $this->getJson(route('api.dashboard.chart'))->assertUnauthorized();
    });
});
