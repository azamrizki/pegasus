<?php

namespace App\Actions\Upload;

use App\Support\Upload\UploadDisk;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Filesystem\Factory;
use League\Flysystem\FileAttributes;

/**
 * Deletes the temporary uploads nobody saved in time.
 */
final class DeleteStaleUploads
{
    public function __construct(
        private readonly Factory $factory,
        #[Config('uploads.disk')] private readonly string $disk,
    ) {}

    /**
     * Delete every object under `$prefix` last modified before the unix time `$before`. The ages come from
     * the listing itself (S3 ListObjects); an object without one is left alone.
     *
     * @return int How many objects were deleted.
     */
    public function handle(string $prefix, int $before): int
    {
        $filesystemAdapter = UploadDisk::resolve($this->factory, $this->disk);
        $deleted = 0;

        $contents = $filesystemAdapter->getDriver()->listContents($prefix, true);

        foreach ($contents as $item) {
            $lastModified = $item instanceof FileAttributes ? $item->lastModified() : null;

            if ($lastModified === null || $lastModified >= $before) {
                continue;
            }

            if ($filesystemAdapter->delete($item->path())) {
                $deleted++;
            }
        }

        return $deleted;
    }
}
