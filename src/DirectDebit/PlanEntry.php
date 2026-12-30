<?php
/**
 ***********************************************************************************************
 * One payer in the plan of a collection
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\DirectDebit;


use AdmidioPlugin\Finance\Billing\StoredFee;

/**
 * Says whether an open fee can be collected and why not.
 */
final class PlanEntry
{
    /** The fee can be collected. */
    public const READY = 'ready';
    /** Something is wrong or missing. Only this person is left out. */
    public const LEFT_OUT = 'left_out';
    /** There is no account, the person pays in another way. */
    public const NO_ACCOUNT = 'no_account';

    /**
     * @param string $status One of the constants above.
     * @param StoredFee $fee The open fee.
     * @param Account $account The account of the payer.
     * @param Debtor $debtor Name and address, the name is the holder of the account.
     * @param array<int,string> $issues Language keys of the reasons, or of warnings if the fee can be collected.
     * @param string $lastCollection Date of the last collection with this mandate, empty if it is unknown.
     */
    public function __construct(
        public readonly string $status,
        public readonly StoredFee $fee,
        public readonly Account $account,
        public readonly Debtor $debtor,
        public readonly array $issues,
        public readonly string $lastCollection
    ) {
    }

    /**
     * @return bool Returns true if the bank of the payer is outside of the European Economic Area.
     */
    public function needsAddress(): bool
    {
        return Iban::needsBic($this->account->iban);
    }
}
