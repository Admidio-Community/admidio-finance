<?php
/**
 ***********************************************************************************************
 * One part of an entry of the cash book
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\CashBook;

/**
 * An amount with its cost center and category. Most entries have only one line.
 */
final class CashLine
{
    /**
     * @param int $cents The amount in cents, negative for money that is spent.
     * @param string $center UUID of the cost center, empty for none.
     * @param string $category UUID of the category, empty for none.
     * @param string $text What the part is for.
     * @param string $number Number of the receipt in the notation of the club, empty for none.
     * @param float|null $tax Rate of the value added tax in percent that is part of the amount, null to take the one of the category.
     */
    public function __construct(public readonly int $cents, public readonly string $center = '', public readonly string $category = '', public readonly string $text = '', public readonly string $number = '', public readonly ?float $tax = null)
    {
    }
}
