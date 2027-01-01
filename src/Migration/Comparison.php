<?php
/**
 ***********************************************************************************************
 * Compares the fees of Mitgliedsbeitrag with the new ones
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Migration;

use AdmidioPlugin\Finance\Calculation\Fee;
use AdmidioPlugin\Finance\Calculation\Person;

/**
 * Compares the stored fees with the calculated ones, one row per payer. Mitgliedsbeitrag is not calculated
 * again, only its stored result is used. It knows nothing about the database.
 */
final class Comparison
{
    /** The old fee is stored with another member of the family. */
    public const NOTE_OTHER_PAYER = 'other_payer';
    /** A stored fee is no number. */
    public const NOTE_UNREADABLE = 'unreadable';
    /** The new fee is not certain. */
    public const NOTE_PROVISIONAL = 'provisional';
    /** Somebody joined in this year. */
    public const NOTE_ENTRY = 'entry';
    /** Somebody leaves in this year. */
    public const NOTE_EXIT = 'exit';
    /** Somebody leaves a family in this year. Before 7.0.0 Mitgliedsbeitrag did not use the date of the payer. */
    public const NOTE_FAMILY_EXIT = 'family_exit';
    /** Somebody else than the payer has a discount, which Mitgliedsbeitrag ignores. */
    public const NOTE_DISCOUNT = 'discount';

    /**
     * Compare the fees.
     * @param int $year The calendar year.
     * @param array<int,Person> $people The members of the year by ID.
     * @param array<int,Fee> $fees The new fees by payer.
     * @param array<int,float|null> $old The stored fees by user ID, null if a value is no number.
     * @return array<int,ComparisonRow> Returns the rows by payer. Payers without any fee are left out.
     */
    public static function compare(int $year, array $people, array $fees, array $old): array
    {
        $families = array();
        foreach ($people as $id => $person) {
            $families[$person->payer()][] = $id;
        }

        $rows = array();
        foreach ($families as $payerId => $ids) {
            $stored = array_intersect_key($old, array_flip($ids));
            $fee = $fees[$payerId] ?? null;
            $new = $fee !== null && $fee->amount > 0 ? $fee->amount : null;
            if ($stored === array() && $new === null) {
                continue;
            }

            $notes = array();
            if (array_diff(array_keys($stored), array($payerId)) !== array()) {
                $notes[] = self::NOTE_OTHER_PAYER;
            }
            if (in_array(null, $stored, true)) {
                $notes[] = self::NOTE_UNREADABLE;
            }
            if ($fee?->isProvisional) {
                $notes[] = self::NOTE_PROVISIONAL;
            }
            foreach ($ids as $id) {
                $begin = $people[$id]->entry ?? min(array_map('strval', $people[$id]->roles) ?: array(''));
                if ($begin > $year . '-01-01') {
                    $notes[] = self::NOTE_ENTRY;
                }
                if (self::leaves($people[$id], $year)) {
                    $notes[] = self::NOTE_EXIT;
                    if (count($ids) > 1) {
                        $notes[] = self::NOTE_FAMILY_EXIT;
                    }
                }
            }
            foreach ($fee->items ?? array() as $item) {
                if ($item->amount < 0 && $item->personId !== $payerId) {
                    $notes[] = self::NOTE_DISCOUNT;
                }
            }

            $rows[$payerId] = new ComparisonRow($payerId, $stored === array() ? null : round(array_sum($stored), 2), $new, array_values(array_unique($notes)));
        }

        return $rows;
    }

    /**
     * @param Person $person A member.
     * @param int $year The calendar year.
     * @return bool Returns true if the membership or one of its roles ends before the last day of the year.
     */
    private static function leaves(Person $person, int $year): bool
    {
        foreach (array($person->exit, ...array_values($person->roleEnds)) as $end) {
            if ($end !== null && $end < $year . '-12-31') {
                return true;
            }
        }

        return false;
    }
}
