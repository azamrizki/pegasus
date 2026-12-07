<?php

namespace App\Support\QueryCache;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use stdClass;
use Throwable;
use WeakMap;

/**
 * Core engine behind the ->getCache()/->firstCache() builder macros.
 *
 * Consistency model: a cache key is the fingerprint of the *compiled* query —
 * connection, SQL, bindings, hydration mode and columns — so identical queries
 * share an entry and any difference (a changed where, order, limit or select)
 * yields a different key and can never be served the wrong result. Freshness is
 * a separate axis, handled by TTL (see config/query-cache.php).
 */
class QueryCache
{
    /**
     * Per-builder modifier state (cacheFor, cacheTags, …). A WeakMap keeps the
     * options bound to the builder instance without leaking memory or relying on
     * deprecated dynamic properties.
     *
     * @var WeakMap<object, stdClass>|null
     */
    protected static ?WeakMap $options = null;

    /** Return (creating if needed) the mutable options bag for a builder. */
    public static function options(object $builder): stdClass
    {
        static::$options ??= new WeakMap;

        if (! isset(static::$options[$builder])) {
            static::$options[$builder] = (object) [
                'ttl' => null,
                'forever' => false,
                'prefix' => null,
                'key' => null,
                'tags' => [],
                'store' => null,
                'bypass' => false,
            ];
        }

        return static::$options[$builder];
    }

    /** Set a single modifier option on a builder (used by the chainable macros). */
    public static function setOption(object $builder, string $key, mixed $value): void
    {
        static::options($builder)->{$key} = $value;
    }

    /**
     * Execute a builder through the cache. $method is 'get' or 'first'.
     *
     * @param  EloquentBuilder<Model>|QueryBuilder  $builder
     * @param  array<mixed>  $columns
     */
    public static function run(EloquentBuilder|QueryBuilder $builder, string $method, mixed $ttl, array $columns): mixed
    {
        $opts = static::options($builder);

        /** Resolve effective TTL: explicit arg > cacheFor > config default. */
        $forever = $opts->forever;
        $ttl ??= $opts->ttl;
        if ($ttl === null && ! $forever) {
            $ttl = config('query-cache.default_ttl');
        }

        /** Bypass paths behave exactly like the native terminals. */
        if (! static::enabled() || $opts->bypass || static::inTransaction($builder)) {
            return $builder->{$method}($columns);
        }

        $isEloquent = $builder instanceof EloquentBuilder;
        $eloquent = $isEloquent ? $builder->applyScopes() : null;
        $query = $isEloquent ? $eloquent->getQuery() : $builder;

        /** first() is limit-1 get(): shrink the payload and let the SQL differ. */
        if ($method === 'first') {
            $query->limit(1);
        }

        $mode = $isEloquent ? 'eloquent:'.get_class($builder->getModel()) : 'query';
        $key = $opts->key ?? static::makeKey($query, $mode, $opts->prefix, $method, $columns);
        $tags = static::tagsFor($query, $opts->tags);

        /** Cache plain arrays of rows — no class needs reconstructing on read. */
        $callback = fn (): array => $query->get($columns)->all();

        try {
            $repo = static::repository($opts->store, $tags);
            $rows = $forever
                ? $repo->rememberForever($key, $callback)
                : $repo->remember($key, $ttl, $callback);
        } catch (Throwable $e) {
            /** Never let a cache backend outage break a read — degrade to live. */
            Log::warning('Query cache read failed, falling back to live query: '.$e->getMessage());

            return $builder->{$method}($columns);
        }

        /** Hydration + first() shaping happen outside the cache boundary. */
        if ($isEloquent) {
            $models = $eloquent->hydrate($rows)->all();
            if (count($models) > 0) {
                $models = $eloquent->eagerLoadRelations($models);
            }
            $collection = $builder->getModel()->newCollection($models);

            return $method === 'first' ? $collection->first() : $collection;
        }

        $collection = new Collection($rows);

        return $method === 'first' ? $collection->first() : $collection;
    }

    /** Flush every entry written by the query cache (base tag). */
    public static function flush(?string $store = null): bool
    {
        return static::flushTags([static::baseTag()], $store);
    }

    /** Flush all entries whose query touched the given table. */
    public static function flushTable(string $table, ?string $store = null): bool
    {
        return static::flushTags([static::tableTag($table)], $store);
    }

    /**
     * Flush entries carrying any of the given tags.
     *
     * @param  list<string>  $tags
     */
    public static function flushTags(array $tags, ?string $store = null): bool
    {
        $repo = Cache::store($store ?? config('query-cache.store'));

        if (! static::supportsTags($repo)) {
            Log::warning('Query cache flush skipped: store is not taggable.');

            return false;
        }

        try {
            return $repo->tags($tags)->flush();
        } catch (Throwable $e) {
            Log::warning('Query cache flush failed: '.$e->getMessage());

            return false;
        }
    }

    /**
     * Forget the cached entry for a specific builder + terminal.
     *
     * @param  EloquentBuilder<Model>|QueryBuilder  $builder
     * @param  array<mixed>  $columns
     */
    public static function forget(EloquentBuilder|QueryBuilder $builder, string $method = 'get', array $columns = ['*'], ?string $store = null): bool
    {
        $isEloquent = $builder instanceof EloquentBuilder;
        $query = $isEloquent ? $builder->applyScopes()->getQuery() : $builder;

        if ($method === 'first') {
            $query->limit(1);
        }

        $mode = $isEloquent ? 'eloquent:'.get_class($builder->getModel()) : 'query';
        $key = static::makeKey($query, $mode, null, $method, $columns);

        return Cache::store($store ?? config('query-cache.store'))->forget($key);
    }

    /** Whether query caching is globally enabled. */
    public static function enabled(): bool
    {
        return (bool) config('query-cache.enabled', true);
    }

    /**
     * Build the deterministic cache key for a compiled query.
     *
     * @param  array<mixed>  $columns
     */
    protected static function makeKey(QueryBuilder $query, string $mode, ?string $prefix, string $method, array $columns): string
    {
        $connection = $query->getConnection();

        $fingerprint = implode('|', [
            $connection instanceof Connection ? $connection->getName() : '',
            $mode,
            $method,
            $prefix ?? '',
            $query->toSql(),
            json_encode($query->getBindings()),
            json_encode($columns),
        ]);

        return config('query-cache.prefix').sha1($fingerprint);
    }

    /**
     * Resolve the tag set for an entry: base + per-table + caller-supplied.
     *
     * @param  list<string>  $userTags
     * @return list<string>
     */
    protected static function tagsFor(QueryBuilder $query, array $userTags): array
    {
        if (! config('query-cache.tag_entries', true)) {
            return $userTags;
        }

        $tags = [static::baseTag()];
        foreach (static::tablesFor($query) as $table) {
            $tags[] = static::tableTag($table);
        }

        return array_values(array_unique(array_merge($tags, $userTags)));
    }

    /**
     * Extract the physical table names referenced by a query (FROM + JOINs).
     *
     * @return list<string>
     */
    protected static function tablesFor(QueryBuilder $query): array
    {
        $tables = [];

        if (is_string($query->from)) {
            $tables[] = static::cleanTable($query->from);
        }

        foreach ($query->joins ?? [] as $join) {
            if (is_string($join->table)) {
                $tables[] = static::cleanTable($join->table);
            }
        }

        return array_values(array_filter(array_unique($tables)));
    }

    /** Strip quotes and an "as alias" suffix from a table reference. */
    protected static function cleanTable(string $table): string
    {
        $table = preg_replace('/\s+as\s+.+$/i', '', trim($table));

        return trim(str_replace(['"', '`', '[', ']'], '', $table));
    }

    /**
     * Resolve the cache repository, applying tags when the store supports them.
     *
     * @param  list<string>  $tags
     */
    protected static function repository(?string $store, array $tags): CacheRepository
    {
        $repo = Cache::store($store ?? config('query-cache.store'));

        if ($tags && static::supportsTags($repo)) {
            return $repo->tags($tags);
        }

        return $repo;
    }

    /** Whether the underlying store implements cache tags. */
    protected static function supportsTags(CacheRepository $repo): bool
    {
        return method_exists($repo->getStore(), 'tags');
    }

    /** Base tag applied to every cached entry. */
    protected static function baseTag(): string
    {
        return rtrim((string) config('query-cache.prefix', 'qc:'), ':');
    }

    /** Per-table tag used for scoped flushing. */
    protected static function tableTag(string $table): string
    {
        return static::baseTag().':t:'.$table;
    }

    /**
     * Whether the builder's connection currently has an open transaction.
     *
     * @param  EloquentBuilder<Model>|QueryBuilder  $builder
     */
    protected static function inTransaction(EloquentBuilder|QueryBuilder $builder): bool
    {
        if (! config('query-cache.skip_in_transaction', true)) {
            return false;
        }

        try {
            return $builder->getConnection()->transactionLevel() > 0;
        } catch (Throwable) {
            return false;
        }
    }
}
