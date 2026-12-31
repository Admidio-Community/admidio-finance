<?php
/**
 ***********************************************************************************************
 * Closing of a financial year in the cash book
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\Billing\FinancialYear;
use AdmidioPlugin\Finance\CashBook\CashAccount;
use AdmidioPlugin\Finance\CashBook\CashAudit;
use AdmidioPlugin\Finance\CashBook\CashEntry;
use AdmidioPlugin\Finance\CashBook\CashLabel;

/**
 * Closes a year whose months are closed. The balances at its end are written to the log, which is never changed. The next year
 * begins with them, because the balances of all accounts are calculated without a break.
 */
final class CashYearService
{
    /** The action in the log. */
    private const CLOSED = 'year_closed';

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param CashAccountService $accounts The accounts of the organization.
     * @param CashLabelService $labels Its categories.
     * @param CashEntryService $entries Its entries.
     * @param bool $isManager True if the current user manages the finances.
     */
    public function __construct(private readonly Database $db, private readonly CashAccountService $accounts, private readonly CashLabelService $labels, private readonly CashEntryService $entries, private readonly bool $isManager)
    {
    }

    /**
     * @param Database $db The database.
     * @param int $organizationId ID of the organization.
     * @return array<int,int> Returns the calendar years in which the closed financial years begin.
     * @throws Exception
     */
    public static function getClosedYears(Database $db, int $organizationId): array
    {
        return array_map('intval', $db->queryPrepared('SELECT DISTINCT fcg_year FROM ' . CashEntryService::TABLE_LOG . ' WHERE fcg_org_id = ? AND fcg_action = ?', array($organizationId, self::CLOSED))->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * Read how a year was closed.
     * @param int $year The calendar year in which it begins.
     * @return array{accounts:array<string,array{name:string,begin:int,end:int}>,auditors:string,hash:string,user:string,time:string}|null
     *         Returns the balances in cents by UUID of the account, the auditors, the last checksum, and who closed it when. Null if it is open.
     * @throws Exception
     */
    public function get(int $year): ?array
    {
        $row = $this->db->queryPrepared('SELECT * FROM ' . CashEntryService::TABLE_LOG . ' WHERE fcg_org_id = ? AND fcg_year = ? AND fcg_action = ? ORDER BY fcg_id LIMIT 1', array($this->accounts->organizationId, $year, self::CLOSED))->fetch();

        return $row === false ? null : json_decode((string)$row['fcg_text'], true, 512, JSON_THROW_ON_ERROR) + array('user' => (string)$row['fcg_user_name'], 'time' => substr((string)$row['fcg_timestamp_create'], 0, 19));
    }

    /**
     * Calculate the balances of a year.
     * @param FinancialYear $year The financial year.
     * @return array<string,array{name:string,begin:int,end:int}> Returns the balances in cents by UUID of the account.
     * @throws Exception
     */
    public function getBalances(FinancialYear $year): array
    {
        $before = (new \DateTimeImmutable($year->getBegin()))->modify('-1 day')->format('Y-m-d');
        $accounts = array_filter($this->accounts->getAll(), static fn (CashAccount $account): bool => $account->openingDate <= $year->getEnd());

        return array_map(fn (CashAccount $account): array => array(
            'name' => $account->name,
            'begin' => $this->entries->getBalance($account, $before),
            'end' => $this->entries->getBalance($account, $year->getEnd())
        ), array_column($accounts, null, 'uuid'));
    }

    /**
     * Find money that was collected for somebody else and not passed on until the end of a year, or the other way round.
     * @param FinancialYear $year The financial year.
     * @return array<string,int> Returns the rests in cents by name of the category.
     * @throws Exception
     */
    public function getTransits(FinancialYear $year): array
    {
        $names = array_map(static fn (CashLabel $label): string => $label->name, array_filter($this->labels->getAll(CashLabel::CATEGORY), static fn (CashLabel $label): bool => $label->kind === CashLabel::TRANSIT));
        $rests = array();
        foreach ($this->entries->getEntries('0001-01-01', $year->getEnd()) as $entry) {
            foreach ($entry->status === CashEntry::BOOKED && $entry->transfer === '' ? $entry->lines : array() as $line) {
                if (isset($names[$line->category])) {
                    $rests[$names[$line->category]] = ($rests[$names[$line->category]] ?? 0) + $line->cents;
                }
            }
        }

        return array_filter($rests);
    }

    /**
     * Close a year.
     * @param FinancialYear $year The financial year.
     * @param CashAudit|null $audit Its audit, null if the club does not use this module.
     * @param bool $isWithoutAudit True if the user confirms that there is no completed audit.
     * @return void
     * @throws Exception if months are open, the entries were changed or the audit is not completed
     */
    public function close(FinancialYear $year, ?CashAudit $audit, bool $isWithoutAudit): void
    {
        if (!$this->isManager) {
            throw new Exception('SYS_NO_RIGHTS');
        }
        $this->entries->begin();
        $check = $this->entries->check($year->year);
        if ($this->get($year->year) !== null) {
            throw new Exception('PLG_FINANCE_BOOKING_CHANGED');
        }
        if ($this->entries->getClosedUntil() < $year->getEnd()) {
            throw new Exception('PLG_FINANCE_AUDIT_NOT_CLOSED');
        }
        if ($check['problems'] !== array()) {
            throw new Exception(...$check['problems'][0]);
        }
        $result = $audit?->getResult() ?? array();
        if ($result === array() && !$isWithoutAudit) {
            throw new Exception('PLG_FINANCE_CASH_YEAR_AUDIT_MISSING');
        }
        $this->entries->log(self::CLOSED, '', array('accounts' => $this->getBalances($year), 'auditors' => (string)($result['auditors'] ?? ''), 'hash' => $check['hash']), $year->year);
        $this->db->endTransaction();
    }

    /**
     * Compare a closed year with what was written down when it was closed.
     * @param FinancialYear $year The financial year.
     * @return array<int,string> Returns the names of the accounts with other balances, or an empty text if only the checksum is different.
     * @throws Exception
     */
    public function getDifferences(FinancialYear $year): array
    {
        $closing = $this->get($year->year);
        if ($closing === null) {
            return array();
        }
        $balances = $this->getBalances($year);
        $names = array();
        foreach ($closing['accounts'] as $uuid => $account) {
            if (array_diff_assoc(array($account['begin'], $account['end']), array($balances[$uuid]['begin'] ?? null, $balances[$uuid]['end'] ?? null)) !== array()) {
                $names[] = $account['name'];
            }
        }

        return $names === array() && $closing['hash'] !== $this->entries->check($year->year)['hash'] ? array('') : $names;
    }
}
