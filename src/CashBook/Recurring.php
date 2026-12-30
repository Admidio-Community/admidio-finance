<?php
/**
 ***********************************************************************************************
 * An entry that comes again and again
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\CashBook;

use DateTimeImmutable;

/**
 * For example the rent of every month. The plugin only prepares drafts, booking them is still up to the treasurer.
 */
final class Recurring
{
    /** Months between two entries with the text that describes them. */
    public const INTERVALS = array(1 => 'PLG_FINANCE_RECURRING_MONTH', 3 => 'PLG_FINANCE_RECURRING_QUARTER', 6 => 'PLG_FINANCE_RECURRING_HALF', 12 => 'PLG_FINANCE_RECURRING_YEAR');

    /**
     * @param string $uuid UUID of the recurring entry.
     * @param int $accountId ID of the account.
     * @param int $cents The amount in cents, negative for money that is spent.
     * @param string $partner Who pays or receives the money.
     * @param string $purpose What it is for.
     * @param int $months One of the intervals.
     * @param int $day Day of the month, which is earlier in short months.
     * @param string $next Day of the next entry (Y-m-d).
     * @param string $end Last possible day (Y-m-d), empty for none.
     * @param string $category UUID of the category, empty for none.
     * @param string $center UUID of the cost center, empty for none.
     */
    public function __construct(
        public readonly string $uuid,
        public readonly int $accountId,
        public readonly int $cents,
        public readonly string $partner,
        public readonly string $purpose,
        public readonly int $months,
        public readonly int $day,
        public readonly string $next,
        public readonly string $end,
        public readonly string $category,
        public readonly string $center
    ) {
    }

    /**
     * @param string $today The current day (Y-m-d).
     * @return array{array<int,string>,string} Returns the days that are due, and the day after them that is next.
     */
    public function getDue(string $today): array
    {
        $days = array();
        $next = $this->next;
        while ($next <= $today && ($this->end === '' || $next <= $this->end)) {
            $days[] = $next;
            $month = (new DateTimeImmutable(substr($next, 0, 7) . '-01'))->modify('+' . $this->months . ' months');
            // the 31st comes back after a short month
            $next = $month->format('Y-m-') . sprintf('%02d', min($this->day, (int)$month->format('t')));
        }

        return array($days, $next);
    }
}
