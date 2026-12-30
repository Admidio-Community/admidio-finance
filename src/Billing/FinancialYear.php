<?php
/**
 ***********************************************************************************************
 * The year in which money is received or spent
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Billing;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * The financial year of a club, which can begin with any month. Fees belong to a calendar year instead, and the age has
 * its own key date, see Options.
 */
final class FinancialYear
{
    /**
     * @param int $year The calendar year in which the financial year begins.
     * @param int $firstMonth The month with which it begins, from 1 to 12.
     * @throws InvalidArgumentException if the month does not exist
     */
    public function __construct(public readonly int $year, private readonly int $firstMonth = 1)
    {
        if ($firstMonth < 1 || $firstMonth > 12) {
            throw new InvalidArgumentException('Not a month: ' . $firstMonth);
        }
    }

    /**
     * @param string $date A day (Y-m-d).
     * @param int $firstMonth The month with which the financial year begins, from 1 to 12.
     * @return self Returns the financial year that contains the day.
     */
    public static function containing(string $date, int $firstMonth): self
    {
        return new self((int)substr($date, 0, 4) - ((int)substr($date, 5, 2) < $firstMonth ? 1 : 0), $firstMonth);
    }

    /**
     * @return string Returns the first day (Y-m-d).
     */
    public function getBegin(): string
    {
        return sprintf('%04d-%02d-01', $this->year, $this->firstMonth);
    }

    /**
     * @return string Returns the last day (Y-m-d).
     */
    public function getEnd(): string
    {
        return (new DateTimeImmutable($this->getBegin()))->modify('+1 year -1 day')->format('Y-m-d');
    }

    /**
     * @return string Returns a name like "2026", or "2026-2027" if it is not a calendar year.
     */
    public function getName(): string
    {
        return $this->firstMonth === 1 ? (string)$this->year : $this->year . '-' . ($this->year + 1);
    }

    /**
     * @return array<string,string> Returns its months, e.g. "2026-05" => "05/2026".
     */
    public function getMonths(): array
    {
        return self::getMonthsBetween($this->getBegin(), $this->getEnd());
    }

    /**
     * @param string $first First day (Y-m-d).
     * @param string $last Last day (Y-m-d).
     * @return array<string,string> Returns the months between them, e.g. "2026-05" => "05/2026".
     */
    public static function getMonthsBetween(string $first, string $last): array
    {
        $months = array();
        for ($day = new DateTimeImmutable(substr($first, 0, 7) . '-01'); $day->format('Y-m-d') <= $last; $day = $day->modify('+1 month')) {
            $months[$day->format('Y-m')] = $day->format('m/Y');
        }

        return $months;
    }

    /**
     * @param string $month A month (Y-m).
     * @return array{string,string,string} Returns the month if it belongs to the year, otherwise nothing, and the first and the last day.
     */
    public function getPeriod(string $month): array
    {
        if (!isset($this->getMonths()[$month])) {
            return array('', $this->getBegin(), $this->getEnd());
        }

        return array($month, $month . '-01', (new DateTimeImmutable($month . '-01'))->format('Y-m-t'));
    }
}
