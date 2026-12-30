<?php
/**
 ***********************************************************************************************
 * An account of the club
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\CashBook;

/**
 * A place where the club keeps money. The accounts of the members have nothing to do with it, see DirectDebit\Account.
 */
final class CashAccount
{
    public const BANK = 'bank';
    public const CASH = 'cash';
    public const RESERVE = 'reserve';
    public const OTHER = 'other';

    /** Text ID and icon of each kind. */
    public const KINDS = array(
        self::BANK => array('PLG_FINANCE_CASH_KIND_BANK', 'bi-bank'),
        self::CASH => array('PLG_FINANCE_CASH_KIND_CASH', 'bi-cash-coin'),
        self::RESERVE => array('PLG_FINANCE_CASH_KIND_RESERVE', 'bi-piggy-bank'),
        self::OTHER => array('PLG_FINANCE_CASH_KIND_OTHER', 'bi-wallet2')
    );

    /**
     * @param int $id ID of the account.
     * @param string $uuid UUID of the account.
     * @param string $name Its name.
     * @param string $kind One of the constants.
     * @param string $iban The IBAN without spaces, empty if there is none.
     * @param float $opening The balance with which the cash book begins.
     * @param string $openingDate The day (Y-m-d) at whose beginning the account had this balance.
     * @param string $purpose What the money is meant for, empty if it is free.
     * @param float|null $limit How much cash may be in it at most, null for no limit.
     * @param bool $isDefault True for the account that gets the fees.
     * @param bool $isHidden True if it is no longer used.
     * @param array<int,bool> $roles The roles that may see it by ID, true if they may also book.
     */
    public function __construct(
        public readonly int $id,
        public readonly string $uuid,
        public readonly string $name,
        public readonly string $kind,
        public readonly string $iban,
        public readonly float $opening,
        public readonly string $openingDate,
        public readonly string $purpose = '',
        public readonly ?float $limit = null,
        public readonly bool $isDefault = false,
        public readonly bool $isHidden = false,
        public readonly array $roles = array()
    ) {
    }
}
