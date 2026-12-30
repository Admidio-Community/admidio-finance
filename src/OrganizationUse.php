<?php
/**
 ***********************************************************************************************
 * How a sub-organization uses the finances
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance;

/**
 * The parent organization chooses one of these for each of its sub-organizations.
 */
enum OrganizationUse: string
{
    /** Own tariffs, fees, accounts and reports. */
    case Separate = 'separate';
    /** The sub-organization works with the finances of the parent organization. */
    case Joint = 'joint';
    /** Only own cash boxes, which are reported to the parent organization. */
    case Cash = 'cash';
    /** The finances can not be opened there. */
    case None = 'none';

    /**
     * @return string Returns the ID of the text.
     */
    public function getTextId(): string
    {
        return match ($this) {
            self::Separate => 'PLG_FINANCE_USE_SEPARATE',
            self::Joint => 'PLG_FINANCE_USE_JOINT',
            self::Cash => 'PLG_FINANCE_USE_CASH',
            self::None => 'PLG_FINANCE_USE_NONE'
        };
    }

    /**
     * Turn off everything that a sub-organization with nothing but cash boxes does not need.
     * @param array<string,mixed> $settings The result of Module::apply().
     * @return array<string,mixed> Returns the settings.
     */
    public function apply(array $settings): array
    {
        foreach ($this === self::Cash ? Module::cases() : array() as $module) {
            $settings[$module->value] = $module === Module::CashBook;
        }

        return $settings;
    }

    /**
     * @param string $mode The mode of a page. Its module is checked separately.
     * @return bool Returns true if the page can be opened.
     */
    public function allows(string $mode): bool
    {
        return match ($this) {
            self::None => false,
            self::Cash => in_array($mode, array('list', 'settings'), true) || str_starts_with($mode, 'cash_') && !str_starts_with($mode, 'cash_statement') && !str_starts_with($mode, 'cash_fees'),
            default => true
        };
    }
}
