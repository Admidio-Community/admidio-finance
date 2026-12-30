<?php
/**
 ***********************************************************************************************
 * Money that the club still has to receive or to pay
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\CashBook;

/**
 * An open item is done as soon as the booked entries that belong to it reach its amount. Nobody has to mark it.
 */
final class CashItem
{
    public const CLAIM = 'claim';
    public const DEBT = 'debt';
    /** What somebody has paid for the club with own money. */
    public const EXPENSE = 'expense';
    /** Text of the kinds that the treasurer can create. */
    public const KINDS = array(self::CLAIM => 'PLG_FINANCE_ITEM_CLAIM', self::DEBT => 'PLG_FINANCE_ITEM_DEBT');

    public const OPEN = 'open';
    public const CLOSED = 'closed';
    /** An expense that waits for a decision. */
    public const SUBMITTED = 'submitted';
    public const DECLINED = 'declined';

    /**
     * @param int $id ID of the item.
     * @param string $uuid UUID of the item.
     * @param string $kind One of the kinds.
     * @param int $cents The amount in cents, always positive.
     * @param int $paid What was booked for it in cents.
     * @param string $partner Who has to pay or gets the money.
     * @param string $purpose What it is for.
     * @param string $date Day of the invoice (Y-m-d).
     * @param string $due Day until which it has to be paid (Y-m-d), empty for none.
     * @param string $status OPEN, CLOSED if nobody waits for the rest anymore, for expenses also SUBMITTED or DECLINED.
     * @param string $reason Why it was closed or declined.
     * @param string $decidedBy Who closed, approved or declined it.
     * @param string $category UUID of the category, empty for none.
     * @param string $center UUID of the cost center, empty for none.
     * @param int $creatorId ID of the user who created it, 0 if unknown.
     */
    public function __construct(
        public readonly int $id,
        public readonly string $uuid,
        public readonly string $kind,
        public readonly int $cents,
        public readonly int $paid,
        public readonly string $partner,
        public readonly string $purpose,
        public readonly string $date,
        public readonly string $due,
        public readonly string $status,
        public readonly string $reason,
        public readonly string $decidedBy,
        public readonly string $category,
        public readonly string $center,
        public readonly int $creatorId = 0
    ) {
    }

    /**
     * @return int Returns 1 for money that the club receives and -1 for money that it pays.
     */
    public function getSign(): int
    {
        return $this->kind === self::CLAIM ? 1 : -1;
    }

    /**
     * @return int Returns what is missing in cents, 0 if nothing is expected anymore.
     */
    public function getRest(): int
    {
        return in_array($this->status, array(self::CLOSED, self::DECLINED), true) ? 0 : max(0, $this->cents - $this->paid);
    }

    /**
     * @param string $today The current day (Y-m-d).
     * @return bool Returns true if the money should have been paid already.
     */
    public function isOverdue(string $today): bool
    {
        return $this->getRest() > 0 && $this->due !== '' && $this->due < $today;
    }
}
