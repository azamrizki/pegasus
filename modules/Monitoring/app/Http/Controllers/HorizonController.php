<?php

namespace Modules\Monitoring\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Inertia\Response;
use Modules\Monitoring\Http\Requests\HorizonJobListRequest;
use Modules\Monitoring\Services\HorizonDashboardService;
use Modules\Monitoring\Services\HorizonJobService;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The in-app Horizon dashboard: the page and the JSON feeds it polls, plus retrying a failed job. The figures
 * come from Horizon's own repositories, so they match the native dashboard.
 */
class HorizonController extends Controller
{
    /** Module alias in the `modules` table: drives the auto-resolved page header. */
    protected ?string $moduleAlias = 'horizon';

    public function __construct(
        private readonly HorizonDashboardService $horizonDashboardService,
        private readonly HorizonJobService $horizonJobService,
    ) {}

    /**
     * Show the dashboard; every figure is fetched by the page itself, so it renders without Redis.
     */
    public function index(): Response
    {
        $periods = $this->horizonDashboardService
            ->periods();

        return $this->render('Monitoring::horizon/Index', [
            'periods' => $periods,
            'pollInterval' => HorizonDashboardService::POLL_INTERVAL,
        ]);
    }

    /**
     * The headline stats: status, processes, throughput, job counts and the longest wait.
     */
    public function stats(): JsonResponse
    {
        $stats = $this->horizonDashboardService
            ->stats();

        return response()->json($stats);
    }

    /**
     * The current workload of every queue.
     */
    public function workload(): JsonResponse
    {
        $workload = $this->horizonDashboardService
            ->workload();

        return response()->json($workload);
    }

    /**
     * The master supervisors with their supervisors and processes.
     */
    public function masters(): JsonResponse
    {
        $masters = $this->horizonDashboardService
            ->masters();

        return response()->json($masters);
    }

    /**
     * One page of the recent jobs.
     */
    public function recentJobs(HorizonJobListRequest $request): JsonResponse
    {
        $jobs = $this->horizonJobService
            ->list('recent', $request->afterIndex());

        return response()->json($jobs);
    }

    /**
     * One page of the failed jobs.
     */
    public function failedJobs(HorizonJobListRequest $request): JsonResponse
    {
        $jobs = $this->horizonJobService
            ->list('failed', $request->afterIndex());

        return response()->json($jobs);
    }

    /**
     * One page of the pending jobs.
     */
    public function pendingJobs(HorizonJobListRequest $request): JsonResponse
    {
        $jobs = $this->horizonJobService
            ->list('pending', $request->afterIndex());

        return response()->json($jobs);
    }

    /**
     * One page of the completed jobs.
     */
    public function completedJobs(HorizonJobListRequest $request): JsonResponse
    {
        $jobs = $this->horizonJobService
            ->list('completed', $request->afterIndex());

        return response()->json($jobs);
    }

    /**
     * One page of the silenced jobs.
     */
    public function silencedJobs(HorizonJobListRequest $request): JsonResponse
    {
        $jobs = $this->horizonJobService
            ->list('silenced', $request->afterIndex());

        return response()->json($jobs);
    }

    /**
     * One job's details.
     *
     * @throws NotFoundHttpException When Horizon no longer has the job.
     */
    public function job(string $id): JsonResponse
    {
        $job = $this->horizonJobService
            ->show($id);

        return response()->json($job);
    }

    /**
     * The job classes Horizon has metrics for.
     */
    public function jobMetrics(): JsonResponse
    {
        $measuredJobs = $this->horizonDashboardService
            ->measuredJobs();

        return response()->json($measuredJobs);
    }

    /**
     * The queues Horizon has metrics for.
     */
    public function queueMetrics(): JsonResponse
    {
        $measuredQueues = $this->horizonDashboardService
            ->measuredQueues();

        return response()->json($measuredQueues);
    }

    /**
     * Throughput and runtime snapshots of one queue.
     */
    public function queueMetric(string $id): JsonResponse
    {
        $snapshots = $this->horizonDashboardService
            ->queueSnapshots($id);

        return response()->json($snapshots);
    }

    /**
     * The monitored tags and their job counts.
     */
    public function monitoring(): JsonResponse
    {
        $tags = $this->horizonDashboardService
            ->monitoredTags();

        return response()->json($tags);
    }

    /**
     * Retry a failed job.
     *
     * @throws NotFoundHttpException When the job is unknown or did not fail.
     */
    public function retry(string $id): JsonResponse
    {
        $this->horizonJobService
            ->retry($id);

        return response()->json(['retried' => true]);
    }
}
