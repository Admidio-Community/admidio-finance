<?php
/**
 ***********************************************************************************************
 * Sums of the cash book for the report
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\CashBook;

/**
 * Adds up the entries of a period and of the one before. The kind of the category decides whether an amount belongs to the income
 * or to the expenses, so money that was paid back reduces the expenses. Transfers are neither.
 */
final class CashReport
{
    /** @var array<string,array{income:int,expense:int,before:int}> Sums in cents by kind of the cost center, in the order of CashLabel::KINDS. */
    public readonly array $areas;
    /** @var array<string,array{income:int,expense:int,before:int}> Sums in cents by UUID of the cost center, empty for none. */
    public readonly array $centers;
    /** @var array<string,array{income:int,expense:int,before:int}> Sums in cents by UUID of the category. */
    public readonly array $categories;
    /** @var array<string,array{in:int,out:int}> Sums in cents of the money that is only passed on, by UUID of the category. */
    public readonly array $transits;
    /** @var array<int,array{in:int,out:int}> Sums in cents of everything that went into or out of an account, by its ID. */
    public readonly array $accounts;

    /**
     * @param array<int,CashEntry> $entries The entries of the period.
     * @param array<int,CashEntry> $before The entries of the period before.
     * @param array<string,CashLabel> $labels All categories and cost centers by UUID.
     */
    public function __construct(array $entries, array $before, array $labels)
    {
        $empty = array('income' => 0, 'expense' => 0, 'before' => 0);
        $sums = array('areas' => array_fill_keys(array_keys(CashLabel::KINDS[CashLabel::CENTER]), $empty), 'centers' => array(), 'categories' => array());
        $transits = array();
        $accounts = array();
        foreach (array(false, true) as $isBefore) {
            foreach ($isBefore ? $before : $entries as $entry) {
                if ($entry->status !== CashEntry::BOOKED) {
                    continue;
                }
                if (!$isBefore) {
                    $accounts[$entry->accountId] ??= array('in' => 0, 'out' => 0);
                    $accounts[$entry->accountId][$entry->cents < 0 ? 'out' : 'in'] += $entry->cents;
                }
                foreach ($entry->transfer === '' ? $entry->lines : array() as $line) {
                    $kind = $labels[$line->category]->kind;
                    if ($kind === CashLabel::TRANSIT) {
                        if (!$isBefore) {
                            $transits[$line->category] ??= array('in' => 0, 'out' => 0);
                            $transits[$line->category][$line->cents < 0 ? 'out' : 'in'] += $line->cents;
                        }
                        continue;
                    }
                    foreach (array('areas' => $line->center === '' ? 'none' : $labels[$line->center]->kind, 'centers' => $line->center, 'categories' => $line->category) as $group => $key) {
                        $sums[$group][$key] ??= $empty;
                        $sums[$group][$key][$isBefore ? 'before' : $kind] += $line->cents;
                    }
                }
            }
        }
        // the labels are in the order of their names
        $sort = static fn (array $rows, string $kind = ''): array => array_filter(array_replace(array_intersect_key(array_fill_keys(array_keys($labels), null), $rows), $rows), static fn (string $uuid): bool => $kind === '' || $labels[$uuid]->kind === $kind, ARRAY_FILTER_USE_KEY);
        $this->areas = array_filter($sums['areas'], static fn (array $row): bool => $row !== $empty);
        $this->centers = $sort($sums['centers']);
        $this->categories = $sort($sums['categories'], 'income') + $sort($sums['categories'], 'expense');
        $this->transits = $transits;
        $this->accounts = $accounts;
    }

    /**
     * @return array{income:int,expense:int,before:int} Returns the sums of all areas in cents.
     */
    public function getTotal(): array
    {
        $rows = array_values($this->areas);

        return array('income' => array_sum(array_column($rows, 'income')), 'expense' => array_sum(array_column($rows, 'expense')), 'before' => array_sum(array_column($rows, 'before')));
    }
}
