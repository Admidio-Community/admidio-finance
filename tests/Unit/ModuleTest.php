<?php
/**
 ***********************************************************************************************
 * Tests of the modules
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use Admidio\Infrastructure\Plugins\Plugin;
use Admidio\Tests\Unit\Plugins\Support\PluginTestCase;
use AdmidioPlugin\Finance\Module;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * A module that is turned off can not be reached, and no module runs without the one it needs.
 */
final class ModuleTest extends PluginTestCase
{
    /**
     * Every page has to be listed here, so that nobody forgets the module of a new one.
     */
    public function testEveryPageBelongsToTheCoreOrToAModule(): void
    {
        $expected = array(
            '' => array('list', 'tariffs', 'organizations', 'organizations_save', 'modules', 'modules_save', 'edit', 'save', 'delete', 'preview', 'run', 'run_save', 'fees', 'analysis', 'analysis_export', 'fee_edit', 'fee_save', 'fee_reset', 'fee_delete', 'year_close', 'year_open', 'retention', 'retention_delete', 'fees_export', 'newcomers', 'newcomer', 'newcomer_save', 'numbers', 'number_assign', 'number_field', 'roles', 'sources', 'save_sources', 'settings', 'entries', 'entries_save', 'migration', 'migration_step_save', 'migration_settings_save', 'migration_tariffs', 'migration_save', 'migration_role', 'migration_role_save', 'migration_finish', 'migration_finish_save', 'families', 'families_save', 'families_undo', 'compare', 'compare_save'),
            'finance_payments' => array('payment', 'payment_save', 'payment_delete', 'payments', 'payments_save', 'payments_export', 'received_export', 'paid', 'paid_save', 'paid_undo'),
            'finance_direct_debit' => array('accounts', 'account_edit', 'account_save', 'account_assign', 'account_fields', 'collections', 'collection_new', 'collection_save', 'collection', 'collection_file', 'collection_complete', 'collection_discard', 'collection_notify', 'collection_text', 'collection_text_save', 'collection_export', 'collection_letters'),
            'finance_payment_requests' => array('requests', 'requests_send', 'request_text', 'request_text_save', 'request_letters'),
            'finance_associations' => array('associations', 'association_edit', 'association_save', 'association_delete', 'level_edit', 'level_save', 'level_delete', 'association_members', 'association_member', 'association_member_save', 'association_member_delete', 'association_adopt', 'association_adopt_save', 'association_report', 'association_export', 'association_reported'),
            'finance_cash_book' => array('cash_settlements', 'cash_settlement', 'cash_settlement_submit', 'cash_settlement_save', 'cash_settlement_return', 'cash_settlement_receipt', 'cash_accounts', 'cash_account_edit', 'cash_account_save', 'cash_account_delete', 'cash_labels', 'cash_label_edit', 'cash_label_save', 'cash_label_delete', 'cash_numbers', 'cash_numbers_save', 'cash_fees', 'cash_fees_save', 'cash_fees_setup', 'cash_fees_setup_save', 'cash_entries', 'cash_entry', 'cash_entry_edit', 'cash_entry_save', 'cash_entry_book', 'cash_entry_discard', 'cash_entry_cancel', 'cash_entry_cancel_save', 'cash_entry_attach', 'cash_entry_detach', 'cash_entry_receipt', 'cash_entry_transfer', 'cash_entry_transfer_save', 'cash_entry_count', 'cash_entry_count_save', 'cash_entries_export', 'cash_entries_deputy', 'cash_handover', 'cash_report', 'cash_months_package', 'cash_months_reopen', 'cash_months', 'cash_months_close', 'cash_months_year', 'cash_statements', 'cash_statement', 'cash_statement_import', 'cash_statement_book', 'cash_statement_book_save', 'cash_statement_decide', 'cash_statement_fee', 'cash_statement_fee_save', 'cash_statement_rules', 'cash_statement_rule_edit', 'cash_statement_rule_save', 'cash_statement_rule_delete', 'cash_statement_clean', 'cash_statement_delete'),
            'finance_cash_items' => array('cash_items', 'cash_item', 'cash_item_edit', 'cash_item_save', 'cash_item_pay_save', 'cash_item_assign', 'cash_item_release', 'cash_item_close', 'cash_item_approve', 'cash_item_decline', 'cash_expenses', 'cash_expense_edit', 'cash_expense_save', 'cash_recurring', 'cash_recurring_edit', 'cash_recurring_save', 'cash_recurring_delete', 'cash_recurring_run'),
            'finance_cash_donations' => array('cash_donations', 'cash_donation', 'cash_donation_edit', 'cash_donation_save', 'cash_donation_revoke', 'cash_donation_notice', 'cash_donation_notice_save'),
            'finance_cash_tax' => array('cash_tax'),
            'finance_cash_datev' => array('cash_datev', 'cash_datev_edit', 'cash_datev_save', 'cash_datev_export'),
            'finance_cash_audit' => array('cash_audit', 'cash_audit_save', 'cash_audit_state', 'cash_audit_report')
        );
        $this->assertSame(1, preg_match("/'validValues' => array\\(('list'[^)]*)\\)/", file_get_contents(dirname(__DIR__, 2) . '/modules/index.php'), $match));
        preg_match_all("/'([a-z_]+)'/", $match[1], $modes);
        $groups = array_fill_keys(array_keys($expected), array());
        foreach ($modes[1] as $mode) {
            $groups[Module::ofMode($mode)?->value ?? ''][] = $mode;
        }
        foreach ($expected as $module => $pages) {
            $this->assertEqualsCanonicalizing($pages, $groups[$module], $module);
        }
    }

    /**
     * A form shows an error only if it gets it as JSON. As a page it would replace the form with all entries.
     */
    public function testFormsGetTheirErrorsAsJson(): void
    {
        $code = str_replace("\r\n", "\n", file_get_contents(dirname(__DIR__, 2) . '/modules/index.php'));
        $expected = array();
        preg_match_all("/((?: {8}case '\\w+':\n)+)(.*?)(?=\n {8}case '|\n {4}\\}\n)/s", $code, $cases, PREG_SET_ORDER);
        foreach ($cases as $case) {
            if (str_contains($case[2], 'json_encode')) {
                preg_match_all("/'(\\w+)'/", $case[1], $modes);
                // some blocks also show pages
                array_push($expected, ...preg_grep('/save|delete/', $modes[1]));
            }
        }
        $this->assertContains('save', $expected);
        $this->assertSame(1, preg_match('/handleException\(\$e, in_array\(\$getMode, array\(([^)]*)\)/', $code, $match));
        preg_match_all("/'(\\w+)'/", $match[1], $modes);
        $this->assertEqualsCanonicalizing($expected, $modes[1]);
    }

    public function testEverythingBeyondTheCoreIsOffByDefaultAndHasNoSecondSwitch(): void
    {
        $settings = Plugin::read(dirname(__DIR__, 2))->settings;
        foreach (Module::cases() as $module) {
            $this->assertFalse($settings[$module->value]['default'], $module->value);
            $this->assertSame('', $settings[$module->value]['label'] ?? '', $module->value);
        }
    }

    public function testAModuleIsOffWithoutTheOneItNeeds(): void
    {
        $this->assertEquals(
            array('finance_direct_debit' => false, 'finance_payment_requests' => false, 'other' => 'x', 'finance_payments' => false, 'finance_associations' => true, 'finance_cash_book' => false, 'finance_cash_audit' => false, 'finance_cash_items' => false, 'finance_cash_donations' => false, 'finance_cash_tax' => false, 'finance_cash_datev' => false),
            Module::apply(array('finance_direct_debit' => true, 'finance_payment_requests' => '1', 'other' => 'x', 'finance_associations' => '1'))
        );
        $this->assertTrue(Module::apply(array('finance_payments' => '1', 'finance_direct_debit' => '1'))['finance_direct_debit']);
    }

    public function testSelection(): void
    {
        $this->assertSame(
            array('finance_payments' => '1', 'finance_direct_debit' => '1', 'finance_payment_requests' => '0', 'finance_associations' => '0', 'finance_cash_book' => '0', 'finance_cash_audit' => '0', 'finance_cash_items' => '0', 'finance_cash_donations' => '0', 'finance_cash_tax' => '0', 'finance_cash_datev' => '0'),
            Module::select(array('finance_payments' => '1', 'finance_direct_debit' => '1', 'finance_payment_requests' => '0', 'finance_creditor_iban' => 'x'))
        );
    }
}
