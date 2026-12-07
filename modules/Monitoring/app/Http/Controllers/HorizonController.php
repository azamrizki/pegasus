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
        private readonly HorizonDashboardService $dashboardService,
        private readonly HorizonJobService $jobService,
    ) {}

    /**
     * Show the dashboard; every figure is fetched by the page itself, so it renders without Redis.
     */
    public function index(): Response
    {
        return $this->render('Monitoring::horizon/Index', [
            'periods' => $this->dashboardService->periods(),
            'pollInterval' => HorizonDashboardService::POLL_INTERVAL,
        ]);
    }

    /**
     * The headline stats: status, processes, throughput, job counts and the longest wait.
     */
    public function stats(): JsonResponse
    {
        return response()->json($this->dashboardService->stats());
    }

    /**
     * The current workload of every queue.
     */
    public function workload(): JsonResponse
    {
        return response()->json($this->dashboardService->workload());
    }

    /**
     * The master supervisors with their supervisors and processes.
     */
    public function masters(): JsonResponse
    {
        return response()->json($this->dashboardService->masters());
    }

    /**
     * One page of the recent jobs.
     */
    public function recentJobs(HorizonJobListRequest $request): JsonResponse
    {
        return response()->json($this->jobService->list('recent', $request->afterIndex()));
    }

    /**
     * One page of the failed jobs.
     */
    public function failedJobs(HorizonJobListRequest $request): JsonResponse
    {
        return response()->json($this->jobService->list('failed', $request->afterIndex()));
    }

    /**
     * One page of the pending jobs.
     */
    public function pendingJobs(HorizonJobListRequest $request): JsonResponse
    {
        return response()->json($this->jobService->list('pending', $request->afterIndex()));
    }

    /**
     * One page of the completed jobs.
     */
    public function completedJobs(HorizonJobListRequest $request): JsonResponse
    {
        return response()->json($this->jobService->list('completed', $request->afterIndex()));
    }

    /**
     * One page of the silenced jobs.
     */
    public function silencedJobs(HorizonJobListRequest $request): JsonResponse
    {
        return response()->json($this->jobService->list('silenced', $request->afterIndex()));
    }

    /**
     * One job's details.
     *
     * @throws NotFoundHttpException When Horizon no longer has the job.
     */
    public function job(string $id): JsonResponse
    {
        return response()->json($this->jobService->show($id));
    }

    /**
     * The job classes Horizon has metrics for.
     */
    public function jobMetrics(): JsonResponse
    {
        return response()->json($this->dashboardService->measuredJobs());
    }

    /**
     * The queues Horizon has metrics for.
     */
    public function queueMetrics(): JsonResponse
    {
        return response()->json($this->dashboardService->measuredQueues());
    }

    /**
     * Throughput and runtime snapshots of one queue.
     */
    public function queueMetric(string $id): JsonResponse
    {
        return response()->json($this->dashboardService->queueSnapshots($id));
    }

    /**
     * The monitored tags and their job counts.
     */
    public function monitoring(): JsonResponse
    {
        return response()->json($this->dashboardService->monitoredTags());
    }

    /**
     * Retry a failed job.
     *
     * @throws NotFoundHttpException When the job is unknown or did not fail.
     */
    public function retry(string $id): JsonResponse
    {
        $this->jobService->retry($id);

        return response()->json(['retried' => true]);
    }
}
