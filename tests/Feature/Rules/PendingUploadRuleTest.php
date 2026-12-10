<?php

use App\Models\Operator;
use App\Rules\PendingUploadRule;
use App\Services\UploadService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

beforeEach(function () {
    Storage::fake('bucket');
    config(['filesystems.disks.bucket.bucket' => 'pegasus-test']);
});

/**
 * Whether `$value` passes the rule built with `$options` for `$operator`.
 *
 * @param  array<string, mixed>  $options
 */
function pendingUploadPasses(Operator $operator, mixed $value, array $options = []): bool
{
    $rule = new PendingUploadRule(app(UploadService::class), $operator, ...$options);

    return Validator::make(['file' => $value], ['file' => [$rule]])->passes();
}

/**
 * A token for a file of `$bytes` bytes named `$filename` that `$operator` has uploaded.
 */
function pendingUploadToken(Operator $operator, string $filename = 'photo.png', string $mime = 'image/png', int $bytes = 10): string
{
    $presigned = app(UploadService::class)->presign($operator, $filename, $mime, $bytes);
    Storage::disk('bucket')->put(json_decode(decrypt($presigned['token'], false), true)['key'], str_repeat('x', $bytes));

    return $presigned['token'];
}

it('accepts an uploaded file within the limits', function () {
    $operator = Operator::factory()->create();

    expect(pendingUploadPasses($operator, pendingUploadToken($operator), ['maxKb' => 1, 'mimes' => ['image/*']]))->toBeTrue();
});

it('accepts the stored path it is told to keep', function () {
    $operator = Operator::factory()->create();

    expect(pendingUploadPasses($operator, 'brands/logo.png', ['allowExisting' => 'brands/logo.png']))->toBeTrue()
        ->and(pendingUploadPasses($operator, 'brands/other.png', ['allowExisting' => ['brands/logo.png']]))->toBeFalse();
});

it('rejects what is not a usable upload', function (string $case) {
    $operator = Operator::factory()->create();

    [$value, $options] = match ($case) {
        'garbage' => ['nope', []],
        'not a string' => [['x'], []],
        'too large' => [pendingUploadToken($operator, bytes: 2048), ['maxKb' => 1]],
        'wrong type' => [pendingUploadToken($operator), ['mimes' => ['application/pdf', 'docx']]],
        'other operator' => [pendingUploadToken(Operator::factory()->create()), []],
    };

    expect(pendingUploadPasses($operator, $value, $options))->toBeFalse();
})->with(['garbage', 'not a string', 'too large', 'wrong type', 'other operator']);
