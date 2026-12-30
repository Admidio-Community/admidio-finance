<?php
/**
 ***********************************************************************************************
 * Tests of the file for a tax office
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\Export\DatevBatch;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * Compares the file with the expressions of the official description.
 */
final class DatevBatchTest extends TestCase
{
    public function testFile(): void
    {
        $batch = new DatevBatch(29098, 55003, 4, '49', '2026-01-01', '2026-02-01', '2026-02-28', true);
        $batch->add(123456, '1200', '8400', '3', '2026-02-05', '33/2026', "Müller; \"Sommer\"\nfest € " . str_repeat('x', 60), 'JUG');
        $batch->add(-5, '1000', '4900', '', '2026-02-28', 'Ä 1.2', '=1+1', '');
        $batch->add(0, '1000', '4900', '', '2026-02-28', '1', '', '');
        $file = $batch->create('20260301120000123', 'Kassenbuch 2026-02');
        $this->assertStringEndsWith("\r\n", $file);
        $lines = explode("\r\n", mb_convert_encoding($file, 'UTF-8', 'Windows-1252'));
        $this->assertCount(5, $lines);
        $this->assertSame('"EXTF";700;21;"Buchungsstapel";13;20260301120000123;;"RE";"";"";29098;55003;20260101;4;20260201;20260228;"Kassenbuch 2026-02";"";1;0;1;"EUR";;"";;;"49";;;"";""', $lines[0]);
        $this->assertCount(125, explode(';', $lines[1]));
        $this->assertCount(125, DatevBatch::getColumns());
        $this->assertSame('Festschreibung', DatevBatch::getColumns()[113]);

        $row = str_getcsv($lines[2], ';', '"', '');
        $this->assertCount(125, $row);
        $this->assertSame(array('1234,56', 'S', '', '1200', '8400', '0003', '0502', '33/2026', 'JUG', '1'), array_map(static fn (int $column): string => (string)$row[$column - 1], array(1, 2, 3, 7, 8, 9, 10, 11, 37, 114)));
        $this->assertSame('Müller; "Sommer" fest € ' . str_repeat('x', 36), $row[13]);
        $raw = explode(';', $lines[3]);
        foreach (array(1 => '/^(?!0{1,10},00)\d{1,10},\d{2}$/', 2 => '/^"[SH]"$/', 7 => '/^\d{1,9}$/', 10 => '/^\d{4}$/', 11 => '~^"[\w$&%*+\-/]{0,36}"$~', 14 => '/^".{0,60}"$/u', 20 => '/^""$/', 37 => '/^"[\w ]{0,36}"$/', 88 => '/^$/', 114 => '/^[01]$/', 125 => '/^$/') as $column => $pattern) {
            $this->assertMatchesRegularExpression($pattern, $raw[$column - 1], 'Column ' . $column);
        }
        $this->assertSame('"H"', $raw[1]);
    }
}
