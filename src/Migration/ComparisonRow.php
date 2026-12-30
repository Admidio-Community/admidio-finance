<?php
/**
 ***********************************************************************************************
 * One row of the comparison with Mitgliedsbeitrag
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Migration;

/**
 * The old and the new fee of one payer.
 */
final class ComparisonRow
{
    /**
     * @param int $payerId The person who pays in the new calculation.
     * @param float|null $old The stored fees of the payer and everybody he or she pays for, null without any.
     * @param float|null $new The new fee, null if nothing is charged.
     * @param array<int,string> $notes The constants Comparison::NOTE_*.
     */
    public function __construct(
        public readonly int $payerId,
        public readonly ?float $old,
        public readonly ?float $new,
        public readonly array $notes = array()
    ) {
    }

    /**
     * @return float Returns how much more the new fee is.
     */
    public function difference(): float
    {
        return round(($this->new ?? 0.0) - ($this->old ?? 0.0), 2) + 0.0;
    }

    /**
     * An uncertain amount is never the same, even if it happens to match.
     * @return bool Returns true if both fees are the same.
     */
    public function isSame(): bool
    {
        return $this->difference() === 0.0 && array_intersect($this->notes, array(Comparison::NOTE_UNREADABLE, Comparison::NOTE_PROVISIONAL)) === array();
    }
}
