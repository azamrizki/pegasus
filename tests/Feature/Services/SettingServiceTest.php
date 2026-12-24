<?php

use App\Models\Setting;
use App\Services\SettingService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

it('returns the defaults when nothing is stored', function () {
    $settings = app(SettingService::class)->all();

    expect($settings)->toBe([
        'maintenance' => false,
        'maintenance_whitelist' => [],
        'access_whitelist' => [],
        'access_blacklist' => [],
        'locale' => null,
        'timezone' => null,
    ]);
});

it('stores the known keys and ignores unknown ones', function () {
    $service = app(SettingService::class);

    $service->set(['maintenance' => true, 'access_blacklist' => ['10.0.0.0/8'], 'unknown' => 'value']);

    expect($service->all())->toMatchArray(['maintenance' => true, 'access_blacklist' => ['10.0.0.0/8']]);
    $this->assertDatabaseCount('settings', 2);
    $this->assertDatabaseMissing('settings', ['key' => 'unknown']);
});

it('returns one setting by key and null for an unknown key', function () {
    $service = app(SettingService::class);
    $service->set(['timezone' => 'Asia/Makassar']);

    expect($service->get('timezone'))->toBe('Asia/Makassar')
        ->and($service->get('unknown'))->toBeNull();
});

it('serves reads from the cache until a write drops it', function () {
    $service = app(SettingService::class);
    $service->all();
    Setting::query()->create(['key' => 'maintenance', 'value' => true]);

    $cached = $service->get('maintenance');
    $service->set(['locale' => 'id']);

    expect($cached)->toBeFalse()
        ->and($service->get('maintenance'))->toBeTrue();
});

it('falls back to the default of a key whose stored value has the wrong type', function () {
    Setting::query()->create(['key' => 'maintenance', 'value' => 'yes']);
    Setting::query()->create(['key' => 'access_whitelist', 'value' => '10.0.0.1']);

    $settings = app(SettingService::class)->all();

    expect($settings['maintenance'])->toBeFalse()
        ->and($settings['access_whitelist'])->toBe([]);
});

it('returns the defaults and caches nothing when the settings table is missing', function () {
    Schema::drop('settings');
    Cache::forget(SettingService::CACHE_KEY);

    $settings = app(SettingService::class)->all();

    expect($settings['maintenance'])->toBeFalse()
        ->and(Cache::has(SettingService::CACHE_KEY))->toBeFalse();
});

it('lifts maintenance and clears the access lists on reset, keeping the rest', function () {
    $service = app(SettingService::class);
    $service->set([
        'maintenance' => true,
        'maintenance_whitelist' => ['203.0.113.7'],
        'access_whitelist' => ['203.0.113.7'],
        'access_blacklist' => ['10.0.0.1'],
        'locale' => 'id',
    ]);

    $service->reset();

    expect($service->all())->toBe([
        'maintenance' => false,
        'maintenance_whitelist' => ['203.0.113.7'],
        'access_whitelist' => [],
        'access_blacklist' => [],
        'locale' => 'id',
        'timezone' => null,
    ]);
});

it('applies the stored locale at runtime but never moves the storage timezone', function () {
    config(['app.locale' => 'en', 'app.timezone' => 'Asia/Jakarta']);
    date_default_timezone_set('Asia/Jakarta');
    $service = app(SettingService::class);
    $service->set(['locale' => 'id', 'timezone' => 'Asia/Makassar']);

    $service->applyRuntime();

    expect(app()->getLocale())->toBe('id')
        ->and(config('app.timezone'))->toBe('Asia/Jakarta')
        ->and(date_default_timezone_get())->toBe('Asia/Jakarta')
        ->and(now()->getTimezone()->getName())->toBe('Asia/Jakarta');
});

it('skips a stored locale or timezone that is no longer valid', function () {
    config(['app.locale' => 'en', 'app.timezone' => 'Asia/Jakarta']);
    $service = app(SettingService::class);
    $service->set(['locale' => 'fr', 'timezone' => 'Mars/Olympus']);

    $service->applyRuntime();

    expect(app()->getLocale())->toBe('en')
        ->and(config('app.timezone'))->toBe('Asia/Jakarta');
});

it('matches an IP against addresses and CIDR ranges', function (?string $ip, array $list, bool $expected) {
    expect(app(SettingService::class)->matches($ip, $list))->toBe($expected);
})->with([
    'exact address' => ['203.0.113.7', ['203.0.113.7'], true],
    'inside a range' => ['10.1.2.3', ['10.0.0.0/8'], true],
    'outside a range' => ['192.168.1.5', ['10.0.0.0/8'], false],
    'ipv6 range' => ['2001:db8::1', ['2001:db8::/32'], true],
    'empty list' => ['10.1.2.3', [], false],
    'no ip' => [null, ['10.0.0.0/8'], false],
]);

it('accepts only an IP address or a CIDR range', function (string $value, bool $expected) {
    expect(app(SettingService::class)->isIpOrRange($value))->toBe($expected);
})->with([
    'ipv4' => ['203.0.113.7', true],
    'ipv4 range' => ['10.0.0.0/24', true],
    'ipv6 range' => ['2001:db8::/128', true],
    'ipv4 mask too wide' => ['10.0.0.0/33', false],
    'ipv6 mask too wide' => ['2001:db8::/129', false],
    'non-numeric mask' => ['10.0.0.0/x', false],
    'not an ip' => ['not-an-ip', false],
]);
