<?php
/**
 ***********************************************************************************************
 * Result of a calculation
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Calculation;

/**
 * All fees and notices of one calculation.
 */
final class Result
{
    /**
     * @param array<int,Fee> $fees The fees by payer.
     * @param array<int,Notice> $notices What has to be checked by a person.
     */
    public function __construct(public readonly array $fees, public readonly array $notices)
    {
    }

    /**
     * @return array<int,float> Returns payer ID => amount for everybody who has to pay something.
     */
    public function charged(): array
    {
        return array_map(
            static fn (Fee $fee): float => $fee->amount,
            array_filter($this->fees, static fn (Fee $fee): bool => $fee->amount > 0)
        );
    }
}
