<?php
/**
 ***********************************************************************************************
 * The club that collects
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\DirectDebit;


/**
 * Name, account and creditor identifier of the club as they are entered in the preferences.
 */
final class Creditor
{
    /** Longest name that the banks accept. */
    public const NAME_LENGTH = 70;

    public readonly string $name;
    public readonly string $iban;
    public readonly string $bic;
    public readonly string $id;

    /**
     * @param string $name Name of the club.
     * @param string $iban The account that receives the money.
     * @param string $bic Its BIC, may be empty.
     * @param string $id The creditor identifier.
     */
    public function __construct(string $name, string $iban, string $bic, string $id)
    {
        $this->name = SepaText::clean($name, self::NAME_LENGTH);
        $this->iban = Iban::normalize($iban);
        $this->bic = Iban::normalize($bic);
        $this->id = Iban::normalize($id);
    }

    /**
     * @return array<int,string> Returns the language keys of everything that prevents a collection.
     */
    public function getIssues(): array
    {
        $issues = array();
        if ($this->name === '') {
            $issues[] = 'PLG_FINANCE_CREDITOR_NAME_MISSING';
        }
        if (!Iban::isValid($this->iban) || !Iban::isSepa($this->iban)) {
            $issues[] = 'PLG_FINANCE_CREDITOR_IBAN_INVALID';
        }
        if ($this->bic === '' ? Iban::needsBic($this->iban) : !Iban::isValidBic($this->bic)) {
            $issues[] = 'PLG_FINANCE_CREDITOR_BIC_INVALID';
        }
        if (!self::isValidId($this->id)) {
            $issues[] = 'PLG_FINANCE_CREDITOR_ID_INVALID';
        }

        return $issues;
    }

    /**
     * Check a creditor identifier. Its characters 5 to 7 can be chosen freely and do not count.
     * @param string $id A normalized identifier, e.g. "DE98ZZZ09999999999".
     * @return bool Returns true if the form and the check digits are correct.
     */
    public static function isValidId(string $id): bool
    {
        return preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{4,31}$/D', $id) === 1
            && (!str_starts_with($id, 'DE') || strlen($id) === 18)
            && Iban::hasValidCheckDigits(substr($id, 0, 4) . substr($id, 7));
    }
}
