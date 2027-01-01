<?php
/**
 ***********************************************************************************************
 * Tests for the comparison with Mitgliedsbeitrag
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\Calculation\Fee;
use AdmidioPlugin\Finance\Calculation\LineItem;
use AdmidioPlugin\Finance\Calculation\Person;
use AdmidioPlugin\Finance\Migration\Comparison;
use AdmidioPlugin\Finance\Presenter\ComparisonPresenter;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * All people and amounts are invented.
 */
final class ComparisonTest extends TestCase
{
    /**
     * @return array<int,Person> 1 pays for 2 and 3, 4 pays for itself.
     */
    private function people(): array
    {
        return array(
            1 => new Person(1, roles: array(5 => '2020-01-01')),
            2 => new Person(2, roles: array(5 => '2020-01-01'), payerId: 1),
            3 => new Person(3, roles: array(5 => '2020-01-01'), payerId: 1),
            4 => new Person(4, roles: array(5 => '2020-01-01'))
        );
    }

    public function testFamilyIsSummed(): void
    {
        $rows = Comparison::compare(2026, $this->people(), array(1 => new Fee(1, 96.0, 96.0, array()), 4 => new Fee(4, 48.0, 48.0, array())), array(1 => 48.0, 2 => 24.0, 3 => 24.0, 4 => 50.0));

        $this->assertTrue($rows[1]->isSame());
        $this->assertSame(array(Comparison::NOTE_OTHER_PAYER), $rows[1]->notes);
        $this->assertFalse($rows[4]->isSame());
        $this->assertSame(-2.0, $rows[4]->difference());
        $this->assertSame(array(), $rows[4]->notes);
    }

    public function testMissingFees(): void
    {
        $rows = Comparison::compare(2026, $this->people(), array(4 => new Fee(4, 48.0, 48.0, array())), array(2 => 30.0));

        $this->assertSame(array(30.0, null, -30.0), array($rows[1]->old, $rows[1]->new, $rows[1]->difference()));
        $this->assertSame(array(null, 48.0), array($rows[4]->old, $rows[4]->new));
        $this->assertSame(array(), Comparison::compare(2026, $this->people(), array(), array()));
    }

    public function testUncertainAmountsAreNeverTheSame(): void
    {
        $rows = Comparison::compare(2026, $this->people(), array(1 => new Fee(1, 96.0, 96.0, array(), true), 4 => new Fee(4, 0.0, 0.0, array())), array(1 => 96.0, 4 => null));

        $this->assertSame(array(Comparison::NOTE_PROVISIONAL), $rows[1]->notes);
        $this->assertFalse($rows[1]->isSame());
        $this->assertSame(array(Comparison::NOTE_UNREADABLE), $rows[4]->notes);
        $this->assertFalse($rows[4]->isSame());
    }

    public function testPossibleReasons(): void
    {
        $people = $this->people();
        $people[2] = new Person(2, roles: array(5 => '2026-07-01'), payerId: 1);
        $people[3] = new Person(3, roles: array(5 => '2020-01-01'), payerId: 1, roleEnds: array(5 => '2026-06-30'));
        $people[4] = new Person(4, roles: array(5 => '2026-01-01'), entry: '2015-01-01', roleEnds: array(5 => '2026-12-31'));
        $fees = array(1 => new Fee(1, 80.0, 80.0, array(new LineItem(7, 2, -10.0))), 4 => new Fee(4, 48.0, 48.0, array()));

        $rows = Comparison::compare(2026, $people, $fees, array(1 => 90.0));

        $this->assertSame(array(Comparison::NOTE_ENTRY, Comparison::NOTE_EXIT, Comparison::NOTE_FAMILY_EXIT, Comparison::NOTE_DISCOUNT), $rows[1]->notes);
        $this->assertSame(array(), $rows[4]->notes);

        // the date of the payer was always right for somebody without a family
        $people[4] = new Person(4, roles: array(5 => '2015-01-01'), roleEnds: array(5 => '2026-06-30'));
        $this->assertSame(array(Comparison::NOTE_EXIT), Comparison::compare(2026, $people, $fees, array())[4]->notes);
    }

    public function testOnlyTheCurrentYearIsWithoutWarning(): void
    {
        // In January the fees were usually stored for the previous year, the page still warns and offers it.
        $this->assertFalse(ComparisonPresenter::isOtherYear(2027, 2027));
        $this->assertTrue(ComparisonPresenter::isOtherYear(2026, 2027));
        $this->assertTrue(ComparisonPresenter::isOtherYear(2028, 2027));
    }
}
