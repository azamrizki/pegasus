<?php

namespace Modules\FileManager\Actions;

use DateTimeInterface;
use Illuminate\Container\Attributes\Storage;
use Illuminate\Filesystem\FilesystemAdapter;
use League\Flysystem\FileAttributes;
use Modules\FileManager\Support\FileManagerDisk;
use Modules\FileManager\Support\StoragePath;

/**
 * Lists one directory level of the file manager's disk.
 */
final class ListDirectory
{
    public function __construct(
        #[Storage(FileManagerDisk::NAME)] private readonly FilesystemAdapter $filesystemAdapter,
    ) {}

    /**
     * The folders and files directly inside `$directory`, with a short-lived signed URL per
     * file for thumbnails and previews.
     *
     * Size and modification time come from the listing itself (S3 ListObjects), so no object
     * gets a HEAD request. The empty folder markers are left out. A missing directory lists empty.
     *
     * @return array{folders: list<array{name: string, path: string}>, files: list<array{name: string, path: string, size: int|null, last_modified: int|null, url: string}>}
     */
    public function handle(StoragePath $directory, DateTimeInterface $urlExpiresAt): array
    {
        $folders = [];
        $files = [];

        $contents = $this->filesystemAdapter
            ->getDriver()
            ->listContents($directory->value, false);

        foreach ($contents as $item) {
            $path = $item->path();
            $name = basename($path);

            if (! $item instanceof FileAttributes) {
                $folders[] = ['name' => $name, 'path' => $path];

                continue;
            }

            if ($name === StoragePath::FOLDER_MARKER) {
                continue;
            }

            $url = $this->filesystemAdapter
                ->temporaryUrl($path, $urlExpiresAt);

            $files[] = [
                'name' => $name,
                'path' => $path,
                'size' => $item->fileSize(),
                'last_modified' => $item->lastModified(),
                'url' => $url,
            ];
        }

        return ['folders' => $folders, 'files' => $files];
    }
}
