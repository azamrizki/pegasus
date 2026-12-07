<?php

use App\Models\Operator;
use App\Models\OperatorLog;
use App\Services\TableExportService;
use App\Support\CsvExport;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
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

it('normalizes values into scalar cells', function (mixed $value, string|int|float $cell) {
    expect(app(TableExportService::class)->value($value))->toBe($cell);
})->with([
    'null' => [null, ''],
    'true' => [true, 1],
    'false' => [false, 0],
    'int' => [-5, -5],
    'float' => [1.5, 1.5],
    'string' => ['plain', 'plain'],
    'date' => [new DateTimeImmutable('2026-10-21 08:09:10'), '2026-10-21 08:09:10'],
    'array' => [['a' => 'é/b'], '{"a":"é/b"}'],
]);

it('renders an active flag as the table text', function () {
    $export = app(TableExportService::class);

    expect($export->activeText(true))->toBe('Active')
        ->and($export->activeText(0))->toBe('Inactive');
});

it('prefixes every CSV formula trigger with an apostrophe', function () {
    foreach (['=', '+', '-', '@', "\t", "\r"] as $trigger) {
        expect(CsvExport::cell("{$trigger}x"))->toBe("'{$trigger}x");
    }

    expect(CsvExport::cell('plain'))->toBe('plain')
        ->and(CsvExport::cell(-5))->toBe(-5)
        ->and(CsvExport::cell(''))->toBe('');
});
