<?php

namespace App\Actions\Upload;

use App\Support\Upload\UploadDisk;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Filesystem\Factory;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemException;

/**
 * Looks up one object of the uploads disk.
 */
final class FindStoredObject
{
    public function __construct(
        private readonly Factory $factory,
        #[Config('uploads.disk')] private readonly string $disk,
    ) {}

    /**
     * The size and modification time of `$key`, or null when it does not exist. The object is found by
     * listing its folder (S3 ListObjects), so no HEAD request is made.
     *
     * @return array{size: int, last_modified: int|null}|null
     */
    public function handle(string $key): ?array
    {
        $directory = dirname($key);

        try {
            $contents = UploadDisk::resolve($this->factory, $this->disk)
                ->getDriver()
                ->listContents($directory === '.' ? '' : $directory, false);

            foreach ($contents as $item) {
                if ($item instanceof FileAttributes && $item->path() === $key) {
                    return ['size' => (int) $item->fileSize(), 'last_modified' => $item->lastModified()];
                }
            }
        } catch (FilesystemException) {
            return null;
        }

        return null;
    }
}
