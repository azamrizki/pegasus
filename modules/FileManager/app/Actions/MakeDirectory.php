<?php

namespace Modules\FileManager\Actions;

use Illuminate\Container\Attributes\Storage;
use Illuminate\Filesystem\FilesystemAdapter;
use Modules\FileManager\Support\FileManagerDisk;
use Modules\FileManager\Support\StoragePath;

/**
 * Creates a folder on the file manager's disk.
 */
final class MakeDirectory
{
    public function __construct(
        #[Storage(FileManagerDisk::NAME)] private readonly FilesystemAdapter $filesystemAdapter,
    ) {}

    /**
     * Write an empty marker object inside the folder: S3 has no real directories, so a
     * folder only exists while it holds at least one object.
     *
     * @return bool Whether the disk accepted the write.
     */
    public function handle(StoragePath $folder): bool
    {
        $written = $this->filesystemAdapter
            ->put($folder->value.'/'.StoragePath::FOLDER_MARKER, '');

        return $written !== false;
    }
}
