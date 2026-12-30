<?php
/**
 ***********************************************************************************************
 * References of direct debit mandates
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\DirectDebit;

use InvalidArgumentException;

/**
 * Checks and creates mandate references. A reference must be unique for the club and must never be used again
 * for another mandate, therefore it is made of the ID or the member number of the person.
 */
final class MandateReference
{
    /** Longest reference that the banks accept. */
    public const LENGTH = 35;

    /** Longest prefix, so that there is enough space for the number. */
    public const PREFIX_LENGTH = 20;

    /**
     * @param string $reference A mandate reference.
     * @return bool Returns true if the banks accept its characters and its length.
     */
    public static function isValid(string $reference): bool
    {
        return preg_match('~^[A-Za-z0-9+?/:().,\' -]{1,' . self::LENGTH . '}$~D', $reference) === 1
            && trim($reference) === $reference
            && !str_starts_with($reference, '/')
            && !str_ends_with($reference, '/')
            && !str_contains($reference, '//');
    }

    /**
     * Banks do not distinguish between capital and small letters.
     * @param string $reference A mandate reference.
     * @return string Returns the key to compare it.
     */
    public static function key(string $reference): string
    {
        return strtoupper($reference);
    }

    /**
     * Create the next reference for a person, e.g. "M-000012" and after that "M-000012-2".
     * @param string $prefix Beginning of all references.
     * @param int $userId ID of the person.
     * @param array<int,string> $own The references this person has or had.
     * @param array<string,int> $used All references in use, by key().
     * @param string $number Member number to use instead of the ID. If the banks would not accept it, the ID is used.
     * @return string Returns a reference that is not in use.
     * @throws InvalidArgumentException if the prefix is not allowed
     */
    public static function next(string $prefix, int $userId, array $own, array $used, string $number = ''): string
    {
        if (strlen($prefix) > self::PREFIX_LENGTH || !self::isValid($prefix . '0')) {
            throw new InvalidArgumentException('Invalid prefix');
        }

        $base = $prefix . str_pad((string)$userId, 6, '0', STR_PAD_LEFT);
        // some space is left for a second mandate
        if ($number !== '' && strlen($prefix . $number) <= self::LENGTH - 4 && self::isValid($prefix . $number)) {
            $base = $prefix . $number;
        }
        $count = 1;
        foreach ($own as $reference) {
            if (preg_match('~^' . preg_quote($base, '~') . '(?:-(\d{1,6}))?$~Di', $reference, $match) === 1) {
                $count = max($count, (int)($match[1] ?? 1) + 1);
            }
        }
        do {
            $reference = $base . ($count > 1 ? '-' . $count : '');
            ++$count;
        } while (isset($used[self::key($reference)]));

        return $reference;
    }
}
