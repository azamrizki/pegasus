<?php

namespace Modules\Log\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Inertia\Response;
use Modules\Log\Http\Requests\LogContentRequest;
use Modules\Log\Services\LogViewerService;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Log viewer: read-only browser for the `storage/logs/*.log` files. Files are never written or deleted here.
 */
class LogViewerController extends Controller
{
    /** Module alias in the `modules` table: drives the auto-resolved page header. */
    protected ?string $moduleAlias = 'log-viewer';

    public function __construct(
        private readonly LogViewerService $logViewerService,
    ) {}

    /**
     * Show the viewer with the file list, so the picker renders at once.
     */
    public function index(): Response
    {
        $files = $this->logViewerService
            ->files();

        return $this->render('Log::Viewer', [
            'files' => $files,
            'levels' => LogViewerService::LEVELS,
        ]);
    }

    /**
     * One page of parsed entries of a log file, newest first (JSON).
     *
     * @throws NotFoundHttpException When the file is not one of the listed logs.
     */
    public function content(LogContentRequest $request): JsonResponse
    {
        $content = $this->logViewerService
            ->content($request->contentQuery());

        return response()->json($content);
    }
}
