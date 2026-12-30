<?php
/**
 ***********************************************************************************************
 * Somebody who became a member recently
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Calculation;

use DateTimeImmutable;

/**
 * Knows what is still missing for the first fee of a new member. All dates are written as YYYY-MM-DD.
 */
final class Newcomer
{
    public const NUMBER = 'number';
    public const ENTRY = 'entry';
    /** A minor without a payer. Adults without a payer pay for themselves. */
    public const PAYER = 'payer';
    public const BIRTHDAY = 'birthday';
    public const EMAIL = 'email';
    public const ADDRESS = 'address';
    /** A number that a tariff multiplies with its amount. */
    public const FIELD = 'field';
    /** An account or a mandate has been entered, but no direct debit is possible with it. */
    public const ACCOUNT = 'account';

    /**
     * @param int $id ID of the person.
     * @param string $begin First day in a role with a tariff.
     * @param string|null $birthday Date of birth, null if it is unknown.
     * @param string|null $number The member number, empty if it is missing. Null if the person needs none.
     * @param string|null $entry The date of accession, empty if it is missing. Null if the club uses the begin of the role.
     * @param array<int,int>|null $payerIds Who pays for the person. Null if the club does not use families.
     * @param bool $isPayer True if the person pays for somebody else.
     * @param array<int,string> $emptyContact Internal names of the empty profile fields that are needed to reach a payer.
     * @param array<int,string> $emptyNumbers Internal names of the empty profile fields that the tariffs of the person need.
     * @param bool|null $hasAccount True if there is an account or a mandate. Null if the club does not use direct debits.
     * @param bool $isAccountReady True if a direct debit is possible.
     */
    public function __construct(
        public readonly int $id,
        public readonly string $begin,
        public readonly ?string $birthday,
        public readonly ?string $number,
        public readonly ?string $entry,
        public readonly ?array $payerIds,
        public readonly bool $isPayer,
        public readonly array $emptyContact = array(),
        public readonly array $emptyNumbers = array(),
        public readonly ?bool $hasAccount = null,
        public readonly bool $isAccountReady = false
    ) {
    }

    /**
     * @param string $today The current day.
     * @return bool Returns true if the person is known to be younger than 18.
     */
    public function isMinor(string $today): bool
    {
        return $this->birthday !== null && $this->birthday > (new DateTimeImmutable($today))->modify('-18 years')->format('Y-m-d');
    }

    /**
     * @return bool Returns true if somebody can be entered as payer. Who pays for others must not have a payer.
     */
    public function canHavePayer(): bool
    {
        return $this->payerIds === array() && !$this->isPayer;
    }

    /**
     * Only payers need an address and an account. As long as the payer of a minor is missing, it is too early to ask.
     * @param string $today The current day.
     * @return bool Returns true if the person pays the own fee.
     */
    public function paysSelf(string $today): bool
    {
        return ($this->payerIds ?? array()) === array() && !($this->canHavePayer() && $this->isMinor($today));
    }

    /**
     * @param string $today The current day.
     * @return array<int,string> Returns the internal names of the profile fields that are needed, but empty.
     */
    public function getEmptyFields(string $today): array
    {
        return array_merge($this->emptyNumbers, $this->paysSelf($today) ? $this->emptyContact : array());
    }

    /**
     * @param string $today The current day.
     * @return bool Returns true if the person will not pay by direct debit, because there is no account.
     */
    public function isWithoutAccount(string $today): bool
    {
        return $this->hasAccount === false && $this->paysSelf($today);
    }

    /**
     * @param string $today The current day.
     * @return array<int,string> Returns what is missing, as constants of this class.
     */
    public function getMissing(string $today): array
    {
        return array_keys(array_filter(array(
            self::PAYER => $this->canHavePayer() && $this->isMinor($today),
            self::NUMBER => $this->number === '',
            self::ENTRY => $this->entry === '',
            self::BIRTHDAY => $this->birthday === null,
            self::FIELD => $this->emptyNumbers !== array(),
            self::EMAIL => $this->paysSelf($today) && in_array('EMAIL', $this->emptyContact, true),
            self::ADDRESS => $this->paysSelf($today) && array_diff($this->emptyContact, array('EMAIL')) !== array(),
            self::ACCOUNT => $this->paysSelf($today) && $this->hasAccount === true && !$this->isAccountReady
        )));
    }
}
