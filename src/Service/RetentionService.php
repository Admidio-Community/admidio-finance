<?php
/**
 ***********************************************************************************************
 * Retention period
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\Billing\StoredFee;

/**
 * Finds fees whose retention period is over and deletes them after a person has confirmed it. Nothing is
 * deleted automatically, because a period can be longer, for example during a tax audit.
 */
final class RetentionService
{
    /**
     * @param Database $db The database, normally the global $gDb.
     * @param BillingService $billing The stored fees of the organization.
     * @param int $years The retention period in years, 0 if fees are kept without a limit.
     */
    public function __construct(private readonly Database $db, private readonly BillingService $billing, public readonly int $years)
    {
    }

    /**
     * Read the fees whose period is over. It begins at the end of the year of the fee or of the last payment.
     * @param int|null $currentYear The current year, only for tests.
     * @return array<int,StoredFee> Returns the fees by ID.
     * @throws Exception
     */
    public function getExpired(?int $currentYear = null): array
    {
        if ($this->years < 1) {
            return array();
        }

        // the period of 2020 with 5 years ends with 31.12.2025, so it is over in 2026
        $last = ($currentYear ?? (int)date('Y')) - $this->years - 1;

        return array_filter($this->billing->getFeesUntil($last), static fn (StoredFee $fee): bool => !$fee->isReserved && $fee->getLastYear() <= $last);
    }

    /**
     * @param array<int,StoredFee> $fees The fees that are shown.
     * @return string Returns a text that changes with every difference.
     */
    public static function getFingerprint(array $fees): string
    {
        return hash('sha256', implode(',', array_map(static fn (StoredFee $fee): string => $fee->uuid . ':' . $fee->payments . ':' . $fee->amount, $fees)));
    }

    /**
     * Delete the fees whose period is over together with their payments. It cannot be undone.
     * @param string $fingerprint The fingerprint of the list that was shown.
     * @param int|null $currentYear The current year, only for tests.
     * @return int Returns the number of deleted fees.
     * @throws Exception if the list has changed in the meantime
     */
    public function delete(string $fingerprint, ?int $currentYear = null): int
    {
        $fees = $this->getExpired($currentYear);
        if ($fees === array() || !hash_equals(self::getFingerprint($fees), $fingerprint)) {
            throw new Exception('PLG_FINANCE_RETENTION_OUTDATED');
        }

        $this->db->startTransaction();
        foreach (array_chunk(array_keys($fees), 500) as $ids) {
            $this->db->queryPrepared('DELETE FROM ' . PaymentService::table() . ' WHERE fpa_ffe_id IN (' . Database::getQmForValues($ids) . ')', $ids);
            $this->db->queryPrepared('DELETE FROM ' . BillingService::table() . ' WHERE ffe_id IN (' . Database::getQmForValues($ids) . ')', $ids);
        }
        $this->db->endTransaction();

        return count($fees);
    }
}
