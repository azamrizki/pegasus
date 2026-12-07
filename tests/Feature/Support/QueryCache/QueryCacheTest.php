<?php

use App\Models\Setting;
use App\Support\QueryCache\QueryCache;
use Illuminate\Support\Facades\DB;

/**
 * The suite runs every test inside a transaction, where the query cache is
 * bypassed by default; switch that off so the cache is exercised.
 */
beforeEach(function () {
    config(['query-cache.skip_in_transaction' => false]);
});

it('returns the same rows as get() and serves the repeat from the cache', function () {
    Setting::query()->create(['key' => 'locale', 'value' => 'id']);
    $live = DB::table('settings')->where('key', 'locale')->get()->all();

    $first = DB::table('settings')->where('key', 'locale')->getCache(60)->all();
    DB::enableQueryLog();
    $repeat = DB::table('settings')->where('key', 'locale')->getCache(60)->all();

    expect($first)->toEqual($live)
        ->and($repeat)->toEqual($live)
        ->and(DB::getQueryLog())->toBe([]);
});

it('hydrates models from the cache for an Eloquent query', function () {
    $setting = Setting::query()->create(['key' => 'locale', 'value' => 'id']);
    Setting::query()->where('key', 'locale')->firstCache(60);
    DB::enableQueryLog();

    $cached = Setting::query()->where('key', 'locale')->firstCache(60);

    expect($cached)->toBeInstanceOf(Setting::class)
        ->and($cached->is($setting))->toBeTrue()
        ->and($cached->value)->toBe('id')
        ->and(DB::getQueryLog())->toBe([]);
});

it('runs the query again after the table is flushed on a taggable store', function () {
    Setting::query()->create(['key' => 'locale', 'value' => 'id']);
    Setting::query()->where('key', 'locale')->getCache(60);
    Setting::query()->where('key', 'locale')->update(['value' => json_encode('en')]);

    $flushed = QueryCache::flushTable('settings');
    $fresh = Setting::query()->where('key', 'locale')->getCache(60);

    expect($flushed)->toBeTrue()
        ->and($fresh->first()?->value)->toBe('en');
});

it('bypasses the cache inside a transaction by default', function () {
    config(['query-cache.skip_in_transaction' => true]);
    Setting::query()->create(['key' => 'locale', 'value' => 'id']);
    DB::table('settings')->where('key', 'locale')->getCache(60);
    DB::table('settings')->where('key', 'locale')->update(['value' => json_encode('en')]);

    $rows = DB::table('settings')->where('key', 'locale')->getCache(60);

    expect(json_decode($rows->first()->value))->toBe('en');
});
