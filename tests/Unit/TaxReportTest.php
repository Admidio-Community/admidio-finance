<?php
/**
 ***********************************************************************************************
 * Tests of the value added tax
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\CashBook\CashEntry;
use AdmidioPlugin\Finance\CashBook\CashLabel;
use AdmidioPlugin\Finance\CashBook\CashLine;
use AdmidioPlugin\Finance\CashBook\TaxReport;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * The rate of the entry counts and not the one that the category has today.
 */
final class TaxReportTest extends TestCase
{
    /**
     * @param array<int,CashLine> $lines
     */
    private static function entry(array $lines, string $status = CashEntry::BOOKED, int $payments = 0): CashEntry
    {
        return new CashEntry(1, 'e', 1, 'a', '2026-01-01', array_sum(array_column($lines, 'cents')), '', '', $status, $lines, payments: $payments);
    }

    public function testSumsAndTurnover(): void
    {
        $labels = array(
            'bar' => new CashLabel(1, 'bar', CashLabel::CATEGORY, 'Bar', 'income', tax: 7.0),
            'goods' => new CashLabel(2, 'goods', CashLabel::CATEGORY, 'Goods', 'expense', tax: 19.0),
            'gift' => new CashLabel(3, 'gift', CashLabel::CATEGORY, 'Gift', 'income', isDonation: true),
            'pass' => new CashLabel(4, 'pass', CashLabel::CATEGORY, 'Pass', CashLabel::TRANSIT),
            'party' => new CashLabel(5, 'party', CashLabel::CENTER, 'Party', 'business'),
            'youth' => new CashLabel(6, 'youth', CashLabel::CENTER, 'Youth', 'ideal')
        );
        $report = new TaxReport(array(
            self::entry(array(new CashLine(11900, 'party', 'bar', tax: 19.0), new CashLine(10700, 'party', 'bar', tax: 7.0))),
            self::entry(array(new CashLine(-1190, 'party', 'bar', tax: 19.0))),
            self::entry(array(new CashLine(-2380, 'party', 'goods', tax: 19.0))),
            self::entry(array(new CashLine(5000, 'youth', 'bar', tax: 0.0), new CashLine(900, '', 'bar', tax: 0.0))),
            self::entry(array(new CashLine(7000, '', 'gift'), new CashLine(7000, '', 'pass'), new CashLine(7000))),
            self::entry(array(new CashLine(3000, '', 'bar', tax: 0.0)), payments: 1),
            self::entry(array(new CashLine(9900, 'party', 'bar', tax: 19.0)), CashEntry::DRAFT)
        ), $labels);
        $this->assertEquals(array('19' => array('income' => 10710, 'expense' => 2380), '7' => array('income' => 10700, 'expense' => 0)), $report->rates);
        $this->assertSame(array('19', '7'), array_map(strval(...), array_keys($report->rates)));
        $this->assertSame(array('business' => 19000, 'ideal' => 5000, 'none' => 900), $report->turnover);
        $this->assertSame(19900, $report->getTurnover());
        $this->assertSame(1710, TaxReport::getTax(10710, 19.0));
    }

    public function testRateIsPartOfTheChecksum(): void
    {
        $hash = static fn (?float $tax): string => self::entry(array(new CashLine(100, tax: $tax)))->calculateHash(1, '');
        $this->assertSame($hash(null), $hash(0.0));
        $this->assertNotSame($hash(0.0), $hash(19.0));
    }
}
