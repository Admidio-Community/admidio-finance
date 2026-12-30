<?php
/**
 ***********************************************************************************************
 * Tests for the check of the tariff groups
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\Calculation\Composition;
use AdmidioPlugin\Finance\Calculation\GroupCheck;
use AdmidioPlugin\Finance\Calculation\Tariff;
use PHPUnit\Framework\TestCase;

final class GroupCheckTest extends TestCase
{
    /**
     * @param array<string,mixed> $more
     */
    private static function tariff(int $id, ?int $from = null, ?int $to = null, array $more = array()): Tariff
    {
        return new Tariff(...array_merge(array('id' => $id, 'name' => 'T' . $id, 'roleId' => 5, 'amount' => 10.0, 'ageFrom' => $from, 'ageTo' => $to), $more));
    }

    /**
     * @return array<string,array{array<int,Tariff>,array<int,string>}> Tariffs and findings as type, IDs, ages and year.
     */
    public static function tariffProvider(): array
    {
        $family = array('per' => Tariff::PER_FAMILY);

        return array(
            'complete scale' => array(array(self::tariff(1, null, 14), self::tariff(2, 15, 17), self::tariff(3, 18)), array()),
            'overlap' => array(array(self::tariff(1, 15, 18), self::tariff(2, 18), self::tariff(3, 0, 14)), array('overlap 1,2 18-18')),
            'gap' => array(array(self::tariff(1, 0, 14), self::tariff(2, 18)), array('gap 15-17')),
            'gaps at both ends' => array(array(self::tariff(1, 6, 17), self::tariff(2, 18, 64)), array('gap -5', 'gap 65-')),
            'a free tariff closes the gap' => array(array(self::tariff(1, 0, 14), self::tariff(2, 18), self::tariff(3, 15, 17, array('amount' => 0.0))), array()),
            'one limit is no scale' => array(array(self::tariff(1, null, 17)), array()),
            'same people' => array(array(self::tariff(1), self::tariff(2)), array('overlap 1,2 -')),
            'different groups' => array(array(self::tariff(1), self::tariff(2, more: array('group' => 'Association'))), array()),
            'different roles' => array(array(self::tariff(1), self::tariff(2, more: array('roleId' => 6))), array()),
            'deleted role' => array(array(self::tariff(1, more: array('roleId' => null)), self::tariff(2, more: array('roleId' => null))), array()),
            'discount and one-time fee' => array(array(self::tariff(1), self::tariff(2, more: array('amount' => -5.0)), self::tariff(3, more: array('period' => -1))), array()),
            'family tariff replaces' => array(array(self::tariff(1), self::tariff(2, more: $family + array('replaces' => array(1)))), array()),
            'family tariff does not replace' => array(array(self::tariff(1), self::tariff(2, more: $family)), array('overlap 1,2 -')),
            'composition' => array(array(self::tariff(1), self::tariff(2, more: $family + array('composition' => Composition::parse('18-59: 2')))), array()),
            'from two people closes no gap' => array(
                array(self::tariff(1, 0, 14), self::tariff(2, 18), self::tariff(3, more: $family + array('minPeople' => 2, 'replaces' => array(1, 2)))),
                array('gap 15-17')
            ),
            'new price next year' => array(array(self::tariff(1, more: array('yearTo' => 2026)), self::tariff(2, more: array('yearFrom' => 2027))), array()),
            'overlap from next year' => array(array(self::tariff(1), self::tariff(2, more: array('yearFrom' => 2027))), array('overlap 1,2 - 2027')),
            'gap after a tariff ends' => array(
                array(self::tariff(1, 0, 14), self::tariff(2, 15, 17, array('yearTo' => 2027)), self::tariff(3, 18)),
                array('gap 15-17 2028')
            ),
            'past years do not matter' => array(array(self::tariff(1, more: array('yearTo' => 2025)), self::tariff(2)), array())
        );
    }

    /**
     * @dataProvider tariffProvider
     * @param array<int,Tariff> $tariffs
     * @param array<int,string> $expected
     */
    public function testCheck(array $tariffs, array $expected): void
    {
        $findings = array_map(static fn (array $finding): string => rtrim($finding['type'] . ' '
            . ($finding['type'] === GroupCheck::GAP ? '' : implode(',', array_map(static fn (Tariff $tariff): int => $tariff->id, $finding['tariffs'])) . ' ')
            . $finding['from'] . '-' . $finding['to'] . ' ' . $finding['year']), GroupCheck::check($tariffs, 2026));

        $this->assertSame($expected, $findings);
    }
}
