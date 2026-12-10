<?php

namespace App\Actions\Upload;

use App\Support\Upload\UploadDisk;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Filesystem\Factory;

/**
 * Deletes one object of the uploads disk.
 */
final class DeleteStoredObject
{
    public function __construct(
        private readonly Factory $factory,
        #[Config('uploads.disk')] private readonly string $disk,
    ) {}

    /**
     * Delete `$path`; a missing object counts as deleted.
     *
     * @return bool Whether the disk accepted the delete.
     */
    public function handle(string $path): bool
    {
        return UploadDisk::resolve($this->factory, $this->disk)
            ->delete($path);
    }
}
