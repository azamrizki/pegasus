<?php

namespace Modules\Log\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Operator;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Modules\Log\Http\Requests\RecordHistoryRequest;
use Modules\Log\Services\RecordHistoryService;

/**
 * The change history of one record (operator, role, module, ...) as JSON, for the history sheet and tab.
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
}
