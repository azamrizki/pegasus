<?php

use App\Support\CsvExport;

it('prefixes a formula trigger with an apostrophe', function (string $trigger) {
    expect(CsvExport::cell("{$trigger}x"))->toBe("'{$trigger}x");
})->with([
    'equals sign' => '=',
    'plus sign' => '+',
    'minus sign' => '-',
    'at sign' => '@',
    'tab' => "\t",
    'carriage return' => "\r",
]);

it('leaves plain text, numbers and empty text unchanged', function (string|int $value) {
    expect(CsvExport::cell($value))->toBe($value);
})->with([
    'plain text' => 'plain',
    'negative number' => -5,
    'empty text' => '',
]);
