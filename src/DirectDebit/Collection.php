<?php
/**
 ***********************************************************************************************
 * A collection without its direct debits
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\DirectDebit;


/**
 * A prepared or completed collection.
 */
final class Collection
{
    /**
     * @param int $id ID of the collection.
     * @param string $uuid UUID of the collection, the file is identified by it.
     * @param int $year Year of the fees.
     * @param string $dueDate The day on which the banks debit the accounts.
     * @param Creditor $creditor The club when the collection was prepared.
     * @param string $created Time at which it was prepared.
     * @param string $completed Time at which it was completed, empty if it is still running.
     * @param int $count Number of direct debits.
     * @param float $total Sum of the amounts.
     */
    public function __construct(
        public readonly int $id,
        public readonly string $uuid,
        public readonly int $year,
        public readonly string $dueDate,
        public readonly Creditor $creditor,
        public readonly string $created,
        public readonly string $completed,
        public readonly int $count,
        public readonly float $total
    ) {
    }

    /**
     * @return bool Returns true if the payments are recorded.
     */
    public function isCompleted(): bool
    {
        return $this->completed !== '';
    }
}
