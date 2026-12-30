<?php
/**
 ***********************************************************************************************
 * A level of an association
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Association;

use DateTimeImmutable;

/**
 * One kind of membership in an association, for example "Member", "Family" or "Student".
 */
final class Level
{
    /**
     * @param int $id ID of the level.
     * @param string $uuid UUID of the level.
     * @param string $name The name.
     * @param float|null $amount What the association gets per year, null without an amount.
     * @param string $text Explanation in the application.
     * @param int|null $ageFrom Youngest age it is suggested for, null without limit.
     * @param int|null $ageTo Oldest age it is suggested for, null without limit.
     * @param bool $isMainRequired True if somebody else has to be named as main member.
     * @param bool $isProofRequired True if the club has to check a proof, for example a student certificate.
     * @param bool $isOffered True if it can be chosen in the application.
     */
    public function __construct(
        public readonly int $id,
        public readonly string $uuid,
        public readonly string $name,
        public readonly ?float $amount = null,
        public readonly string $text = '',
        public readonly ?int $ageFrom = null,
        public readonly ?int $ageTo = null,
        public readonly bool $isMainRequired = false,
        public readonly bool $isProofRequired = false,
        public readonly bool $isOffered = true
    ) {
    }

    /**
     * @param string $birthday A date of birth (Y-m-d).
     * @param string $date The day on which the age counts (Y-m-d).
     * @return bool Returns true if the level has a limit of age and the age is outside of it. It is only a hint.
     */
    public function isOutsideAge(string $birthday, string $date): bool
    {
        if ($birthday === '' || ($this->ageFrom === null && $this->ageTo === null)) {
            return false;
        }
        $age = (new DateTimeImmutable($birthday))->diff(new DateTimeImmutable($date))->y;

        return ($this->ageFrom !== null && $age < $this->ageFrom) || ($this->ageTo !== null && $age > $this->ageTo);
    }
}
