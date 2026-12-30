<?php
/**
 ***********************************************************************************************
 * What the tax office has decided about the club
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\CashBook;

use DateTimeImmutable;

/**
 * Every certificate about a donation has to name it. An old notice makes certificates worthless.
 */
final class DonationNotice
{
    /** The club is exempt from taxes for a period, the notice counts for five years. */
    public const EXEMPTION = 'exemption';
    /** Only the statutes of a new club were examined, the notice counts for three years. */
    public const STATUTES = 'statutes';
    /** How many years each kind counts, § 63 Abs. 5 AO. */
    public const YEARS = array(self::EXEMPTION => 5, self::STATUTES => 3);

    /**
     * @param string $issuer Name and address of the club, one line each.
     * @param string $place Place that is printed before the date.
     * @param string $kind EXEMPTION or STATUTES.
     * @param string $office Name of the tax office.
     * @param string $taxNumber Tax number of the club.
     * @param string $date Day of the notice (Y-m-d).
     * @param string $period Last assessment period of an exemption.
     * @param string $purposes The purposes in the words of the notice.
     * @param bool $hasDeductibleFees True if membership fees of the club are deductible as well.
     */
    public function __construct(
        public readonly string $issuer = '',
        public readonly string $place = '',
        public readonly string $kind = self::EXEMPTION,
        public readonly string $office = '',
        public readonly string $taxNumber = '',
        public readonly string $date = '',
        public readonly string $period = '',
        public readonly string $purposes = '',
        public readonly bool $hasDeductibleFees = false
    ) {
    }

    /**
     * @param string $today The current day (Y-m-d).
     * @return bool Returns true if certificates can be issued with it.
     */
    public function isValid(string $today): bool
    {
        return !in_array('', array($this->issuer, $this->place, $this->office, $this->taxNumber, $this->date, $this->purposes), true)
            && ($this->kind !== self::EXEMPTION || $this->period !== '') && $today <= $this->getEnd();
    }

    /**
     * @return string Returns the last day (Y-m-d) on which it counts, empty without a notice.
     */
    public function getEnd(): string
    {
        return $this->date === '' ? '' : (new DateTimeImmutable($this->date))->modify('+' . self::YEARS[$this->kind] . ' years')->format('Y-m-d');
    }

    /**
     * Name every digit, which the official letter allows explicitly. The crosses keep anybody from adding digits.
     * @param int $cents A positive amount in cents.
     * @return string Returns the amount in German words.
     */
    public static function spell(int $cents): string
    {
        $words = array('null', 'eins', 'zwei', 'drei', 'vier', 'fünf', 'sechs', 'sieben', 'acht', 'neun');
        $spell = static fn (string $digits): string => implode(' - ', array_map(static fn (string $digit): string => $words[(int)$digit], str_split($digits)));

        return 'X ' . $spell((string)intdiv($cents, 100)) . ' Euro' . ($cents % 100 === 0 ? '' : ', ' . $spell(sprintf('%02d', $cents % 100)) . ' Cent') . ' X';
    }
}
