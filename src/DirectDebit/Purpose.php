<?php
/**
 ***********************************************************************************************
 * Purpose of a direct debit
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\DirectDebit;

use AdmidioPlugin\Finance\Billing\Charge;

/**
 * Joins the text of a fee and the names of the people it is for.
 */
final class Purpose
{
    /**
     * Create the purpose. If there is not enough space for all complete names, only the first names are used.
     * What still does not fit is left out, but the text of the fee always remains.
     * @param string $text The text of the fee.
     * @param array<int,array{string,string}> $people First and last name of the people.
     * @return string Returns a text with the characters and the length that all banks accept.
     */
    public static function create(string $text, array $people = array()): string
    {
        $text = SepaText::clean($text, Charge::TEXT_LENGTH);
        $complete = self::names(array_map(static fn (array $person): string => $person[0] . ' ' . $person[1], $people));
        if ($complete === array()) {
            return $text;
        }
        $purpose = trim($text . ' ' . implode(', ', $complete));
        if (strlen($purpose) <= Charge::TEXT_LENGTH) {
            return $purpose;
        }

        $purpose = $text;
        foreach (self::names(array_column($people, 0)) as $index => $name) {
            $next = $purpose . ($index === 0 ? ' ' : ', ') . $name;
            if (strlen($next) > Charge::TEXT_LENGTH) {
                break;
            }
            $purpose = $next;
        }

        return trim($purpose);
    }

    /**
     * @param array<int,string> $names Names.
     * @return array<int,string> Returns the names with allowed characters, without empty ones.
     */
    private static function names(array $names): array
    {
        return array_values(array_filter(array_map(static fn (string $name): string => SepaText::clean($name, Charge::TEXT_LENGTH), $names), static fn (string $name): bool => $name !== ''));
    }
}
