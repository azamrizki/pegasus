<?php

namespace Modules\Log\Actions;

/**
 * Reads one chunk of a log file under `storage/logs`, walking backwards from a byte offset, so a
 * multi-hundred-megabyte log never lands in memory at once.
 */
final class ReadLogChunk
{
    /**
     * The bytes before `$before` (the end of the file when null), at most `$bytes` of them, starting on a
     * line boundary: a chunk that starts mid-file drops its partial first line unless that line is all it
     * holds. Null when the name is not a log file directly in the directory (traversal, symlink out, gone).
     *
     * @return array{content: string, offset: int, size: int}|null
     */
    public function handle(string $name, ?int $before, int $bytes): ?array
    {
        $root = realpath(storage_path('logs'));

        if ($root === false || $name !== basename($name) || ! str_ends_with($name, '.log')) {
            return null;
        }

        $path = realpath($root.DIRECTORY_SEPARATOR.$name);

        if ($path === false || ! is_file($path) || dirname($path) !== $root) {
            return null;
        }

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return null;
        }

        try {
            $stat = fstat($handle);
            $size = $stat === false ? 0 : $stat['size'];
            $end = $before === null ? $size : max(0, min($before, $size));
            $offset = max(0, $end - $bytes);
            $length = $end - $offset;
            $content = '';

            if ($length > 0 && fseek($handle, $offset) === 0) {
                $content = (string) fread($handle, $length);
            }
        } finally {
            fclose($handle);
        }

        $break = $offset > 0 ? strpos($content, "\n") : false;

        if ($break !== false && $break + 1 < strlen($content)) {
            $content = substr($content, $break + 1);
            $offset += $break + 1;
        }

        return ['content' => $content, 'offset' => $offset, 'size' => $size];
    }
}
