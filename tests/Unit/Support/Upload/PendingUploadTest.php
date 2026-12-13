<?php

use App\Support\Upload\PendingUpload;
use Carbon\CarbonImmutable;

/**
 * A pending upload named `$name` of type `$mime`.
 */
function pendingUpload(string $name, string $mime): PendingUpload
{
    return new PendingUpload('tmp/uploads/1/u/'.$name, 'u', $name, $mime, 10, 1, CarbonImmutable::now());
}

it('matches a MIME type, a family or an extension', function (string $name, string $mime, array $types, bool $expected) {
    expect(pendingUpload($name, $mime)->matches($types))->toBe($expected);
})->with([
    'no restriction' => ['a.exe', 'application/octet-stream', [], true],
    'exact mime' => ['a.pdf', 'application/pdf', ['application/pdf'], true],
    'family' => ['a.webp', 'image/webp', ['image/*'], true],
    'extension' => ['a.DOCX', 'application/octet-stream', ['.docx'], true],
    'other family' => ['a.mp4', 'video/mp4', ['image/*'], false],
    'other extension' => ['a', 'text/plain', ['txt'], false],
]);
