<?php
/**
 ***********************************************************************************************
 * Notice of the calculation
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Calculation;

/**
 * Something the calculation did not guess, but leaves to a person.
 */
final class Notice
{
    /** The main member is not among the members. */
    public const PAYER_MISSING = 'payer_missing';
    /** The main member was no member during the year. */
    public const PAYER_INACTIVE = 'payer_inactive';
    /** The main member has a main member itself. */
    public const PAYER_CHAIN = 'payer_chain';
    /** Somebody has more than one main member. */
    public const PAYER_AMBIGUOUS = 'payer_ambiguous';
    /** Two people have entered each other as main member. */
    public const PAYER_MUTUAL = 'payer_mutual';
    /** The relationship type that leads to the main members does not exist any more. */
    public const RELATION_MISSING = 'relation_missing';
    /** The main member leaves during the year, others of the family stay. The first person is the main member. */
    public const PAYER_LEAVES = 'payer_leaves';
    /** Somebody left a role and came back in the same year. The gap is charged. */
    public const ROLE_GAP = 'role_gap';
    /** The date of birth is missing, so it is unknown whether the tariffs apply. */
    public const BIRTHDAY_MISSING = 'birthday_missing';
    /** The date of birth is missing, so the place in the tiers is not certain. */
    public const BIRTHDAY_PLACE = 'birthday_place';
    /** More than one tariff of a group applies to somebody. */
    public const TARIFF_CONFLICT = 'tariff_conflict';
    /** Somebody changed between roles with yearly tariffs. These tariffs are not charged, because another one counts. */
    public const TARIFF_CHANGED = 'tariff_changed';
    /** The profile field does not contain a number. */
    public const FIELD_INVALID = 'field_invalid';
    /** The role or the profile field of the tariff does not exist any more. */
    public const TARIFF_INCOMPLETE = 'tariff_incomplete';
    /** Discounts are higher than the fees. */
    public const NEGATIVE_TOTAL = 'negative_total';

    /**
     * @param string $code One of the constants above.
     * @param array<int,int> $personIds The people concerned.
     * @param int|null $tariffId The tariff concerned.
     * @param array<int,array<int,int>> $payers Who has entered whom as payer, if this is the problem: person ID => payer IDs.
     * @param array<int,int> $tariffIds The tariffs concerned, if there may be more than one.
     */
    public function __construct(
        public readonly string $code,
        public readonly array $personIds = array(),
        public readonly ?int $tariffId = null,
        public readonly array $payers = array(),
        public readonly array $tariffIds = array()
    ) {
    }

    /**
     * @return bool Returns true if the fees of the people concerned may still change.
     */
    public function isProvisional(): bool
    {
        return !in_array($this->code, array(self::PAYER_LEAVES, self::ROLE_GAP, self::TARIFF_CHANGED, self::NEGATIVE_TOTAL), true);
    }
}
