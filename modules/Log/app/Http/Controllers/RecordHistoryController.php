<?php

namespace Modules\Log\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Operator;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Modules\Log\Http\Requests\RecordHistoryRequest;
use Modules\Log\Http\Requests\RestoreRecordHistoryRequest;
use Modules\Log\Services\RecordHistoryService;

/**
 * The change history of one record (operator, role, module, ...) as JSON, for the history sheet and tab, and the
 * restore of values from it.
 */
class RecordHistoryController extends Controller
{
    public function __construct(
        private readonly RecordHistoryService $recordHistoryService,
    ) {}

    /**
     * One page of the record's history: `{ items, next_before, total }`.
     */
    public function show(RecordHistoryRequest $request, #[CurrentUser] Operator $actor, string $subject, int $id): JsonResponse
    {
        $history = $this->recordHistoryService
            ->page($actor, $subject, $id, $request->before());

        return response()->json($history);
    }

    /**
     * Set the chosen fields of an `updated` entry back to their value before it. 204 when saved; a refused field
     * or value answers 422 with the errors keyed by field.
     */
    public function restore(RestoreRecordHistoryRequest $request, #[CurrentUser] Operator $actor, string $subject, int $id): Response
    {
        $this->recordHistoryService
            ->restore($actor, $subject, $id, $request->entry(), $request->fields());

        return response()->noContent();
    }
}
