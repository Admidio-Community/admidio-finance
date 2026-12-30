<?php
/**
 ***********************************************************************************************
 * Audit of the cash book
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
use AdmidioPlugin\Finance\CashBook\CashAudit;
use AdmidioPlugin\Finance\CashBook\CashEntry;

/**
 * The treasurer releases a year whose months are closed. The auditors check its entries and ask questions, but they can not
 * change an entry. All events are lines of the log of the cash book, which is never changed.
 */
final class CashAuditService
{
    private const TEXT_LENGTH = 1000;

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId ID of the organization.
     * @param CashEntryService $entries The entries, which also know the rights of the current user.
     * @param CashYearService $years Knows which years are closed.
     * @param bool $isManager True if the current user manages the finances.
     * @param bool $isAuditor True if the current user is an auditor.
     */
    public function __construct(private readonly Database $db, private readonly int $organizationId, private readonly CashEntryService $entries, public readonly CashYearService $years, public readonly bool $isManager, public readonly bool $isAuditor)
    {
    }

    /**
     * @param Database $db The database.
     * @param int $organizationId ID of the organization.
     * @return array<int,int> Returns the years that the auditors may see, the latest first.
     * @throws Exception
     */
    public static function getVisibleYears(Database $db, int $organizationId): array
    {
        $states = array();
        $statement = $db->queryPrepared('SELECT fcg_year, fcg_action FROM ' . CashEntryService::TABLE_LOG . ' WHERE fcg_org_id = ? AND fcg_action IN (?, ?, ?) ORDER BY fcg_id', array($organizationId, CashAudit::RELEASED, CashAudit::WITHDRAWN, CashAudit::COMPLETED));
        while ($row = $statement->fetch()) {
            $states[(int)$row['fcg_year']] = (string)$row['fcg_action'];
        }
        $years = array_keys(array_filter($states, static fn (string $state): bool => $state !== CashAudit::WITHDRAWN));
        rsort($years);

        return $years;
    }

    /**
     * @param int $year The calendar year in which the financial year begins.
     * @return CashAudit Returns its audit.
     * @throws Exception
     */
    public function get(int $year): CashAudit
    {
        $events = array();
        $statement = $this->db->queryPrepared('SELECT * FROM ' . CashEntryService::TABLE_LOG . ' WHERE fcg_org_id = ? AND (fcg_year = ? AND fcg_action LIKE ? OR fcg_action IN (?, ?) AND fcg_entry_uuid IN (SELECT fce_uuid FROM ' . CashEntryService::TABLE . ' WHERE fce_org_id = ? AND fce_year = ?)) ORDER BY fcg_id', array($this->organizationId, $year, 'audit%', CashAudit::ATTACHED, CashAudit::CANCELLED, $this->organizationId, $year));
        while ($row = $statement->fetch()) {
            $events[] = array('action' => (string)$row['fcg_action'], 'entry' => (string)$row['fcg_entry_uuid'], 'text' => (string)$row['fcg_text'], 'user' => (string)$row['fcg_user_name'], 'time' => substr((string)$row['fcg_timestamp_create'], 0, 19));
        }

        return new CashAudit($year, $events);
    }

    /**
     * Let the auditors see a year.
     * @param FinancialYear $year The financial year.
     * @return void
     * @throws Exception if its months are not closed or it was released before
     */
    public function release(FinancialYear $year): void
    {
        $this->change($year->year, $this->isManager, function (CashAudit $audit) use ($year): void {
            if ($audit->isVisible()) {
                throw new Exception('PLG_FINANCE_BOOKING_CHANGED');
            }
            if ($this->entries->getClosedUntil() < $year->getEnd()) {
                throw new Exception('PLG_FINANCE_AUDIT_NOT_CLOSED');
            }
            $this->entries->log(CashAudit::RELEASED, '', '', $year->year);
        });
    }

    /**
     * Take the release back. What the auditors did stays.
     * @param int $year The year.
     * @return void
     * @throws Exception if the auditors do not work on it
     */
    public function withdraw(int $year): void
    {
        $this->change($year, $this->isManager, fn () => $this->entries->log(CashAudit::WITHDRAWN, '', '', $year), true);
    }

    /**
     * Continue an audit that was completed too early.
     * @param int $year The year.
     * @return void
     * @throws Exception if it is not completed
     */
    public function reopen(int $year): void
    {
        $this->change($year, $this->isAuditor, function (CashAudit $audit) use ($year): void {
            if ($audit->status !== CashAudit::COMPLETED) {
                throw new Exception('PLG_FINANCE_BOOKING_CHANGED');
            }
            $this->entries->log(CashAudit::RELEASED, '', '', $year);
        });
    }

    /**
     * Complete the audit.
     * @param int $year The year.
     * @param array<string,mixed> $values The values auditors, notes and sample, which confirms that not all entries were checked.
     * @return void
     * @throws Exception if a question is not settled, the auditors are missing or the sample is not confirmed
     */
    public function complete(int $year, array $values): void
    {
        $this->change($year, $this->isAuditor, function (CashAudit $audit) use ($year, $values): void {
            if ($audit->countQuestions() > 0) {
                throw new Exception('PLG_FINANCE_AUDIT_QUESTIONS_OPEN');
            }
            $entries = $this->entries->getEntriesOfYear($year);
            $checked = count(array_filter($entries, static fn (CashEntry $entry): bool => $audit->isChecked($entry->uuid)));
            if ($checked < count($entries) && empty($values['sample'])) {
                throw new Exception('PLG_FINANCE_AUDIT_SAMPLE_MISSING');
            }
            $this->entries->log(CashAudit::COMPLETED, '', array(
                'auditors' => self::text($values, 'auditors', 'PLG_FINANCE_AUDIT_AUDITORS'),
                'notes' => self::text($values, 'notes', 'PLG_FINANCE_AUDIT_NOTES', false),
                'checked' => $checked,
                'total' => count($entries),
                'hash' => $this->entries->check($year)['hash']
            ), $year);
        }, true);
    }

    /**
     * Mark an entry as checked, or take that back.
     * @param string $uuid UUID of the entry.
     * @param bool $isChecked True if it was checked.
     * @return string Returns the UUID of the next entry that was not checked, empty if there is none.
     * @throws Exception if the audit is not open
     */
    public function check(string $uuid, bool $isChecked): string
    {
        $entry = $this->entries->get($uuid);
        $this->change($entry->year, $this->isAuditor, function (CashAudit $audit) use ($entry, $isChecked): void {
            if ($audit->isChecked($entry->uuid) !== $isChecked) {
                $this->entries->log($isChecked ? CashAudit::CHECKED : CashAudit::UNCHECKED, $entry->uuid, '', $entry->year);
            }
        }, true);
        $audit = $this->get($entry->year);
        $open = array_column(array_filter($this->entries->getEntriesOfYear($entry->year), static fn (CashEntry $other): bool => !$audit->isChecked($other->uuid)), 'uuid', 'number');

        // the entries after this one first, then those that were left out
        return array_values(array_filter($open, static fn (int $number): bool => $number > $entry->number, ARRAY_FILTER_USE_KEY))[0] ?? array_values($open)[0] ?? '';
    }

    /**
     * Ask the treasurer about an entry.
     * @param string $uuid UUID of the entry.
     * @param array<string,mixed> $values The value text.
     * @return void
     * @throws Exception if the text is missing or the audit is not open
     */
    public function ask(string $uuid, array $values): void
    {
        $this->write($uuid, CashAudit::QUESTION, $this->isAuditor, self::text($values, 'text', 'PLG_FINANCE_AUDIT_QUESTION'));
    }

    /**
     * Answer a question.
     * @param string $uuid UUID of the entry.
     * @param array<string,mixed> $values The value text.
     * @return void
     * @throws Exception if the text is missing or there is no question
     */
    public function answer(string $uuid, array $values): void
    {
        $this->write($uuid, CashAudit::ANSWER, $this->entries->canBook($this->entries->get($uuid)), self::text($values, 'text', 'PLG_FINANCE_AUDIT_ANSWER'));
    }

    /**
     * Settle a question.
     * @param string $uuid UUID of the entry.
     * @return void
     * @throws Exception if there is no question
     */
    public function settle(string $uuid): void
    {
        $this->write($uuid, CashAudit::SETTLED, $this->isAuditor, '');
    }

    /**
     * @param int $year The year.
     * @return int Returns how many entries of it the current user has booked. Nobody should audit their own work.
     * @throws Exception
     */
    public function countOwn(int $year): int
    {
        return (int)$this->db->queryPrepared('SELECT COUNT(*) FROM ' . CashEntryService::TABLE_LOG . ' WHERE fcg_org_id = ? AND fcg_year = ? AND fcg_action = ? AND fcg_usr_id_create = ?', array($this->organizationId, $year, 'booked', BillingService::userId()))->fetchColumn();
    }

    /**
     * @param string $uuid UUID of the entry.
     * @param string $action The event.
     * @param bool $isAllowed True if the user may do it.
     * @param string $text Its text.
     * @return void
     * @throws Exception if there is no question to answer or to settle
     */
    private function write(string $uuid, string $action, bool $isAllowed, string $text): void
    {
        $entry = $this->entries->get($uuid);
        $this->change($entry->year, $isAllowed, function (CashAudit $audit) use ($entry, $action, $text): void {
            if ($action !== CashAudit::QUESTION && $audit->getQuestion($entry->uuid) === '') {
                throw new Exception('PLG_FINANCE_BOOKING_CHANGED');
            }
            $this->entries->log($action, $entry->uuid, $text, $entry->year);
        }, true);
    }

    /**
     * Do something while nobody else changes the audit.
     * @param int $year The year.
     * @param bool $isAllowed True if the user may do it.
     * @param callable(CashAudit):void $action Gets the current audit.
     * @param bool $needsOpen True if the auditors have to be at work.
     * @return void
     * @throws Exception if it is not allowed
     */
    private function change(int $year, bool $isAllowed, callable $action, bool $needsOpen = false): void
    {
        if (!$isAllowed) {
            throw new Exception('SYS_NO_RIGHTS');
        }
        $this->entries->begin();
        if ($this->years->get($year) !== null) {
            throw new Exception('PLG_FINANCE_CASH_YEAR_IS_CLOSED');
        }
        $audit = $this->get($year);
        if ($needsOpen && !$audit->isOpen()) {
            throw new Exception('PLG_FINANCE_BOOKING_CHANGED');
        }
        $action($audit);
        $this->db->endTransaction();
    }

    /**
     * @param array<string,mixed> $values The values of the form.
     * @param string $name Name of the value.
     * @param string $label ID of the text that names it.
     * @param bool $isRequired True if it must not be empty.
     * @return string Returns the text.
     * @throws Exception if it is missing or too long
     */
    private static function text(array $values, string $name, string $label, bool $isRequired = true): string
    {
        global $gL10n;

        $text = is_string($values[$name] ?? null) ? trim(strip_tags($values[$name])) : '';
        if ($isRequired && $text === '') {
            throw new Exception('SYS_FIELD_EMPTY', array($gL10n->get($label)));
        }
        if (mb_strlen($text) > self::TEXT_LENGTH) {
            throw new Exception('SYS_FIELD_INVALID_INPUT', array($gL10n->get($label)));
        }

        return $text;
    }
}
