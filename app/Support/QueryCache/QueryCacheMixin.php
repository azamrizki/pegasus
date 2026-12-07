<?php

namespace App\Support\QueryCache;

use Closure;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Builder mixin exposing the query-cache API. Registered on both the query and
 * Eloquent builders in AppServiceProvider, so every method is available on
 * DB::table(...) and Model::query(...) alike.
 *
 * Terminals:  ->getCache($ttl, $columns)   ->firstCache($ttl, $columns)
 * Modifiers:  ->cacheFor($ttl)  ->cacheForever()  ->cachePrefix($p)
 *             ->cacheKey($k)    ->cacheTags($tags) ->cacheStore($s)
 *             ->doNotCache()
 */
class QueryCacheMixin
{
    /** Run the query as ->get(), caching the result under a per-query key. */
    public function getCache(): Closure
    {
        return $this->macro(function (mixed $ttl = null, array $columns = ['*']) {
            return QueryCache::run($this, 'get', $ttl, $columns);
        });
    }

    /** Run the query as ->first(), caching the (limit-1) result. */
    public function firstCache(): Closure
    {
        return $this->macro(function (mixed $ttl = null, array $columns = ['*']) {
            return QueryCache::run($this, 'first', $ttl, $columns);
        });
    }

    /** Set the TTL (seconds, DateInterval or DateTimeInterface) for this query. */
    public function cacheFor(): Closure
    {
        return $this->macro(function (mixed $ttl) {
            QueryCache::setOption($this, 'ttl', $ttl);

            return $this;
        });
    }

    /** Cache this query indefinitely (no expiry). */
    public function cacheForever(): Closure
    {
        return $this->macro(function () {
            QueryCache::setOption($this, 'forever', true);

            return $this;
        });
    }

    /** Add a custom fragment to the cache key, namespacing this query apart. */
    public function cachePrefix(): Closure
    {
        return $this->macro(function (string $prefix) {
            QueryCache::setOption($this, 'prefix', $prefix);

            return $this;
        });
    }

    /** Override the generated key with an explicit one. */
    public function cacheKey(): Closure
    {
        return $this->macro(function (string $key) {
            QueryCache::setOption($this, 'key', $key);

            return $this;
        });
    }

    /** Attach extra tags to this entry for scoped flushing. */
    public function cacheTags(): Closure
    {
        return $this->macro(function (array $tags) {
            QueryCache::setOption($this, 'tags', $tags);

            return $this;
        });
    }

    /** Persist this entry to a specific cache store instead of the default. */
    public function cacheStore(): Closure
    {
        return $this->macro(function (string $store) {
            QueryCache::setOption($this, 'store', $store);

            return $this;
        });
    }

    /** Bypass the cache for this query — behaves like a plain ->get()/->first(). */
    public function doNotCache(): Closure
    {
        return $this->macro(function () {
            QueryCache::setOption($this, 'bypass', true);

            return $this;
        });
    }

    /**
     * Hand a macro body back unchanged. Macroable::mixin() binds it to the
     * builder it is registered on, which the annotation tells static analysis.
     * Private, so the mixin does not register it as a macro itself.
     *
     * @param-closure-this EloquentBuilder<Model>|QueryBuilder  $macro
     */
    private function macro(Closure $macro): Closure
    {
        return $macro;
    }
}
