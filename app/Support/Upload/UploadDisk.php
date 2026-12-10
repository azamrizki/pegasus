<?php

namespace App\Support\Upload;

use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Filesystem\FilesystemAdapter;
use RuntimeException;

/**
 * Resolves the uploads disk when an action first needs it. The disk is not injected with `#[Storage]`
 * because building an S3 disk without a bucket name throws: a form carrying an upload field must still
 * load and validate an empty field while BUCKET_* is not configured.
 */
final class UploadDisk
{
    /**
     * The disk `$name` from `$factory`, as the adapter that signs URLs and exposes the Flysystem driver.
     *
     * @throws RuntimeException When the disk is not a Flysystem adapter.
     */
    public static function resolve(Factory $factory, string $name): FilesystemAdapter
    {
        $disk = $factory->disk($name);

        if (! $disk instanceof FilesystemAdapter) {
            throw new RuntimeException("The uploads disk [{$name}] is not a Flysystem disk.");
        }

        return $disk;
    }
}
