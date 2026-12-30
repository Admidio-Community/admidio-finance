<?php
/**
 ***********************************************************************************************
 * The agreed calculation cases
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\Calculation\Calculator;
use AdmidioPlugin\Finance\Calculation\Composition;
use AdmidioPlugin\Finance\Calculation\Notice;
use AdmidioPlugin\Finance\Calculation\Options;
use AdmidioPlugin\Finance\Calculation\Person;
use AdmidioPlugin\Finance\Calculation\Tariff;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * The cases R01 to R18 and V01 to V10 of the agreed list of calculation cases, version 0.2.
 * All people and amounts are invented. People 1 to 4 are a family (45, 43, 15 and 9 years old),
 * person 1 is the main member. People 5 and 6 (50 and 48) are a couple, person 5 is the main member.
 */
final class CalculationCasesTest extends TestCase
{
    private const YEAR = 2026;
    private const CLUB = 1;
    private const ASSOCIATION = 2;
    private const FAMILY = 3;
    private const DISCOUNT = 4;
    private const DIVISION = 5;
    private const AGES = array(1 => 45, 2 => 43, 3 => 15, 4 => 9, 5 => 50, 6 => 48);

    /**
     * Create people. The age is reached on 1 January of the calculated year.
     * @param array<int,array<int,int>> $roles Role ID => IDs of the people in it.
     * @param array<int,int> $payers Person ID => ID of the main member.
     * @param array<int,array<string,mixed>> $more Person ID => further arguments of Person.
     * @return array<int,Person>
     */
    private static function people(array $roles, array $payers = array(), array $more = array()): array
    {
        $people = array();
        foreach (array_unique(array_merge(...array_values($roles))) as $id) {
            $memberOf = array_fill_keys(array_keys(array_filter($roles, static fn (array $ids): bool => in_array($id, $ids, true))), null);
            $people[] = new Person(...array_merge(array(
                'id' => $id,
                'birthday' => (self::YEAR - self::AGES[$id]) . '-01-01',
                'roles' => $memberOf,
                'payerId' => $payers[$id] ?? null
            ), $more[$id] ?? array()));
        }

        return $people;
    }

    /**
     * @return array<string,array{array<int,Tariff>,array<int,Person>,array<int,float>,3?:array<string,mixed>}>
     */
    public static function caseProvider(): array
    {
        $all = array(1, 2, 3, 4);
        $family = array(2 => 1, 3 => 1, 4 => 1);
        $april = array(1 => array('entry' => self::YEAR . '-04-10'));
        $fee = static fn (int $id, int $role, float $amount, array $more = array()): Tariff
            => new Tariff(...array_merge(array('id' => $id, 'name' => 'T' . $id, 'roleId' => $role, 'amount' => $amount), $more));
        $perFamily = array('per' => Tariff::PER_FAMILY);
        $tiers = static fn (int $id, array $amounts, array $more = array()): Tariff
            => $fee($id, self::ASSOCIATION, 0, array_merge($perFamily, array('type' => Tariff::TYPE_TIERS, 'tiers' => $amounts), $more));

        $entry = static fn (int $period): array => array($fee(1, self::CLUB, 120, array('period' => $period)));
        $single = self::people(array(self::CLUB => array(1)));
        $late = self::people(array(self::CLUB => array(1)), array(), $april);
        $both = self::people(array(self::CLUB => $all, self::ASSOCIATION => $all), $family);
        $childrenOnly = self::people(array(self::CLUB => $all, self::ASSOCIATION => array(3, 4)), $family);
        $club = $fee(1, self::CLUB, 48);
        $adults = array('ageFrom' => 18);
        $children = $fee(3, self::ASSOCIATION, 8, array('ageTo' => 17));

        return array(
            'R01 age groups' => array(
                array(
                    $fee(1, self::CLUB, 30, array('ageFrom' => 0, 'ageTo' => 14)),
                    $fee(2, self::CLUB, 45, array('ageFrom' => 15, 'ageTo' => 17)),
                    $fee(3, self::CLUB, 80, array('ageFrom' => 18))
                ),
                self::people(array(self::CLUB => array(1, 3, 4))),
                array(1 => 80.0, 3 => 45.0, 4 => 30.0)
            ),
            'R02 base fee and division' => array(
                array($fee(1, self::CLUB, 80), $fee(2, self::DIVISION, 50)),
                self::people(array(self::CLUB => array(1), self::DIVISION => array(1))),
                array(1 => 130.0)
            ),
            'R03 discount of a single member' => array(
                array($fee(1, self::CLUB, 80), $fee(2, self::DISCOUNT, -20)),
                self::people(array(self::CLUB => array(1), self::DISCOUNT => array(1))),
                array(1 => 60.0)
            ),
            'R04 honorary member' => array(array($fee(1, self::CLUB, 0)), $single, array()),
            'R05 entry in April, monthly' => array($entry(12), $late, array(1 => 90.0)),
            'R06 entry in April, quarterly' => array($entry(4), $late, array(1 => 90.0)),
            'R07 entry in April, half-yearly' => array($entry(2), $late, array(1 => 120.0)),
            'R08 entry in April, yearly' => array($entry(1), $late, array(1 => 120.0)),
            'R09 entry in April, one-time' => array($entry(-1), $late, array(1 => 120.0)),
            'R10 family fee' => array(
                array($fee(1, self::FAMILY, 120, $perFamily)),
                self::people(array(self::FAMILY => $all), $family),
                array(1 => 120.0)
            ),
            'R11 family fee and division of a child' => array(
                array($fee(1, self::FAMILY, 120, $perFamily), $fee(2, self::DIVISION, 50)),
                self::people(array(self::FAMILY => $all, self::DIVISION => array(3)), $family),
                array(1 => 170.0)
            ),
            'R12 discount of a child reduces the family fee' => array(
                array($fee(1, self::FAMILY, 120, $perFamily), $fee(2, self::DISCOUNT, -20)),
                self::people(array(self::FAMILY => $all, self::DISCOUNT => array(3)), $family),
                array(1 => 100.0)
            ),
            'R13 a child leaves, the dates of the payer count' => array(
                array($fee(1, self::FAMILY, 120, $perFamily + array('period' => 12))),
                self::people(array(self::FAMILY => $all), $family, array(4 => array('exit' => self::YEAR . '-06-30'))),
                array(1 => 120.0)
            ),
            'R14 percentage on the family' => array(
                array($fee(1, self::CLUB, 50), $fee(2, self::FAMILY, 60, $perFamily + array('type' => Tariff::TYPE_PERCENT))),
                self::people(array(self::CLUB => $all, self::FAMILY => $all), $family),
                array(1 => 120.0)
            ),
            'R15 family fee by composition' => array(
                array(
                    $fee(1, self::FAMILY, 100, $perFamily + array('composition' => Composition::parse("18-59: 2\n0-17: 0"))),
                    $fee(2, self::FAMILY, 150, $perFamily + array('composition' => Composition::parse("18-59: 2\n0-17: 1-6")))
                ),
                self::people(array(self::FAMILY => array(1, 2, 3, 4, 5, 6)), $family + array(6 => 5)),
                array(1 => 150.0, 5 => 100.0)
            ),
            'R16 amount per unit' => array(
                array($fee(1, self::CLUB, 0.7, array('type' => Tariff::TYPE_FIELD, 'fieldId' => 77))),
                self::people(array(self::CLUB => array(1)), array(), array(1 => array('fields' => array(77 => '428')))),
                array(1 => 299.6)
            ),
            'R17 rounding down' => array(array($fee(1, self::CLUB, 99.9)), $single, array(1 => 99.0), array('roundDown' => true)),
            'R18 fee equal to the minimum' => array(array($fee(1, self::CLUB, 5)), $single, array(), array('minimum' => 5.0)),
            'V01 single member' => array(
                array($club, $tiers(2, array(30.0, 12.0))),
                self::people(array(self::CLUB => array(1), self::ASSOCIATION => array(1))),
                array(1 => 78.0)
            ),
            'V02 family of four' => array(array($club, $tiers(2, array(30.0, 12.0))), $both, array(1 => 258.0)),
            'V03 the main member left, person 2 follows' => array(
                array($club, $tiers(2, array(30.0, 12.0))),
                self::people(array(self::CLUB => array(2, 3, 4), self::ASSOCIATION => array(2, 3, 4)), array(3 => 2, 4 => 2)),
                array(2 => 198.0)
            ),
            'V04 a percentage on everything is no substitute for tiers' => array(
                array($club, $fee(2, self::ASSOCIATION, 30), $fee(3, self::CLUB, 60, $perFamily + array('type' => Tariff::TYPE_PERCENT))),
                $both,
                array(1 => 187.2)
            ),
            'V05 club fee per family' => array(
                array($fee(1, self::CLUB, 100, $perFamily), $tiers(2, array(30.0, 12.0))),
                $both,
                array(1 => 166.0)
            ),
            'V06 own rate for children' => array(array($club, $tiers(2, array(30.0, 12.0), $adults), $children), $both, array(1 => 250.0)),
            'V07 children are free' => array(array($club, $tiers(2, array(30.0, 12.0), $adults)), $both, array(1 => 234.0)),
            'V08 only the children, one list of tiers' => array(array($club, $tiers(2, array(30.0, 12.0))), $childrenOnly, array(1 => 234.0)),
            'V09 only the children, own rate' => array(array($club, $tiers(2, array(30.0, 12.0), $adults), $children), $childrenOnly, array(1 => 208.0)),
            'V10 free from the third person' => array(array($club, $tiers(2, array(30.0, 12.0, 0.0))), $both, array(1 => 234.0))
        );
    }

    /**
     * @dataProvider caseProvider
     * @param array<int,Tariff> $tariffs
     * @param array<int,Person> $people
     * @param array<int,float> $expected
     * @param array<string,mixed> $options
     */
    public function testCase(array $tariffs, array $people, array $expected, array $options = array()): void
    {
        $result = (new Calculator(new Options(self::YEAR, ...$options)))->calculate($tariffs, $people);

        $this->assertSame($expected, $result->charged());
        // the cases add tariffs without groups, this is reported but does not change a fee
        $this->assertSame(array(), array_diff(array_column($result->notices, 'code'), array(Notice::TARIFF_CONFLICT)));

        // neither the order of the members nor that of the tariffs may change a fee
        $reversed = (new Calculator(new Options(self::YEAR, ...$options)))->calculate(array_reverse($tariffs), array_reverse($people));
        $this->assertSame($expected, $reversed->charged());
    }
}
