<?php
/**
 ***********************************************************************************************
 * Tests of the uses of a sub-organization
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\Module;
use AdmidioPlugin\Finance\OrganizationUse;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * An organization with nothing but cash boxes must not reach anything else.
 */
final class OrganizationUseTest extends TestCase
{
    public function testOnlyCashBoxes(): void
    {
        $settings = OrganizationUse::Cash->apply(array_fill_keys(array_column(Module::cases(), 'value'), true) + array('other' => 5));
        $this->assertSame(array(Module::CashBook->value => true, 'other' => 5), array_filter($settings));
        $this->assertTrue(OrganizationUse::Cash->apply(array())[Module::CashBook->value]);
        foreach (array('list' => true, 'cash_entries' => true, 'cash_settlement_submit' => true, 'fees' => false, 'cash_fees' => false, 'cash_statements' => false, 'organizations_save' => false, 'accounts' => false) as $mode => $isAllowed) {
            $this->assertSame($isAllowed, OrganizationUse::Cash->allows($mode), $mode);
        }
    }

    public function testOtherUsesChangeNothing(): void
    {
        $this->assertSame(array('a' => 1), OrganizationUse::Separate->apply(array('a' => 1)));
        $this->assertTrue(OrganizationUse::Joint->allows('fees'));
        $this->assertFalse(OrganizationUse::None->allows('list'));
    }
}
