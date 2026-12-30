<?php
/**
 ***********************************************************************************************
 * The parts of the plugin that a club can turn on and off
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance;

use Admidio\Infrastructure\Exception;

/**
 * Everything beyond the core, which are tariffs, fees and member numbers. The value of a case is the name of its setting.
 * A module that is turned off is only hidden, its data stays.
 */
enum Module: string
{
    case Payments = 'finance_payments';
    case DirectDebit = 'finance_direct_debit';
    case PaymentRequests = 'finance_payment_requests';
    case Associations = 'finance_associations';
    case CashBook = 'finance_cash_book';
    case CashAudit = 'finance_cash_audit';
    case CashItems = 'finance_cash_items';
    case CashDonations = 'finance_cash_donations';
    case CashTax = 'finance_cash_tax';
    case CashDatev = 'finance_cash_datev';

    /**
     * @return self|null Returns the module without which this one does not work.
     */
    public function requires(): ?self
    {
        return match ($this) {
            self::DirectDebit, self::PaymentRequests => self::Payments,
            self::CashAudit, self::CashItems, self::CashDonations, self::CashTax, self::CashDatev => self::CashBook,
            default => null
        };
    }

    /**
     * @return array{string,string} Returns the text IDs of name and description.
     */
    public function describe(): array
    {
        return match ($this) {
            self::Payments => array('PLG_FINANCE_PAYMENTS', 'PLG_FINANCE_MODULE_PAYMENTS_DESC'),
            self::DirectDebit => array('PLG_FINANCE_MENU_DIRECT_DEBIT', 'PLG_FINANCE_MODULE_DIRECT_DEBIT_DESC'),
            self::PaymentRequests => array('PLG_FINANCE_REQUESTS', 'PLG_FINANCE_MODULE_REQUESTS_DESC'),
            self::Associations => array('PLG_FINANCE_ASSOCIATIONS', 'PLG_FINANCE_MODULE_ASSOCIATIONS_DESC'),
            self::CashBook => array('PLG_FINANCE_CASH_BOOK', 'PLG_FINANCE_MODULE_CASH_BOOK_DESC'),
            self::CashAudit => array('PLG_FINANCE_AUDIT', 'PLG_FINANCE_MODULE_AUDIT_DESC'),
            self::CashItems => array('PLG_FINANCE_ITEMS', 'PLG_FINANCE_MODULE_ITEMS_DESC'),
            self::CashDonations => array('PLG_FINANCE_DONATIONS', 'PLG_FINANCE_MODULE_DONATIONS_DESC'),
            self::CashTax => array('PLG_FINANCE_TAX', 'PLG_FINANCE_MODULE_TAX_DESC'),
            self::CashDatev => array('PLG_FINANCE_DATEV', 'PLG_FINANCE_MODULE_DATEV_DESC')
        };
    }

    /**
     * Find the module that a page belongs to.
     * @param string $mode The mode of the page.
     * @return self|null Returns the module, null for the pages of the core.
     */
    public static function ofMode(string $mode): ?self
    {
        return match (1) {
            preg_match('/^(payment|received_|paid)/', $mode) => self::Payments,
            preg_match('/^(account|collection)/', $mode) => self::DirectDebit,
            preg_match('/^request/', $mode) => self::PaymentRequests,
            preg_match('/^(association|level_)/', $mode) => self::Associations,
            preg_match('/^cash_audit/', $mode) => self::CashAudit,
            preg_match('/^cash_(item|recurring|expense)/', $mode) => self::CashItems,
            preg_match('/^cash_donation/', $mode) => self::CashDonations,
            preg_match('/^cash_tax/', $mode) => self::CashTax,
            preg_match('/^cash_datev/', $mode) => self::CashDatev,
            preg_match('/^cash_/', $mode) => self::CashBook,
            default => null
        };
    }

    /**
     * Turn off every module in the settings whose required module is off. Everything else can rely on one value then.
     * @param array<string,mixed> $settings The values of Plugin::getSettingValues().
     * @return array<string,mixed> Returns the settings with a boolean for every module.
     */
    public static function apply(array $settings): array
    {
        foreach (self::cases() as $module) {
            // a required module stands before the modules that need it
            $settings[$module->value] = !empty($settings[$module->value]) && ($module->requires() === null || $settings[$module->requires()->value]);
        }

        return $settings;
    }

    /**
     * Check a selection of modules.
     * @param array<string,mixed> $values The values of a form by the names of the settings.
     * @return array<string,string> Returns the settings to store.
     * @throws Exception if a module is on and the one it needs is off
     */
    public static function select(array $values): array
    {
        global $gL10n;

        $settings = array();
        foreach (self::cases() as $module) {
            $settings[$module->value] = empty($values[$module->value]) ? '0' : '1';
            $required = $module->requires();
            if ($required !== null && $settings[$module->value] === '1' && $settings[$required->value] === '0') {
                throw new Exception('PLG_FINANCE_MODULE_REQUIRED', array($gL10n->get($module->describe()[0]), $gL10n->get($required->describe()[0])));
            }
        }

        return $settings;
    }
}
