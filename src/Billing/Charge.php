<?php
/**
 ***********************************************************************************************
 * What a payer has to pay for a year
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Billing;

use AdmidioPlugin\Finance\Calculation\Fee;
use AdmidioPlugin\Finance\Calculation\Tariff;

/**
 * A calculated fee in the form in which it is stored. The names of the tariffs are part of it, so that a
 * stored fee stays understandable after a tariff was changed or deleted.
 */
final class Charge
{
    /** Longest text. It is the length of the purpose of a SEPA payment. */
    public const TEXT_LENGTH = 140;

    /**
     * @param int $payerId The person who pays.
     * @param float $amount The amount.
     * @param string $text The text for the purpose or the invoice.
     * @param string $items How the amount came about, as JSON.
     */
    public function __construct(
        public readonly int $payerId,
        public readonly float $amount,
        public readonly string $text,
        public readonly string $items
    ) {
    }

    /**
     * Create the charge of a calculated fee.
     * @param Fee $fee The fee.
     * @param array<int,Tariff> $tariffs The tariffs by ID.
     * @param int $year The calendar year.
     * @return self Returns the charge.
     */
    public static function fromFee(Fee $fee, array $tariffs, int $year): self
    {
        $items = array();
        foreach ($fee->items as $item) {
            $tariff = $tariffs[$item->tariffId];
            // only the fees of associations are marked, so that all other stored fees stay as they are
            $items[] = ($tariff->association === '' ? array() : array('association' => $tariff->association)) + array(
                'tariff' => $tariff->name,
                'text' => $tariff->text === '' ? $tariff->name : $tariff->text,
                'person' => $item->personId,
                'place' => $item->place,
                'months' => (int)round($item->share * 12),
                // as text, so that the same amount always looks the same
                'amount' => number_format($item->amount, 2, '.', '')
            );
        }

        return new self($fee->payerId, $fee->amount, self::buildText($items, $year), json_encode($items, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    /**
     * Join the texts of the tariffs. Every text appears once, the year is added at the end.
     * @param array<int,array<string,mixed>> $items The items of a fee.
     * @param int $year The calendar year.
     * @return string Returns the text.
     */
    public static function buildText(array $items, int $year): string
    {
        $text = implode(', ', array_unique(array_column($items, 'text')));
        if (str_contains($text, (string)$year)) {
            return mb_substr($text, 0, self::TEXT_LENGTH);
        }

        return trim(mb_substr($text, 0, self::TEXT_LENGTH - 5) . ' ' . $year);
    }
}
