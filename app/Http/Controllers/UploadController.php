<?php

namespace App\Http\Controllers;

use App\Http\Requests\PresignUploadRequest;
use App\Models\Operator;
use App\Services\UploadService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

/**
 * The JSON endpoint behind direct browser uploads: it signs the PUT URL a form element uploads one file with.
 */
class UploadController extends Controller
{
    public function __construct(
        private readonly UploadService $uploadService,
    ) {}

    /**
     * A presigned PUT URL, the headers to send with it and the token the form submits afterwards.
     * Answers 503 when the bucket is not configured.
     */
    public function presign(PresignUploadRequest $request, #[CurrentUser] Operator $actor): JsonResponse
    {
        $presigned = $this->uploadService
            ->presign($actor, $request->filename(), $request->mime(), $request->size());

        return response()->json($presigned);
    }
}
