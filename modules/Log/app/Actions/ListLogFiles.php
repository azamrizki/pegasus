<?php

namespace Modules\Log\Actions;

use Illuminate\Filesystem\Filesystem;

/**
 * Lists the log files the viewer may open: the `*.log` files directly under `storage/logs`. A symlink
 * resolving outside that directory is left out.
 */
final class ListLogFiles
{
    public function __construct(
        private readonly Filesystem $filesystem,
    ) {}

    /**
     * Every readable log file, most recently modified first, then by name.
     *
     * @return list<array{name: string, size: int, modified: int}>
     */
    public function handle(): array
    {
        $root = realpath(storage_path('logs'));

        if ($root === false) {
            return [];
        }

        $logs = [];

        $paths = $this->filesystem
            ->glob($root.DIRECTORY_SEPARATOR.'*.log');

        foreach ($paths as $path) {
            $real = realpath($path);

            if ($real === false || dirname($real) !== $root) {
                continue;
            }

            $isFile = $this->filesystem
                ->isFile($real);

            if (! $isFile) {
                continue;
            }

            $size = $this->filesystem
                ->size($real);
            $modified = $this->filesystem
                ->lastModified($real);

            $logs[] = [
                'name' => basename($path),
                'size' => (int) $size,
                'modified' => (int) $modified,
            ];
        }

        usort($logs, fn (array $a, array $b): int => [$b['modified'], $a['name']] <=> [$a['modified'], $b['name']]);

        return $logs;
    }
}
