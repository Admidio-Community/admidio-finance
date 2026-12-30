<?php
/**
 ***********************************************************************************************
 * A tariff that is suggested for the change from another plugin
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Migration;

/**
 * One suggested tariff. Nothing of it is saved.
 */
final class Suggestion
{
    public const FROM_AGE = 'age';
    public const FROM_FAMILY = 'family';
    public const FROM_MULTIPLIER = 'multiplier';
    public const FROM_FIXED = 'fixed';
    public const FROM_INDIVIDUAL = 'individual';

    /** Keep the role and leave the ages empty until both plugins show the same result. */
    public const NOTE_AGE = 'age';
    /** Every family has its own role, but a tariff knows only one. */
    public const NOTE_COMMON_ROLE = 'common_role';
    /** The family fee is added to the other fees and replaces none of them. */
    public const NOTE_ADDED = 'added';
    /** The percentage must not apply to individual fees. */
    public const NOTE_PERCENT = 'percent';
    /** One-time fees are charged only in the year of the entry. */
    public const NOTE_ONE_TIME = 'one_time';
    /** Individual fees belong to the same calculation as all others. */
    public const NOTE_INDIVIDUAL = 'individual';
    public const NOTE_AMOUNT_INVALID = 'amount_invalid';
    public const NOTE_ROLE_MISSING = 'role_missing';
    public const NOTE_FIELD_MISSING = 'field_missing';

    /**
     * @param string $source One of the constants FROM_*.
     * @param string $name Suggested name.
     * @param string $type One of Tariff::TYPES.
     * @param float|null $amount Amount or percentage, null if it could not be read.
     * @param string $per Tariff::PER_MEMBER or Tariff::PER_FAMILY.
     * @param int $period One of Tariff::PERIODS.
     * @param array<int,int> $roleIds The roles that are the source. A tariff can use only one role.
     * @param int|null $ageFrom Youngest age of the role name.
     * @param int|null $ageTo Oldest age of the role name.
     * @param int|null $fieldId Profile field with the consumption.
     * @param array<int,string> $notes The constants NOTE_*.
     */
    public function __construct(
        public readonly string $source,
        public readonly string $name,
        public readonly string $type,
        public readonly ?float $amount,
        public readonly string $per,
        public readonly int $period,
        public readonly array $roleIds,
        public readonly ?int $ageFrom = null,
        public readonly ?int $ageTo = null,
        public readonly ?int $fieldId = null,
        public readonly array $notes = array()
    ) {
    }
}
