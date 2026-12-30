<?php
/**
 ***********************************************************************************************
 * Tests of the days of recurring entries
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\CashBook\Recurring;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * No month may be left out, also not a short one.
 */
final class RecurringTest extends TestCase
{
    /**
     * @dataProvider getCases
     * @param array<int,string> $days
     */
    public function testDays(int $months, int $day, string $next, string $end, string $today, array $days, string $after): void
    {
        $recurring = new Recurring('u', 1, -100, '', 'Rent', $months, $day, $next, $end, '', '');
        $this->assertSame(array($days, $after), $recurring->getDue($today));
    }

    /**
     * @return array<string,array<int,mixed>>
     */
    public static function getCases(): array
    {
        return array(
            'not yet' => array(1, 1, '2026-03-01', '', '2026-02-28', array(), '2026-03-01'),
            'short months' => array(1, 31, '2026-01-31', '', '2026-04-01', array('2026-01-31', '2026-02-28', '2026-03-31'), '2026-04-30'),
            'leap year' => array(12, 29, '2024-02-29', '', '2026-01-01', array('2024-02-29', '2025-02-28'), '2026-02-28'),
            'quarter over new year' => array(3, 15, '2025-11-15', '', '2026-02-15', array('2025-11-15', '2026-02-15'), '2026-05-15'),
            'with an end' => array(1, 1, '2026-01-01', '2026-02-15', '2026-12-31', array('2026-01-01', '2026-02-01'), '2026-03-01')
        );
    }
}
