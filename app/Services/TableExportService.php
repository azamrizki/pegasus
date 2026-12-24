<?php

namespace App\Services;

use App\Support\CsvExport;
use App\Support\XlsxExport;
use BackedEnum;
use Closure;
use DateTimeInterface;
use Generator;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Streams a DataTable query as a spreadsheet download, CSV or XLSX.
 *
 * Every module export goes through here so the file contract stays the same
 * everywhere and for every format: one header row translated for the active
 * locale, `{slug}-{Ymd-His}.{csv|xlsx}` file name and date-time cells in the
 * display timezone ({@see DisplayTimezoneService}), rows
 * read in chunks so memory stays flat no matter how large the table is, and
 * one `exported` audit row once the file is written.
 *
 * The format defaults to CSV. Anything else is refused with an HTTP 422
 * (`abort()`, not a ValidationException: a ValidationException redirects back
 * on a non-JSON request, while a download link must answer 422 either way)
 * before a byte is streamed, so no file and no audit row.
 *
 * Columns are always declared explicitly by the caller and mirror the
 * module's DataTable column list: header keys are the same translation keys
 * the table uses, values are the text the table shows. A model is never
 * dumped with `toArray()`, so hidden attributes (password, remember_token,
 * totp_secret, ...) can only leak if someone names them on purpose.
 */
final readonly class TableExportService
{
    /** Accepted formats and the Content-Type each one is served with. */
    public const FORMATS = [
        'csv' => 'text/csv; charset=UTF-8',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ];

    /** Rows fetched per query while streaming. */
    private const CHUNK = 500;

    public function __construct(
        private ActivityLogService $activityLogService,
        private ResponseFactory $responseFactory,
        private Translator $translator,
        private DisplayTimezoneService $displayTimezoneService,
    ) {}

    /**
     * Build the streamed download response in the requested format.
     *
     * @template TModel of Model
     *
     * @param  string  $slug  Module slug, used for the file name and the audit row.
     * @param  Builder<TModel>  $query  The filtered and sorted table query (no pagination).
     * @param  array<string, Closure(TModel): mixed>  $columns  Translation key of the header => value resolver.
     * @param  string  $format  One of the {@see self::FORMATS} keys.
     *
     * @throws HttpException 422 when the format is not supported.
     */
    public function download(string $slug, Builder $query, array $columns, string $format = 'csv'): StreamedResponse
    {
        if (! array_key_exists($format, self::FORMATS)) {
            abort(422, $this->translate('validation.in', ['attribute' => 'format']));
        }

        $header = array_map(fn (string $key): string => $this->translate($key), array_keys($columns));
        $stamp = $this->displayTimezoneService
            ->format(now(), 'Ymd-His');
        $filename = $slug.'-'.$stamp.'.'.$format;

        return $this->responseFactory
            ->streamDownload(function () use ($slug, $query, $columns, $header, $format): void {
                $count = 0;
                $rows = $this->rows($query, array_values($columns), $count);

                if ($format === 'xlsx') {
                    XlsxExport::write($header, $rows);
                } else {
                    CsvExport::write($header, $rows);
                }

                $this->activityLogService
                    ->log('exported', context: ['table' => $slug, 'rows' => $count, 'format' => $format]);
            }, $filename, [
                'Content-Type' => self::FORMATS[$format],
                'Cache-Control' => 'no-store, private',
            ]);
    }

    /**
     * Normalize one value into a scalar cell, shared by every format. Callers
     * already turn booleans/statuses into the table's display text; the
     * fallbacks here only keep odd values from breaking the row. Formula
     * safety is the writer's job: CSV prefixes an apostrophe, XLSX stores text.
     * A date-time is a moment, written `Y-m-d H:i:s` in the display timezone;
     * pass a date-only value as its `Y-m-d` text so it never moves a day.
     */
    public function value(mixed $value): string|int|float
    {
        if ($value instanceof BackedEnum) {
            $value = $value->value;
        }

        return match (true) {
            $value === null => '',
            is_bool($value) => $value ? 1 : 0,
            is_int($value), is_float($value), is_string($value) => $value,
            $value instanceof DateTimeInterface => $this->displayTimezoneService
                ->format($value),
            default => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '',
        };
    }

    /**
     * Display text of an active/inactive flag, as the tables render it.
     */
    public function activeText(mixed $active): string
    {
        return $this->translate($active ? 'messages.common.active' : 'messages.common.inactive');
    }

    /**
     * Cell values of every matching row, read chunk by chunk.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<Closure(TModel): mixed>  $columns
     * @return Generator<int, list<string|int|float>>
     */
    private function rows(Builder $query, array $columns, int &$count): Generator
    {
        foreach ($query->lazy(self::CHUNK) as $row) {
            $count++;

            yield array_map(fn (Closure $resolve): string|int|float => $this->value($resolve($row)), $columns);
        }
    }

    /**
     * Translate a key for the active locale, falling back to the key itself
     * when it names a translation group instead of a single line.
     *
     * @param  array<string, string>  $replace
     */
    private function translate(string $key, array $replace = []): string
    {
        $line = $this->translator
            ->get($key, $replace);

        return is_string($line) ? $line : $key;
    }
}
