<?php

namespace Modules\FileManager\Actions;

use Illuminate\Container\Attributes\Storage;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Modules\FileManager\Support\FileManagerDisk;
use Modules\FileManager\Support\StoragePath;

/**
 * Writes one uploaded file to the file manager's disk.
 */
final class StoreUpload
{
    public function __construct(
        #[Storage(FileManagerDisk::NAME)] private readonly FilesystemAdapter $filesystemAdapter,
    ) {}

    /**
     * Store the upload at `$target`, replacing a file of the same name.
     *
     * @return bool Whether the disk accepted the write.
     */
    public function handle(UploadedFile $file, StoragePath $target): bool
    {
        $stored = $this->filesystemAdapter
            ->putFileAs($target->parent()->value, $file, $target->name());

        return $stored !== false;
    }
}
