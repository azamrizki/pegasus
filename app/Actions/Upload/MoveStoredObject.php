<?php

namespace App\Actions\Upload;

use App\Support\Upload\UploadDisk;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Filesystem\Factory;

/**
 * Moves one object of the uploads disk to another key.
 */
final class MoveStoredObject
{
    public function __construct(
        private readonly Factory $factory,
        #[Config('uploads.disk')] private readonly string $disk,
    ) {}

    /**
     * Move `$from` to `$to`, replacing an object already there.
     *
     * @return bool Whether the disk accepted the move.
     */
    public function handle(string $from, string $to): bool
    {
        return UploadDisk::resolve($this->factory, $this->disk)
            ->move($from, $to);
    }
}
