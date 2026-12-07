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
        private readonly Filesystem $files,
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

        foreach ($this->files->glob($root.DIRECTORY_SEPARATOR.'*.log') as $path) {
            $real = realpath($path);

            if ($real === false || ! $this->files->isFile($real) || dirname($real) !== $root) {
                continue;
            }

            $logs[] = [
                'name' => basename($path),
                'size' => (int) $this->files->size($real),
                'modified' => (int) $this->files->lastModified($real),
            ];
        }

        usort($logs, fn (array $a, array $b): int => [$b['modified'], $a['name']] <=> [$a['modified'], $b['name']]);

        return $logs;
    }
}
