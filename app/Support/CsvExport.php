<?php

namespace App\Support;

use App\Services\TableExportService;
use RuntimeException;

/**
 * CSV writer behind {@see TableExportService}: UTF-8 BOM (Excel
 * otherwise mis-reads non-ASCII), the header row, then one line per row,
 * straight to the output. Text that a spreadsheet would evaluate as a formula
 * is neutralized.
 */
final class CsvExport
{
    /** Leading characters a spreadsheet would evaluate as a formula. */
    private const FORMULA_TRIGGERS = ['=', '+', '-', '@', "\t", "\r"];

    /**
     * Write the header and every row to the response output.
     *
     * @param  list<string>  $header  Translated header labels.
     * @param  iterable<list<string|int|float>>  $rows  Normalized cell values, one list per row.
     *
     * @throws RuntimeException When the output stream cannot be opened.
     */
    public static function write(array $header, iterable $rows): void
    {
        $out = fopen('php://output', 'w');

        if ($out === false) {
            throw new RuntimeException('Unable to open the output stream for the CSV export.');
        }

        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $header, ',', '"', '');

        foreach ($rows as $row) {
            fputcsv($out, array_map(self::cell(...), $row), ',', '"', '');
        }

        fclose($out);
    }

    /**
     * Turn one normalized value into a safe CSV cell.
     */
    public static function cell(string|int|float $value): string|int|float
    {
        return is_string($value) ? self::neutralize($value) : $value;
    }

    /**
     * Prefix a cell that would otherwise be evaluated as a spreadsheet formula
     * (CSV / formula injection). The apostrophe makes Excel and LibreOffice
     * treat it as text.
     */
    public static function neutralize(string $value): string
    {
        if ($value !== '' && in_array($value[0], self::FORMULA_TRIGGERS, true)) {
            return "'".$value;
        }

        return $value;
    }
}
