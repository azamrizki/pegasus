<?php

namespace Modules\Log\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Inertia\Response;
use Modules\Log\Http\Requests\OperatorLogTableRequest;
use Modules\Log\Services\OperatorLogService;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Operator log: the audit trail DataTable page and its JSON/export endpoints. Read-only.
 */
class OperatorLogController extends Controller
{
    /** Module alias in the `modules` table: drives the auto-resolved page header. */
    protected ?string $moduleAlias = 'log-operator';

    public function __construct(
        private readonly OperatorLogService $operatorLogService,
    ) {}

    /**
     * Show the operator log table with the choices of its filters; rows come from {@see self::table()}.
     */
    public function index(): Response
    {
        $filterOptions = $this->operatorLogService
            ->filterOptions();

        return $this->render('Log::Operator', $filterOptions);
    }

    /**
     * One page of the operator log DataTable, with the table summary.
     */
    public function table(OperatorLogTableRequest $request): JsonResponse
    {
        $rows = $this->operatorLogService
            ->table($request->filters(), $request->perPage());

        $summary = $this->operatorLogService
            ->tableSummary($request->filters());

        return response()->json([
            'success' => true,
            'data' => $rows,
            'summary' => $summary,
        ]);
    }

    /**
     * Download the log rows the table currently shows as CSV or XLSX.
     */
    public function export(OperatorLogTableRequest $request): StreamedResponse
    {
        return $this->operatorLogService
            ->export($request->filters(), $request->exportFormat());
    }
}
