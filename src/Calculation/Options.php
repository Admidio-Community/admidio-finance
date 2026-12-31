<?php
/**
 ***********************************************************************************************
 * Rules that apply to the whole calculation
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Calculation;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * The settings of the plugin as the calculation needs them.
 */
final class Options
{
    public const KEY_DATE_YEAR_START = 'year_start';
    public const KEY_DATE_YEAR_END = 'year_end';
    /** The real birthday: the new age counts from the first month that begins with it. */
    public const KEY_DATE_BIRTHDAY = 'birthday';

    /**
     * @param int $year The calendar year to calculate.
     * @param string $keyDate Day on which the age counts, one of the constants above.
     * @param int $keyDateOffset Months by which this day is moved, from -12 to 12. Not used for KEY_DATE_BIRTHDAY.
     * @param float $minimum Fees up to and including this amount are not charged.
     * @param float|null $maximum Highest fee of one payer, null without limit.
     * @param bool $roundDown Whether the fee is rounded down to whole units.
     * @param string $tariffKeyDate Which yearly tariff counts after a change of the role: that of KEY_DATE_YEAR_START or KEY_DATE_YEAR_END.
     * @throws InvalidArgumentException if a value is not allowed
     */
    public function __construct(
        public readonly int $year,
        public readonly string $keyDate = self::KEY_DATE_YEAR_END,
        public readonly int $keyDateOffset = 0,
        public readonly float $minimum = 0.0,
        public readonly ?float $maximum = null,
        public readonly bool $roundDown = false,
        public readonly string $tariffKeyDate = self::KEY_DATE_YEAR_START
    ) {
        if ($year < 1900 || $year > 9999
            || !in_array($keyDate, array(self::KEY_DATE_YEAR_START, self::KEY_DATE_YEAR_END, self::KEY_DATE_BIRTHDAY), true)
            || !in_array($tariffKeyDate, array(self::KEY_DATE_YEAR_START, self::KEY_DATE_YEAR_END), true)
            || abs($keyDateOffset) > 12 || $minimum < 0 || ($maximum !== null && $maximum < 0)
            || ($maximum !== null && $maximum < $minimum)) {
            throw new InvalidArgumentException('Invalid rules of the calculation');
        }
    }

    /**
     * Create the rules from the preferences of the plugin.
     * @param int $year The calendar year to calculate.
     * @param array<string,mixed> $settings The values of Plugin::getSettingValues().
     * @return self Returns the rules.
     * @throws InvalidArgumentException if a preference has no valid value
     */
    public static function fromSettings(int $year, array $settings): self
    {
        $minimum = trim((string)$settings['finance_minimum_amount']);
        $maximum = trim((string)$settings['finance_maximum_amount']);
        // Admidio refuses negative values in number fields, therefore this preference is a text
        $offset = trim((string)$settings['finance_age_key_date_offset']);
        if (!preg_match('/^-?\d{1,2}$/D', $offset)) {
            throw new InvalidArgumentException('Not a valid number of months: ' . $offset);
        }

        return new self(
            $year,
            (string)$settings['finance_age_key_date'],
            (int)$offset,
            $minimum === '' ? 0.0 : Decimal::parse($minimum),
            $maximum === '' ? null : Decimal::parse($maximum),
            (bool)$settings['finance_round_down'],
            (string)$settings['finance_tariff_key_date']
        );
    }

    /**
     * @param int $month Month from 1 to 12, only used for KEY_DATE_BIRTHDAY.
     * @return DateTimeImmutable Returns the day on which the age counts. The end of a month stays the end of a month.
     */
    public function ageDate(int $month = 1): DateTimeImmutable
    {
        if ($this->keyDate === self::KEY_DATE_BIRTHDAY) {
            return new DateTimeImmutable(sprintf('%d-%02d-01', $this->year, $month));
        }
        $month = new DateTimeImmutable($this->year . ($this->keyDate === self::KEY_DATE_YEAR_END ? '-12-01' : '-01-01'));
        $month = $month->modify(sprintf('%+d months', $this->keyDateOffset));

        return $this->keyDate === self::KEY_DATE_YEAR_END ? $month->modify('last day of this month') : $month;
    }
}
