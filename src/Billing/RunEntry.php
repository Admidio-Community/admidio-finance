<?php
/**
 ***********************************************************************************************
 * One payer in a fee run
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Billing;

/**
 * What a fee run does with the fee of one payer.
 */
final class RunEntry
{
    /** The fee is not stored yet. */
    public const CREATE = 'create';
    /** The stored fee is replaced. */
    public const UPDATE = 'update';
    /** Something is unclear. Nothing is stored or changed. */
    public const PROVISIONAL = 'provisional';
    /** A person has changed the fee. It is kept. */
    public const MANUAL = 'manual';
    /** The calculation has changed, but there are payments or a running collection already. The fee is kept. */
    public const PAID = 'paid';
    /** The fee is stored, but nothing is to be paid any more. It is kept until a person deletes it. */
    public const GONE = 'gone';
    /** The stored fee is up to date. */
    public const SAME = 'same';

    /** All statuses in the order in which they are shown. */
    public const STATUSES = array(self::CREATE, self::UPDATE, self::PROVISIONAL, self::PAID, self::MANUAL, self::GONE, self::SAME);

    /**
     * @param string $status One of the constants above.
     * @param int $payerId The person who pays.
     * @param StoredFee|null $stored The stored fee.
     * @param Charge|null $charge The calculated fee, null if nothing is to be paid.
     */
    public function __construct(
        public readonly string $status,
        public readonly int $payerId,
        public readonly ?StoredFee $stored,
        public readonly ?Charge $charge
    ) {
    }
}
