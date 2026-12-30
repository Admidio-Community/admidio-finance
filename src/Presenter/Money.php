<?php
/**
 ***********************************************************************************************
 * Shows amounts with the currency
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Presenter;

use AdmidioPlugin\Finance\Calculation\Decimal;

/**
 * The only place that joins an amount and the currency of the organization.
 */
final class Money
{
    /**
     * @param float $amount An amount.
     * @param int $decimals Highest number of decimals.
     * @return string Returns the amount with the currency.
     */
    public static function format(float $amount, int $decimals = 2): string
    {
        global $gL10n, $gSettingsManager;

        return Decimal::format($amount, $gL10n->getLanguage(), $decimals) . ' ' . $gSettingsManager->getString('system_currency');
    }
}
