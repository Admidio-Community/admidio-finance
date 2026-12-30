<?php
/**
 ***********************************************************************************************
 * Fee run
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Billing;

use AdmidioPlugin\Finance\Calculation\Decimal;
use AdmidioPlugin\Finance\Calculation\Notice;

/**
 * Compares the calculated fees of a year with the stored ones and decides what would be stored.
 *
 * A run can be repeated as often as needed: there is one fee per payer and year, a fee that was changed by
 * hand, already has payments or is being collected is never overwritten, and no fee is ever deleted.
 */
final class FeeRun
{
    /**
     * @param array<int,RunEntry> $entries The entries by payer.
     * @param bool $isBlocked True if something concerns everybody, so that nothing may be stored.
     * @param int $openNotices Number of problems that have to be solved. A family without a certain payer has no entry.
     */
    private function __construct(public readonly array $entries, public readonly bool $isBlocked, public readonly int $openNotices)
    {
    }

    /**
     * Plan a run.
     * @param array<int,Charge> $charges The calculated fees.
     * @param array<int,StoredFee> $stored The stored fees of the year.
     * @param array<int,Notice> $notices What has to be checked.
     * @param array<int,int> $provisionalIds Payers whose fee is not certain.
     * @return self Returns the plan.
     */
    public static function plan(array $charges, array $stored, array $notices = array(), array $provisionalIds = array()): self
    {
        $isBlocked = false;
        $openNotices = 0;
        $unclear = array_fill_keys($provisionalIds, true);
        foreach ($notices as $notice) {
            if ($notice->isProvisional()) {
                ++$openNotices;
                $isBlocked = $isBlocked || $notice->personIds === array();
                $unclear += array_fill_keys($notice->personIds, true);
            }
        }

        $new = array();
        foreach ($charges as $charge) {
            if ($charge->amount > 0) {
                $new[$charge->payerId] = $charge;
            }
        }
        $old = array();
        foreach ($stored as $fee) {
            if ($fee->payerId !== null) {
                $old[$fee->payerId] = $fee;
            }
        }

        $entries = array();
        foreach (array_keys($new + $old) as $payerId) {
            $fee = $old[$payerId] ?? null;
            $charge = $new[$payerId] ?? null;
            $status = match (true) {
                $fee !== null && $fee->isManual => RunEntry::MANUAL,
                isset($unclear[$payerId]) => RunEntry::PROVISIONAL,
                $fee === null => RunEntry::CREATE,
                $charge === null => RunEntry::GONE,
                self::isSame($fee, $charge) => RunEntry::SAME,
                $fee->payments > 0 || $fee->isReserved => RunEntry::PAID,
                default => RunEntry::UPDATE
            };
            $entries[$payerId] = new RunEntry($status, $payerId, $fee, $charge);
        }
        ksort($entries);

        return new self($entries, $isBlocked, $openNotices);
    }

    /**
     * @param string $status One of the statuses of RunEntry.
     * @return array<int,RunEntry> Returns the entries with this status by payer.
     */
    public function getEntries(string $status): array
    {
        return array_filter($this->entries, static fn (RunEntry $entry): bool => $entry->status === $status);
    }

    /**
     * @return bool Returns true if there is something to store.
     */
    public function canBeSaved(): bool
    {
        return !$this->isBlocked && ($this->getEntries(RunEntry::CREATE) !== array() || $this->getEntries(RunEntry::UPDATE) !== array());
    }

    /**
     * Describe the plan in a short text. If it is different when the run is stored, then somebody would
     * store something else than was shown.
     * @return string Returns the fingerprint.
     */
    public function getFingerprint(): string
    {
        $data = array($this->isBlocked);
        foreach ($this->entries as $entry) {
            $data[] = array(
                $entry->status, $entry->payerId,
                $entry->stored === null ? null : array(Decimal::cents($entry->stored->amount), $entry->stored->text, $entry->stored->items),
                $entry->charge === null ? null : array(Decimal::cents($entry->charge->amount), $entry->charge->text, $entry->charge->items)
            );
        }

        return hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
    }

    /**
     * @param StoredFee $fee The stored fee.
     * @param Charge $charge The calculated fee.
     * @return bool Returns true if nothing would change.
     */
    private static function isSame(StoredFee $fee, Charge $charge): bool
    {
        return Decimal::cents($fee->amount) === Decimal::cents($charge->amount) && $fee->text === $charge->text && $fee->items === $charge->items;
    }
}
