<?php
/**
 ***********************************************************************************************
 * Takes over the paid fees of Mitgliedsbeitrag
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\Migration\PaidFee;
use AdmidioPlugin\Finance\Migration\PaidFeePlanner;
use DateTimeImmutable;

/**
 * Reads the profile fields of Mitgliedsbeitrag and records the payments in Finance. The profile fields stay as
 * they are.
 */
final class PaidFeeService
{
    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The organization whose fees are taken over.
     * @param ComparisonService $comparison Reads the fees of Mitgliedsbeitrag.
     * @param BillingService $billing The stored fees.
     * @param PaymentService $payments Records the payments.
     * @param MemberService $members For the families and the names.
     * @param string $typeUuid UUID of the relationship type that leads to the payer.
     */
    public function __construct(
        private readonly Database $db,
        private readonly int $organizationId,
        private readonly ComparisonService $comparison,
        private readonly BillingService $billing,
        private readonly PaymentService $payments,
        private readonly MemberService $members,
        private readonly string $typeUuid
    ) {
    }

    /**
     * Plan the takeover. Nothing is saved.
     * @param int $year The calendar year.
     * @return array{rows:array<int,PaidFee>,unpaid:int,fees:int}|null Returns the payments by payer, the number of
     *         people whose fee is not paid in Mitgliedsbeitrag and the number of stored fees. Returns null if a
     *         profile field of Mitgliedsbeitrag does not exist.
     * @throws Exception
     */
    public function plan(int $year): ?array
    {
        $amounts = $this->comparison->getOldFees();
        $dates = $this->getDates();
        if ($amounts === null || $dates === null) {
            return null;
        }
        $fees = $this->billing->getFees($year);

        return array(
            'rows' => PaidFeePlanner::plan($year, $amounts, $dates, $this->members->getPayers($this->typeUuid), $fees, DATE_NOW),
            'unpaid' => count(array_filter(array_diff_key($amounts, $dates), static fn (?float $amount): bool => $amount !== 0.0)),
            'fees' => count($fees)
        );
    }

    /**
     * Take over the payments of several payers. Either all are recorded or none.
     * @param int $year The calendar year.
     * @param array<mixed> $selection The fingerprint that was shown by ID of the payer.
     * @return int Returns the number of payers.
     * @throws Exception if nothing is selected or the data have changed
     */
    public function transfer(int $year, array $selection): int
    {
        global $gL10n;

        if ($selection === array()) {
            throw new Exception('PLG_FINANCE_PAYMENT_NOTHING_SELECTED');
        }

        $rows = $this->plan($year)['rows'] ?? array();
        $chosen = array();
        foreach ($selection as $payerId => $fingerprint) {
            $row = $rows[$payerId] ?? null;
            if ($row === null || !$row->isSelectable() || $fingerprint !== $row->getFingerprint()) {
                throw new Exception('PLG_FINANCE_PAID_CHANGED');
            }
            $chosen[] = $row;
        }

        $others = array();
        foreach ($chosen as $row) {
            foreach ($row->payments as $payment) {
                $others[] = $payment['person'];
            }
        }
        $names = $this->members->getNames($others);
        $entries = array();
        foreach ($chosen as $row) {
            foreach ($row->payments as $payment) {
                $note = $gL10n->get('PLG_FINANCE_PAID_NOTE') . ($payment['person'] === $row->payerId ? '' : ' (' . ($names[$payment['person']] ?? '?') . ')');
                $entries[] = array('fee' => $row->fee, 'amount' => $payment['amount'], 'date' => $payment['date'], 'note' => $note);
            }
        }
        $this->payments->addTransferred($entries);

        return count($chosen);
    }

    /**
     * Read the dates of payment.
     * @return array<int,string|null>|null Returns the dates by user ID, null for a value that is no date. Returns
     *         null instead of the list if the profile field does not exist.
     * @throws Exception
     */
    private function getDates(): ?array
    {
        $fieldId = $this->db->queryPrepared('SELECT usf_id FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = ?', array('PAID' . $this->organizationId))->fetchColumn();
        if ($fieldId === false) {
            return null;
        }

        $statement = $this->db->queryPrepared('SELECT usd_usr_id, usd_value FROM ' . TBL_USER_DATA . ' WHERE usd_usf_id = ?', array((int)$fieldId));
        $dates = array();
        while ($row = $statement->fetch()) {
            $value = trim((string)$row['usd_value']);
            if ($value === '') {
                continue;
            }
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            $dates[(int)$row['usd_usr_id']] = $date !== false && $date->format('Y-m-d') === $value && $value >= '1901-01-01' ? $value : null;
        }

        return $dates;
    }
}
