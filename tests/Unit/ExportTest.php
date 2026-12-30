<?php
/**
 ***********************************************************************************************
 * Tests of the lists for spreadsheets
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\Export\Table;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * All values are invented.
 */
final class ExportTest extends TestCase
{
    private function table(): Table
    {
        return new Table('test', array('Name' => Table::TEXT, 'PLZ' => Table::TEXT, 'Betrag' => Table::AMOUNT, 'Datum' => Table::DATE), array(
            array('Müller; "Erna"', '01234', 1234.5, '2026-12-31'),
            array('=1+1', '', -5.0, ''),
            array("Zeile 1\r\nZeile 2", '-', 0.0, '2026-01-02')
        ));
    }

    public function testGermanCsv(): void
    {
        $this->assertSame(
            "\u{FEFF}Name;PLZ;Betrag;Datum\r\n\"Müller; \"\"Erna\"\"\";01234;1234,50;31.12.2026\r\n'=1+1;;-5,00;\r\n\"Zeile 1 Zeile 2\";'-;0,00;02.01.2026\r\n",
            $this->table()->create(Table::CSV, 'de-DE', 'd.m.Y')
        );
    }

    public function testEnglishCsv(): void
    {
        $this->assertStringContainsString(",01234,1234.50,2026-12-31\r\n", $this->table()->create(Table::CSV, 'en', 'Y-m-d'));
    }

    public function testExcelKeepsTypes(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'fin');
        file_put_contents($file, $this->table()->create(Table::XLSX, 'de', 'd.m.Y'));
        $sheet = IOFactory::createReader('Xlsx')->load($file)->getActiveSheet();
        unlink($file);

        $this->assertSame('01234', $sheet->getCell('B2')->getValue());
        $this->assertSame(array('=1+1', DataType::TYPE_STRING), array($sheet->getCell('A3')->getValue(), $sheet->getCell('A3')->getDataType()));
        $this->assertSame(array(1234.5, DataType::TYPE_NUMERIC), array($sheet->getCell('C2')->getValue(), $sheet->getCell('C2')->getDataType()));
        $this->assertSame('31.12.2026', $sheet->getCell('D2')->getFormattedValue());
        $this->assertNull($sheet->getCell('D3')->getValue());
    }

    public function testWholeNumbers(): void
    {
        $table = new Table('test', array('Tarif' => Table::TEXT, 'Anzahl' => Table::NUMBER), array(array('A', 12), array('B', '')));
        $this->assertSame("\u{FEFF}Tarif;Anzahl\r\nA;12\r\nB;\r\n", $table->create(Table::CSV, 'de', 'd.m.Y'));

        $file = tempnam(sys_get_temp_dir(), 'fin');
        file_put_contents($file, $table->create(Table::XLSX, 'de', 'd.m.Y'));
        $sheet = IOFactory::createReader('Xlsx')->load($file)->getActiveSheet();
        unlink($file);
        $this->assertSame(array(12, DataType::TYPE_NUMERIC, '12'), array($sheet->getCell('B2')->getValue(), $sheet->getCell('B2')->getDataType(), $sheet->getCell('B2')->getFormattedValue()));
        $this->assertNull($sheet->getCell('B3')->getValue());
    }

    public function testEmptyList(): void
    {
        $table = new Table('test', array('Name' => Table::TEXT, 'Betrag' => Table::AMOUNT), array());
        $this->assertSame("\u{FEFF}Name;Betrag\r\n", $table->create(Table::CSV, 'de', 'd.m.Y'));
        $this->assertStringStartsWith('PK', $table->create(Table::XLSX, 'de', 'd.m.Y'));
    }
}
