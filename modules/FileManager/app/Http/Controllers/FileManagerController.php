<?php

namespace Modules\FileManager\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;
use Modules\FileManager\Http\Requests\DeleteEntriesRequest;
use Modules\FileManager\Http\Requests\DownloadFileRequest;
use Modules\FileManager\Http\Requests\ListDirectoryRequest;
use Modules\FileManager\Http\Requests\RenameEntryRequest;
use Modules\FileManager\Http\Requests\StoreFileRequest;
use Modules\FileManager\Http\Requests\StoreFolderRequest;
use Modules\FileManager\Services\FileManagerService;
use Modules\FileManager\Support\StoragePath;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The file browser of the `bucket` disk: the page, its JSON listing and upload endpoints,
 * folder creation, rename, delete, download, and the public `/assets/{path}` proxy. Use cases
 * and auditing live in {@see FileManagerService}.
 */
class FileManagerController extends Controller
{
    /** Module alias in the `modules` table: drives the auto-resolved page header. */
    protected ?string $moduleAlias = 'file-manager';

    public function __construct(
        private readonly FileManagerService $fileManager,
    ) {}

    /**
     * Show the file browser; it loads directory listings itself.
     */
    public function index(): Response
    {
        return $this->render('FileManager::Index');
    }

    /**
     * One directory level as JSON.
     */
    public function list(ListDirectoryRequest $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->fileManager->list($request->directory()),
        ]);
    }

    /**
     * Upload files into a directory. Answers JSON so the browser can track per-file upload
     * progress without following a redirect; validation failures come back as a 422.
     */
    public function store(StoreFileRequest $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => ['paths' => $this->fileManager->upload($request->directory(), $request->uploads())],
        ]);
    }

    /**
     * Create a folder in a directory.
     */
    public function folder(StoreFolderRequest $request): RedirectResponse
    {
        $this->fileManager->makeDirectory($request->directory(), $request->name());

        return back()->with('success', __('messages.fileManager.flash.folderCreated'));
    }

    /**
     * Rename a file or folder.
     */
    public function rename(RenameEntryRequest $request): RedirectResponse
    {
        $this->fileManager->rename($request->entry(), $request->type(), $request->name());

        return back()->with('success', __('messages.fileManager.flash.renamed'));
    }

    /**
     * Delete the selected files and folders.
     */
    public function destroy(DeleteEntriesRequest $request): RedirectResponse
    {
        $deleted = $this->fileManager->delete($request->entries());

        return back()->with('success', trim(str_replace('{count}', (string) $deleted, trans_choice('messages.fileManager.flash.deleted', $deleted))));
    }

    /**
     * Redirect to a short-lived signed URL that downloads the file.
     */
    public function download(DownloadFileRequest $request): RedirectResponse
    {
        return redirect()->away($this->fileManager->downloadUrl($request->filePath()));
    }

    /**
     * Public proxy: stream an object at a clean URL on this app's domain without exposing
     * bucket credentials or a signed URL. Unsafe paths are simply not found.
     */
    public function serve(string $path): StreamedResponse
    {
        $file = StoragePath::tryEntry($path);

        abort_if($file === null, 404);

        return $this->fileManager->stream($file);
    }
}
