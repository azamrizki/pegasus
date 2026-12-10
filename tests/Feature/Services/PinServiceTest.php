<?php

use App\Models\Operator;
use App\Services\PinService;
use App\Services\PreferenceService;

it('stores the PIN hashed and checks it', function () {
    $operator = Operator::factory()->create();
    $pinService = app(PinService::class);

    expect($pinService->hasPin($operator))->toBeFalse()
        ->and($pinService->matches($operator, '123456'))->toBeFalse();

    $pinService->set($operator, '123456');
    $operator->refresh();

    expect($pinService->hasPin($operator))->toBeTrue()
        ->and($operator->pin)->not->toBe('123456')
        ->and($pinService->matches($operator, '123456'))->toBeTrue()
        ->and($pinService->matches($operator, '654321'))->toBeFalse();
});

it('reads the auto-lock delay, falling back to never for a missing or unknown value', function (?string $stored, int $expected) {
    $operator = Operator::factory()->create();

    if ($stored !== null) {
        app(PreferenceService::class)->set($operator, PinService::LOCK_AFTER, $stored);
    }

    expect(app(PinService::class)->lockAfter($operator))->toBe($expected);
})->with([
    'missing' => [null, 0],
    'allowed' => ['15', 15],
    'unknown' => ['7', 0],
    'garbage' => ['soon', 0],
]);
