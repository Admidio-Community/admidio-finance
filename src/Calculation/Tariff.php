<?php
/**
 ***********************************************************************************************
 * One line of the tariff list
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Calculation;

use InvalidArgumentException;

/**
 * A tariff as the calculation needs it. It knows nothing about the database or the forms.
 */
final class Tariff
{
    /** A fixed amount, also zero or negative. */
    public const TYPE_FIXED = 'fixed';
    /** The family pays this percentage of its amounts. */
    public const TYPE_PERCENT = 'percent';
    /** An amount multiplied with the number in a profile field of the member. */
    public const TYPE_FIELD = 'field';
    /** An amount for each place in the family; the last one applies to everybody after it. */
    public const TYPE_TIERS = 'tiers';
    public const TYPES = array(self::TYPE_FIXED, self::TYPE_PERCENT, self::TYPE_FIELD, self::TYPE_TIERS);

    public const PER_MEMBER = 'member';
    public const PER_FAMILY = 'family';

    /** The application offers the tariff to somebody who pays. */
    public const OFFER_SELF = 'self';
    /** The application offers the tariff to somebody for whom another person pays. */
    public const OFFER_PAYER = 'payer';
    /** The application offers the tariff to both of them, usually a tariff with an amount for each place in the family. */
    public const OFFER_BOTH = 'both';
    public const OFFERS = array(self::OFFER_SELF, self::OFFER_PAYER, self::OFFER_BOTH);

    /** Number of parts a year is divided into, as in the roles of Admidio. -1 is a one-time fee. */
    public const PERIODS = array(12, 4, 2, 1, -1);

    /**
     * @param int $id ID of the tariff.
     * @param string $name Name of the tariff.
     * @param int|null $roleId Role the tariff applies to. Null if the role was deleted.
     * @param string $type One of TYPES.
     * @param float $amount Amount, percentage or amount per unit, depending on the type.
     * @param string $per PER_MEMBER or PER_FAMILY.
     * @param int $period One of PERIODS.
     * @param int|null $ageFrom Youngest age, null without limit.
     * @param int|null $ageTo Oldest age, null without limit.
     * @param array<int,float> $tiers Amounts by place, only for TYPE_TIERS.
     * @param int|null $fieldId Profile field, only for TYPE_FIELD. Null if the field was deleted.
     * @param array<int,int> $percentOf Tariffs a percentage applies to, empty for all.
     * @param Composition|null $composition Needed composition of the family.
     * @param int|null $yearFrom First year the tariff applies to.
     * @param int|null $yearTo Last year the tariff applies to.
     * @param string $text Text for the later payment reference or invoice.
     * @param array<int,int> $replaces Tariffs that the people of the family do not pay in addition.
     * @param int $minPeople How many people the tariff has to apply to in a family, 1 also includes single members.
     * @param string $group Name of the tariff group, empty for the default group.
     * @param string $association Name of the association that gets the amount, empty if it belongs to the club. Limits,
     *        rounding and percentages of the club do not change such an amount.
     * @param string $offer How the application for membership offers the tariff: one of OFFERS or empty for not at all.
     * @throws InvalidArgumentException if the values contradict each other
     */
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly ?int $roleId,
        public readonly string $type = self::TYPE_FIXED,
        public readonly float $amount = 0.0,
        public readonly string $per = self::PER_MEMBER,
        public readonly int $period = 1,
        public readonly ?int $ageFrom = null,
        public readonly ?int $ageTo = null,
        public readonly array $tiers = array(),
        public readonly ?int $fieldId = null,
        public readonly array $percentOf = array(),
        public readonly ?Composition $composition = null,
        public readonly ?int $yearFrom = null,
        public readonly ?int $yearTo = null,
        public readonly string $text = '',
        public readonly array $replaces = array(),
        public readonly int $minPeople = 1,
        public readonly string $group = '',
        public readonly string $association = '',
        public readonly string $offer = ''
    ) {
        if (!in_array($type, self::TYPES, true) || !in_array($per, array(self::PER_MEMBER, self::PER_FAMILY), true)
            || !in_array($period, self::PERIODS, true)) {
            throw new InvalidArgumentException('Unknown type, scope or period in tariff ' . $id);
        }
        if (in_array($type, array(self::TYPE_PERCENT, self::TYPE_TIERS), true) && $per !== self::PER_FAMILY) {
            throw new InvalidArgumentException('Percentages and tiers apply to a family, tariff ' . $id);
        }
        if ($type === self::TYPE_FIELD && $per !== self::PER_MEMBER) {
            throw new InvalidArgumentException('A profile field belongs to one member, tariff ' . $id);
        }
        if ($type === self::TYPE_TIERS && $tiers === array()) {
            throw new InvalidArgumentException('Tiers are missing in tariff ' . $id);
        }
        if ($type === self::TYPE_PERCENT && $amount < 0) {
            throw new InvalidArgumentException('A percentage must not be negative, tariff ' . $id);
        }
        if ($composition !== null && $per !== self::PER_FAMILY) {
            throw new InvalidArgumentException('A composition needs a family, tariff ' . $id);
        }
        if ($minPeople < 1 || ($minPeople > 1 && $per !== self::PER_FAMILY)) {
            throw new InvalidArgumentException('A number of people needs a family, tariff ' . $id);
        }
        if ($replaces !== array() && ($per !== self::PER_FAMILY || $type === self::TYPE_PERCENT || $period === -1)) {
            throw new InvalidArgumentException('Only a recurring family fee can replace other tariffs, tariff ' . $id);
        }
        if (($ageFrom !== null && $ageTo !== null && $ageFrom > $ageTo)
            || ($yearFrom !== null && $yearTo !== null && $yearFrom > $yearTo)) {
            throw new InvalidArgumentException('Reversed limits in tariff ' . $id);
        }
    }

    /**
     * Percentages, one-time fees, amounts per unit and discounts are always added. All other tariffs belong to
     * a group in which only one of them should apply to a person.
     * @return bool Returns true if the rule of the tariff group applies.
     */
    public function isExclusive(): bool
    {
        return $this->period !== -1 && ($this->type === self::TYPE_TIERS || ($this->type === self::TYPE_FIXED && $this->amount >= 0));
    }

    /**
     * @return string Returns the name of the group for comparisons, upper and lower case do not matter.
     */
    public function groupKey(): string
    {
        return mb_strtolower(trim($this->group));
    }

    /**
     * @return bool Returns true if an age is needed to decide whether the tariff applies to a person.
     */
    public function hasAgeLimit(): bool
    {
        return $this->ageFrom !== null || $this->ageTo !== null;
    }

    /**
     * @param int $age The age of a person.
     * @return bool Returns true if the age is within the limits.
     */
    public function allowsAge(int $age): bool
    {
        return ($this->ageFrom === null || $age >= $this->ageFrom) && ($this->ageTo === null || $age <= $this->ageTo);
    }

    /**
     * @param int $year A calendar year.
     * @return bool Returns true if the tariff applies in this year.
     */
    public function isValidIn(int $year): bool
    {
        return ($this->yearFrom === null || $year >= $this->yearFrom) && ($this->yearTo === null || $year <= $this->yearTo);
    }
}
