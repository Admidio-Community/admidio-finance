<?php
/**
 ***********************************************************************************************
 * What is missing for new members
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\Calculation\Newcomer;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * All people are invented.
 */
final class NewcomerTest extends TestCase
{
    /**
     * @dataProvider provideNewcomers
     * @param array<int,mixed> $values
     * @param array<int,string> $missing
     */
    public function testMissing(array $values, array $missing, bool $canHavePayer): void
    {
        $newcomer = new Newcomer(1, '2026-12-01', ...$values);

        $this->assertSame($missing, $newcomer->getMissing('2026-12-28'));
        $this->assertSame($canHavePayer, $newcomer->canHavePayer());
    }

    /**
     * @return array<string,array{array<int,mixed>,array<int,string>,bool}>
     */
    public function provideNewcomers(): array
    {
        return array(
            'everything is missing' => array(array('2015-01-01', '', '', array(), false), array('payer', 'number', 'entry'), true),
            'minor until the birthday' => array(array('2008-12-29', '5', '2026-12-01', array(), false), array('payer'), true),
            'adult on the birthday' => array(array('2008-12-28', '5', '2026-12-01', array(), false), array(), true),
            'minor with payer' => array(array('2015-01-01', '5', '2026-12-01', array(7), false), array(), false),
            'pays for others' => array(array('1980-01-01', '5', '2026-12-01', array(), true), array(), false),
            'club uses nothing' => array(array('2015-01-01', null, null, null, false), array(), false),
            'payer without contact and mandate' => array(array('1980-01-01', '5', '2026-12-01', array(), true, array('EMAIL', 'CITY'), array('HOURS'), true, false), array('field', 'email', 'address', 'account'), false),
            'payer without account' => array(array('1980-01-01', '5', '2026-12-01', array(), true, array(), array(), false, false), array(), false),
            'somebody else pays' => array(array('1980-01-01', '5', '2026-12-01', array(7), false, array('EMAIL', 'CITY'), array('HOURS'), true, false), array('field'), false),
            'payer of the minor comes first' => array(array('2015-01-01', '5', '2026-12-01', array(), false, array('EMAIL', 'CITY'), array(), true, false), array('payer'), true),
            'unknown birthday' => array(array(null, '5', '2026-12-01', array(), false), array('birthday'), true)
        );
    }
}
