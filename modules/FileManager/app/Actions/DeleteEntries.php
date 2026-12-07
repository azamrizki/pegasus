<?php

namespace Modules\FileManager\Actions;

use Illuminate\Container\Attributes\Storage;
use Illuminate\Filesystem\FilesystemAdapter;
use Modules\FileManager\Support\FileManagerDisk;
use Modules\FileManager\Support\StoragePath;

/**
 * Deletes files and folders from the file manager's disk.
 */
final class DeleteEntries
{
    public function __construct(
        #[Storage(FileManagerDisk::NAME)] private readonly FilesystemAdapter $filesystemAdapter,
    ) {}

    /**
     * Delete each file, and each folder with everything inside it.
     *
     * @param  list<array{path: StoragePath, type: 'file'|'folder'}>  $entries
     * @return list<string> The paths the disk reported as deleted.
     */
    public function handle(array $entries): array
    {
        $deleted = [];

        foreach ($entries as $entry) {
            if ($entry['type'] === 'folder') {
                $done = $this->filesystemAdapter
                    ->deleteDirectory($entry['path']->value);
            } else {
                $done = $this->filesystemAdapter
                    ->delete($entry['path']->value);
            }

            if ($done) {
                $deleted[] = $entry['path']->value;
            }
        }

        return $deleted;
    }
}
