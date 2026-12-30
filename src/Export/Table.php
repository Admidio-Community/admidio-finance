<?php
/**
 ***********************************************************************************************
 * A list for a spreadsheet
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Export;

use Admidio\Infrastructure\Utils\SpreadsheetUtils;
use DateTimeImmutable;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Every list of the plugin is exported with this class. Text always stays text, so that a name can never become
 * a formula and a postcode keeps its zeros.
 */
final class Table
{
    public const TEXT = 'text';
    public const AMOUNT = 'amount';
    /** Whole numbers, or empty. */
    public const NUMBER = 'number';
    /** Dates are given as "2026-12-31" or empty. */
    public const DATE = 'date';

    public const CSV = 'csv';
    public const XLSX = 'xlsx';

    /**
     * @param string $name Name of the file without its ending, only letters, digits and "-".
     * @param array<string,string> $columns The type of each column by its headline.
     * @param array<int,array<int,string|float|int>> $rows The values in the order of the columns.
     */
    public function __construct(public readonly string $name, public readonly array $columns, public readonly array $rows)
    {
    }

    /**
     * Create the file.
     * @param string $format One of the formats CSV and XLSX.
     * @param string $language Language of Admidio. German lists get "," in amounts and ";" between the columns.
     * @param string $dateFormat Format of dates in a CSV file.
     * @return string Returns the content of the file.
     */
    public function create(string $format, string $language, string $dateFormat): string
    {
        $isGerman = str_starts_with($language, 'de');

        return $format === self::XLSX ? $this->createXlsx($isGerman) : $this->createCsv($isGerman, $dateFormat);
    }

    /**
     * @param bool $isGerman True for the German notation.
     * @param string $dateFormat Format of dates.
     * @return string Returns the CSV file. It starts with a mark, so that Excel shows umlauts.
     */
    private function createCsv(bool $isGerman, string $dateFormat): string
    {
        $types = array_values($this->columns);
        $stream = fopen('php://temp', 'w+b');
        fwrite($stream, "\u{FEFF}");
        $write = static fn (array $values): int|false => fputcsv($stream, $values, $isGerman ? ';' : ',', '"', '', "\r\n");
        $write(array_keys($this->columns));
        foreach ($this->rows as $row) {
            $values = array();
            foreach ($row as $index => $value) {
                $values[] = match (true) {
                    $value === '' => '',
                    $types[$index] === self::AMOUNT => number_format((float)$value, 2, $isGerman ? ',' : '.', ''),
                    $types[$index] === self::NUMBER => (string)(int)$value,
                    $types[$index] === self::DATE => (new DateTimeImmutable((string)$value))->format($dateFormat),
                    default => SpreadsheetUtils::neutralizeFormula((string)preg_replace('/\s+/u', ' ', (string)$value))
                };
            }
            $write($values);
        }
        rewind($stream);
        $content = (string)stream_get_contents($stream);
        fclose($stream);

        return $content;
    }

    /**
     * @param bool $isGerman True for the German notation of dates.
     * @return string Returns the Excel file.
     */
    private function createXlsx(bool $isGerman): string
    {
        $types = array_values($this->columns);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $last = Coordinate::stringFromColumnIndex(count($types));
        foreach (array_keys($this->columns) as $index => $headline) {
            $sheet->setCellValueExplicit(array($index + 1, 1), $headline, DataType::TYPE_STRING);
        }
        foreach ($this->rows as $number => $row) {
            foreach ($row as $index => $value) {
                if ($value === '') {
                    continue;
                }
                $cell = array($index + 1, $number + 2);
                match ($types[$index]) {
                    self::AMOUNT => $sheet->setCellValueExplicit($cell, (float)$value, DataType::TYPE_NUMERIC),
                    self::NUMBER => $sheet->setCellValueExplicit($cell, (int)$value, DataType::TYPE_NUMERIC),
                    self::DATE => $sheet->setCellValueExplicit($cell, Date::PHPToExcel(new DateTimeImmutable($value . ' 00:00:00')), DataType::TYPE_NUMERIC),
                    default => $sheet->setCellValueExplicit($cell, (string)$value, DataType::TYPE_STRING)
                };
            }
        }
        foreach ($types as $index => $type) {
            $column = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->getColumnDimension($column)->setAutoSize(true);
            if ($type !== self::TEXT) {
                $sheet->getStyle($column . '2:' . $column . (count($this->rows) + 1))->getNumberFormat()->setFormatCode(match ($type) {
                    self::AMOUNT => '#,##0.00',
                    self::NUMBER => '0',
                    default => $isGerman ? 'dd.mm.yyyy' : 'yyyy-mm-dd'
                });
            }
        }
        $sheet->getStyle('A1:' . $last . '1')->getFont()->setBold(true);
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:' . $last . (count($this->rows) + 1));

        ob_start();
        try {
            (new Xlsx($spreadsheet))->save('php://output');
        } finally {
            $content = (string)ob_get_clean();
            $spreadsheet->disconnectWorksheets();
        }

        return $content;
    }
}
