<?php

namespace App\Support\QueryCache;

use Illuminate\Database\Eloquent\Model;

/**
 * Opt-in automatic invalidation for app-owned models. Adding `use
 * FlushesQueryCache` to a model flushes every cached query touching its table
 * on save/delete/restore — instant consistency for tables THIS app writes.
 *
 * Do NOT use on models bound to an external/read-only connection: those tables
 * are written by another system, so these events never fire for their real
 * mutations. Rely on TTL there instead.
 */
trait FlushesQueryCache
{
    /** Register the model observers that flush the per-table cache tag. */
    public static function bootFlushesQueryCache(): void
    {
        static::saved(fn (Model $model) => QueryCache::flushTable($model->getTable()));
        static::deleted(fn (Model $model) => QueryCache::flushTable($model->getTable()));

        if (method_exists(static::class, 'restored')) {
            static::restored(fn (Model $model) => QueryCache::flushTable($model->getTable()));
        }
    }
}
