<?php
/**
 ***********************************************************************************************
 * Allowed composition of a family
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Calculation;

use InvalidArgumentException;

/**
 * Says how many people of which age a family needs so that a tariff applies to it.
 *
 * It is written with one age group per line, e.g. "18-59: 2" and "0-17: 1-6". Several numbers are
 * separated by commas. Every line has to be fulfilled.
 */
final class Composition
{
    private const MAXIMUM = 150;

    /**
     * @param array<int,array{from:int,to:int,counts:array<int,int>}> $groups The age groups.
     */
    private function __construct(public readonly array $groups)
    {
    }

    /**
     * Read the written form.
     * @param string $text The age groups, separated by line breaks or semicolons.
     * @return self|null Returns the composition, or null if the text is empty.
     * @throws InvalidArgumentException if a line cannot be read
     */
    public static function parse(string $text): ?self
    {
        $groups = array();

        foreach (preg_split('/[\r\n;]+/', $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (!preg_match('/^(\d{1,3})\s*-\s*(\d{1,3})\s*:\s*(\d[\d\s,-]*)$/D', $line, $match)) {
                throw new InvalidArgumentException('Not a valid age group: ' . $line);
            }

            list($from, $to) = self::range($match[1], $match[2], $line);
            $counts = array();
            foreach (explode(',', $match[3]) as $part) {
                if (!preg_match('/^\s*(\d{1,3})(?:\s*-\s*(\d{1,3}))?\s*$/D', $part, $number)) {
                    throw new InvalidArgumentException('Not a valid number of people: ' . $line);
                }
                array_push($counts, ...range(...self::range($number[1], $number[2] ?? $number[1], $line)));
            }
            $counts = array_values(array_unique($counts));
            sort($counts);
            $groups[] = array('from' => $from, 'to' => $to, 'counts' => $counts);
        }

        return $groups === array() ? null : new self($groups);
    }

    /**
     * Check two limits.
     * @param string $from Lower limit.
     * @param string $to Upper limit.
     * @param string $line The line for the message.
     * @return array{int,int} Returns both limits as numbers.
     * @throws InvalidArgumentException if the limits are reversed or too large
     */
    private static function range(string $from, string $to, string $line): array
    {
        if ((int)$from > (int)$to || (int)$to > self::MAXIMUM) {
            throw new InvalidArgumentException('Not a valid range: ' . $line);
        }

        return array((int)$from, (int)$to);
    }

    /**
     * Check whether a family fits.
     * @param array<int,int> $ages The ages of the people.
     * @return bool Returns true if every age group has an allowed number of people.
     */
    public function matches(array $ages): bool
    {
        foreach ($this->groups as $group) {
            $count = count(array_filter($ages, static fn (int $age): bool => $age >= $group['from'] && $age <= $group['to']));
            if (!in_array($count, $group['counts'], true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Write the composition in the form that parse() reads.
     * @return string Returns one age group per line.
     */
    public function toText(): string
    {
        return implode("\n", array_map(
            static fn (array $group): string => $group['from'] . '-' . $group['to'] . ': ' . self::countsToText($group['counts']),
            $this->groups
        ));
    }

    /**
     * Write consecutive numbers as a range.
     * @param array<int,int> $counts The sorted numbers.
     * @return string Returns for example "0, 2-6".
     */
    private static function countsToText(array $counts): string
    {
        $ranges = array();
        foreach ($counts as $count) {
            $last = array_key_last($ranges);
            if ($last !== null && $ranges[$last][1] === $count - 1) {
                $ranges[$last][1] = $count;
            } else {
                $ranges[] = array($count, $count);
            }
        }

        return implode(', ', array_map(
            static fn (array $range): string => $range[0] === $range[1] ? (string)$range[0] : $range[0] . '-' . $range[1],
            $ranges
        ));
    }
}
