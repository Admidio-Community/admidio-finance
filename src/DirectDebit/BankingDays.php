<?php
/**
 ***********************************************************************************************
 * Days on which banks collect direct debits
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\DirectDebit;


use DateTimeImmutable;

/**
 * The calendar of the European payment system TARGET. A direct debit is only collected on its business days.
 */
final class BankingDays
{
    /**
     * @param DateTimeImmutable $day A day.
     * @return bool Returns true if the banks collect on this day.
     */
    public static function isBankingDay(DateTimeImmutable $day): bool
    {
        if ((int)$day->format('N') > 5 || in_array($day->format('m-d'), array('01-01', '05-01', '12-25', '12-26'), true)) {
            return false;
        }
        $easter = self::easter((int)$day->format('Y'));

        return !in_array($day->format('Y-m-d'), array($easter->modify('-2 days')->format('Y-m-d'), $easter->modify('+1 day')->format('Y-m-d')), true);
    }

    /**
     * @param DateTimeImmutable $day A day.
     * @return DateTimeImmutable Returns this day or the next one on which the banks collect.
     */
    public static function next(DateTimeImmutable $day): DateTimeImmutable
    {
        while (!self::isBankingDay($day)) {
            $day = $day->modify('+1 day');
        }

        return $day;
    }

    /**
     * Calculate Easter Sunday with the Gregorian formula of Meeus. The function of PHP needs an extension.
     * @param int $year The calendar year.
     * @return DateTimeImmutable Returns the day.
     */
    private static function easter(int $year): DateTimeImmutable
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $h = (19 * $a + $b - intdiv($b, 4) - intdiv($b - intdiv($b + 8, 25) + 1, 3) + 15) % 30;
        $l = (32 + 2 * ($b % 4) + 2 * intdiv($c, 4) - $h - $c % 4) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $n = $h + $l - 7 * $m + 114;

        return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, intdiv($n, 31), $n % 31 + 1));
    }
}
