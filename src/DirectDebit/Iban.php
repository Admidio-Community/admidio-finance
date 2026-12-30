<?php
/**
 ***********************************************************************************************
 * Check of account numbers
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\DirectDebit;

/**
 * Checks international bank account numbers (IBAN) and bank codes (BIC) without asking anybody. A correct
 * number does not mean that the account exists.
 */
final class Iban
{
    /** The countries of the SEPA area with the length of their account numbers. */
    private const LENGTHS = array(
        'AD' => 24, 'AL' => 28, 'AT' => 20, 'BE' => 16, 'BG' => 22, 'CH' => 21, 'CY' => 28, 'CZ' => 24, 'DE' => 22, 'DK' => 18,
        'EE' => 20, 'ES' => 24, 'FI' => 18, 'FR' => 27, 'GB' => 22, 'GI' => 23, 'GR' => 27, 'HR' => 21, 'HU' => 28, 'IE' => 22,
        'IS' => 26, 'IT' => 27, 'LI' => 21, 'LT' => 20, 'LU' => 20, 'LV' => 21, 'MC' => 27, 'MD' => 24, 'ME' => 22, 'MK' => 19,
        'MT' => 31, 'NL' => 18, 'NO' => 15, 'PL' => 28, 'PT' => 25, 'RO' => 24, 'RS' => 22, 'SE' => 24, 'SI' => 19, 'SK' => 24,
        'SM' => 27, 'VA' => 22
    );

    /** SEPA countries outside of the European Economic Area. Their banks need the BIC. */
    private const NEEDS_BIC = array('AD', 'AL', 'CH', 'GB', 'GI', 'MC', 'MD', 'ME', 'MK', 'RS', 'SM', 'VA');

    /**
     * @param string $value An IBAN or a BIC as somebody typed it.
     * @return string Returns it in capital letters and without spaces.
     */
    public static function normalize(string $value): string
    {
        return strtoupper((string)preg_replace('/[\s\x{00A0}]+/u', '', $value));
    }

    /**
     * Check the form, the length and the check digits.
     * @param string $iban A normalized IBAN.
     * @return bool Returns true if it is correct. The country does not have to belong to the SEPA area.
     */
    public static function isValid(string $iban): bool
    {
        if (preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/D', $iban) !== 1 || strlen($iban) !== (self::LENGTHS[substr($iban, 0, 2)] ?? strlen($iban))) {
            return false;
        }

        return self::hasValidCheckDigits($iban);
    }

    /**
     * Check digits of an IBAN or a creditor identifier. The letters count as 10 to 35, and the whole number
     * modulo 97 has to be 1.
     * @param string $value Country, two check digits and the rest, only capital letters and digits.
     * @return bool Returns true if the check digits are correct.
     */
    public static function hasValidCheckDigits(string $value): bool
    {
        $remainder = 0;
        foreach (str_split(substr($value, 4) . substr($value, 0, 4)) as $character) {
            $number = ctype_digit($character) ? $character : (string)(ord($character) - 55);
            $remainder = (int)($remainder . $number) % 97;
        }

        return $remainder === 1;
    }

    /**
     * @param string $iban A normalized IBAN.
     * @return bool Returns true if a direct debit is possible in this country.
     */
    public static function isSepa(string $iban): bool
    {
        return isset(self::LENGTHS[substr($iban, 0, 2)]);
    }

    /**
     * @param string $iban A normalized IBAN.
     * @return bool Returns true if the BIC is needed as well.
     */
    public static function needsBic(string $iban): bool
    {
        return in_array(substr($iban, 0, 2), self::NEEDS_BIC, true);
    }

    /**
     * @param string $bic A normalized BIC.
     * @return bool Returns true if it has the form of a BIC.
     */
    public static function isValidBic(string $bic): bool
    {
        return preg_match('/^[A-Z]{4}[A-Z]{2}[A-Z0-9]{2}([A-Z0-9]{3})?$/D', $bic) === 1;
    }

    /**
     * Compare the banks of two accounts. This is only certain for German accounts, whose number contains
     * the bank code in a fixed place.
     * @param string $first A normalized IBAN.
     * @param string $second A normalized IBAN.
     * @return bool Returns true if both accounts certainly belong to the same bank.
     */
    public static function isSameBank(string $first, string $second): bool
    {
        return str_starts_with($first, 'DE') && str_starts_with($second, 'DE') && substr($first, 4, 8) === substr($second, 4, 8);
    }

    /**
     * @param string $iban A normalized IBAN.
     * @return string Returns only the country and the last four characters, for lists.
     */
    public static function mask(string $iban): string
    {
        return strlen($iban) < 10 ? str_repeat('•', strlen($iban)) : substr($iban, 0, 2) . ' •••• ' . substr($iban, -4);
    }

    /**
     * @param string $iban A normalized IBAN.
     * @return string Returns it in groups of four characters.
     */
    public static function format(string $iban): string
    {
        return trim(chunk_split($iban, 4, ' '));
    }
}
