<?php
/**
 ***********************************************************************************************
 * Fee of one payer
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Calculation;

/**
 * The fee of one payer with all its items.
 */
final class Fee
{
    /**
     * @param int $payerId The person who pays.
     * @param float $amount The amount to be charged, 0 if nothing is charged.
     * @param float $calculated The amount before minimum, maximum and rounding down.
     * @param array<int,LineItem> $items How the amount came about.
     * @param bool $isProvisional True if something is unclear, so that the amount may still change.
     */
    public function __construct(
        public readonly int $payerId,
        public readonly float $amount,
        public readonly float $calculated,
        public readonly array $items,
        public readonly bool $isProvisional = false
    ) {
    }
}
