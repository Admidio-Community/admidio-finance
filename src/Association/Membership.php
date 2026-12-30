<?php
/**
 ***********************************************************************************************
 * The membership of a person in an association
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Association;

/**
 * The membership of one person in an association. All dates are written as YYYY-MM-DD.
 */
final class Membership
{
    /** Results of getIssues(). */
    public const NUMBER = 'number';
    public const MAIN = 'main';
    public const PROOF = 'proof';
    public const CONSENT = 'consent';
    public const LEFT = 'left';

    /**
     * @param int $userId ID of the person.
     * @param int $levelId ID of the level.
     * @param string $begin The first day.
     * @param string $end The last day, empty without end.
     * @param string $number The number the association gave to the person, empty if it is unknown.
     * @param string $mainLastName Last name of the main member.
     * @param string $mainFirstName First name of the main member.
     * @param string $mainNumber Number of the main member.
     * @param bool $isProven True if the club has checked the proof.
     * @param string $consentDate The day on which the person agreed to the report, empty if it is unknown.
     * @param string $reported The moment of the report, empty if the person has to be reported.
     * @param string $endReported The moment in which the end was reported, empty if it was not.
     * @param string $reportedData Checksums of the reported values as JSON, see AssociationReportService.
     */
    public function __construct(
        public readonly int $userId,
        public readonly int $levelId,
        public readonly string $begin,
        public readonly string $end = '',
        public readonly string $number = '',
        public readonly string $mainLastName = '',
        public readonly string $mainFirstName = '',
        public readonly string $mainNumber = '',
        public readonly bool $isProven = false,
        public readonly string $consentDate = '',
        public readonly string $reported = '',
        public readonly string $endReported = '',
        public readonly string $reportedData = ''
    ) {
    }

    /**
     * @param string $date A day.
     * @return bool Returns true if the membership has not ended before this day.
     */
    public function isCurrent(string $date): bool
    {
        return $this->end === '' || $this->end >= $date;
    }

    /**
     * Find out what is missing.
     * @param Association $association The association.
     * @param bool $isClubMember True if the person still belongs to the club.
     * @return array<int,string> Returns constants of this class.
     */
    public function getIssues(Association $association, bool $isClubMember): array
    {
        $level = $association->levels[$this->levelId];

        return array_keys(array_filter(array(
            self::LEFT => !$isClubMember,
            self::NUMBER => $this->number === '',
            self::MAIN => $level->isMainRequired && ($this->mainLastName === '' || $this->mainFirstName === '' || $this->mainNumber === ''),
            self::PROOF => $level->isProofRequired && !$this->isProven,
            self::CONSENT => !$association->isCollected && $this->consentDate === ''
        )));
    }

    /**
     * @return string Returns the main member in one line, empty if there is none.
     */
    public function getMain(): string
    {
        return implode(', ', array_filter(array($this->mainLastName, $this->mainFirstName, $this->mainNumber), static fn (string $text): bool => $text !== ''));
    }
}
