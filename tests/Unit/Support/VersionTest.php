<?php

use App\Support\Version;

it('raises one part of the version and resets every part below it', function (string $type, string $expected) {
    expect(Version::bump('1.4.2', $type))->toBe($expected);
})->with([
    'major' => ['major', '2.0.0'],
    'minor' => ['minor', '1.5.0'],
    'patch' => ['patch', '1.4.3'],
]);

it('rejects a version that is not MAJOR.MINOR.PATCH', function () {
    Version::bump('1.4', 'patch');
})->throws(InvalidArgumentException::class, 'Invalid semantic version: 1.4');

it('rejects an unknown bump type', function () {
    Version::bump('1.4.2', 'huge');
})->throws(InvalidArgumentException::class, 'Invalid bump type: huge');

it('splits a version into integer parts', function () {
    expect(Version::parse('10.2.30'))->toBe(['major' => 10, 'minor' => 2, 'patch' => 30]);
});
