<?php

namespace Modules\Showcase\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Inertia\Response;
use Modules\Showcase\Http\Requests\TransactionTableRequest;
use Modules\Showcase\Services\TransactionService;

/**
 * The table part of the showcase: every DataTable feature (filter panel, chips, totals, saved views, auto refresh)
 * and the summary cards, over made-up transactions.
 */
class ShowcaseTableController extends Controller
{
    /** Module alias in the `modules` table: drives the page header. */
    protected ?string $moduleAlias = 'showcase';

    public function __construct(
        private readonly TransactionService $transactionService,
    ) {}

    /**
     * Show the table page with today's figures for the summary cards.
     */
    public function index(): Response
    {
        $stats = $this->transactionService
            ->stats();

        return $this->render('Showcase::Table', ['stats' => $stats], __('messages.showcase.sections.table.title'), __('messages.showcase.sections.table.description'));
    }

    /**
     * One page of rows for the DataTable.
     */
    public function rows(TransactionTableRequest $request): JsonResponse
    {
        $filters = $request->filters();
        $rows = $this->transactionService
            ->table($filters, $request->perPage(), $request->page());
        $summary = $this->transactionService
            ->summary($filters);

        return response()->json([
            'success' => true,
            'data' => $rows,
            'summary' => $summary,
        ]);
    }
}
