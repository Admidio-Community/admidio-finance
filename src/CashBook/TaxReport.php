<?php
/**
 ***********************************************************************************************
 * Value added tax and the turnover of a period
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\CashBook;

/**
 * Money counts on the day on which it was paid, because the cash book knows nothing else.
 */
final class TaxReport
{
    /** @var array<string,array{income:int,expense:int}> Gross amounts in cents by tax rate, the highest rate first. */
    public readonly array $rates;
    /** @var array<string,int> Net turnover in cents by the tax area of the cost centers, "none" for entries without one. */
    public readonly array $turnover;

    /**
     * @param array<int,CashEntry> $entries The entries of the period.
     * @param array<string,CashLabel> $labels Cost centers and categories by UUID.
     */
    public function __construct(array $entries, array $labels)
    {
        $rates = $turnover = array();
        foreach ($entries as $entry) {
            foreach ($entry->status === CashEntry::BOOKED ? $entry->lines : array() as $line) {
                $category = $labels[$line->category] ?? null;
                if ($category === null || $category->kind === CashLabel::TRANSIT) {
                    continue;
                }
                // what cancels an income is a negative income and no expense
                $isIncome = $category->kind === 'income';
                $rate = (string)(float)$line->tax;
                if ((float)$line->tax > 0) {
                    $rates[$rate] ??= array('income' => 0, 'expense' => 0);
                    $rates[$rate][$isIncome ? 'income' : 'expense'] += $isIncome ? $line->cents : -$line->cents;
                }
                // nobody gets anything for donations and membership fees
                if ($isIncome && !$category->isDonation && $entry->payments === 0) {
                    $area = $labels[$line->center]->kind ?? 'none';
                    $turnover[$area][$rate] = ($turnover[$area][$rate] ?? 0) + $line->cents;
                }
            }
        }
        krsort($rates, SORT_NUMERIC);
        $this->rates = $rates;
        $this->turnover = array_map(static fn (array $sums): int => array_sum(array_map(static fn (int $cents, string|int $rate): int => $cents - self::getTax($cents, (float)$rate), $sums, array_keys($sums))), $turnover);
    }

    /**
     * @param int $cents A gross amount in cents.
     * @param float $rate The tax rate in percent.
     * @return int Returns the tax in cents that is part of the amount.
     */
    public static function getTax(int $cents, float $rate): int
    {
        return (int)round($cents * $rate / (100 + $rate));
    }

    /**
     * @return int Returns the turnover in cents without the area that is no business at all.
     */
    public function getTurnover(): int
    {
        return array_sum(array_diff_key($this->turnover, array('ideal' => true)));
    }
}
