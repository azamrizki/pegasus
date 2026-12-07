<?php

namespace Modules\FileManager\Actions;

use Illuminate\Container\Attributes\Storage;
use Illuminate\Filesystem\FilesystemAdapter;
use Modules\FileManager\Support\FileManagerDisk;
use Modules\FileManager\Support\StoragePath;
use Throwable;

/**
 * Opens one object of the file manager's disk for reading.
 */
final class OpenReadStream
{
    public function __construct(
        #[Storage(FileManagerDisk::NAME)] private readonly FilesystemAdapter $filesystemAdapter,
    ) {}

    /**
     * A read stream on `$file` (a GetObject, not a HEAD), or null when it cannot be read.
     *
     * @return resource|null
     */
    public function handle(StoragePath $file): mixed
    {
        try {
            $stream = $this->filesystemAdapter
                ->readStream($file->value);
        } catch (Throwable) {
            return null;
        }

        return is_resource($stream) ? $stream : null;
    }
}
