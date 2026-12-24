<?php

use App\Models\Operator;
use App\Services\DisplayTimezoneService;
use App\Services\PreferenceService;
use App\Services\SettingService;
use Carbon\CarbonImmutable;

/**
 * Dates are stored in `app.timezone` (Asia/Jakarta, UTC+7 here) and shown in the display timezone: the operator's
 * preference, else the Web Config default, else `app.timezone`.
 */
beforeEach(function () {
    config(['app.timezone' => 'Asia/Jakarta']);
    date_default_timezone_set('Asia/Jakarta');
});

/**
 * The service with its memo dropped, after a preference or the Web Config default changed.
 */
function displayTimezone(): DisplayTimezoneService
{
    $service = app(DisplayTimezoneService::class);
    $service->forget();

    return $service;
}

describe('timezone', function () {
    it('falls back to app.timezone without a Web Config default or a preference', function () {
        $this->actingAs(Operator::factory()->create());

        expect(displayTimezone()->timezone())->toBe('Asia/Jakarta')
            ->and(displayTimezone()->defaultTimezone())->toBe('Asia/Jakarta');
    });

    it('uses the Web Config default for operators without a preference and for the console', function () {
        app(SettingService::class)->set(['timezone' => 'UTC']);

        expect(displayTimezone()->timezone())->toBe('UTC');

        $this->actingAs(Operator::factory()->create());

        expect(displayTimezone()->timezone())->toBe('UTC');
    });

    it('prefers the operator\'s own timezone over the Web Config default', function () {
        app(SettingService::class)->set(['timezone' => 'UTC']);
        $operator = Operator::factory()->create();
        app(PreferenceService::class)->set($operator, 'timezone', 'Asia/Tokyo');
        $this->actingAs($operator);

        expect(displayTimezone()->timezone())->toBe('Asia/Tokyo')
            ->and(displayTimezone()->storageTimezone())->toBe('Asia/Jakarta');
    });

    it('ignores a stored timezone that is not valid', function () {
        app(SettingService::class)->set(['timezone' => 'Mars/Olympus']);
        $operator = Operator::factory()->create();
        app(PreferenceService::class)->set($operator, 'timezone', 'Moon/Base');
        $this->actingAs($operator);

        expect(displayTimezone()->timezone())->toBe('Asia/Jakarta');
    });
});

describe('conversion', function () {
    beforeEach(function () {
        app(SettingService::class)->set(['timezone' => 'UTC']);
    });

    it('formats a moment and a timestamp in the display timezone', function () {
        $service = displayTimezone();
        $moment = CarbonImmutable::parse('2026-12-20 10:00:00', 'Asia/Jakarta');

        expect($service->format($moment))->toBe('2026-12-20 03:00:00')
            ->and($service->format($moment, 'H:i'))->toBe('03:00')
            ->and($service->format(null))->toBeNull()
            ->and($service->formatTimestamp($moment->getTimestamp()))->toBe('2026-12-20 03:00:00');
    });

    it('reads stored text in the storage timezone and ISO text with its own offset', function (mixed $stored, mixed $shown) {
        expect(displayTimezone()->fromStored($stored))->toBe($shown);
    })->with([
        'plain storage text' => ['2026-12-20 10:00:00', '2026-12-20 03:00:00'],
        'old ISO UTC snapshot' => ['2026-12-12T09:11:03.000000Z', '2026-12-12 09:11:03'],
        'ISO with an offset' => ['2026-12-12T16:11:03+07:00', '2026-12-12 09:11:03'],
        'null' => [null, null],
        'not a date' => ['hello', 'hello'],
        'a number' => [42, 42],
    ]);

    it('normalizes a stored value into storage-timezone text', function () {
        $service = displayTimezone();

        expect($service->normalizeStored('2026-12-12T09:11:03.000000Z'))->toBe('2026-12-12 16:11:03')
            ->and($service->normalizeStored('2026-12-12 16:11:03'))->toBe('2026-12-12 16:11:03')
            ->and($service->normalizeStored('plain'))->toBe('plain');
    });

    it('turns a typed date-time from the display timezone into the storage timezone', function () {
        $service = displayTimezone();

        expect($service->toStorage('2026-12-20 03:00:00'))->toBe('2026-12-20 10:00:00')
            ->and($service->toStorage('2026-12-20T03:00:00+00:00'))->toBe('2026-12-20 10:00:00')
            ->and($service->toStorage(''))->toBeNull()
            ->and($service->toStorage(null))->toBeNull();
    });

    it('gives the storage bounds of a display-timezone day', function () {
        expect(displayTimezone()->dayBounds('2026-12-20'))->toBe(['2026-12-20 07:00:00', '2026-12-21 07:00:00']);
    });

    it('lists the date-time attributes of a model, date-only casts left out', function () {
        expect(displayTimezone()->datetimeAttributes(Operator::class))
            ->toContain('created_at', 'updated_at', 'last_login', 'last_seen', 'totp_confirmed_at', 'deleted_at')
            ->not->toContain('active', 'username')
            ->and(displayTimezone()->datetimeAttributes('Not\\A\\Model'))->toBe([]);
    });
});

describe('SerializesDates', function () {
    it('serializes dates in app.timezone when nothing else is chosen', function () {
        $operator = Operator::factory()->create(['last_login' => '2026-12-20 10:00:00']);
        $this->actingAs($operator);
        displayTimezone();

        expect($operator->fresh()->toArray()['last_login'])->toBe('2026-12-20 10:00:00');
    });

    it('serializes dates in the Web Config default', function () {
        app(SettingService::class)->set(['timezone' => 'UTC']);
        $operator = Operator::factory()->create(['last_login' => '2026-12-20 10:00:00']);
        $this->actingAs($operator);
        displayTimezone();

        expect($operator->fresh()->toArray()['last_login'])->toBe('2026-12-20 03:00:00');
    });

    it('serializes dates in the operator\'s own timezone, storage untouched', function () {
        app(SettingService::class)->set(['timezone' => 'UTC']);
        $operator = Operator::factory()->create(['last_login' => '2026-12-20 10:00:00']);
        app(PreferenceService::class)->set($operator, 'timezone', 'Asia/Tokyo');
        $this->actingAs($operator);
        displayTimezone();

        expect($operator->fresh()->toArray()['last_login'])->toBe('2026-12-20 12:00:00')
            ->and($operator->fresh()->getRawOriginal('last_login'))->toBe('2026-12-20 10:00:00');
    });
});
