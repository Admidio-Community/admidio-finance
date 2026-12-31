<?php
/**
 ***********************************************************************************************
 * Opening closed months of the cash book again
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
use AdmidioPlugin\Finance\CashBook\Settlement;

/**
 * Lets an administrator open closed months again, so that a forgotten entry can be added on its own day. What was final stays
 * final. Whatever somebody else already relies on can not be opened.
 */
final class CashReopenService
{
    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId ID of the organization.
     * @param CashEntryService $entries Its entries.
     * @param CashSettlementService $settlements What it has reported to its parent organization.
     * @param int $firstMonth The month with which the financial year begins.
     * @param bool $isAdministrator True if the current user is an administrator.
     */
    public function __construct(private readonly Database $db, private readonly int $organizationId, private readonly CashEntryService $entries, private readonly CashSettlementService $settlements, private readonly int $firstMonth, public readonly bool $isAdministrator)
    {
    }

    /**
     * Open a month and all closed months after it. The balances of the later months depend on it.
     * @param string $month The first month (Y-m).
     * @param string $reason Why it is necessary.
     * @return void
     * @throws Exception if it is not allowed, the reason is missing or something depends on these months
     */
    public function open(string $month, string $reason): void
    {
        global $gL10n;

        if (!$this->isAdministrator) {
            throw new Exception('SYS_NO_RIGHTS');
        }
        $begin = AssociationMemberService::date(array('month' => $month . '-01'), 'month', 'SYS_MONTH');
        $reason = AssociationService::text(array('reason' => strip_tags($reason)), 'reason', CashEntryService::REASON_LENGTH, 'PLG_FINANCE_REOPEN_REASON');
        if ($reason === '') {
            throw new Exception('SYS_FIELD_EMPTY', array($gL10n->get('PLG_FINANCE_REOPEN_REASON')));
        }
        $this->entries->begin();
        if ($begin > $this->entries->getClosedUntil()) {
            throw new Exception('SYS_FIELD_INVALID_INPUT', array($gL10n->get('SYS_MONTH')));
        }
        $lock = $this->getLock();
        if ($begin <= $lock['end']) {
            throw new Exception($lock['reason']);
        }
        $this->entries->log(CashEntryService::REOPENED, '', array(
            'from' => $begin,
            'until' => (new \DateTimeImmutable($begin))->modify('-1 day')->format('Y-m-d'),
            'reason' => $reason
        ));
        $this->db->endTransaction();
    }

    /**
     * Find out which months have to stay closed.
     * @return array{end:string,reason:string} Returns the last day (Y-m-d) that must not be opened and the ID of the text that
     *         explains it. Both are empty if everything can be opened.
     * @throws Exception
     */
    public function getLock(): array
    {
        $locks = array();
        foreach (CashYearService::getClosedYears($this->db, $this->organizationId) as $year) {
            $locks[] = array('end' => (new FinancialYear($year, $this->firstMonth))->getEnd(), 'reason' => 'PLG_FINANCE_CASH_YEAR_IS_CLOSED');
        }
        foreach (CashAuditService::getVisibleYears($this->db, $this->organizationId) as $year) {
            $locks[] = array('end' => (new FinancialYear($year, $this->firstMonth))->getEnd(), 'reason' => 'PLG_FINANCE_REOPEN_AUDIT');
        }
        foreach ($this->settlements->getAll(array($this->organizationId)) as $settlement) {
            if ($settlement->status !== Settlement::RETURNED) {
                $locks[] = array('end' => $settlement->end, 'reason' => $settlement->status === Settlement::OPEN ? 'PLG_FINANCE_REOPEN_SETTLEMENT_OPEN' : 'PLG_FINANCE_REOPEN_SETTLEMENT');
            }
        }
        $last = array('end' => '', 'reason' => '');
        foreach ($locks as $lock) {
            // a closed year is named before its audit
            if ($lock['end'] > $last['end']) {
                $last = $lock;
            }
        }

        return $last;
    }

    /**
     * @return array<int,array{from:string,reason:string,user:string,time:string}> Returns when months were opened again, the latest
     *         first. "from" is the first day (Y-m-d).
     * @throws Exception
     */
    public function getHistory(): array
    {
        $statement = $this->db->queryPrepared('SELECT * FROM ' . CashEntryService::TABLE_LOG . ' WHERE fcg_org_id = ? AND fcg_action = ? ORDER BY fcg_id DESC', array($this->organizationId, CashEntryService::REOPENED));

        return array_map(static function (array $row): array {
            $values = json_decode((string)$row['fcg_text'], true, 512, JSON_THROW_ON_ERROR);

            return array('from' => (string)$values['from'], 'reason' => (string)$values['reason'], 'user' => (string)$row['fcg_user_name'], 'time' => substr((string)$row['fcg_timestamp_create'], 0, 19));
        }, $statement->fetchAll());
    }
}
