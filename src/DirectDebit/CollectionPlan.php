<?php
/**
 ***********************************************************************************************
 * What a collection would contain
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\DirectDebit;


use AdmidioPlugin\Finance\Billing\StoredFee;
use AdmidioPlugin\Finance\Calculation\Decimal;
use DateTimeImmutable;

/**
 * Checks every open fee on its own. A problem of one payer never prevents the collection of the others.
 */
final class CollectionPlan
{
    /** A mandate expires if it was not used for this time. */
    private const EXPIRY = '+36 months';

    /**
     * @param string $dueDate The day on which the banks debit the accounts.
     * @param array<int,PlanEntry> $entries The entries by ID of the fee.
     */
    private function __construct(public readonly string $dueDate, public readonly array $entries)
    {
    }

    /**
     * Check open fees.
     * @param array<int,StoredFee> $fees The fees by ID. Paid and reserved ones are ignored.
     * @param array<int,Account> $accounts The accounts by user ID.
     * @param array<int,Debtor> $debtors Names and addresses by user ID.
     * @param array<string,int> $references Number of people by MandateReference::key().
     * @param array<string,string> $lastCollections Date of the last collection by MandateReference::key().
     * @param string $dueDate The day on which the banks debit the accounts.
     * @param string $today The current day.
     * @return self Returns the plan.
     */
    public static function create(array $fees, array $accounts, array $debtors, array $references, array $lastCollections, string $dueDate, string $today): self
    {
        $entries = array();
        foreach ($fees as $id => $fee) {
            if (!$fee->isOpen() || $fee->isReserved) {
                continue;
            }
            $account = $accounts[$fee->payerId ?? 0] ?? new Account();
            $debtor = $debtors[$fee->payerId ?? 0] ?? new Debtor('');

            $last = $account->reference === '' ? '' : max($lastCollections[MandateReference::key($account->reference)] ?? '', $account->originalReference === '' ? '' : ($lastCollections[MandateReference::key($account->originalReference)] ?? ''));
            $issues = $fee->payerId === null ? array('PLG_FINANCE_COLLECTION_NO_PERSON') : self::getIssues($account, $debtor, $references, $last, $dueDate, $today);
            $status = match (true) {
                $fee->payerId !== null && $account->isEmpty() => PlanEntry::NO_ACCOUNT,
                $issues !== array() => PlanEntry::LEFT_OUT,
                default => PlanEntry::READY
            };
            if ($status === PlanEntry::NO_ACCOUNT) {
                $issues = array();
            } elseif ($status === PlanEntry::READY && $last === '' && self::isExpired($account->date, $dueDate)) {
                // it may have been used in another program, so this is only a warning
                $issues[] = 'PLG_FINANCE_COLLECTION_LAST_UNKNOWN';
            }
            $entries[$id] = new PlanEntry($status, $fee, $account, $debtor, $issues, $last);
        }

        return new self($dueDate, $entries);
    }

    /**
     * @param string $status One of the constants of PlanEntry.
     * @return array<int,PlanEntry> Returns the entries with this status by ID of the fee.
     */
    public function getEntries(string $status): array
    {
        return array_filter($this->entries, static fn (PlanEntry $entry): bool => $entry->status === $status);
    }

    /**
     * @return string Returns a text that changes with everything that is shown or collected.
     */
    public function getFingerprint(): string
    {
        $data = array($this->dueDate);
        foreach ($this->entries as $id => $entry) {
            $data[] = array($id, $entry->status, Decimal::cents($entry->fee->getOpen()), $entry->fee->text, get_object_vars($entry->account), get_object_vars($entry->debtor), $entry->issues);
        }

        return hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
    }

    /**
     * @param Account $account The account.
     * @param Debtor $debtor Name and address.
     * @param array<string,int> $references Number of people by reference.
     * @param string $last Date of the last collection, empty if it is unknown.
     * @param string $dueDate The day on which the banks debit the accounts.
     * @param string $today The current day.
     * @return array<int,string> Returns the language keys of everything that prevents the collection.
     */
    private static function getIssues(Account $account, Debtor $debtor, array $references, string $last, string $dueDate, string $today): array
    {
        $issues = array_map(static fn (string $issue): string => 'PLG_FINANCE_ACCOUNT_' . $issue, $account->getIssues($today));
        if ($account->reference !== '' && ($references[MandateReference::key($account->reference)] ?? 0) > 1) {
            $issues[] = 'PLG_FINANCE_ACCOUNT_REFERENCE_USED';
        }
        if ($account->originalReference !== '' && !MandateReference::isValid($account->originalReference)) {
            $issues[] = 'PLG_FINANCE_COLLECTION_ORIGINAL_INVALID';
        }
        if ($last !== '' && self::isExpired($last, $dueDate)) {
            $issues[] = 'PLG_FINANCE_COLLECTION_EXPIRED';
        }
        if ($debtor->name === '') {
            $issues[] = 'PLG_FINANCE_COLLECTION_NAME_MISSING';
        }
        if (Iban::needsBic($account->iban) && !$debtor->hasAddress()) {
            $issues[] = 'PLG_FINANCE_COLLECTION_ADDRESS_MISSING';
        }

        return $issues;
    }

    /**
     * @param string $since The last use or the signature.
     * @param string $dueDate The day on which the banks debit the accounts.
     * @return bool Returns true if there are more than 36 months between both days.
     */
    private static function isExpired(string $since, string $dueDate): bool
    {
        return (new DateTimeImmutable($since))->modify(self::EXPIRY)->format('Y-m-d') < $dueDate;
    }
}
