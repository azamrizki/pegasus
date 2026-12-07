<?php

use App\Models\Operator;
use App\Models\OperatorLog;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Horizon\Contracts\JobRepository;
use Laravel\Horizon\Contracts\MasterSupervisorRepository;
use Laravel\Horizon\Contracts\MetricsRepository;
use Laravel\Horizon\Contracts\SupervisorRepository;
use Laravel\Horizon\Contracts\TagRepository;
use Laravel\Horizon\Contracts\WorkloadRepository;
use Laravel\Horizon\Jobs\RetryFailedJob;
use Laravel\Horizon\WaitTimeCalculator;
use Modules\Monitoring\Services\HorizonDashboardService;

/**
 * Horizon keeps its data in Redis, which the test suite does not run: every test binds mocks of the Horizon
 * repositories it reads. Dates are checked in UTC.
 */
beforeEach(function () {
    config(['app.timezone' => 'UTC']);
});

/**
 * An operator holding exactly these permissions (through a role of his own).
 *
 * @param  list<string>  $permissions
 */
function horizonActor(array $permissions = ['horizon.read']): Operator
{
    return Operator::factory()->withPermissions($permissions)->create();
}

/**
 * A job record as Horizon's Redis repository returns it: every field is text, the payload is JSON.
 *
 * @param  array<string, mixed>  $overrides
 */
function horizonJob(array $overrides = []): stdClass
{
    return (object) [
        'id' => 'job-1',
        'connection' => 'redis',
        'queue' => 'default',
        'name' => 'App\\Jobs\\SendReport',
        'status' => 'completed',
        'payload' => json_encode(['displayName' => 'App\\Jobs\\SendReport', 'tags' => ['report:7']]),
        'exception' => null,
        'context' => null,
        'failed_at' => null,
        'completed_at' => '1800000060.25',
        'retried_by' => null,
        'reserved_at' => '1800000000.5',
        'delay' => null,
        'index' => 0,
        ...$overrides,
    ];
}

describe('index', function () {
    it('renders the dashboard with the trim periods and the poll interval', function () {
        config(['horizon.trim' => ['recent' => 120, 'recent_failed' => 2880, 'failed' => 10080]]);

        $this->actingAs(horizonActor())
            ->get(route('monitor.horizon.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Monitoring::horizon/Index')
                ->has('pageHeader')
                ->where('periods', ['recentJobs' => 120, 'failedJobs' => 2880])
                ->where('pollInterval', HorizonDashboardService::POLL_INTERVAL));
    });

    it('falls back to the failed trim when there is no recent-failed one', function () {
        config(['horizon.trim' => ['recent' => 60, 'failed' => 10080]]);

        $this->actingAs(horizonActor())
            ->get(route('monitor.horizon.index'))
            ->assertInertia(fn (Assert $page) => $page->where('periods.failedJobs', 10080));
    });

    it('sends guests to the sign-in page', function () {
        $this->get(route('monitor.horizon.index'))->assertRedirect(route('auth.login'));
    });
});

it('forbids every page and feed to an operator without horizon.read', function (string $route, array $parameters) {
    $this->actingAs(horizonActor(['log-viewer.read']))
        ->getJson(route($route, $parameters))
        ->assertForbidden();
})->with([
    'index' => ['monitor.horizon.index', []],
    'stats' => ['monitor.horizon.api.stats', []],
    'workload' => ['monitor.horizon.api.workload', []],
    'masters' => ['monitor.horizon.api.masters', []],
    'recent jobs' => ['monitor.horizon.api.jobs.recent', []],
    'failed jobs' => ['monitor.horizon.api.jobs.failed', []],
    'pending jobs' => ['monitor.horizon.api.jobs.pending', []],
    'completed jobs' => ['monitor.horizon.api.jobs.completed', []],
    'silenced jobs' => ['monitor.horizon.api.jobs.silenced', []],
    'job' => ['monitor.horizon.api.jobs.show', ['id' => 'job-1']],
    'job metrics' => ['monitor.horizon.api.metrics.jobs', []],
    'queue metrics' => ['monitor.horizon.api.metrics.queues', []],
    'queue metric' => ['monitor.horizon.api.metrics.queue', ['id' => 'default']],
    'monitoring' => ['monitor.horizon.api.monitoring', []],
]);

describe('stats', function () {
    it('reports the status, processes, throughput, counts and the longest wait', function () {
        $this->mock(MasterSupervisorRepository::class)->shouldReceive('all')->andReturn([
            (object) ['name' => 'host-a', 'status' => 'running'],
            (object) ['name' => 'host-b', 'status' => 'paused'],
        ]);
        $this->mock(SupervisorRepository::class)->shouldReceive('all')->andReturn([
            (object) ['name' => 'host-a:supervisor-1', 'master' => 'host-a', 'processes' => ['redis:default' => 3, 'redis:mail' => 1]],
            (object) ['name' => 'host-b:supervisor-1', 'master' => 'host-b', 'processes' => ['redis:default' => 2]],
        ]);
        $this->mock(JobRepository::class, function ($mock) {
            $mock->shouldReceive('countRecent')->andReturn(42);
            $mock->shouldReceive('countRecentlyFailed')->andReturn(3);
        });
        $this->mock(MetricsRepository::class, function ($mock) {
            $mock->shouldReceive('jobsProcessedPerMinute')->andReturn(12.0);
            $mock->shouldReceive('queueWithMaximumRuntime')->andReturn('mail');
            $mock->shouldReceive('queueWithMaximumThroughput')->andReturn('default');
        });
        $this->mock(WaitTimeCalculator::class)->shouldReceive('calculate')->andReturn(['redis:mail' => 4.0, 'redis:default' => 17.6]);

        $this->actingAs(horizonActor())
            ->getJson(route('monitor.horizon.api.stats'))
            ->assertOk()
            ->assertExactJson([
                'status' => 'paused',
                'processes' => 6,
                'jobsPerMinute' => 12,
                'recentJobs' => 42,
                'failedJobs' => 3,
                'pausedMasters' => 1,
                'queueWithMaxRuntime' => 'mail',
                'queueWithMaxThroughput' => 'default',
                'wait' => ['queue' => 'default', 'seconds' => 18],
            ]);
    });

    it('reports Horizon as inactive when no master supervisor runs', function () {
        $this->mock(MasterSupervisorRepository::class)->shouldReceive('all')->andReturn([]);
        $this->mock(SupervisorRepository::class)->shouldReceive('all')->andReturn([]);
        $this->mock(JobRepository::class, function ($mock) {
            $mock->shouldReceive('countRecent')->andReturn(0);
            $mock->shouldReceive('countRecentlyFailed')->andReturn(0);
        });
        $this->mock(MetricsRepository::class, function ($mock) {
            $mock->shouldReceive('jobsProcessedPerMinute')->andReturn(0);
            $mock->shouldReceive('queueWithMaximumRuntime')->andReturn(null);
            $mock->shouldReceive('queueWithMaximumThroughput')->andReturn(null);
        });
        $this->mock(WaitTimeCalculator::class)->shouldReceive('calculate')->andReturn([]);

        $this->actingAs(horizonActor())
            ->getJson(route('monitor.horizon.api.stats'))
            ->assertOk()
            ->assertJson(['status' => 'inactive', 'processes' => 0, 'queueWithMaxRuntime' => null, 'wait' => null]);
    });

    it('reports Horizon as running when no master is paused', function () {
        $this->mock(MasterSupervisorRepository::class)->shouldReceive('all')->andReturn([(object) ['name' => 'host-a', 'status' => 'running']]);
        $this->mock(SupervisorRepository::class)->shouldReceive('all')->andReturn([]);
        $this->mock(JobRepository::class, function ($mock) {
            $mock->shouldReceive('countRecent')->andReturn(0);
            $mock->shouldReceive('countRecentlyFailed')->andReturn(0);
        });
        $this->mock(MetricsRepository::class, function ($mock) {
            $mock->shouldReceive('jobsProcessedPerMinute')->andReturn(0);
            $mock->shouldReceive('queueWithMaximumRuntime')->andReturn(null);
            $mock->shouldReceive('queueWithMaximumThroughput')->andReturn(null);
        });
        $this->mock(WaitTimeCalculator::class)->shouldReceive('calculate')->andReturn([]);

        $this->actingAs(horizonActor())
            ->getJson(route('monitor.horizon.api.stats'))
            ->assertJson(['status' => 'running', 'pausedMasters' => 0]);
    });
});

describe('workload', function () {
    it('lists the workload of every queue by name', function () {
        $this->mock(WorkloadRepository::class)->shouldReceive('get')->andReturn([
            ['name' => 'mail', 'length' => 2, 'wait' => 5, 'processes' => 1, 'split_queues' => null],
            ['name' => 'default', 'length' => 9, 'wait' => 30, 'processes' => 3, 'split_queues' => null],
        ]);

        $this->actingAs(horizonActor())
            ->getJson(route('monitor.horizon.api.workload'))
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.name', 'default')
            ->assertJsonPath('0.length', 9)
            ->assertJsonPath('1.name', 'mail');
    });
});

describe('masters', function () {
    it('lists the master supervisors with their own supervisors', function () {
        $this->mock(MasterSupervisorRepository::class)->shouldReceive('all')->andReturn([
            (object) ['name' => 'host-b', 'environment' => 'production', 'pid' => '200', 'status' => 'running', 'supervisors' => ['host-b:supervisor-1']],
            (object) ['name' => 'host-a', 'environment' => null, 'pid' => '100', 'status' => 'paused', 'supervisors' => ['host-a:supervisor-1']],
        ]);
        $this->mock(SupervisorRepository::class)->shouldReceive('all')->andReturn([
            (object) ['name' => 'host-a:supervisor-1', 'master' => 'host-a', 'pid' => '101', 'status' => 'paused', 'processes' => ['redis:default' => 2], 'options' => ['queue' => 'default']],
            (object) ['name' => 'host-b:supervisor-1', 'master' => 'host-b', 'pid' => '201', 'status' => 'running', 'processes' => ['redis:mail' => 1], 'options' => ['queue' => 'mail']],
        ]);

        $this->actingAs(horizonActor())
            ->getJson(route('monitor.horizon.api.masters'))
            ->assertOk()
            ->assertExactJson([
                [
                    'name' => 'host-a', 'environment' => null, 'pid' => '100', 'status' => 'paused',
                    'supervisors' => [['name' => 'host-a:supervisor-1', 'pid' => '101', 'status' => 'paused', 'processes' => ['redis:default' => 2], 'options' => ['queue' => 'default']]],
                ],
                [
                    'name' => 'host-b', 'environment' => 'production', 'pid' => '200', 'status' => 'running',
                    'supervisors' => [['name' => 'host-b:supervisor-1', 'pid' => '201', 'status' => 'running', 'processes' => ['redis:mail' => 1], 'options' => ['queue' => 'mail']]],
                ],
            ]);
    });
});

describe('job lists', function () {
    it('returns a page of the list with its total and formatted times', function (string $route, string $getter, string $counter) {
        $this->mock(JobRepository::class, function ($mock) use ($getter, $counter) {
            $mock->shouldReceive($getter)->once()->with(null)->andReturn(collect([horizonJob()]));
            $mock->shouldReceive($counter)->andReturn(51);
        });

        $this->actingAs(horizonActor())
            ->getJson(route($route))
            ->assertOk()
            ->assertExactJson([
                'jobs' => [[
                    'id' => 'job-1',
                    'index' => 0,
                    'name' => 'App\\Jobs\\SendReport',
                    'queue' => 'default',
                    'status' => 'completed',
                    'tags' => ['report:7'],
                    'time' => '2027-01-15 08:01:00',
                    'retries' => 0,
                ]],
                'total' => 51,
            ]);
    })->with([
        'recent' => ['monitor.horizon.api.jobs.recent', 'getRecent', 'countRecent'],
        'failed' => ['monitor.horizon.api.jobs.failed', 'getFailed', 'countFailed'],
        'pending' => ['monitor.horizon.api.jobs.pending', 'getPending', 'countPending'],
        'completed' => ['monitor.horizon.api.jobs.completed', 'getCompleted', 'countCompleted'],
        'silenced' => ['monitor.horizon.api.jobs.silenced', 'getSilenced', 'countSilenced'],
    ]);

    it('shows when a failed job failed and how often it was retried', function () {
        $failed = horizonJob([
            'status' => 'failed',
            'completed_at' => null,
            'failed_at' => '1800000120',
            'retried_by' => json_encode([['id' => 'job-2', 'status' => 'pending', 'retried_at' => 1800000180]]),
        ]);
        $this->mock(JobRepository::class, function ($mock) use ($failed) {
            $mock->shouldReceive('getFailed')->andReturn(collect([$failed]));
            $mock->shouldReceive('countFailed')->andReturn(1);
        });

        $this->actingAs(horizonActor())
            ->getJson(route('monitor.horizon.api.jobs.failed'))
            ->assertJsonPath('jobs.0.time', '2027-01-15 08:02:00')
            ->assertJsonPath('jobs.0.retries', 1);
    });

    it('continues after the given list index', function () {
        $this->mock(JobRepository::class, function ($mock) {
            $mock->shouldReceive('getRecent')->once()->with('49')->andReturn(collect());
            $mock->shouldReceive('countRecent')->andReturn(60);
        });

        $this->actingAs(horizonActor())
            ->getJson(route('monitor.horizon.api.jobs.recent', ['starting_at' => 49]))
            ->assertOk()
            ->assertExactJson(['jobs' => [], 'total' => 60]);
    });

    it('starts at the newest job for the -1 index of Horizon\'s own dashboard', function () {
        $this->mock(JobRepository::class, function ($mock) {
            $mock->shouldReceive('getRecent')->once()->with(null)->andReturn(collect());
            $mock->shouldReceive('countRecent')->andReturn(0);
        });

        $this->actingAs(horizonActor())
            ->getJson(route('monitor.horizon.api.jobs.recent', ['starting_at' => -1]))
            ->assertOk();
    });

    it('rejects an index that is not a number', function () {
        $this->actingAs(horizonActor())
            ->getJson(route('monitor.horizon.api.jobs.recent', ['starting_at' => 'abc']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('starting_at');
    });
});

describe('job', function () {
    it('returns everything Horizon remembers of the job', function () {
        $job = horizonJob([
            'status' => 'failed',
            'failed_at' => '1800000120',
            'exception' => 'RuntimeException: boom',
            'context' => json_encode(['attempt' => 2]),
        ]);
        $this->mock(JobRepository::class)->shouldReceive('getJobs')->once()->with(['job-1'])->andReturn(collect([$job]));

        $this->actingAs(horizonActor())
            ->getJson(route('monitor.horizon.api.jobs.show', ['id' => 'job-1']))
            ->assertOk()
            ->assertJson([
                'id' => 'job-1',
                'connection' => 'redis',
                'status' => 'failed',
                'time' => '2027-01-15 08:02:00',
                'reserved_at' => '2027-01-15 08:00:00',
                'completed_at' => '2027-01-15 08:01:00',
                'failed_at' => '2027-01-15 08:02:00',
                'exception' => 'RuntimeException: boom',
                'context' => ['attempt' => 2],
                'payload' => ['displayName' => 'App\\Jobs\\SendReport', 'tags' => ['report:7']],
                'retried_by' => [],
            ]);
    });

    it('returns 404 for a job Horizon no longer has', function () {
        $this->mock(JobRepository::class)->shouldReceive('getJobs')->andReturn(collect());

        $this->actingAs(horizonActor())
            ->getJson(route('monitor.horizon.api.jobs.show', ['id' => 'gone']))
            ->assertNotFound();
    });
});

describe('metrics', function () {
    it('lists the measured jobs and queues alphabetically', function () {
        $this->mock(MetricsRepository::class, function ($mock) {
            $mock->shouldReceive('measuredJobs')->andReturn(['App\\Jobs\\Zeta', 'App\\Jobs\\Alpha']);
            $mock->shouldReceive('measuredQueues')->andReturn(['mail', 'default']);
        });
        $actor = horizonActor();

        $this->actingAs($actor)->getJson(route('monitor.horizon.api.metrics.jobs'))->assertOk()->assertExactJson(['App\\Jobs\\Alpha', 'App\\Jobs\\Zeta']);
        $this->actingAs($actor)->getJson(route('monitor.horizon.api.metrics.queues'))->assertOk()->assertExactJson(['default', 'mail']);
    });

    it('returns the snapshots of a queue with the runtime in seconds and a clock label', function () {
        $this->mock(MetricsRepository::class)->shouldReceive('snapshotsForQueue')->once()->with('default')->andReturn([
            (object) ['throughput' => '15', 'runtime' => 1234.5678, 'wait' => 2, 'time' => 1800000000],
        ]);

        $this->actingAs(horizonActor())
            ->getJson(route('monitor.horizon.api.metrics.queue', ['id' => 'default']))
            ->assertOk()
            ->assertExactJson([['time' => 1800000000, 'label' => '08:00', 'throughput' => 15, 'runtime' => 1.235, 'wait' => 2]]);
    });
});

describe('monitoring', function () {
    it('lists the monitored tags by tag, failed jobs included in the count', function () {
        $this->mock(TagRepository::class, function ($mock) {
            $mock->shouldReceive('monitoring')->andReturn(['user:9', 'order:1']);
            $mock->shouldReceive('count')->with('user:9')->andReturn(4);
            $mock->shouldReceive('count')->with('failed:user:9')->andReturn(1);
            $mock->shouldReceive('count')->with('order:1')->andReturn(2);
            $mock->shouldReceive('count')->with('failed:order:1')->andReturn(0);
        });

        $this->actingAs(horizonActor())
            ->getJson(route('monitor.horizon.api.monitoring'))
            ->assertOk()
            ->assertExactJson([['tag' => 'order:1', 'count' => 2], ['tag' => 'user:9', 'count' => 5]]);
    });
});

describe('retry', function () {
    it('dispatches Horizon\'s retry of a failed job and audits it', function () {
        Bus::fake();
        $this->mock(JobRepository::class)->shouldReceive('getJobs')->with(['job-1'])->andReturn(collect([horizonJob(['status' => 'failed'])]));
        $actor = horizonActor(['horizon.read', 'horizon.update']);

        $this->actingAs($actor)
            ->postJson(route('monitor.horizon.api.jobs.retry', ['id' => 'job-1']))
            ->assertOk()
            ->assertExactJson(['retried' => true]);

        Bus::assertDispatched(RetryFailedJob::class, fn (RetryFailedJob $job): bool => $job->id === 'job-1');
        $log = OperatorLog::query()->where('event', 'retried')->sole();
        expect($log->operator_id)->toBe($actor->id)
            ->and($log->context)->toMatchArray(['module' => 'horizon', 'job_id' => 'job-1', 'job' => 'App\\Jobs\\SendReport', 'queue' => 'default']);
    });

    it('returns 404 for a job that did not fail', function (?stdClass $job) {
        Bus::fake();
        $this->mock(JobRepository::class)->shouldReceive('getJobs')->andReturn(collect($job === null ? [] : [$job]));

        $this->actingAs(horizonActor(['horizon.read', 'horizon.update']))
            ->postJson(route('monitor.horizon.api.jobs.retry', ['id' => 'job-1']))
            ->assertNotFound();

        Bus::assertNotDispatched(RetryFailedJob::class);
        expect(OperatorLog::query()->where('event', 'retried')->exists())->toBeFalse();
    })->with([
        'unknown' => [null],
        'completed' => [fn () => horizonJob()],
    ]);

    it('forbids an operator without horizon.update', function () {
        Bus::fake();

        $this->actingAs(horizonActor())
            ->postJson(route('monitor.horizon.api.jobs.retry', ['id' => 'job-1']))
            ->assertForbidden();

        Bus::assertNotDispatched(RetryFailedJob::class);
    });
});
