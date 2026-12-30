<?php
/**
 ***********************************************************************************************
 * One item of a fee
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Calculation;

/**
 * Shows how a part of a fee came about.
 */
final class LineItem
{
    /**
     * @param int $tariffId The tariff.
     * @param int $personId The member, or the payer if the item belongs to the whole family.
     * @param float $amount The amount before the final rounding.
     * @param float $share Charged share of the year, 1.0 for the whole year.
     * @param int|null $place Place in the family, only for tiers.
     */
    public function __construct(
        public readonly int $tariffId,
        public readonly int $personId,
        public readonly float $amount,
        public readonly float $share = 1.0,
        public readonly ?int $place = null
    ) {
    }
}
