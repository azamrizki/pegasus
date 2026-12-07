<?php

namespace App\Http\Controllers;

use App\Http\Requests\Dashboard\DashboardChartRequest;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Inertia\Response;

/**
 * The dashboard at `/` and the JSON behind its signup chart.
 */
class DashboardController extends Controller
{
    /** Module alias in the `modules` table: drives the auto-resolved page header. */
    protected ?string $moduleAlias = 'dashboard';

    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {}

    /**
     * Show the stat cards, the role split and the recent activity.
     */
    public function index(): Response
    {
        $overview = $this->dashboardService
            ->overview();

        return $this->render('Dashboard', $overview);
    }

    /**
     * Operators created per day over the requested range.
     */
    public function chart(DashboardChartRequest $request): JsonResponse
    {
        $chart = $this->dashboardService
            ->chart($request->range());

        return response()->json($chart);
    }
}
