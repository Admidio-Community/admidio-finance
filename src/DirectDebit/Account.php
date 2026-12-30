<?php
/**
 ***********************************************************************************************
 * Account and mandate of a payer
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\DirectDebit;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * The account and the direct debit mandate of one person. An object is never changed, every change returns a
 * new one. The original values are what the bank still knows: they are reported with the next collection.
 */
final class Account
{
    /** Complete missing values or correct a typing error. The bank is not told about it. */
    public const CORRECT = 'correct';
    /** The account or the reference has changed, but the mandate goes on. The bank has to be told. */
    public const AMEND = 'amend';
    /** The person signed a new mandate. */
    public const RENEW = 'renew';

    public const IBAN_MISSING = 'IBAN_MISSING';
    public const IBAN_INVALID = 'IBAN_INVALID';
    public const IBAN_NOT_SEPA = 'IBAN_NOT_SEPA';
    public const BIC_INVALID = 'BIC_INVALID';
    public const BIC_MISSING = 'BIC_MISSING';
    public const REFERENCE_MISSING = 'REFERENCE_MISSING';
    public const REFERENCE_INVALID = 'REFERENCE_INVALID';
    public const DATE_MISSING = 'DATE_MISSING';
    public const DATE_INVALID = 'DATE_INVALID';

    /** Tells the bank "same mandate, new account at another bank". */
    public const NEW_BANK = 'SMNDA';

    public readonly string $iban;
    public readonly string $bic;

    /**
     * @param string $iban The IBAN, with or without spaces.
     * @param string $bic The BIC.
     * @param string $bank Name of the bank.
     * @param string $holder Holder of the account, empty if it is the person.
     * @param string $reference The mandate reference.
     * @param string $date Date of the signature, e.g. "2026-12-31".
     * @param string $originalReference The reference the bank still knows.
     * @param string $originalIban The IBAN the bank still knows.
     * @param string $originalBank NEW_BANK if the account has moved to another bank.
     */
    public function __construct(
        string $iban = '',
        string $bic = '',
        public readonly string $bank = '',
        public readonly string $holder = '',
        public readonly string $reference = '',
        public readonly string $date = '',
        public readonly string $originalReference = '',
        public readonly string $originalIban = '',
        public readonly string $originalBank = ''
    ) {
        $this->iban = Iban::normalize($iban);
        $this->bic = Iban::normalize($bic);
    }

    /**
     * @return bool Returns true if there is neither an account nor a mandate, so the person pays in another way.
     */
    public function isEmpty(): bool
    {
        return $this->iban === '' && $this->reference === '' && $this->date === '';
    }

    /**
     * @return bool Returns true if a change has to be reported with the next collection.
     */
    public function hasChange(): bool
    {
        return $this->originalReference !== '' || $this->originalIban !== '' || $this->originalBank !== '';
    }

    /**
     * Find everything that prevents a direct debit.
     * @param string $today The current day, a mandate cannot be signed later.
     * @return array<int,string> Returns the constants of this class, nothing if a direct debit is possible.
     */
    public function getIssues(string $today): array
    {
        $issues = array();
        if ($this->iban === '') {
            $issues[] = self::IBAN_MISSING;
        } elseif (!Iban::isValid($this->iban)) {
            $issues[] = self::IBAN_INVALID;
        } elseif (!Iban::isSepa($this->iban)) {
            $issues[] = self::IBAN_NOT_SEPA;
        } elseif ($this->bic === '' && Iban::needsBic($this->iban)) {
            $issues[] = self::BIC_MISSING;
        }
        if ($this->bic !== '' && !Iban::isValidBic($this->bic)) {
            $issues[] = self::BIC_INVALID;
        }
        if ($this->reference === '') {
            $issues[] = self::REFERENCE_MISSING;
        } elseif (!MandateReference::isValid($this->reference)) {
            $issues[] = self::REFERENCE_INVALID;
        }
        if ($this->date === '') {
            $issues[] = self::DATE_MISSING;
        } elseif (!self::isDate($this->date) || $this->date > $today) {
            $issues[] = self::DATE_INVALID;
        }

        return $issues;
    }

    /**
     * Apply a change.
     * @param string $kind CORRECT, AMEND or RENEW.
     * @param Account $new The new values, its original values are ignored.
     * @param string $today The current day.
     * @return Account Returns the values to store.
     * @throws InvalidArgumentException if the change is not possible, the message is the end of a text ID
     */
    public function change(string $kind, Account $new, string $today): self
    {
        $issues = $new->getIssues($today);
        if ($kind === self::CORRECT) {
            // values may be missing here, but nothing wrong is stored
            $issues = array_values(array_diff($issues, array(self::IBAN_MISSING, self::BIC_MISSING, self::REFERENCE_MISSING, self::DATE_MISSING)));
        }
        if ($issues !== array()) {
            throw new InvalidArgumentException('ACCOUNT_' . $issues[0]);
        }

        return match ($kind) {
            self::CORRECT => $new->isEmpty() ? $new->withOriginals('', '', '') : $new->withOriginals($this->originalReference, $this->originalIban, $this->originalBank),
            self::AMEND => $this->amend($new),
            self::RENEW => $this->renew($new),
            default => throw new InvalidArgumentException('INVALID_SELECTION')
        };
    }

    /**
     * A collection told the bank about an account and a reference. Only what was changed after that still has
     * to be reported.
     * @param string $iban The IBAN of the collection.
     * @param string $reference The mandate reference of the collection.
     * @return Account Returns the values to store.
     */
    public function afterCollection(string $iban, string $reference): self
    {
        return !$this->hasChange() ? $this : $this->withOriginals(
            $this->reference === $reference ? '' : $reference,
            '',
            $this->iban === $iban ? '' : self::NEW_BANK
        );
    }

    /**
     * The mandate goes on. Several changes before the next collection count as one, therefore the first
     * original values are kept.
     * @param Account $new The new values.
     * @return Account Returns the values to store.
     */
    private function amend(Account $new): self
    {
        if ($this->iban === '' || $this->reference === '' || $this->date === '') {
            throw new InvalidArgumentException('ACCOUNT_AMEND_INCOMPLETE');
        }
        if ($this->iban === $new->iban && $this->reference === $new->reference) {
            throw new InvalidArgumentException('ACCOUNT_AMEND_SAME');
        }
        if ($this->date !== $new->date) {
            throw new InvalidArgumentException('ACCOUNT_AMEND_DATE');
        }

        $reference = $this->originalReference;
        if ($this->reference !== $new->reference) {
            $first = $this->originalReference !== '' ? $this->originalReference : $this->reference;
            $reference = $first === $new->reference ? '' : $first;
        }

        $iban = $this->originalIban;
        $bank = $this->originalBank;
        if ($this->iban !== $new->iban && $bank === '') {
            $first = $iban !== '' ? Iban::normalize($iban) : $this->iban;
            $isSameBank = Iban::isSameBank($first, $new->iban);
            $iban = $isSameBank && $first !== $new->iban ? $first : '';
            $bank = $isSameBank ? '' : self::NEW_BANK;
        }

        return $new->withoutOldBank($this)->withOriginals($reference, $iban, $bank);
    }

    /**
     * A new mandate has nothing to do with the old one, so nothing has to be reported.
     * @param Account $new The new values.
     * @return Account Returns the values to store.
     */
    private function renew(Account $new): self
    {
        if (in_array(MandateReference::key($new->reference), array(MandateReference::key($this->reference), MandateReference::key($this->originalReference)), true)) {
            throw new InvalidArgumentException('ACCOUNT_RENEW_REFERENCE');
        }

        return $new->withoutOldBank($this)->withOriginals('', '', '');
    }

    /**
     * Remove the BIC and the name of the bank if somebody forgot to change them with the account.
     * @param Account $old The account before.
     * @return Account Returns the account without values that belong to the other bank.
     */
    private function withoutOldBank(Account $old): self
    {
        if ($this->iban === $old->iban || Iban::isSameBank($this->iban, $old->iban) || Iban::needsBic($this->iban)) {
            return $this;
        }

        return new self($this->iban, $this->bic === $old->bic ? '' : $this->bic, $this->bank === $old->bank ? '' : $this->bank, $this->holder, $this->reference, $this->date);
    }

    /**
     * @param string $reference The original reference.
     * @param string $iban The original IBAN.
     * @param string $bank NEW_BANK or nothing.
     * @return Account Returns the same account with other original values.
     */
    private function withOriginals(string $reference, string $iban, string $bank): self
    {
        return new self($this->iban, $this->bic, $this->bank, $this->holder, $this->reference, $this->date, $reference, $iban, $bank);
    }

    /**
     * @param string $date A date.
     * @return bool Returns true if it exists.
     */
    private static function isDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
