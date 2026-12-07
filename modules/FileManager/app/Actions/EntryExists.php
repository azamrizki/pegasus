<?php

namespace Modules\FileManager\Actions;

use Illuminate\Container\Attributes\Storage;
use Illuminate\Filesystem\FilesystemAdapter;
use Modules\FileManager\Support\FileManagerDisk;
use Modules\FileManager\Support\StoragePath;

/**
 * Checks whether a file or folder already sits at a path of the file manager's disk.
 */
final class EntryExists
{
    public function __construct(
        #[Storage(FileManagerDisk::NAME)] private readonly FilesystemAdapter $filesystemAdapter,
    ) {}

    /**
     * Whether `$path` is an existing file or a non-empty folder.
     */
    public function handle(StoragePath $path): bool
    {
        $fileExists = $this->filesystemAdapter
            ->fileExists($path->value);

        if ($fileExists) {
            return true;
        }

        return $this->filesystemAdapter
            ->directoryExists($path->value);
    }
}
