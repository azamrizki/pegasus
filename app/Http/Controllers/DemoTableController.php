<?php

namespace App\Http\Controllers;

use App\Http\Requests\DemoTableRequest;
use App\Services\DemoTransactionService;
use Illuminate\Http\JsonResponse;
use Inertia\Response;

/**
 * The table demo: every DataTable feature (filter panel, chips, totals, saved views, auto refresh)
 * and the summary cards, over made-up transactions.
 */
class DemoTableController extends Controller
{
    public function __construct(
        private readonly DemoTransactionService $demoTransactionService,
    ) {}

    /**
     * Show the demo page with today's figures for the summary cards.
     */
    public function index(): Response
    {
        $stats = $this->demoTransactionService
            ->stats();

        return $this->render(
            'DemoTable',
            ['stats' => $stats],
            ['label' => __('messages.demoTable.title'), 'icon' => 'tabler:table'],
        );
    }

    /**
     * One page of rows for the DataTable.
     */
    public function table(DemoTableRequest $request): JsonResponse
    {
        $filters = $request->filters();
        $rows = $this->demoTransactionService
            ->table($filters, $request->perPage(), $request->page());
        $summary = $this->demoTransactionService
            ->summary($filters);

        return response()->json([
            'success' => true,
            'data' => $rows,
            'summary' => $summary,
        ]);
    }
}
