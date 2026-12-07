<?php

use App\Models\Operator;
use App\Models\OperatorLog;
use App\Services\TableExportService;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\EmptyCell;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Reader\XLSX\Reader;

/**
 * Columns of a typed operator workbook: text, nullable text, number, date.
 *
 * @return array<string, Closure(Operator): mixed>
 */
function operatorWorkbookColumns(): array
{
    return [
        'messages.operator.columns.username' => fn (Operator $operator): string => $operator->username,
        'messages.operator.columns.fullname' => fn (Operator $operator): ?string => $operator->fullname,
        'messages.operator.columns.email' => fn (Operator $operator): ?string => $operator->email,
        'messages.operator.columns.role' => fn (Operator $operator): int => $operator->login_attempt,
        'messages.operator.columns.created' => fn (Operator $operator): ?DateTimeInterface => $operator->created_at,
    ];
}

/**
 * Stream an operator XLSX export through the service.
 */
function exportOperatorsXlsx(): TestResponse
{
    return TestResponse::fromBaseResponse(
        app(TableExportService::class)->download('operator', Operator::query()->orderBy('id'), operatorWorkbookColumns(), 'xlsx'),
    );
}

/**
 * Run a callback on the streamed workbook saved to a temporary file.
 *
 * @template TResult
 *
 * @param  Closure(string): TResult  $callback
 * @return TResult
 */
function withWorkbook(TestResponse $response, Closure $callback): mixed
{
    $path = tempnam(sys_get_temp_dir(), 'xlsx-test-');
    file_put_contents($path, $response->streamedContent());

    try {
        return $callback($path);
    } finally {
        unlink($path);
    }
}

/**
 * Cells of every row of the single sheet, header row first.
 *
 * @return list<list<Cell>>
 */
function workbookCells(TestResponse $response): array
{
    return withWorkbook($response, function (string $path): array {
        $reader = new Reader;
        $reader->open($path);

        $rows = [];
        $sheets = 0;
        foreach ($reader->getSheetIterator() as $sheet) {
            $sheets++;
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->cells;
            }
        }
        $reader->close();

        expect($sheets)->toBe(1);

        return $rows;
    });
}

/**
 * Raw XML of the first worksheet.
 */
function workbookSheetXml(TestResponse $response): string
{
    return withWorkbook($response, function (string $path): string {
        $zip = new ZipArchive;
        expect($zip->open($path))->toBeTrue();
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        expect($xml)->toBeString();

        return $xml;
    });
}

it('streams a named, uncached workbook with a translated header row', function () {
    $response = exportOperatorsXlsx();

    $response->assertOk();
    expect($response->headers->get('Content-Type'))->toBe(TableExportService::FORMATS['xlsx'])
        ->and($response->headers->get('Cache-Control'))->toContain('no-store')->toContain('private')
        ->and($response->headers->get('Content-Disposition'))->toMatch('/attachment; filename="?operator-\d{8}-\d{6}\.xlsx"?/');

    $header = array_map(fn (Cell $cell): mixed => $cell->getValue(), workbookCells($response)[0]);

    expect($header)->toBe(['Username', 'Full name', 'Email', 'Role', 'Created']);
});

/**
 * Checked on the sheet XML itself: OpenSpout's reader turns any string
 * starting with `=` back into a formula cell, so it cannot tell.
 */
it('stores formula-like text verbatim as plain text', function () {
    Operator::factory()->create(['username' => '=1+1', 'fullname' => '+SUM(A1:A2)', 'email' => '@cmd']);

    $xml = workbookSheetXml(exportOperatorsXlsx());

    expect($xml)->not->toMatch('/<f[\s>\/]/');

    $sheet = simplexml_load_string($xml);
    $sheet->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

    foreach (['=1+1', '+SUM(A1:A2)', '@cmd'] as $text) {
        $cells = $sheet->xpath("//x:c[x:is/x:t = \"{$text}\"]");

        expect($cells)->toHaveCount(1)
            ->and((string) $cells[0]['t'])->toBe('inlineStr');
    }
});

it('keeps numbers numeric, null empty and dates as the CSV text', function () {
    Operator::factory()->create(['email' => null, 'login_attempt' => 3])
        ->forceFill(['created_at' => '2026-10-21 08:09:10'])->save();

    [, $row] = workbookCells(exportOperatorsXlsx());

    expect($row[3])->toBeInstanceOf(NumericCell::class)
        ->and($row[3]->getValue())->toEqual(3)
        ->and($row[2])->toBeInstanceOf(EmptyCell::class)
        ->and($row[4]->getValue())->toBe('2026-10-21 08:09:10');
});

it('reads the workbook rows in chunks', function () {
    $now = now()->format('Y-m-d H:i:s');
    DB::table('operators')->insert(array_map(fn (int $i): array => [
        'username' => "bulk-{$i}",
        'password' => 'x',
        'created_at' => $now,
        'updated_at' => $now,
    ], range(1, 1_200)));

    $selects = 0;
    DB::listen(function ($query) use (&$selects): void {
        if (str_starts_with(strtolower($query->sql), 'select') && str_contains($query->sql, 'operators')) {
            $selects++;
        }
    });

    expect(workbookCells(exportOperatorsXlsx()))->toHaveCount(1_201)
        ->and($selects)->toBeGreaterThanOrEqual(3);
});

it('records the workbook export with its format', function () {
    $actor = Operator::factory()->create();
    $this->actingAs($actor);

    exportOperatorsXlsx()->streamedContent();

    expect(OperatorLog::query()->where('event', 'exported')->sole())
        ->operator_id->toBe($actor->id)
        ->context->getArrayCopy()->toBe(['table' => 'operator', 'rows' => 1, 'format' => 'xlsx']);
});
