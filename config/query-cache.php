<?php

return [

    /*
     | Master switch. When disabled, ->getCache()/->firstCache() transparently
     | fall back to native ->get()/->first() — kill caching globally without
     | touching call sites.
     */
    'enabled' => env('QUERY_CACHE_ENABLED', true),

    /*
     | Default TTL (seconds) when neither an explicit ttl arg nor ->cacheFor()
     | is given. Invalidation is TTL-based; staleness is bounded by this value.
     | Keep short for tables written by an external engine (no observer flush).
     */
    'default_ttl' => (int) env('QUERY_CACHE_TTL', 60),

    /*
     | Cache store used to persist results. Null = app default (redis).
     | A taggable store is required for the flush* helpers.
     */
    'store' => env('QUERY_CACHE_STORE'),

    /*
     | Key prefix — namespaces every entry for isolated reasoning/flushing.
     */
    'prefix' => env('QUERY_CACHE_PREFIX', 'qc:'),

    /*
     | Tag each entry with a base tag + per-table tag (from FROM/JOINs). Powers
     | flush()/flushTable()/flushTags(). Requires a taggable store (redis).
     */
    'tag_entries' => env('QUERY_CACHE_TAGS', true),

    /*
     | Reads inside an open transaction bypass the cache so uncommitted rows are
     | never served stale.
     */
    'skip_in_transaction' => true,

];
