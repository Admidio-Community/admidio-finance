<?php
/**
 ***********************************************************************************************
 * What a payer has already paid according to Mitgliedsbeitrag
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Migration;

use AdmidioPlugin\Finance\Billing\StoredFee;
use AdmidioPlugin\Finance\Calculation\Decimal;

/**
 * The payments of Mitgliedsbeitrag that belong to one payer, next to the stored fee.
 */
final class PaidFee
{
    /** Everything fits. */
    public const READY = 'ready';
    /** Can be taken over, but a person has to look at it first. */
    public const CHECK = 'check';
    /** Cannot be taken over yet. */
    public const BLOCKED = 'blocked';
    /** The fee already has payments. */
    public const DONE = 'done';
    public const STATUSES = array(self::READY, self::CHECK, self::BLOCKED, self::DONE);

    /** The paid amount is not the stored fee. */
    public const NOTE_AMOUNT = 'amount';
    /** The date is in another year, so the payment may belong to the fee of that year. */
    public const NOTE_YEAR = 'year';
    /** Finance has no stored fee for this payer. */
    public const NOTE_NO_FEE = 'no_fee';
    /** There is a date but no amount that can be read. */
    public const NOTE_NO_AMOUNT = 'no_amount';
    /** The date cannot be read or is in the future. */
    public const NOTE_DATE = 'date';
    /** The fee is being collected by direct debit. */
    public const NOTE_RESERVED = 'reserved';

    /**
     * @param int $payerId The payer.
     * @param StoredFee|null $fee The stored fee, null without any.
     * @param array<int,array{person:int,amount:float|null,date:string|null}> $payments What Mitgliedsbeitrag has recorded.
     * @param string $status One of STATUSES.
     * @param array<int,string> $notes The constants NOTE_*.
     */
    public function __construct(
        public readonly int $payerId,
        public readonly ?StoredFee $fee,
        public readonly array $payments,
        public readonly string $status,
        public readonly array $notes = array()
    ) {
    }

    /**
     * @return float Returns the sum of all readable payments.
     */
    public function getPaid(): float
    {
        return Decimal::round(array_sum(array_map(static fn (array $payment): float => $payment['amount'] ?? 0.0, $this->payments)));
    }

    /**
     * @return bool Returns true if the payments can be taken over.
     */
    public function isSelectable(): bool
    {
        return $this->status === self::READY || $this->status === self::CHECK;
    }

    /**
     * Identifies what was shown, so that nothing else is taken over.
     * @return string Returns the same text as long as the fee and the payments are the same.
     */
    public function getFingerprint(): string
    {
        return hash('sha256', (string)json_encode(array($this->fee?->uuid, $this->fee === null ? null : Decimal::cents($this->fee->amount), $this->status, $this->payments)));
    }
}
