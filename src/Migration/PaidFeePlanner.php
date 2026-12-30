<?php
/**
 ***********************************************************************************************
 * Assigns the payments of Mitgliedsbeitrag to the stored fees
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
 * Mitgliedsbeitrag stores one amount and one date per person, but not the year they belong to. Therefore
 * everything that does not fit exactly is left to a person.
 */
final class PaidFeePlanner
{
    /**
     * Assign the payments.
     * @param int $year The calendar year.
     * @param array<int,float|null> $amounts The fees of Mitgliedsbeitrag by user ID, null if a value is no number.
     * @param array<int,string|null> $dates The dates of payment by user ID, null if a value is no date.
     * @param array<int,array<int,int>> $payers User ID => IDs of the people who pay for this person.
     * @param array<int,StoredFee> $fees The stored fees of the year.
     * @param string $today The current date.
     * @return array<int,PaidFee> Returns the result by payer.
     */
    public static function plan(int $year, array $amounts, array $dates, array $payers, array $fees, string $today): array
    {
        $feesByPayer = array();
        foreach ($fees as $fee) {
            if ($fee->payerId !== null) {
                $feesByPayer[$fee->payerId] = $fee;
            }
        }

        $payments = array();
        foreach ($dates as $personId => $date) {
            // who has an own fee pays for himself or herself, whatever the relationships say today
            $payerId = isset($feesByPayer[$personId]) || count($payers[$personId] ?? array()) !== 1 ? $personId : $payers[$personId][0];
            $payments[$payerId][] = array('person' => $personId, 'amount' => $amounts[$personId] ?? null, 'date' => $date);
        }

        $result = array();
        foreach ($payments as $payerId => $entries) {
            usort($entries, static fn (array $a, array $b): int => $a['person'] <=> $b['person']);
            $result[$payerId] = self::judge($year, $payerId, $feesByPayer[$payerId] ?? null, $entries, $today);
        }

        return $result;
    }

    /**
     * Decide whether the payments of one payer can be taken over.
     * @param int $year The calendar year.
     * @param int $payerId The payer.
     * @param StoredFee|null $fee The stored fee.
     * @param array<int,array{person:int,amount:float|null,date:string|null}> $payments The payments.
     * @param string $today The current date.
     * @return PaidFee Returns the payments with their status.
     */
    private static function judge(int $year, int $payerId, ?StoredFee $fee, array $payments, string $today): PaidFee
    {
        if ($fee !== null && $fee->payments > 0) {
            return new PaidFee($payerId, $fee, $payments, PaidFee::DONE);
        }

        $blocked = array();
        $check = array();
        if ($fee === null) {
            $blocked[] = PaidFee::NOTE_NO_FEE;
        } elseif ($fee->isReserved) {
            $blocked[] = PaidFee::NOTE_RESERVED;
        }
        foreach ($payments as $payment) {
            if ($payment['amount'] === null || $payment['amount'] <= 0) {
                $blocked[] = PaidFee::NOTE_NO_AMOUNT;
            }
            if ($payment['date'] === null || $payment['date'] > $today) {
                $blocked[] = PaidFee::NOTE_DATE;
            } elseif ((int)substr($payment['date'], 0, 4) !== $year) {
                $check[] = PaidFee::NOTE_YEAR;
            }
        }
        $sum = array_sum(array_map(static fn (array $payment): float => $payment['amount'] ?? 0.0, $payments));
        if ($fee !== null && !in_array(PaidFee::NOTE_NO_AMOUNT, $blocked, true) && Decimal::cents($sum) !== Decimal::cents($fee->amount)) {
            $check[] = PaidFee::NOTE_AMOUNT;
        }

        $status = $blocked !== array() ? PaidFee::BLOCKED : ($check !== array() ? PaidFee::CHECK : PaidFee::READY);

        return new PaidFee($payerId, $fee, $payments, $status, array_values(array_unique(array_merge($blocked, $check))));
    }
}
