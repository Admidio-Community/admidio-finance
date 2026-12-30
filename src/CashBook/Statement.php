<?php
/**
 ***********************************************************************************************
 * Statement of a bank account
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\CashBook;

/**
 * A statement of the bank with its movements and, if the bank tells them, the balances at its beginning and its end.
 */
final class Statement
{
    /**
     * @param string $iban The IBAN of the account, empty if the file does not contain it.
     * @param string $number Number of the statement, empty if there is none.
     * @param string $begin First day (Y-m-d).
     * @param string $end Last day (Y-m-d).
     * @param int|null $opening Balance at the beginning in cents, null if it is unknown.
     * @param int|null $closing Balance at the end in cents, null if it is unknown.
     * @param array<int,Movement> $movements The movements.
     * @param int $skipped Number of rows that could not be read.
     * @param string $uuid UUID of a stored statement.
     * @param int $accountId ID of the account it belongs to.
     * @param bool $isComplete False if a stored statement contained other movements than its balances tell.
     */
    public function __construct(
        public readonly string $iban,
        public readonly string $number,
        public readonly string $begin,
        public readonly string $end,
        public readonly ?int $opening,
        public readonly ?int $closing,
        public readonly array $movements = array(),
        public readonly int $skipped = 0,
        public readonly string $uuid = '',
        public readonly int $accountId = 0,
        public readonly bool $isComplete = true
    ) {
    }

    /**
     * @return bool Returns false if the movements do not lead from the first to the last balance.
     */
    public function fits(): bool
    {
        return $this->opening === null || $this->closing === null || $this->opening + array_sum(array_column($this->movements, 'cents')) === $this->closing;
    }

    /**
     * Find the places at which statements are missing.
     * @param array<int,self> $statements The statements of one account.
     * @return array<int,array{string,string}> Returns the last day before and the first day after each gap.
     */
    public static function findGaps(array $statements): array
    {
        $statements = array_filter($statements, static fn (self $statement): bool => $statement->opening !== null && $statement->closing !== null);
        usort($statements, static fn (self $first, self $second): int => array($first->begin, $first->end) <=> array($second->begin, $second->end));
        $gaps = array();
        $last = null;
        foreach ($statements as $statement) {
            if ($last !== null && $statement->begin > $last->end && $statement->opening !== $last->closing) {
                $gaps[] = array($last->end, $statement->begin);
            }
            if ($last === null || $statement->end >= $last->end) {
                $last = $statement;
            }
        }

        return $gaps;
    }
}
