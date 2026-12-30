<?php
/**
 ***********************************************************************************************
 * An entry of the cash book
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\CashBook;

/**
 * Money that was received or spent. A draft has no number. A final entry has a checksum and is never changed again.
 */
final class CashEntry
{
    public const DRAFT = 'draft';
    public const BOOKED = 'booked';
    public const VOIDED = 'void';

    /** Which values the checksum contains. A later version of the plugin can add some without breaking the old ones. */
    private const HASH_VERSION = '1';

    /**
     * @param int $id ID of the entry.
     * @param string $uuid UUID of the entry.
     * @param int $accountId ID of the account.
     * @param string $accountUuid UUID of the account.
     * @param string $date Day of the payment (Y-m-d).
     * @param int $cents The amount in cents, negative for money that is spent.
     * @param string $partner Who paid or received the money.
     * @param string $purpose What it was for.
     * @param string $status One of the constants.
     * @param array<int,CashLine> $lines The parts.
     * @param int $number The number within the financial year, 0 for a draft.
     * @param int $year The calendar year in which the financial year begins, 0 for a draft.
     * @param string $bookedBy Name of the person who booked it.
     * @param string $bookedAt When it was booked.
     * @param string $reason Why it was cancelled, or why it cancels another entry.
     * @param string $cancels UUID of the entry that this one cancels.
     * @param string $cancelledBy UUID of the entry that cancels this one.
     * @param int $position Position in the chain of checksums of the year, 0 if it is not final.
     * @param string $hash The checksum, empty if the entry is not final.
     * @param array<int,CashReceipt> $receipts The receipts.
     * @param string $noReceipt Why no receipt is necessary.
     * @param string $transfer UUID that both sides of a transfer between accounts share, empty for other entries.
     * @param int $payments Number of payments of fees that belong to it.
     */
    public function __construct(
        public readonly int $id,
        public readonly string $uuid,
        public readonly int $accountId,
        public readonly string $accountUuid,
        public readonly string $date,
        public readonly int $cents,
        public readonly string $partner,
        public readonly string $purpose,
        public readonly string $status,
        public readonly array $lines,
        public readonly int $number = 0,
        public readonly int $year = 0,
        public readonly string $bookedBy = '',
        public readonly string $bookedAt = '',
        public readonly string $reason = '',
        public readonly string $cancels = '',
        public readonly string $cancelledBy = '',
        public readonly int $position = 0,
        public readonly string $hash = '',
        public readonly array $receipts = array(),
        public readonly string $noReceipt = '',
        public readonly string $transfer = '',
        public readonly int $payments = 0
    ) {
    }

    /**
     * @return bool Returns true if the entry must not be changed anymore.
     */
    public function isFinal(): bool
    {
        return $this->hash !== '';
    }

    /**
     * @return bool Returns true if something else depends on the amount. Then the entry can only be cancelled.
     */
    public function isConnected(): bool
    {
        return $this->transfer !== '' || $this->payments > 0;
    }

    /**
     * @return string Returns the numbers of the receipt in the notation of the club, empty if it has none.
     */
    public function getReceiptNumbers(): string
    {
        return implode(', ', array_unique(array_filter(array_column($this->lines, 'number'), static fn (string $number): bool => $number !== '')));
    }

    /**
     * @return bool Returns true if there should be a receipt, but neither one nor a reason was given.
     */
    public function lacksReceipt(): bool
    {
        return $this->receipts === array() && $this->noReceipt === '' && $this->transfer === '' && $this->status !== self::VOIDED && $this->cancels === '' && $this->cancelledBy === '';
    }

    /**
     * Calculate the checksum. It contains the one of the entry before, so a change breaks the chain.
     * @param int $position Position in the chain.
     * @param string $previous Checksum at the position before, empty for the first one.
     * @return string Returns the checksum with the version of its rules.
     */
    public function calculateHash(int $position, string $previous): string
    {
        $receipts = array_values(array_map(static fn (CashReceipt $receipt): array => array($receipt->uuid, $receipt->name, $receipt->hash), array_filter($this->receipts, static fn (CashReceipt $receipt): bool => !$receipt->isLate)));

        return self::HASH_VERSION . ':' . hash('sha256', json_encode(array_merge(array(
            $previous, $position, $this->uuid, $this->year, $this->number, $this->status, $this->accountUuid, $this->date, $this->cents,
            $this->partner, $this->purpose, $this->reason, $this->cancels, $this->bookedBy, $this->bookedAt,
            array_map(static fn (CashLine $line): array => array_merge(array($line->cents, $line->center, $line->category, $line->text), $line->number === '' ? array() : array($line->number), (float)$line->tax === 0.0 ? array() : array('tax' => $line->tax)), $this->lines)
            // entries without these values keep the checksum of the versions that did not know them
        ), array_filter(array($receipts, $this->noReceipt === '' ? array() : array('no_receipt' => $this->noReceipt), $this->transfer === '' ? array() : array('transfer' => $this->transfer)))), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    /**
     * Look for changes behind the back of the plugin.
     * @param array<int,self> $entries The final entries of one year in the order of their position.
     * @return self|null Returns the first entry that does not fit, null if all are unchanged.
     */
    public static function findBreak(array $entries): ?self
    {
        $previous = '';
        foreach (array_values($entries) as $index => $entry) {
            if ($entry->position !== $index + 1 || !hash_equals($entry->calculateHash($index + 1, $previous), $entry->hash) || array_sum(array_column($entry->lines, 'cents')) !== $entry->cents) {
                return $entry;
            }
            $previous = $entry->hash;
        }

        return null;
    }
}
