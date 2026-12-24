<?php

use App\Models\Operator;
use App\Models\OperatorLog;
use App\Services\DisplayTimezoneService;
use App\Services\PreferenceService;
use App\Services\SettingService;
use App\Services\TableExportService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\EmptyCell;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Reader\XLSX\Reader;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Columns of the operator table export, as a module controller declares them.
 *
 * @return array<string, Closure(Operator): mixed>
 */
function operatorExportColumns(): array
{
    $export = app(TableExportService::class);

    return [
        'messages.operator.columns.username' => fn (Operator $operator): string => $operator->username,
        'messages.operator.columns.fullname' => fn (Operator $operator): ?string => $operator->fullname,
        'messages.operator.columns.status' => fn (Operator $operator): string => $export->activeText($operator->active),
        'messages.operator.columns.created' => fn (Operator $operator): ?DateTimeInterface => $operator->created_at,
    ];
}

/**
 * Stream an operator CSV export through the service.
 */
function exportOperatorsCsv(?Closure $scope = null): TestResponse
{
    $query = Operator::query()->orderBy('id');

    if ($scope) {
        $scope($query);
    }

    return TestResponse::fromBaseResponse(app(TableExportService::class)->download('operator', $query, operatorExportColumns()));
}

/**
 * Rows of a streamed CSV (BOM checked and stripped, header row first).
 *
 * @return list<list<string>>
 */
function csvRows(TestResponse $response): array
{
    $content = $response->streamedContent();
    expect($content)->toStartWith("\xEF\xBB\xBF");

    $stream = fopen('php://memory', 'r+');
    fwrite($stream, substr($content, 3));
    rewind($stream);

    $rows = [];
    while (($row = fgetcsv($stream, null, ',', '"', '')) !== false) {
        $rows[] = $row;
    }
    fclose($stream);

    return $rows;
}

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

it('refuses an unknown format with 422 before any file or audit row', function (string $format) {
    $this->actingAs(Operator::factory()->create());

    try {
        app(TableExportService::class)->download('operator', Operator::query(), operatorExportColumns(), $format);
        $this->fail('The export must be refused.');
    } catch (HttpException $exception) {
        expect($exception->getStatusCode())->toBe(422);
    }

    expect(OperatorLog::query()->where('event', 'exported')->exists())->toBeFalse();
})->with(['pdf', 'XLSX', '']);

describe('csv', function () {
    it('streams a named, uncached CSV whose header is the translated column list', function () {
        $this->travelTo(Carbon::parse('2026-10-21 17:30:05', 'UTC'));
        $this->actingAs(Operator::factory()->create());

        $response = exportOperatorsCsv();

        $response->assertOk();
        expect($response->headers->get('Content-Type'))->toStartWith('text/csv')
            ->and($response->headers->get('Cache-Control'))->toContain('no-store')->toContain('private')
            ->and($response->headers->get('Content-Disposition'))->toContain('attachment')->toContain('operator-20261022-003005.csv')
            ->and(csvRows($response)[0])->toBe(['Username', 'Full name', 'Status', 'Created']);
    });

    it('translates the header for the active locale', function () {
        app()->setLocale('id');

        $header = csvRows(exportOperatorsCsv())[0];

        expect($header)->toBe(array_map(fn (string $key): string => __($key, [], 'id'), array_keys(operatorExportColumns())))
            ->and($header)->not->toBe(['Username', 'Full name', 'Status', 'Created']);
    });

    it('writes every row of the given query in its order and nothing else', function () {
        Operator::factory()->create(['username' => 'bravo']);
        Operator::factory()->create(['username' => 'alpha', 'active' => false]);
        Operator::factory()->create(['username' => 'charlie'])->delete();

        $rows = csvRows(exportOperatorsCsv(fn ($query) => $query->reorder('username')));

        expect(array_column(array_slice($rows, 1), 0))->toBe(['alpha', 'bravo'])
            ->and(array_column(array_slice($rows, 1), 2))->toBe(['Inactive', 'Active']);
    });

    it('contains only the declared columns, never credentials', function () {
        $operator = Operator::factory()->create(['remember_token' => 'remember-token-value']);

        $csv = exportOperatorsCsv()->streamedContent();

        expect($csv)->toContain($operator->username)
            ->not->toContain($operator->getRawOriginal('password'))
            ->not->toContain('remember-token-value');
    });

    it('neutralizes formula cells and round-trips commas, quotes, new lines and UTF-8', function () {
        $name = "Dedé, \"si\" kuat\nbaris dua";
        Operator::factory()->create(['username' => '=1+1', 'fullname' => $name]);

        [, $row] = csvRows(exportOperatorsCsv());

        expect($row[0])->toBe("'=1+1")
            ->and($row[1])->toBe($name);
    });

    it('reads the rows in chunks of 500', function () {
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

        $rows = csvRows(exportOperatorsCsv());

        expect($rows)->toHaveCount(1_201)
            ->and($selects)->toBeGreaterThanOrEqual(3);
    });

    it('records the export in the operator log', function () {
        $actor = Operator::factory()->create();
        $this->actingAs($actor);

        exportOperatorsCsv()->streamedContent();

        expect(OperatorLog::query()->where('event', 'exported')->sole())
            ->operator_id->toBe($actor->id)
            ->context->getArrayCopy()->toBe(['table' => 'operator', 'rows' => 1, 'format' => 'csv']);
    });
});

describe('xlsx', function () {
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
});

describe('value', function () {
    it('normalizes values into scalar cells', function (mixed $value, string|int|float $cell) {
        expect(app(TableExportService::class)->value($value))->toBe($cell);
    })->with([
        'null' => [null, ''],
        'true' => [true, 1],
        'false' => [false, 0],
        'int' => [-5, -5],
        'float' => [1.5, 1.5],
        'string' => ['plain', 'plain'],
        'array' => [['a' => 'é/b'], '{"a":"é/b"}'],
    ]);

    it('writes a date-time in the display timezone', function () {
        config(['app.timezone' => 'Asia/Jakarta']);
        $moment = new DateTimeImmutable('2026-10-21 08:09:10', new DateTimeZone('Asia/Jakarta'));
        $operator = Operator::factory()->create();
        app(PreferenceService::class)->set($operator, 'timezone', 'UTC');
        $this->actingAs($operator);
        app(DisplayTimezoneService::class)->forget();

        expect(app(TableExportService::class)->value($moment))->toBe('2026-10-21 01:09:10');
    });
});

it('names the file after the time in the display timezone', function () {
    $this->travelTo(Carbon::parse('2026-10-21 17:30:05', 'UTC'));
    app(SettingService::class)->set(['timezone' => 'America/New_York']);
    $this->actingAs(Operator::factory()->create());
    app(DisplayTimezoneService::class)->forget();

    expect(exportOperatorsCsv()->headers->get('Content-Disposition'))->toContain('operator-20261021-133005.csv');
});

describe('activeText', function () {
    it('renders an active flag as the table text', function () {
        $export = app(TableExportService::class);

        expect($export->activeText(true))->toBe('Active')
            ->and($export->activeText(0))->toBe('Inactive');
    });
});
