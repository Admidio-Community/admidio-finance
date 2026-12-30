<?php
/**
 ***********************************************************************************************
 * Test of the sums of the report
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
use AdmidioPlugin\Finance\CashBook\CashReport;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * Every amount is counted once, and transfers and transitory items are no income.
 */
final class CashReportTest extends TestCase
{
    /**
     * @param array<int,CashLine> $lines
     */
    private function entry(array $lines, int $account = 1, string $status = CashEntry::BOOKED, string $transfer = ''): CashEntry
    {
        return new CashEntry(1, 'x', $account, 'a', '2026-01-01', array_sum(array_column($lines, 'cents')), '', '', $status, $lines, transfer: $transfer);
    }

    public function testSums(): void
    {
        $labels = array();
        foreach (array(array('bar', CashLabel::CENTER, 'business'), array('youth', CashLabel::CENTER, 'ideal'), array('drinks', CashLabel::CATEGORY, 'expense'), array('fees', CashLabel::CATEGORY, 'income'), array('share', CashLabel::CATEGORY, CashLabel::TRANSIT)) as $id => $label) {
            $labels[$label[0]] = new CashLabel($id, $label[0], $label[1], $label[0], $label[2]);
        }
        $report = new CashReport(array(
            $this->entry(array(new CashLine(1000, 'youth', 'fees'), new CashLine(300, 'youth', 'share'))),
            $this->entry(array(new CashLine(-400, 'bar', 'drinks')), 2),
            // money that was paid back
            $this->entry(array(new CashLine(50, 'bar', 'drinks')), 2),
            $this->entry(array(new CashLine(200, '', 'fees'))),
            $this->entry(array(new CashLine(-100, '', 'share'))),
            $this->entry(array(new CashLine(-70)), 1, CashEntry::BOOKED, 't'),
            $this->entry(array(new CashLine(70)), 2, CashEntry::BOOKED, 't'),
            $this->entry(array(new CashLine(9999, '', 'fees')), 1, CashEntry::DRAFT),
            $this->entry(array(new CashLine(9999, '', 'fees')), 1, CashEntry::VOIDED)
        ), array($this->entry(array(new CashLine(800, 'youth', 'fees'), new CashLine(500, '', 'share')))), $labels);

        $row = static fn (int $income, int $expense, int $before): array => array('income' => $income, 'expense' => $expense, 'before' => $before);
        $this->assertSame(array('ideal' => $row(1000, 0, 800), 'business' => $row(0, -350, 0), 'none' => $row(200, 0, 0)), $report->areas);
        $this->assertSame(array('bar' => $row(0, -350, 0), 'youth' => $row(1000, 0, 800), '' => $row(200, 0, 0)), $report->centers);
        $this->assertSame(array('fees' => $row(1200, 0, 800), 'drinks' => $row(0, -350, 0)), $report->categories);
        $this->assertSame(array('share' => array('in' => 300, 'out' => -100)), $report->transits);
        $this->assertSame(array(1 => array('in' => 1500, 'out' => -170), 2 => array('in' => 120, 'out' => -400)), $report->accounts);
        // the accounts gained what the categories say
        $total = $report->getTotal();
        $this->assertSame($row(1200, -350, 800), $total);
        $this->assertSame(array_sum(array_map(array_sum(...), $report->accounts)), $total['income'] + $total['expense'] + array_sum(array_map(array_sum(...), $report->transits)));
    }

    public function testNothing(): void
    {
        $report = new CashReport(array(), array(), array());
        $this->assertSame(array(array(), array(), array('income' => 0, 'expense' => 0, 'before' => 0)), array($report->areas, $report->centers, $report->getTotal()));
    }
}
