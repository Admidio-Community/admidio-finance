<?php
/**
 ***********************************************************************************************
 * Numbers of receipts
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\Service\CashNumberService;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * The notation of the numbers that are written on receipts.
 */
final class CashNumberTest extends TestCase
{
    public function testFormat(): void
    {
        foreach (array('{KS}-{NNN}' => '100-007', '{JJJJ}-{NNNN}' => '2026-0007', '{KS}/{JJ}/{NNN}' => '100/26/007', 'KB-{JJ}-{N}' => 'KB-26-7') as $pattern => $expected) {
            $this->assertTrue(CashNumberService::isValid($pattern), $pattern);
            $this->assertSame($expected, CashNumberService::format($pattern, 2026, '100', 7));
        }
        // the counter goes on when it needs more digits
        $this->assertSame('1234', CashNumberService::format('{NNN}', 2026, '', 1234));
    }

    public function testInvalidPatterns(): void
    {
        foreach (array('', 'KB', '{KS}', '{NNN}-{NN}', '{KS}{NNN}', '{NNN}{KS}', '1{KS}-{NNN}', '{XX}-{NNN}', '{NNN', 'Ä-{NNN}', '{NNN} ', "{NNN}\n", '<b>{NNN}', '{NNNNNNNNNN}') as $pattern) {
            $this->assertFalse(CashNumberService::isValid($pattern), $pattern);
        }
    }
}
