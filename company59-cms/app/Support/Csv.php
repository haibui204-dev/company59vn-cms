<?php

namespace App\Support;

/**
 * CSV output helper (B-11).
 *
 * Spreadsheet applications interpret a cell that starts with `=`, `+`, `-`,
 * `@`, a tab or a carriage return as a formula. Every CSV export must pass
 * user-controlled values through {@see self::cell()} so a project title such
 * as `=HYPERLINK("http://evil","click")` is written as inert text instead of
 * being executed when an administrator opens the file.
 */
class Csv
{
    /**
     * Characters Excel/LibreOffice/Sheets treat as the start of a formula.
     */
    private const FORMULA_PREFIXES = ['=', '+', '-', '@', "\t", "\r"];

    /**
     * Neutralise spreadsheet formula injection by prefixing a quote.
     */
    public static function cell($value): string
    {
        $str = (string) $value;

        if ($str !== '' && in_array($str[0], self::FORMULA_PREFIXES, true)) {
            return "'" . $str;
        }

        return $str;
    }

    /**
     * Write one already-ordered row with every cell neutralised.
     *
     * @param  resource  $handle
     */
    public static function row($handle, array $cells): void
    {
        fputcsv($handle, array_map([self::class, 'cell'], $cells));
    }
}
