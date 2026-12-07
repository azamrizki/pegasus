<?php

namespace App\Support;

use App\Services\TableExportService;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\EmptyCell;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/**
 * XLSX writer behind {@see TableExportService}: one sheet, a
 * bold header row, then one row per record. OpenSpout spools the sheet to
 * temp files and zips it into the output at the end, so memory stays flat
 * like the CSV.
 *
 * Cells are built by type, never with `Cell::fromValue()`: that one turns a
 * string starting with `=` into a formula. Text is always a string cell, so
 * `=1+1` or `@cmd` is shown verbatim and never evaluated; no apostrophe
 * prefix is needed (it would show up literally in the cell).
 */
final class XlsxExport
{
    /**
     * Write the header and every row to the response output.
     *
     * @param  list<string>  $header  Translated header labels.
     * @param  iterable<list<string|int|float>>  $rows  Normalized cell values, one list per row.
     */
    public static function write(array $header, iterable $rows): void
    {
        $writer = new Writer;
        $writer->openToFile('php://output');

        $bold = new Style(fontBold: true);
        $writer->addRow(new Row(array_map(fn (string $label): Cell => new StringCell($label, $bold), $header)));

        foreach ($rows as $row) {
            $writer->addRow(new Row(array_map(self::cell(...), $row)));
        }

        $writer->close();
    }

    /**
     * Typed cell for one normalized value: numbers stay numeric, an empty
     * string is an empty cell and everything else, dates included, is plain
     * text as in the CSV.
     */
    public static function cell(string|int|float $value): Cell
    {
        return match (true) {
            is_string($value) && $value === '' => new EmptyCell(null),
            is_string($value) => new StringCell($value),
            default => new NumericCell($value),
        };
    }
}
