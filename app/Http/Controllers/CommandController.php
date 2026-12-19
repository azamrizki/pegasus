<?php

namespace App\Http\Controllers;

use App\Http\Requests\Command\CommandSearchRequest;
use App\Models\Operator;
use App\Services\CommandSearchService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

/**
 * The JSON behind the command palette (Ctrl/⌘ K): record search and the "Add …" actions.
 */
class CommandController extends Controller
{
    public function __construct(
        private readonly CommandSearchService $commandSearchService,
    ) {}

    /**
     * Record groups matching `?q=`, only from the providers the operator may use.
     */
    public function search(CommandSearchRequest $request, #[CurrentUser] Operator $actor): JsonResponse
    {
        $results = $this->commandSearchService
            ->search($actor, $request->term());

        return response()->json($results);
    }

    /**
     * The "Add …" actions of the menu modules the operator may create in.
     */
    public function actions(#[CurrentUser] Operator $actor): JsonResponse
    {
        $actions = $this->commandSearchService
            ->actions($actor);

        return response()->json($actions);
    }
}
