<?php

namespace Modules\FileManager\Actions;

use DateTimeInterface;
use Illuminate\Container\Attributes\Storage;
use Illuminate\Filesystem\FilesystemAdapter;
use Modules\FileManager\Support\FileManagerDisk;
use Modules\FileManager\Support\StoragePath;

/**
 * Signs a short-lived URL for one object of the file manager's disk.
 */
final class TemporaryFileUrl
{
    public function __construct(
        #[Storage(FileManagerDisk::NAME)] private readonly FilesystemAdapter $filesystemAdapter,
    ) {}

    /**
     * A signed URL that downloads `$file` until `$expiresAt`. Signing is local (no HEAD
     * request), so it works on endpoints that refuse HEAD.
     */
    public function handle(StoragePath $file, DateTimeInterface $expiresAt): string
    {
        return $this->filesystemAdapter
            ->temporaryUrl($file->value, $expiresAt, [
                'ResponseContentDisposition' => "attachment; filename*=UTF-8''".rawurlencode($file->name()),
            ]);
    }
}
