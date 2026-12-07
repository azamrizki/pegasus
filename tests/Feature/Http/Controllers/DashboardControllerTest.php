<?php

use App\Models\Operator;
use App\Models\OperatorLog;
use App\Models\Role;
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
