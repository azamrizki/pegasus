<?php

namespace Modules\Log\Services;

use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Modules\Log\Actions\ListLogFiles;
use Modules\Log\Actions\ReadLogChunk;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The read-only log viewer: lists the `storage/logs/*.log` files and pages through one of them as parsed
 * Laravel log entries (datetime, environment, level, message, stack trace), newest first. A page is read
 * backwards from a byte offset, chunk by chunk, so the file is never loaded whole; the level and search
 * filters are applied while reading, and the next page starts where this one stopped.
 *
 * Only names in the listing are ever opened: anything else, traversal included, is a 404.
 *
 * @phpstan-type LogFile array{name: string, size: int, size_label: string, modified_at: string}
 * @phpstan-type LogEntry array{id: int, datetime: string|null, env: string|null, level: string|null, message: string, details: string|null}
 * @phpstan-type LogPage array{file: LogFile, entries: list<LogEntry>, offset: int, hasMore: bool}
 * @phpstan-type ContentQuery array{file: string, before: int|null, level: string|null, search: string|null}
 * @phpstan-type ParsedEntry array{offset: int, datetime: string|null, env: string|null, level: string|null, lines: list<string>}
 */
final readonly class LogViewerService
{
    /** Monolog levels, most severe first: the level filter's choices. */
    public const LEVELS = ['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug'];

    /** Entries per page. */
    public const PAGE_ENTRIES = 100;

    /** Bytes read per chunk. */
    private const CHUNK_BYTES = 512 * 1024;

    /** Chunks scanned per page at most, so a filter matching nothing still answers quickly. */
    private const MAX_CHUNKS = 16;

    /** Characters kept of an entry's first line and of its following lines. */
    private const MESSAGE_LIMIT = 2_000;

    private const DETAILS_LIMIT = 100_000;

    /** First line of an entry: `[2026-12-07 10:00:00] local.ERROR: message`. */
    private const HEADER = '/^\[(\d{4}-\d{2}-\d{2}[T ][^\]]*)\]\s+([\w.-]+)\.([A-Za-z]+):\s?(.*)$/';

    public function __construct(
        private ListLogFiles $listLogFiles,
        private ReadLogChunk $readLogChunk,
    ) {}

    /**
     * The log files the viewer offers, most recently modified first.
     *
     * @return list<LogFile>
     */
    public function files(): array
    {
        $logFiles = $this->listLogFiles
            ->handle();

        return array_map(fn (array $file): array => [
            'name' => $file['name'],
            'size' => $file['size'],
            'size_label' => $this->sizeLabel($file['size']),
            'modified_at' => date('Y-m-d H:i:s', $file['modified']),
        ], $logFiles);
    }

    /**
     * One page of entries of a log file, newest first. `before` is the byte offset the page reads back
     * from (the end of the file when null); the answer's `offset` is where the next, older page starts.
     *
     * @param  ContentQuery  $query
     * @return LogPage
     *
     * @throws NotFoundHttpException When the file is not one of the listed logs.
     */
    public function content(array $query): array
    {
        $file = $this->findFile($query['file']);
        $cursor = $query['before'];
        $entries = [];
        $chunks = 0;

        do {
            $chunk = $this->readLogChunk
                ->handle($file['name'], $cursor, self::CHUNK_BYTES);

            if ($chunk === null) {
                throw new NotFoundHttpException('Log file not found.');
            }

            $parsed = $this->parse($chunk['content'], $chunk['offset']);
            $cursor = $parsed['start'];
            $chunks++;

            foreach (array_reverse($parsed['entries']) as $entry) {
                if (! $this->matches($entry, $query['level'], $query['search'])) {
                    continue;
                }

                $entries[] = $this->present($entry);

                if (count($entries) >= self::PAGE_ENTRIES) {
                    $cursor = $entry['offset'];

                    break 2;
                }
            }
        } while ($cursor > 0 && $chunks < self::MAX_CHUNKS);

        return ['file' => $file, 'entries' => $entries, 'offset' => $cursor, 'hasMore' => $cursor > 0];
    }

    /**
     * The listed log file of that exact name.
     *
     * @return LogFile
     *
     * @throws NotFoundHttpException
     */
    private function findFile(string $name): array
    {
        foreach ($this->files() as $file) {
            if ($file['name'] === $name) {
                return $file;
            }
        }

        throw new NotFoundHttpException('Log file not found.');
    }

    /**
     * Split a chunk into entries in file order. `start` is where the chunk's complete entries begin: lines
     * before the first entry header belong to an older entry and are left for the next page, unless the
     * chunk is the start of the file or holds no header at all (then they form an entry of their own).
     *
     * @return array{entries: list<ParsedEntry>, start: int}
     */
    private function parse(string $content, int $offset): array
    {
        $entries = [];
        $orphan = null;
        $current = null;
        $position = 0;
        $length = strlen($content);

        while ($position < $length) {
            $break = strpos($content, "\n", $position);
            $end = $break === false ? $length : $break;
            $line = rtrim(substr($content, $position, $end - $position), "\r");
            $lineOffset = $offset + $position;
            $position = $end + 1;

            if (preg_match(self::HEADER, $line, $match) === 1) {
                if ($current !== null) {
                    $entries[] = $current;
                }

                $current = ['offset' => $lineOffset, 'datetime' => $match[1], 'env' => $match[2], 'level' => strtolower($match[3]), 'lines' => [$match[4]]];
            } elseif ($current !== null) {
                $current['lines'][] = $line;
            } else {
                $orphan ??= ['offset' => $lineOffset, 'datetime' => null, 'env' => null, 'level' => null, 'lines' => []];
                $orphan['lines'][] = $line;
            }
        }

        if ($current !== null) {
            $entries[] = $current;
        }

        if ($orphan !== null && ($offset === 0 || $entries === [])) {
            return ['entries' => [$orphan, ...$entries], 'start' => $offset];
        }

        return ['entries' => $entries, 'start' => $entries[0]['offset'] ?? $offset];
    }

    /**
     * Whether an entry passes the level filter and contains the search text (case-insensitive).
     *
     * @param  ParsedEntry  $entry
     */
    private function matches(array $entry, ?string $level, ?string $search): bool
    {
        if ($level !== null && $entry['level'] !== $level) {
            return false;
        }

        return $search === null || mb_stripos(implode("\n", $entry['lines']), $search) !== false;
    }

    /**
     * An entry as the viewer shows it: its first line as the message, the rest (stack trace, context) as
     * collapsible details. The byte offset of its first line is its id within the file.
     *
     * @param  ParsedEntry  $entry
     * @return LogEntry
     */
    private function present(array $entry): array
    {
        $lines = $entry['lines'];
        $message = (string) array_shift($lines);
        $details = rtrim(implode("\n", $lines));

        return [
            'id' => $entry['offset'],
            'datetime' => $entry['datetime'],
            'env' => $entry['env'],
            'level' => $entry['level'],
            'message' => Str::limit($message, self::MESSAGE_LIMIT),
            'details' => $details === '' ? null : Str::limit($details, self::DETAILS_LIMIT),
        ];
    }

    /**
     * A byte size as text: `512 B`, `1.5 KB`, `20.3 MB`.
     */
    private function sizeLabel(int $bytes): string
    {
        return Number::fileSize($bytes, maxPrecision: 1);
    }
}
