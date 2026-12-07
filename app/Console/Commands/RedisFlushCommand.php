<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Redis\Connections\Connection;
use Illuminate\Redis\Connections\PhpRedisConnection;
use Illuminate\Support\Facades\Redis;

/**
 * Deletes this application's Redis keys, scoped to its key prefixes.
 */
class RedisFlushCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'redis:flush
        {--connection=* : Limit the flush to the given Redis connection names}
        {--dry-run : Count the matching keys without deleting anything}
        {--force : Skip the confirmation prompt}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete every Redis key owned by this application (scoped to its key prefixes)';

    /**
     * Batch size used for both the SCAN cursor and the DEL calls.
     *
     * @var int<1, max>
     */
    protected int $batch = 500;

    /**
     * Scan each configured Redis connection for keys carrying that connection's
     * prefix and delete them, leaving keys of other applications untouched.
     */
    public function handle(): int
    {
        $targets = $this->targets();

        if ($targets === []) {
            $this->error('No prefixed Redis connection to flush.');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');

        $this->table(['Connection', 'Prefix'], collect($targets)->map(fn (string $prefix, string $name): array => [$name, $prefix])->values()->all());

        if (! $dryRun && ! $this->option('force') && ! $this->confirm('Delete every key matching the prefixes above?', false)) {
            $this->comment('Aborted.');

            return self::FAILURE;
        }

        $total = 0;

        foreach ($targets as $name => $prefix) {
            $count = $this->flush($name, $prefix, $dryRun);
            $total += $count;

            $this->line(sprintf('%s [%s] %d key(s) on connection [%s]', $dryRun ? 'Found' : 'Deleted', $prefix, $count, $name));
        }

        $this->info(sprintf('%s %d key(s) in total.', $dryRun ? 'Would delete' : 'Deleted', $total));

        return self::SUCCESS;
    }

    /**
     * Build the connection => prefix map to flush, skipping prefix-less
     * connections (their keys cannot be told apart from foreign ones) and
     * connections pointing at the same host, database and prefix.
     *
     * @return array<string, string>
     */
    protected function targets(): array
    {
        $config = config('database.redis', []);
        $only = array_filter((array) $this->option('connection'));
        $global = $config['options']['prefix'] ?? '';

        $targets = [];
        $seen = [];

        foreach ($config as $name => $connection) {
            if (! is_array($connection) || in_array($name, ['options', 'clusters'], true)) {
                continue;
            }

            if ($only !== [] && ! in_array($name, $only, true)) {
                continue;
            }

            $prefix = $connection['options']['prefix'] ?? $global;

            if ($prefix === '') {
                $this->warn("Connection [{$name}] has no key prefix — skipped so foreign keys stay untouched.");

                continue;
            }

            $fingerprint = implode('|', [
                $connection['url'] ?? $connection['host'] ?? '',
                $connection['port'] ?? '',
                $connection['database'] ?? '',
                $prefix,
            ]);

            if (isset($seen[$fingerprint])) {
                continue;
            }

            $seen[$fingerprint] = true;
            $targets[$name] = $prefix;
        }

        return $targets;
    }

    /**
     * Walk one connection with SCAN and delete the matching keys. The client
     * re-applies the prefix on DEL, so the prefix is stripped off first.
     * The walk ends when the server hands back cursor 0.
     */
    protected function flush(string $name, string $prefix, bool $dryRun): int
    {
        $connection = Redis::connection($name);
        $cursor = $this->initialCursor($connection);
        $count = 0;

        do {
            $result = $connection->scan($cursor, ['match' => $prefix.'*', 'count' => $this->batch]);

            if (! is_array($result)) {
                break;
            }

            [$cursor, $keys] = $result;
            $keys = array_values(array_filter((array) $keys, fn (string $key): bool => str_starts_with($key, $prefix)));

            if ($keys === []) {
                continue;
            }

            $count += count($keys);

            if ($dryRun) {
                continue;
            }

            foreach (array_chunk($keys, $this->batch) as $chunk) {
                $connection->del(...array_map(fn (string $key): string => substr($key, strlen($prefix)), $chunk));
            }
        } while ((string) $cursor !== '0');

        return $count;
    }

    /**
     * The cursor that starts a SCAN. phpredis 6.1+ reads a cursor of 0 as a
     * finished scan, so it must start from null; other clients start from "0".
     */
    protected function initialCursor(Connection $connection): ?string
    {
        $version = phpversion('redis');

        return $connection instanceof PhpRedisConnection && $version !== false && version_compare($version, '6.1.0', '>=') ? null : '0';
    }
}
