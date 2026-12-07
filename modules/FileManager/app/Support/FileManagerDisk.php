<?php

namespace Modules\FileManager\Support;

/**
 * The storage disk the file manager browses: the S3-compatible `bucket` disk of
 * config/filesystems.php (BUCKET_* environment variables).
 */
final class FileManagerDisk
{
    /** Disk name in `filesystems.disks`. */
    public const NAME = 'bucket';
}
