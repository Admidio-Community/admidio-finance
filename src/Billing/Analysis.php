<?php
/**
 ***********************************************************************************************
 * Sums of the stored fees of a year
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Billing;

use AdmidioPlugin\Finance\Calculation\Decimal;

/**
 * Adds up stored fees by tariff and by the way of payment. All sums are added in cents, so that they always match.
 */
final class Analysis
{
    /**
     * @param array{payers:int,openPayers:int,amount:float,paid:float,open:float,overpaid:float} $total Sums of all fees.
     * @param array{payers:int,openPayers:int,amount:float,paid:float,open:float,overpaid:float}|null $debit Sums of the
     *        payers with an account for direct debits, null if the club does not use them.
     * @param array{payers:int,openPayers:int,amount:float,paid:float,open:float,overpaid:float}|null $transfer Sums of all others.
     * @param array<int,array{name:string,count:int,amount:float}> $tariffs Members or families and the amount of each
     *        tariff of the club, the highest amount first.
     * @param float $rounding What minimum, maximum and rounding down have changed.
     * @param float $manual What was changed by hand.
     * @param array<int,array{name:string,count:int,amount:float,association:string}> $associations The same as $tariffs for
     *        the amounts that the club only collects for associations. They are no income of the club.
     */
    private function __construct(
        public readonly array $total,
        public readonly ?array $debit,
        public readonly ?array $transfer,
        public readonly array $tariffs,
        public readonly float $rounding,
        public readonly float $manual,
        public readonly array $associations = array()
    ) {
    }

    /**
     * Add up fees.
     * @param array<int,StoredFee> $fees The fees of a year.
     * @param array<int,int>|null $debitPayerIds Payers with an account for direct debits, null if the club does not use them.
     * @return self Returns the sums.
     */
    public static function fromFees(array $fees, ?array $debitPayerIds = null): self
    {
        $tariffs = array();
        $items = $calculated = $amount = 0;
        foreach ($fees as $fee) {
            foreach ($fee->getItems() as $item) {
                $cents = Decimal::cents((float)$item['amount']);
                $association = (string)($item['association'] ?? '');
                $name = $association . "\n" . $item['tariff'];
                $tariffs[$name]['row'] = array('name' => (string)$item['tariff'], 'association' => $association);
                $tariffs[$name]['people'][(int)$item['person']] = true;
                $tariffs[$name]['cents'] = ($tariffs[$name]['cents'] ?? 0) + $cents;
                $items += $cents;
            }
            $calculated += Decimal::cents($fee->calculated);
            $amount += Decimal::cents($fee->amount);
        }
        $rows = $associations = array();
        foreach ($tariffs as $tariff) {
            $row = array('name' => $tariff['row']['name'], 'count' => count($tariff['people']), 'amount' => $tariff['cents'] / 100);
            if ($tariff['row']['association'] === '') {
                $rows[] = $row;
            } else {
                $associations[] = $row + array('association' => $tariff['row']['association']);
            }
        }
        $byAmount = static fn (array $a, array $b): int => array($b['amount'], $a['name']) <=> array($a['amount'], $b['name']);
        usort($rows, $byAmount);
        usort($associations, $byAmount);

        $hasDebit = static fn (StoredFee $fee): bool => $fee->payerId !== null && in_array($fee->payerId, $debitPayerIds ?? array(), true);

        return new self(
            self::sum($fees),
            $debitPayerIds === null ? null : self::sum(array_filter($fees, $hasDebit)),
            $debitPayerIds === null ? null : self::sum(array_filter($fees, static fn (StoredFee $fee): bool => !$hasDebit($fee))),
            $rows,
            ($calculated - $items) / 100,
            ($amount - $calculated) / 100,
            $associations
        );
    }

    /**
     * @return int Returns how much of the fees is paid in percent. It is 100 only if nothing is open.
     */
    public function getPaidPercent(): int
    {
        return $this->total['amount'] <= 0 ? 0 : max(0, (int)floor(100 * (1 - $this->total['open'] / $this->total['amount']) + 0.000001));
    }

    /**
     * @param array<int,StoredFee> $fees Fees.
     * @return array{payers:int,openPayers:int,amount:float,paid:float,open:float,overpaid:float} Returns their sums.
     */
    private static function sum(array $fees): array
    {
        $amount = $paid = $open = $overpaid = $openPayers = 0;
        foreach ($fees as $fee) {
            $rest = Decimal::cents($fee->getOpen());
            $amount += Decimal::cents($fee->amount);
            $paid += Decimal::cents($fee->paid);
            $open += max(0, $rest);
            $overpaid += max(0, -$rest);
            $openPayers += $rest > 0 ? 1 : 0;
        }

        return array('payers' => count($fees), 'openPayers' => $openPayers, 'amount' => $amount / 100, 'paid' => $paid / 100, 'open' => $open / 100, 'overpaid' => $overpaid / 100);
    }
}
