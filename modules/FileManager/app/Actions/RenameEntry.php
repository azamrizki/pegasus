<?php

namespace Modules\FileManager\Actions;

use Illuminate\Container\Attributes\Storage;
use Illuminate\Filesystem\FilesystemAdapter;
use League\Flysystem\FilesystemException;
use Modules\FileManager\Support\FileManagerDisk;
use Modules\FileManager\Support\StoragePath;

/**
 * Renames a file or a folder on the file manager's disk.
 */
final class RenameEntry
{
    /**
     * Moves skip copying the ACL: S3-compatible stores without ACL support (R2, some CDNs)
     * would otherwise refuse the copy.
     */
    private const MOVE_CONFIG = ['retain_visibility' => false];

    public function __construct(
        #[Storage(FileManagerDisk::NAME)] private readonly FilesystemAdapter $filesystemAdapter,
    ) {}

    /**
     * Move a file, or every object under a folder, from `$from` to `$to`. Object stores have
     * no folder rename, so a folder is moved object by object; empty sub-folders of a local
     * disk are recreated at the target before the old tree is removed.
     *
     * @param  'file'|'folder'  $type
     *
     * @throws FilesystemException When the disk refuses a move.
     */
    public function handle(StoragePath $from, StoragePath $to, string $type): void
    {
        $driver = $this->filesystemAdapter
            ->getDriver();

        if ($type === 'file') {
            $driver->move($from->value, $to->value, self::MOVE_CONFIG);

            return;
        }

        $prefix = strlen($from->value);

        $directories = $this->filesystemAdapter
            ->allDirectories($from->value);

        foreach ($directories as $directory) {
            $driver->createDirectory($to->value.substr($directory, $prefix));
        }

        $files = $this->filesystemAdapter
            ->allFiles($from->value);

        foreach ($files as $file) {
            $driver->move($file, $to->value.substr($file, $prefix), self::MOVE_CONFIG);
        }

        $driver->deleteDirectory($from->value);
    }
}
