<?php
/**
 ***********************************************************************************************
 * Tests of the menu
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\Module;
use AdmidioPlugin\Finance\Presenter\Menu;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * Everybody sees only the pages they may open.
 */
final class MenuTest extends TestCase
{
    /**
     * @dataProvider provideUsers
     * @param array<int,mixed> $user
     * @param array<string,array<int,string>> $expected
     */
    public function testGroups(array $user, array $expected): void
    {
        $this->assertSame($expected, array_map(static fn (array $group): array => array_keys($group[2]), Menu::getGroups(...$user)));
    }

    /**
     * @return array<string,array{array<int,mixed>,array<string,array<int,string>>}>
     */
    public function provideUsers(): array
    {
        $all = array_fill_keys(array_column(Module::cases(), 'value'), true);
        $fees = array('fees', 'preview', 'newcomers');
        $reports = array('analysis');

        return array(
            'everything' => array(array($all, true, true, true, true), array(
                'fees' => array('fees', 'preview', 'newcomers', 'requests', 'collections', 'accounts', 'associations'),
                'cash' => array('cash_entries', 'cash_statements', 'cash_fees', 'cash_items', 'cash_donations', 'cash_settlements'),
                'reports' => array('analysis', 'roles', 'cash_report', 'cash_months', 'cash_audit', 'cash_tax', 'cash_datev')
            )),
            'the core only' => array(array(array(), true), array('fees' => $fees, 'reports' => $reports)),
            'direct debit' => array(array(array('finance_payments' => true, 'finance_direct_debit' => true), true), array('fees' => array('fees', 'preview', 'newcomers', 'collections', 'accounts'), 'reports' => $reports)),
            'direct debit without accounts' => array(array(array('finance_payments' => true, 'finance_direct_debit' => true), false), array('fees' => array('fees', 'preview', 'newcomers', 'accounts'), 'reports' => $reports)),
            'with an association' => array(array(array('finance_associations' => true), false, true), array('fees' => array('fees', 'preview', 'newcomers', 'associations'), 'reports' => $reports)),
            'without an association' => array(array(array('finance_associations' => true), false), array('fees' => $fees, 'reports' => $reports)),
            'with an association that is turned off' => array(array(array(), false, true), array('fees' => $fees, 'reports' => $reports)),
            'with roles to check' => array(array(array(), false, false, true), array('fees' => $fees, 'reports' => array('analysis', 'roles'))),
            'only cash boxes' => array(array(array('finance_cash_book' => true), true, false, true, true, true), array('cash' => array('cash_entries', 'cash_settlements'), 'reports' => array('cash_report', 'cash_months')))
        );
    }

    /**
     * No menu is longer than seven pages, and no page of the settings is hidden from its users.
     */
    public function testSettings(): void
    {
        $all = array_fill_keys(array_column(Module::cases(), 'value'), true);
        $keys = static fn (mixed ...$user): array => array_keys(Menu::getSettings(...$user));

        $this->assertLessThanOrEqual(7, max(array_map(static fn (array $group): int => count($group[2]), Menu::getGroups($all, true, true, true, true))));
        $this->assertSame(array('modules', 'tariffs', 'sources', 'numbers', 'associations', 'cash_accounts', 'cash_labels', 'organizations', 'migration'), $keys($all, true, true, true));
        $this->assertSame(array('modules', 'tariffs', 'sources', 'numbers'), $keys(array(), true));
        $this->assertSame(array('tariffs', 'numbers', 'associations', 'cash_accounts', 'cash_labels'), $keys($all, false, true, true));
        $this->assertSame(array('cash_accounts', 'cash_labels'), $keys(array('finance_cash_book' => true), true, true, true, true));
    }
}
