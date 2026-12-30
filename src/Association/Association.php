<?php
/**
 ***********************************************************************************************
 * An association that members of the club can belong to
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Association;

/**
 * An association to which the club reports members. The club may also collect the fee for it.
 */
final class Association
{
    /** The day on which somebody joined the association. */
    public const FIELD_BEGIN = 'BEGIN';
    /** The member number of the club. */
    public const FIELD_MEMBERNUMBER = 'MEMBERNUMBER';
    /** Profile fields that can be part of the list for the association. Accounts are left out on purpose. */
    public const PROFILE_FIELDS = array('BIRTHDAY', 'GENDER', 'STREET', 'POSTCODE', 'CITY', 'COUNTRY', 'PHONE', 'MOBILE', 'EMAIL');

    /** The fee is always charged for the whole year. */
    public const PERIOD_YEAR = 1;
    /** Only the months of the membership are charged, the first and the last one in full. */
    public const PERIOD_MONTH = 12;

    /**
     * @param int $id ID of the association.
     * @param string $uuid UUID of the association.
     * @param string $name The full name.
     * @param string $short Its abbreviation, empty if there is none.
     * @param bool $isCollected True if the club collects the fee, false if it only reports its members.
     * @param string $text The question in the application, empty for the standard text.
     * @param array<int,string> $fields What the list contains besides names, level, number and main member.
     * @param array<int,Level> $levels The levels by ID.
     * @param int $period PERIOD_YEAR or PERIOD_MONTH.
     * @param int $labelId ID of the category in the cash book for its share, 0 if none is selected.
     */
    public function __construct(
        public readonly int $id,
        public readonly string $uuid,
        public readonly string $name,
        public readonly string $short = '',
        public readonly bool $isCollected = false,
        public readonly string $text = '',
        public readonly array $fields = array(),
        public readonly array $levels = array(),
        public readonly int $period = self::PERIOD_YEAR,
        public readonly int $labelId = 0
    ) {
    }

    /**
     * @return string Returns the abbreviation, or the name if there is none.
     */
    public function getLabel(): string
    {
        return $this->short === '' ? $this->name : $this->short;
    }

    /**
     * @return bool Returns true if a level needs a main member.
     */
    public function hasMainMembers(): bool
    {
        return array_filter($this->levels, static fn (Level $level): bool => $level->isMainRequired) !== array();
    }
}
