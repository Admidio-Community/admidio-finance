<?php
/**
 ***********************************************************************************************
 * A stored fee
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Billing;

use AdmidioPlugin\Finance\Calculation\Decimal;

/**
 * The fee of one payer for one year as it is stored.
 */
final class StoredFee
{
    /**
     * @param int $id ID of the fee.
     * @param string $uuid UUID of the fee.
     * @param int|null $payerId The person who pays, null if the person was deleted in Admidio.
     * @param string $name Name of the payer when the fee was stored.
     * @param int $year The calendar year.
     * @param float $amount The amount that has to be paid.
     * @param float $calculated The amount that was calculated.
     * @param string $text The text for the purpose or the invoice.
     * @param string $items How the calculated amount came about, as JSON.
     * @param bool $isManual True if a person has changed the amount or the text.
     * @param string $reason Why it was changed.
     * @param float $paid Sum of the payments, less returned ones.
     * @param int $payments Number of payments and returns.
     * @param string $lastPayment Date of the last payment, e.g. "2026-12-31".
     * @param bool $isReserved True while the fee is being collected, so it must not be changed.
     * @param string $requested When the payer was last asked to pay by e-mail, e.g. "2026-12-31 12:00:00".
     * @param string $requestFailed When such an e-mail could not be sent, empty after the next success.
     */
    public function __construct(
        public readonly int $id,
        public readonly string $uuid,
        public readonly ?int $payerId,
        public readonly string $name,
        public readonly int $year,
        public readonly float $amount,
        public readonly float $calculated,
        public readonly string $text,
        public readonly string $items,
        public readonly bool $isManual = false,
        public readonly string $reason = '',
        public readonly float $paid = 0.0,
        public readonly int $payments = 0,
        public readonly string $lastPayment = '',
        public readonly bool $isReserved = false,
        public readonly string $requested = '',
        public readonly string $requestFailed = ''
    ) {
    }

    /**
     * @return float Returns what is still to be paid. It is negative if too much was paid.
     */
    public function getOpen(): float
    {
        return Decimal::round($this->amount - $this->paid);
    }

    /**
     * @return bool Returns true if something is still to be paid.
     */
    public function isOpen(): bool
    {
        return $this->getOpen() > 0;
    }

    /**
     * @return int Returns the last year in which something happened, for the retention period.
     */
    public function getLastYear(): int
    {
        return max($this->year, (int)substr($this->lastPayment, 0, 4));
    }

    /**
     * @return array<int,array{tariff:string,text:string,person:int,place:int|null,months:int,amount:string}> Returns how the calculated amount came about.
     */
    public function getItems(): array
    {
        return (array)json_decode($this->items, true);
    }
}
