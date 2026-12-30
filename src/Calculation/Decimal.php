<?php
/**
 ***********************************************************************************************
 * Reading, rounding and showing of amounts
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Calculation;

use InvalidArgumentException;

/**
 * Converts between the text a person types and the numbers the calculation works with.
 */
final class Decimal
{
    /** Largest absolute value that is accepted, limited by the database column decimal(12,4). */
    public const MAXIMUM = 99999999;

    /**
     * Read a number with a comma or a point as decimal separator.
     *
     * A text that could be read in two ways is refused instead of guessed: "1.234" is no valid
     * amount with two decimals, "1.234,00" and "1234" are.
     * @param string $text The text to read, e.g. "-20", "99,90" or "1.234,50".
     * @param int $decimals Highest number of decimals that is allowed.
     * @return float Returns the number.
     * @throws InvalidArgumentException if the text is no unambiguous number
     */
    public static function parse(string $text, int $decimals = 2): float
    {
        $text = trim($text);
        $fraction = '\d{1,' . $decimals . '}';

        if (preg_match('/^-?\d+(?:[.,]' . $fraction . ')?$/D', $text)) {
            $number = str_replace(',', '.', $text);
        } elseif (preg_match('/^-?\d{1,3}(?:\.\d{3})+,' . $fraction . '$/D', $text)) {
            $number = str_replace(array('.', ','), array('', '.'), $text);
        } elseif (preg_match('/^-?\d{1,3}(?:,\d{3})+\.' . $fraction . '$/D', $text)) {
            $number = str_replace(',', '', $text);
        } else {
            throw new InvalidArgumentException('Not a valid number: ' . $text);
        }

        if (abs((float)$number) > self::MAXIMUM) {
            throw new InvalidArgumentException('The number is too large: ' . $text);
        }

        return (float)$number;
    }

    /**
     * Round commercially to cents. The first rounding removes the noise of binary fractions, so
     * that 1.005 becomes 1.01.
     * @param float $value The value to round.
     * @return float Returns the value with two decimals.
     */
    public static function round(float $value): float
    {
        // adding 0.0 turns a negative zero into zero
        return round(round($value, 8), 2) + 0.0;
    }

    /**
     * @param float $amount An amount.
     * @return int Returns the amount in cents, which can be compared safely.
     */
    public static function cents(float $amount): int
    {
        return (int)round($amount * 100);
    }

    /**
     * Show a number in the notation of a language.
     * @param float $value The number to show.
     * @param string $language Language of Admidio, e.g. "de", "de-DE" or "en".
     * @param int $decimals Highest number of decimals.
     * @param int $minimum Number of decimals that are always shown.
     * @return string Returns the number as text that parse() can read again.
     */
    public static function format(float $value, string $language = 'en', int $decimals = 2, int $minimum = 2): string
    {
        $text = number_format($value + 0.0, $decimals, '.', '');
        while ($decimals > $minimum && str_ends_with($text, '0')) {
            $text = substr($text, 0, -1);
            --$decimals;
        }
        $text = rtrim($text, '.');

        return str_starts_with($language, 'de') ? str_replace('.', ',', $text) : $text;
    }
}
