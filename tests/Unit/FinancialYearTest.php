<?php
/**
 ***********************************************************************************************
 * Tests of the financial year
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\Billing\FinancialYear;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * Every day belongs to exactly one financial year.
 */
final class FinancialYearTest extends TestCase
{
    /**
     * @dataProvider provideYears
     */
    public function testPeriod(int $year, int $firstMonth, string $begin, string $end, string $name): void
    {
        $financialYear = new FinancialYear($year, $firstMonth);

        $this->assertSame(array($begin, $end, $name), array($financialYear->getBegin(), $financialYear->getEnd(), $financialYear->getName()));
    }

    /**
     * @return array<string,array{int,int,string,string,string}>
     */
    public function provideYears(): array
    {
        return array(
            'calendar year' => array(2026, 1, '2026-01-01', '2026-12-31', '2026'),
            'from July to June' => array(2026, 7, '2026-07-01', '2027-06-30', '2026-2027'),
            'end in a leap year' => array(2027, 3, '2027-03-01', '2028-02-29', '2027-2028'),
            'end in no leap year' => array(2026, 3, '2026-03-01', '2027-02-28', '2026-2027'),
            'from December' => array(2026, 12, '2026-12-01', '2027-11-30', '2026-2027')
        );
    }

    public function testYearsHaveNoGap(): void
    {
        for ($month = 1; $month <= 12; ++$month) {
            $this->assertSame((new FinancialYear(2028, $month))->getBegin(), date('Y-m-d', strtotime((new FinancialYear(2027, $month))->getEnd() . ' +1 day')));
        }
    }

    public function testMonthHasToExist(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new FinancialYear(2026, 13);
    }
}
