<?php
/**
 ***********************************************************************************************
 * Menu of the start page and content of the settings
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Presenter;

use AdmidioPlugin\Finance\Module;

/**
 * Sorts the pages of the plugin, see docs/UEBERNAHMEPLAN-MITGLIEDSBEITRAG.md.
 */
final class Menu
{
    /**
     * What is needed regularly. The rest is on the page of getSettings().
     * @param array<string,mixed> $settings The result of Module::apply().
     * @param bool $canManageAccounts True if the user may see complete account numbers.
     * @param bool $withAssociations True if the club has set up an association.
     * @param bool $withRoleCheck True if the club has chosen roles to check.
     * @param bool $withSettlements True if there are settlements between the organization and another one.
     * @param bool $isCashOnly True if the organization only has cash boxes.
     * @return array<string,array{string,string,array<string,array{string,string}>}> Returns text ID, icon and pages of
     *         each group. A page has its mode as key, its text ID and its icon. No group is empty.
     */
    public static function getGroups(array $settings, bool $canManageAccounts, bool $withAssociations = false, bool $withRoleCheck = false, bool $withSettlements = false, bool $isCashOnly = false): array
    {
        $isOn = static fn (Module $module): bool => !empty($settings[$module->value]);
        $withCash = $isOn(Module::CashBook);
        $groups = array(
            'fees' => array('PLG_FINANCE_FEES', 'bi-cash-stack', $isCashOnly ? array() : array(
                'fees' => array($isOn(Module::Payments) ? 'PLG_FINANCE_MENU_FEES' : 'PLG_FINANCE_FEES', 'bi-cash-stack'),
                'preview' => array('PLG_FINANCE_PREVIEW', 'bi-calculator'),
                'newcomers' => array('PLG_FINANCE_NEW', 'bi-person-plus'),
                'requests' => $isOn(Module::PaymentRequests) ? array('PLG_FINANCE_REQUESTS', 'bi-envelope') : null,
                'collections' => $isOn(Module::DirectDebit) && $canManageAccounts ? array('PLG_FINANCE_COLLECTIONS', 'bi-arrow-down-circle') : null,
                'accounts' => $isOn(Module::DirectDebit) ? array('PLG_FINANCE_ACCOUNTS', 'bi-bank') : null,
                'associations' => $isOn(Module::Associations) && $withAssociations ? array('PLG_FINANCE_ASSOCIATIONS', 'bi-diagram-3') : null
            )),
            'cash' => array('PLG_FINANCE_CASH_BOOK', 'bi-journal-text', !$withCash ? array() : array(
                'cash_entries' => array('PLG_FINANCE_BOOKINGS', 'bi-journal-text'),
                'cash_statements' => $isCashOnly ? null : array('PLG_FINANCE_STATEMENTS', 'bi-file-earmark-arrow-up'),
                'cash_fees' => $isOn(Module::Payments) ? array('PLG_FINANCE_CASH_FEES', 'bi-box-arrow-in-down') : null,
                'cash_items' => $isOn(Module::CashItems) ? array('PLG_FINANCE_ITEMS', 'bi-hourglass-split') : null,
                'cash_donations' => $isOn(Module::CashDonations) ? array('PLG_FINANCE_DONATIONS', 'bi-gift') : null,
                'cash_settlements' => $withSettlements ? array('PLG_FINANCE_SETTLEMENTS', 'bi-arrow-left-right') : null
            )),
            'reports' => array('PLG_FINANCE_MENU_REPORTS', 'bi-bar-chart', array(
                'analysis' => $isCashOnly ? null : array('PLG_FINANCE_ANALYSIS', 'bi-bar-chart'),
                'roles' => $withRoleCheck && !$isCashOnly ? array('PLG_FINANCE_ROLES', 'bi-person-check') : null,
                'cash_report' => $withCash ? array('PLG_FINANCE_REPORT_TITLE', 'bi-file-earmark-text') : null,
                'cash_months' => $withCash ? array('PLG_FINANCE_CLOSE', 'bi-lock') : null,
                'cash_audit' => $isOn(Module::CashAudit) ? array('PLG_FINANCE_AUDIT', 'bi-clipboard-check') : null,
                'cash_tax' => $isOn(Module::CashTax) ? array('PLG_FINANCE_TAX', 'bi-percent') : null,
                'cash_datev' => $isOn(Module::CashDatev) ? array('PLG_FINANCE_DATEV', 'bi-box-arrow-up-right') : null
            ))
        );
        $groups = array_map(static fn (array $group): array => array($group[0], $group[1], array_filter($group[2])), $groups);

        return array_filter($groups, static fn (array $group): bool => $group[2] !== array());
    }

    /**
     * What is set up once and seldom changed.
     * @param array<string,mixed> $settings The result of Module::apply().
     * @param bool $isAdministrator True if the user is an administrator.
     * @param bool $withMigration True if the settings of Mitgliedsbeitrag can be taken over.
     * @param bool $withOrganizations True if the organization has sub-organizations.
     * @param bool $isCashOnly True if the organization only has cash boxes.
     * @return array<string,array{string,string,string}> Returns the text IDs of name and description and the icon by the mode of the page.
     */
    public static function getSettings(array $settings, bool $isAdministrator, bool $withMigration = false, bool $withOrganizations = false, bool $isCashOnly = false): array
    {
        $isOn = static fn (Module $module): bool => !empty($settings[$module->value]);

        return array_filter(array_merge($isCashOnly ? array() : array(
            'modules' => $isAdministrator ? array('PLG_FINANCE_MODULES', 'PLG_FINANCE_SETUP_MODULES', 'bi-toggles') : null,
            'tariffs' => array('PLG_FINANCE_TARIFFS', 'PLG_FINANCE_SETUP_TARIFFS', 'bi-card-list'),
            'sources' => $isAdministrator ? array('PLG_FINANCE_SOURCES', 'PLG_FINANCE_SETUP_SOURCES', 'bi-people-fill') : null,
            'numbers' => array('PLG_FINANCE_NUMBERS', 'PLG_FINANCE_SETUP_NUMBERS', 'bi-123'),
            'associations' => $isOn(Module::Associations) ? array('PLG_FINANCE_ASSOCIATIONS', 'PLG_FINANCE_SETUP_ASSOCIATIONS', 'bi-diagram-3') : null
        ), array(
            'cash_accounts' => $isOn(Module::CashBook) ? array('PLG_FINANCE_CASH_ACCOUNTS', 'PLG_FINANCE_SETUP_ACCOUNTS', 'bi-wallet2') : null,
            'cash_labels' => $isOn(Module::CashBook) ? array('PLG_FINANCE_LABELS', 'PLG_FINANCE_SETUP_LABELS', 'bi-tags') : null
        ), $isCashOnly || !$isAdministrator ? array() : array(
            'organizations' => $withOrganizations ? array('PLG_FINANCE_ORGANIZATIONS', 'PLG_FINANCE_SETUP_ORGANIZATIONS', 'bi-diagram-2') : null,
            'migration' => $withMigration ? array('PLG_FINANCE_MIGRATION', 'PLG_FINANCE_SETUP_MIGRATION', 'bi-arrow-left-right') : null
        )));
    }
}
