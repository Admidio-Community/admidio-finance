<?php
/**
 ***********************************************************************************************
 * Format of the member numbers
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Calculation;

use InvalidArgumentException;

/**
 * Creates member numbers from a format like "M-####". The signs # stand for the running number, which gets
 * leading zeros. There may be text before and behind it. Gaps are never filled, because old lists and bank
 * transfers still contain the number of somebody who has left.
 */
final class MemberNumberFormat
{
    /** Longest format. */
    public const LENGTH = 30;

    private readonly string $before;
    private readonly string $behind;
    private readonly int $digits;

    /**
     * @param string $format The format with one group of 1 to 9 signs #.
     * @throws InvalidArgumentException if the format is not allowed
     */
    public function __construct(string $format)
    {
        $match = array();
        $error = self::findError($format, $match);
        if ($error !== null) {
            throw new InvalidArgumentException($error);
        }
        $this->before = $match[1];
        $this->digits = strlen($match[2]);
        $this->behind = $match[3];
    }

    /**
     * @param string $format The format with one group of 1 to 9 signs #.
     * @return bool Returns true if the format is allowed, with the same rules as the constructor.
     */
    public static function isValid(string $format): bool
    {
        $match = array();
        return self::findError($format, $match) === null;
    }

    /**
     * Check the format. The constructor and isValid() use it both, so that there is only one place for the rules.
     * @param string $format The format with one group of 1 to 9 signs #.
     * @param array<int,string> $match Receives the text before, the signs # and the text behind.
     * @return string|null Returns the reason why the format is not allowed, or null if it is allowed.
     */
    private static function findError(string $format, array &$match): ?string
    {
        if (preg_match('/^([^#<>\p{C}]*)(#{1,9})([^#<>\p{C}]*)$/Du', $format, $match) !== 1 || mb_strlen($format) > self::LENGTH || trim($format) !== $format) {
            return 'Invalid format';
        }

        // "M1####" would create numbers whose beginning looks like a part of the running number
        if (preg_match('/\d$/D', $match[1]) === 1 || preg_match('/^\d/', $match[3]) === 1) {
            return 'Digit next to the running number';
        }

        return null;
    }

    /**
     * Create the next numbers. Only numbers with the same text around the running number are counted.
     * @param array<int,string> $used All numbers that are or were in use.
     * @param int $count How many numbers are needed.
     * @return array<int,string> Returns the new numbers.
     */
    public function next(array $used, int $count): array
    {
        $highest = 0;
        foreach ($used as $number) {
            if (preg_match('/^' . preg_quote($this->before, '/') . '(\d{1,12})' . preg_quote($this->behind, '/') . '$/Diu', $number, $match) === 1) {
                $highest = max($highest, (int)$match[1]);
            }
        }

        $numbers = array();
        for ($index = 1; $index <= $count; ++$index) {
            $numbers[] = $this->before . str_pad((string)($highest + $index), $this->digits, '0', STR_PAD_LEFT) . $this->behind;
        }

        return $numbers;
    }
}
