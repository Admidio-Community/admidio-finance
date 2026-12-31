<?php
/**
 ***********************************************************************************************
 * The entries of the cash book in the database
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Entity\Entity;
use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\Billing\FinancialYear;
use AdmidioPlugin\Finance\Calculation\Decimal;
use AdmidioPlugin\Finance\CashBook\CashAccount;
use AdmidioPlugin\Finance\CashBook\CashEntry;
use AdmidioPlugin\Finance\CashBook\CashItem;
use AdmidioPlugin\Finance\CashBook\CashLabel;
use AdmidioPlugin\Finance\CashBook\CashLine;
use AdmidioPlugin\Finance\CashBook\CashReceipt;
use InvalidArgumentException;
use Ramsey\Uuid\Uuid;

/**
 * Reads, books and cancels entries. Nothing that has a number is ever deleted, and nothing that is final is ever changed.
 */
final class CashEntryService
{
    public const TABLE = TABLE_PREFIX . '_finance_cash_entries';
    public const TABLE_LINES = TABLE_PREFIX . '_finance_cash_lines';
    public const TABLE_LOG = TABLE_PREFIX . '_finance_cash_log';
    /** Most parts of an entry. */
    public const MAXIMUM_LINES = 6;
    /** The actions in the log that decide which months are closed. */
    public const CLOSED = 'closed';
    public const REOPENED = 'reopened';
    /** Longest reason for a cancellation. */
    public const REASON_LENGTH = 250;

    private readonly CashNumberService $numbers;

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param CashAccountService $accounts The accounts of the organization.
     * @param CashLabelService $labels Its cost centers and categories.
     * @param CashReceiptService $receipts The files of its receipts.
     * @param array<int,bool> $rights The accounts that the current user may see by ID, true if the user may also book.
     * @param int $firstMonth The month with which the financial year begins.
     * @param bool $isFinalAtOnce True if an entry is final as soon as it is booked, false if this happens when the month is closed.
     * @param string $userName Name of the current user, which stays in the entries when the user is deleted.
     * @param array<int,int> $auditYears Financial years of which the user may see all entries as an auditor.
     */
    public function __construct(
        private readonly Database $db,
        private readonly CashAccountService $accounts,
        private readonly CashLabelService $labels,
        private readonly CashReceiptService $receipts,
        public readonly array $rights,
        private readonly int $firstMonth,
        public readonly bool $isFinalAtOnce,
        public readonly string $userName,
        private readonly array $auditYears = array()
    ) {
        $this->numbers = new CashNumberService($db, $accounts->organizationId, $labels);
    }

    /**
     * @param int $itemId ID of an open item.
     * @return array<int,CashEntry> Returns the entries that belong to it, the latest first.
     * @throws Exception
     */
    public function getEntriesOfItem(int $itemId): array
    {
        return $this->read('fce_fit_id = ?', array($itemId), 'fce_date DESC, fce_id DESC');
    }

    /**
     * Connect an entry with an open item. This is only a note and changes nothing in the entry itself.
     * @param CashEntry $entry The entry.
     * @param int|null $itemId ID of the item, null to remove the connection.
     * @return void
     * @throws Exception if the current user may not book in the account
     */
    public function setItem(CashEntry $entry, ?int $itemId): void
    {
        $this->requireRight($entry->accountId);
        $this->db->queryPrepared('UPDATE ' . self::TABLE . ' SET fce_fit_id = ? WHERE fce_id = ?', array($itemId, $entry->id));
    }

    /**
     * @return string Returns the subquery with what was booked for the open item with the ID fit_id. Its parameter is CashEntry::BOOKED.
     */
    public static function getPaidSql(): string
    {
        return '(SELECT SUM(fce_amount) FROM ' . self::TABLE . ' AS fce WHERE fce_fit_id = fit_id AND fce_status = ? AND NOT EXISTS (SELECT 1 FROM ' . self::TABLE . ' AS second WHERE second.fce_fce_id_cancels = fce.fce_id))';
    }

    /**
     * @param CashEntry $entry An entry.
     * @return array<string,mixed>|null Returns fit_status, fit_amount and paid of the expense that it refunds, null for none.
     * @throws Exception
     */
    private function getExpense(CashEntry $entry): ?array
    {
        return $this->db->queryPrepared('SELECT fit_status, fit_amount, ' . self::getPaidSql() . ' AS paid FROM ' . CashItemService::TABLE . ' WHERE fit_kind = ? AND fit_id = (SELECT linked.fce_fit_id FROM ' . self::TABLE . ' AS linked WHERE linked.fce_id = ?)', array(CashEntry::BOOKED, CashItem::EXPENSE, $entry->id))->fetch() ?: null;
    }

    /**
     * What was confirmed for the tax office must not change behind its back.
     * @param CashEntry $entry An entry.
     * @return void
     * @throws Exception if there is a valid certificate about it
     */
    private function requireNoCertificate(CashEntry $entry): void
    {
        if ($this->db->queryPrepared('SELECT fce_fdn_id FROM ' . self::TABLE . ' WHERE fce_id = ?', array($entry->id))->fetchColumn()) {
            throw new Exception('PLG_FINANCE_DONATION_LOCKED');
        }
    }

    /**
     * Refuse to refund more than somebody has approved.
     * @param CashEntry $entry An entry that was just booked.
     * @return void
     * @throws Exception if it refunds an expense that was not approved
     */
    private function requireApproval(CashEntry $entry): void
    {
        $expense = $this->getExpense($entry);
        if ($expense !== null && ($expense['fit_status'] !== CashItem::OPEN || -Decimal::cents((float)$expense['paid']) > Decimal::cents((float)$expense['fit_amount']))) {
            throw new Exception('PLG_FINANCE_EXPENSE_NOT_APPROVED');
        }
    }

    /**
     * Read the entries of the accounts that the user may see.
     * @param string $begin First day (Y-m-d).
     * @param string $end Last day (Y-m-d).
     * @param int $accountId ID of an account, 0 for all.
     * @return array<int,CashEntry> Returns the entries, the latest first.
     * @throws Exception
     */
    public function getEntries(string $begin, string $end, int $accountId = 0): array
    {
        $ids = array_values(array_filter(array_keys($this->rights), static fn (int $id): bool => $accountId === 0 || $id === $accountId));

        return $ids === array() ? array() : $this->read(
            'fce_date BETWEEN ? AND ? AND fce_fca_id IN (' . Database::getQmForValues($ids) . ')',
            array_merge(array($begin, $end), $ids),
            // drafts first, they still need something
            'CASE WHEN fce_number IS NULL THEN 0 ELSE 1 END, fce_date DESC, fce_year DESC, fce_number DESC, fce_id DESC'
        );
    }

    /**
     * @param string $uuid UUID of an entry.
     * @return CashEntry Returns the entry.
     * @throws Exception if it does not exist or the user may not see its account
     */
    public function get(string $uuid): CashEntry
    {
        $entry = $this->read('fce_uuid = ?', array($uuid), 'fce_id')[0] ?? null;
        if ($entry === null || !$this->isVisible($entry)) {
            throw new Exception('PLG_FINANCE_BOOKING_GONE');
        }

        return $entry;
    }

    /**
     * Read all entries of a financial year in the order of their numbers, for the audit.
     * @param int $year The calendar year in which it begins.
     * @return array<int,CashEntry> Returns the entries that the user may see.
     * @throws Exception
     */
    public function getEntriesOfYear(int $year): array
    {
        return array_values(array_filter($this->read('fce_year = ?', array($year), 'fce_number'), $this->isVisible(...)));
    }

    /**
     * @param CashEntry $entry An entry.
     * @return bool Returns true if the current user may see its account or audits its year.
     */
    public function isVisible(CashEntry $entry): bool
    {
        return isset($this->rights[$entry->accountId]) || in_array($entry->year, $this->auditYears, true);
    }

    /**
     * @param CashEntry $entry An entry.
     * @return bool Returns true if the current user may change something about it.
     */
    public function canBook(CashEntry $entry): bool
    {
        return $this->rights[$entry->accountId] ?? false;
    }

    /**
     * @param CashEntry $entry An entry.
     * @return bool Returns true if its values may still be changed.
     * @throws Exception
     */
    public function isEditable(CashEntry $entry): bool
    {
        return $this->canBook($entry) && !$entry->isFinal() && ($entry->status === CashEntry::DRAFT || $entry->status === CashEntry::BOOKED && $entry->date > $this->getClosedUntil());
    }

    /**
     * Calculate what is in an account at the end of a day. Drafts and cancelled numbers do not count.
     * @param CashAccount $account The account.
     * @param string $date The day (Y-m-d).
     * @return int Returns the balance in cents.
     * @throws Exception
     */
    public function getBalance(CashAccount $account, string $date = '9999-12-31'): int
    {
        return Decimal::cents($account->opening) + Decimal::cents((float)$this->db->queryPrepared('SELECT SUM(fce_amount) FROM ' . self::TABLE . ' WHERE fce_fca_id = ? AND fce_status = ? AND fce_date <= ?', array($account->id, CashEntry::BOOKED, $date))->fetchColumn());
    }

    /**
     * @return string Returns the last day (Y-m-d) of the months that are closed, empty if there is none.
     * @throws Exception
     */
    public function getClosedUntil(): string
    {
        $row = $this->db->queryPrepared('SELECT fcg_action, fcg_text FROM ' . self::TABLE_LOG . ' WHERE fcg_org_id = ? AND fcg_action IN (?, ?) ORDER BY fcg_id DESC LIMIT 1', array($this->accounts->organizationId, self::CLOSED, self::REOPENED))->fetch();
        if ($row === false) {
            return '';
        }

        return $row['fcg_action'] === self::CLOSED ? (string)$row['fcg_text'] : (string)json_decode((string)$row['fcg_text'], true, 512, JSON_THROW_ON_ERROR)['until'];
    }

    /**
     * @return string Returns the last day (Y-m-d) that was ever closed, also if its month was opened again. Empty if there is none.
     * @throws Exception
     */
    public function getOnceClosedUntil(): string
    {
        return (string)$this->db->queryPrepared('SELECT MAX(fcg_text) FROM ' . self::TABLE_LOG . ' WHERE fcg_org_id = ? AND fcg_action = ?', array($this->accounts->organizationId, self::CLOSED))->fetchColumn();
    }

    /**
     * Create a draft, or change a draft or a booked entry that is not final.
     * @param string $uuid UUID of the entry, empty for a new one.
     * @param array<string,mixed> $values The values account (UUID), date, direction ("in" or "out"), amount, partner, purpose, no_receipt and
     *        line_amount_, line_center_, line_category_ and line_text_ with the numbers from 1. The value new_uuid can contain the
     *        UUID of a new entry, so that a form that is sent twice is noticed. The value book gives a draft its number at once.
     * @param array<string,string> $files Names of new receipts by the paths of their files.
     * @return string Returns the UUID.
     * @throws Exception if a value is wrong or the entry must not be changed
     */
    public function save(string $uuid, array $values, array $files = array()): string
    {
        $account = $this->accounts->get((string)($values['account'] ?? ''));
        $this->requireRight($account->id);
        $date = AssociationMemberService::date($values, 'date', 'SYS_DATE');
        if ($date === '') {
            throw self::error('SYS_FIELD_EMPTY', 'SYS_DATE');
        }
        $lines = $this->readLines($values);
        $partner = AssociationService::text($values, 'partner', 200, 'PLG_FINANCE_BOOKING_PARTNER');
        $purpose = AssociationService::text($values, 'purpose', 500, 'PLG_FINANCE_BOOKING_PURPOSE');
        $noReceipt = AssociationService::text($values, 'no_receipt', 200, 'PLG_FINANCE_BOOKING_NO_RECEIPT');

        $this->begin();
        $old = $uuid === '' ? null : $this->get($uuid);
        if ($old !== null && !$this->isEditable($old)) {
            throw new Exception($this->canBook($old) ? 'PLG_FINANCE_BOOKING_FINAL' : 'SYS_NO_RIGHTS');
        }
        if ($old !== null && $old->isConnected()) {
            throw new Exception('PLG_FINANCE_BOOKING_CONNECTED');
        }
        if ($old !== null) {
            $this->requireNoCertificate($old);
        }
        $new = $this->write($old, $account, $date, $partner, $purpose, $lines, $old === null ? $this->readNewUuid($values) : '', $noReceipt);
        $this->addReceipts($new, $files);
        if ($new->status === CashEntry::BOOKED) {
            $this->requireComplete($new, $account);
            if ($this->getYear($new->date) !== $new->year) {
                throw new Exception('PLG_FINANCE_BOOKING_OTHER_YEAR');
            }
            $this->numberReceipts($new, $new->year, $old->lines);
            $this->requireApproval($new);
            $new = $this->get($new->uuid);
            // the money may have been in another account before
            $this->requireCash($account, $new->date);
            $before = $this->accounts->getAll()[$old->accountId];
            $this->requireCash($before, $old->date);
            if ($old->accountId !== $new->accountId || $old->cents !== $new->cents) {
                $this->releaseMovement($old);
            }
            $changes = $this->compare($old, $new);
            if ($changes !== array()) {
                $this->log('changed', $new->uuid, $changes);
            }
        } elseif (!empty($values['book'])) {
            $this->book($new->uuid);
        }
        $this->db->endTransaction();

        return $new->uuid;
    }

    /**
     * Move money between two accounts. Both sides are booked at once, so the money is never lost in between.
     * @param array<string,mixed> $values The values from and to (UUIDs of the accounts), amount, date, date_to (when the money
     *        arrived, if that was later), purpose and new_uuid.
     * @return string Returns the UUID of the side that spends the money.
     * @throws Exception if a value is wrong or the user may not book in both accounts
     */
    public function transfer(array $values): string
    {
        global $gL10n;

        $from = $this->accounts->get((string)($values['from'] ?? ''));
        $to = $this->accounts->get((string)($values['to'] ?? ''));
        $this->requireRight($from->id);
        $this->requireRight($to->id);
        if ($from->id === $to->id) {
            throw new Exception('PLG_FINANCE_TRANSFER_SAME');
        }
        $cents = self::readAmount($values, 'amount');
        if ($cents === null || $cents <= 0) {
            throw self::error($cents === null ? 'SYS_FIELD_EMPTY' : 'PLG_FINANCE_INVALID_AMOUNT', 'PLG_FINANCE_EXPORT_AMOUNT');
        }
        $date = AssociationMemberService::date($values, 'date', 'SYS_DATE');
        $arrival = AssociationMemberService::date($values, 'date_to', 'PLG_FINANCE_TRANSFER_ARRIVAL');
        $arrival = $arrival === '' ? $date : $arrival;
        if ($date === '' || $arrival < $date) {
            throw $date === '' ? self::error('SYS_FIELD_EMPTY', 'SYS_DATE') : self::error('SYS_FIELD_INVALID_INPUT', 'PLG_FINANCE_TRANSFER_ARRIVAL');
        }
        $purpose = AssociationService::text($values, 'purpose', 500, 'PLG_FINANCE_BOOKING_PURPOSE');
        $purpose = $purpose === '' ? $gL10n->get('PLG_FINANCE_TRANSFER') : $purpose;

        $this->begin();
        $newUuid = $this->readNewUuid($values);
        $transfer = (string)Uuid::uuid4();
        $first = $this->write(null, $from, $date, $to->name, $purpose, array(new CashLine(-$cents)), $newUuid, '', $transfer);
        $second = $this->write(null, $to, $arrival, $from->name, $purpose, array(new CashLine($cents)), '', '', $transfer);
        $this->book($first->uuid);
        $this->book($second->uuid);
        $this->db->endTransaction();

        return $first->uuid;
    }

    /**
     * @param CashEntry $entry One side of a transfer.
     * @return CashEntry|null Returns the other side, null for other entries or if the user may not see its account.
     * @throws Exception
     */
    public function getOtherSide(CashEntry $entry): ?CashEntry
    {
        foreach ($this->getSides($entry) as $side) {
            if ($side->uuid !== $entry->uuid && isset($this->rights[$side->accountId])) {
                return $side;
            }
        }

        return null;
    }

    /**
     * Compare a cash box with the cash book. A difference is booked.
     * @param string $accountUuid UUID of the cash box.
     * @param array<string,mixed> $values The values amount (what was counted), expected (the balance in cents that the user has seen),
     *        category and center for a difference, and note.
     * @return string Returns the UUID of the entry with the difference, empty if there is none.
     * @throws Exception if a value is wrong or somebody has booked in the meantime
     */
    public function count(string $accountUuid, array $values): string
    {
        global $gL10n;

        $account = $this->accounts->get($accountUuid);
        $this->requireRight($account->id);
        $counted = self::readAmount($values, 'amount');
        if ($account->kind !== CashAccount::CASH || $counted === null || $counted < 0) {
            throw self::error($counted === null ? 'SYS_FIELD_EMPTY' : 'PLG_FINANCE_INVALID_AMOUNT', 'PLG_FINANCE_COUNT_AMOUNT');
        }
        $category = $this->labels->find($values, 'category', CashLabel::CATEGORY)->uuid ?? '';
        $center = $this->labels->find($values, 'center', CashLabel::CENTER)->uuid ?? '';
        $note = AssociationService::text($values, 'note', 200, 'PLG_FINANCE_PAYMENT_NOTE');

        $this->begin();
        $expected = $this->getBalance($account);
        if ((string)$expected !== (string)($values['expected'] ?? '')) {
            throw new Exception('PLG_FINANCE_COUNT_OUTDATED');
        }
        $uuid = '';
        if ($counted !== $expected) {
            $name = $gL10n->get('PLG_FINANCE_COUNT');
            $uuid = $this->write(null, $account, DATE_NOW, '', $gL10n->get('PLG_FINANCE_COUNT_DIFFERENCE') . ($note === '' ? '' : ': ' . $note), array(new CashLine($counted - $expected, $center, $category)), '', $name)->uuid;
            $this->book($uuid);
        }
        $this->log('counted', $uuid, array('account' => $account->uuid, 'expected' => $expected, 'counted' => $counted, 'note' => $note));
        $this->db->endTransaction();

        return $uuid;
    }

    /**
     * @param CashAccount $account A cash box.
     * @return array<int,array{expected:int,counted:int,note:string,entry:string,user:string,time:string}> Returns when it was counted, the
     *         latest first. The amounts are in cents, "entry" is the UUID of the entry with the difference.
     * @throws Exception
     */
    public function getCounts(CashAccount $account): array
    {
        $counts = array();
        $statement = $this->db->queryPrepared('SELECT * FROM ' . self::TABLE_LOG . ' WHERE fcg_org_id = ? AND fcg_action = ? ORDER BY fcg_id DESC', array($this->accounts->organizationId, 'counted'));
        while ($row = $statement->fetch()) {
            $values = json_decode((string)$row['fcg_text'], true);
            if (($values['account'] ?? '') === $account->uuid) {
                $counts[] = array('expected' => (int)$values['expected'], 'counted' => (int)$values['counted'], 'note' => (string)$values['note'], 'entry' => (string)$row['fcg_entry_uuid'], 'user' => (string)$row['fcg_user_name'], 'time' => substr((string)$row['fcg_timestamp_create'], 0, 19));
            }
        }

        return $counts;
    }

    /**
     * Give a draft the next number. Depending on the setting it is final then.
     * @param string $uuid UUID of the draft.
     * @return void
     * @throws Exception if something is missing or the entry was booked already
     */
    public function book(string $uuid): void
    {
        $this->begin();
        $entry = $this->get($uuid);
        $this->requireRight($entry->accountId);
        if ($entry->status !== CashEntry::DRAFT) {
            throw new Exception('PLG_FINANCE_BOOKING_CHANGED');
        }
        $account = $this->accounts->getAll()[$entry->accountId];
        $this->requireComplete($entry, $account);
        if ($account->isHidden) {
            throw new Exception('PLG_FINANCE_BOOKING_HIDDEN_ACCOUNT');
        }
        $this->number($entry);
        $this->requireCash($account, $entry->date);
        $this->requireApproval($entry);
        if ($this->isFinalAtOnce) {
            $this->finish($uuid);
        }
        $this->db->endTransaction();
    }

    /**
     * Write an entry and give it a number at once.
     * @param CashAccount $account The account.
     * @param string $date Day of the payment (Y-m-d).
     * @param string $partner Who paid or received the money.
     * @param string $purpose What it was for.
     * @param array<int,CashLine> $lines The parts.
     * @param string $noReceipt Why no receipt is necessary.
     * @return CashEntry Returns the entry.
     * @throws Exception if something is missing or the day is not allowed
     */
    public function add(CashAccount $account, string $date, string $partner, string $purpose, array $lines, string $noReceipt): CashEntry
    {
        $this->begin();
        $entry = $this->write(null, $account, $date, mb_substr($partner, 0, 200), mb_substr($purpose, 0, 500), $lines, '', $noReceipt);
        $this->book($entry->uuid);
        $this->db->endTransaction();

        return $entry;
    }

    /**
     * What the bank has listed needs another entry when this one does not count anymore.
     * @param CashEntry $entry An entry.
     * @return void
     * @throws Exception
     */
    private function releaseMovement(CashEntry $entry): void
    {
        $this->db->queryPrepared('UPDATE ' . CashStatementService::TABLE_MOVEMENTS . ' SET fcm_fce_id = NULL WHERE fcm_fce_id = ?', array($entry->id));
    }

    /**
     * Throw away a draft.
     * @param string $uuid UUID of the draft.
     * @return void
     * @throws Exception if it was booked already
     */
    public function discard(string $uuid): void
    {
        $this->begin();
        $entry = $this->get($uuid);
        $this->requireRight($entry->accountId);
        if ($entry->status !== CashEntry::DRAFT) {
            throw new Exception('PLG_FINANCE_BOOKING_CHANGED');
        }
        if (($this->getExpense($entry)['fit_status'] ?? '') === CashItem::SUBMITTED) {
            throw new Exception('PLG_FINANCE_EXPENSE_UNDECIDED');
        }
        array_map($this->receipts->remove(...), $entry->receipts);
        $this->db->queryPrepared('DELETE FROM ' . self::TABLE . ' WHERE fce_id = ?', array($entry->id));
        $this->log('discarded', $uuid, array('SYS_DATE' => array($entry->date, ''), 'PLG_FINANCE_EXPORT_AMOUNT' => array(self::decimal($entry->cents), '')));
        $this->db->endTransaction();
    }

    /**
     * Cancel a booked entry. As long as it is not final it only becomes invalid and keeps its number. Afterwards a second
     * entry with the opposite amounts is booked today. A transfer is always cancelled on both sides. Payments of fees stay, but
     * they have to be booked again or deleted.
     * @param string $uuid UUID of the entry.
     * @param string $reason Why it is cancelled.
     * @param bool $withCopy True to get a draft with the same values, which can be corrected. Transfers and payments of fees
     *        have no drafts.
     * @return string Returns the UUID of the draft, or of the cancelled entry if there is none.
     * @throws Exception if the reason is missing or the entry can not be cancelled
     */
    public function cancel(string $uuid, string $reason, bool $withCopy): string
    {
        global $gL10n;

        $reason = AssociationService::text(array('reason' => strip_tags($reason)), 'reason', self::REASON_LENGTH, 'PLG_FINANCE_BOOKING_REASON');
        if ($reason === '') {
            throw self::error('SYS_FIELD_EMPTY', 'PLG_FINANCE_BOOKING_REASON');
        }
        $this->begin();
        $entry = $this->get($uuid);
        $this->requireRight($entry->accountId);
        if ($entry->status !== CashEntry::BOOKED || $entry->cancels !== '' || $entry->cancelledBy !== '') {
            throw new Exception('PLG_FINANCE_BOOKING_CHANGED');
        }
        $this->requireNoCertificate($entry);
        $accounts = $this->accounts->getAll();
        foreach ($this->getSides($entry) as $side) {
            $this->requireRight($side->accountId);
            $this->releaseMovement($side);
            if ($this->isEditable($side)) {
                $this->db->queryPrepared('UPDATE ' . self::TABLE . ' SET fce_status = ?, fce_reason = ? WHERE fce_id = ?', array(CashEntry::VOIDED, $reason, $side->id));
                $this->log('voided', $side->uuid);
                continue;
            }
            $opposite = array_map(static fn (CashLine $line): CashLine => new CashLine(-$line->cents, $line->center, $line->category, $line->text, $line->number, $line->tax), $side->lines);
            $second = $this->write(null, $accounts[$side->accountId], DATE_NOW, $side->partner, mb_substr($gL10n->get('PLG_FINANCE_BOOKING_CANCELS', array((string)$side->number, (string)$side->year)) . ': ' . $side->purpose, 0, 500), $opposite, '', '', $side->transfer);
            $this->db->queryPrepared('UPDATE ' . self::TABLE . ' SET fce_fce_id_cancels = ?, fce_reason = ? WHERE fce_id = ?', array($side->id, $reason, $second->id));
            // it is about the same paper, so it has the same numbers as the first one
            $this->number($second, false);
            $this->finish($second->uuid);
            $this->log('cancelled', $side->uuid);
        }
        $this->db->queryPrepared('UPDATE ' . PaymentService::table() . ' SET fpa_fce_id = NULL, fpa_shares = NULL WHERE fpa_fce_id = ?', array($entry->id));
        if ($withCopy && !$entry->isConnected()) {
            $copy = $this->write(null, $accounts[$entry->accountId], max($entry->date, $this->getFirstOpenDay()), $entry->partner, $entry->purpose, array_map(static fn (CashLine $line): CashLine => new CashLine($line->cents, $line->center, $line->category, $line->text), $entry->lines), '', $entry->noReceipt);
            $this->addReceipts($copy, array_combine(array_map($this->receipts->getPath(...), $entry->receipts), array_column($entry->receipts, 'name')), true);
            $uuid = $copy->uuid;
        }
        $this->db->endTransaction();

        return $uuid;
    }

    /**
     * Add receipts to an entry. This is also possible when it is final, but then they are marked as added later.
     * @param string $uuid UUID of the entry.
     * @param array<string,string> $files Names of the receipts by the paths of their files.
     * @return void
     * @throws Exception if a file is not allowed
     */
    public function attach(string $uuid, array $files): void
    {
        $this->begin();
        $entry = $this->get($uuid);
        $this->requireRight($entry->accountId);
        if ($files === array()) {
            throw self::error('SYS_FIELD_EMPTY', 'PLG_FINANCE_RECEIPTS');
        }
        $this->addReceipts($entry, $files);
        $this->db->endTransaction();
    }

    /**
     * Remove a receipt from an entry that is not final.
     * @param string $uuid UUID of the entry.
     * @param string $receiptUuid UUID of the receipt.
     * @return void
     * @throws Exception if the entry must not be changed
     */
    public function detach(string $uuid, string $receiptUuid): void
    {
        $this->begin();
        $entry = $this->get($uuid);
        if (!$this->isEditable($entry)) {
            throw new Exception($this->canBook($entry) ? 'PLG_FINANCE_BOOKING_FINAL' : 'SYS_NO_RIGHTS');
        }
        $receipt = $this->getReceipt($entry, $receiptUuid);
        if ($entry->status === CashEntry::BOOKED) {
            $this->log('detached', $uuid, array('PLG_FINANCE_RECEIPT' => array(self::describeReceipt($receipt), '')));
        }
        $this->receipts->remove($receipt);
        $this->db->endTransaction();
    }

    /**
     * @param CashEntry $entry An entry that the current user may see.
     * @param string $receiptUuid UUID of one of its receipts.
     * @return CashReceipt Returns the receipt.
     * @throws Exception if the entry has no such receipt
     */
    public function getReceipt(CashEntry $entry, string $receiptUuid): CashReceipt
    {
        return array_column($entry->receipts, null, 'uuid')[$receiptUuid] ?? throw new Exception('PLG_FINANCE_RECEIPT_GONE');
    }

    /**
     * @param CashEntry $entry The entry.
     * @param array<string,string> $files Names of the receipts by the paths of their files.
     * @param bool $isStored True if the files belong to other receipts. Then their content is never changed.
     * @return void
     * @throws Exception if a file is not allowed or there are too many
     */
    private function addReceipts(CashEntry $entry, array $files, bool $isStored = false): void
    {
        if (count($entry->receipts) + count($files) > CashReceiptService::MAXIMUM_FILES) {
            throw new Exception('PLG_FINANCE_RECEIPT_TOO_MANY', array((string)CashReceiptService::MAXIMUM_FILES));
        }
        foreach ($files as $path => $name) {
            $receipt = $this->receipts->add($entry->id, $path, $name, $entry->isFinal(), $this->userName, $isStored);
            if ($entry->status !== CashEntry::DRAFT) {
                $this->log('attached', $entry->uuid, array('PLG_FINANCE_RECEIPT' => array('', self::describeReceipt($receipt))));
            }
        }
    }

    /**
     * @param CashReceipt $receipt A receipt.
     * @return string Returns its name and its checksum for the log.
     */
    private static function describeReceipt(CashReceipt $receipt): string
    {
        return $receipt->name . ' (SHA-256 ' . $receipt->hash . ')';
    }

    /**
     * Close all months up to a day. Their entries become final, and no other entry can be added to them.
     * @param string $month The last month (Y-m).
     * @return void
     * @throws Exception if the month is not over, was closed before or still has drafts
     */
    public function close(string $month): void
    {
        $begin = AssociationMemberService::date(array('month' => $month . '-01'), 'month', 'SYS_MONTH');
        $end = (new \DateTimeImmutable($begin))->format('Y-m-t');
        if (in_array(false, $this->rights, true) || count($this->rights) !== count($this->accounts->getAll())) {
            throw new Exception('SYS_NO_RIGHTS');
        }
        $this->begin();
        if ($end >= DATE_NOW || $end <= $this->getClosedUntil()) {
            throw self::error('SYS_FIELD_INVALID_INPUT', 'SYS_MONTH');
        }
        $entries = $this->read('fce_date <= ? AND fce_hash IS NULL', array($end), 'fce_year, fce_number, fce_id');
        $drafts = count(array_filter($entries, static fn (CashEntry $entry): bool => $entry->status === CashEntry::DRAFT));
        if ($drafts > 0) {
            throw new Exception('PLG_FINANCE_CLOSE_DRAFTS', array((string)$drafts));
        }
        foreach ($entries as $entry) {
            $this->finish($entry->uuid);
        }
        $this->log(self::CLOSED, '', $end);
        $this->db->endTransaction();
    }

    /**
     * Check whether somebody has changed entries of a year without the plugin.
     * @param int $year The calendar year in which the financial year begins.
     * @return array{count:int,hash:string,problems:array<int,array{string,array<int,string>}>} Returns the number of final entries,
     *         the last checksum, and text ID and parameters of what is wrong.
     * @throws Exception
     */
    public function check(int $year): array
    {
        $entries = $this->read('fce_year = ?', array($year), 'fce_number');
        $final = array_filter($entries, static fn (CashEntry $entry): bool => $entry->isFinal());
        usort($final, static fn (CashEntry $a, CashEntry $b): int => $a->position <=> $b->position);

        $problems = array();
        $break = CashEntry::findBreak($final);
        if ($break !== null) {
            $problems[] = array('PLG_FINANCE_CHECK_CHANGED', array((string)$break->number));
        }
        foreach ($entries as $entry) {
            foreach ($entry->receipts as $receipt) {
                if (!$this->receipts->isUnchanged($receipt)) {
                    $problems[] = array('PLG_FINANCE_CHECK_RECEIPT', array($receipt->name, (string)$entry->number));
                }
            }
        }
        // the log knows the numbers as well, so a missing last entry is noticed too
        $known = array_map('intval', $this->db->queryPrepared('SELECT fcg_text FROM ' . self::TABLE_LOG . ' WHERE fcg_org_id = ? AND fcg_action = ? AND fcg_year = ?', array($this->accounts->organizationId, 'booked', $year))->fetchAll(\PDO::FETCH_COLUMN));
        $numbers = array_column($entries, 'number');
        $missing = array_diff(range(1, max(array_merge(array(1), $known, $numbers))), $numbers);
        if ($missing !== array() && ($known !== array() || $numbers !== array())) {
            $problems[] = array('PLG_FINANCE_CHECK_MISSING', array(implode(', ', array_slice($missing, 0, 20))));
        }

        return array('count' => count($final), 'hash' => $final === array() ? '' : $final[count($final) - 1]->hash, 'problems' => $problems);
    }

    /**
     * Read what happened to an entry.
     * @param string $uuid UUID of the entry.
     * @return array<int,array{action:string,changes:array<string,array{string,string}>,user:string,time:string}> Returns the events, the first one first.
     * @throws Exception
     */
    public function getLog(string $uuid): array
    {
        $events = array();
        $statement = $this->db->queryPrepared('SELECT * FROM ' . self::TABLE_LOG . ' WHERE fcg_org_id = ? AND fcg_entry_uuid = ? AND fcg_action NOT LIKE ? ORDER BY fcg_id', array($this->accounts->organizationId, $uuid, 'audit%'));
        while ($row = $statement->fetch()) {
            $changes = in_array($row['fcg_action'], array('changed', 'attached', 'detached'), true) ? json_decode((string)$row['fcg_text'], true) : null;
            $events[] = array('action' => (string)$row['fcg_action'], 'changes' => is_array($changes) ? $changes : array(), 'user' => (string)$row['fcg_user_name'], 'time' => substr((string)$row['fcg_timestamp_create'], 0, 19));
        }

        return $events;
    }

    /**
     * @return string Returns the first day (Y-m-d) for which something can be booked.
     * @throws Exception
     */
    public function getFirstOpenDay(): string
    {
        $closed = $this->getClosedUntil();

        return $closed === '' ? '' : (new \DateTimeImmutable($closed))->modify('+1 day')->format('Y-m-d');
    }

    /**
     * Open a transaction, which the caller has to end, and let everybody else who wants to book in this organization wait until it ends. Everything that
     * decides about numbers has to be read afterwards.
     * @return void
     * @throws Exception
     */
    public function begin(): void
    {
        $this->db->startTransaction();
        $this->db->queryPrepared('SELECT org_id FROM ' . TBL_ORGANIZATIONS . ' WHERE org_id = ? FOR UPDATE', array($this->accounts->organizationId))->fetch();
    }

    /**
     * @param string $condition Condition for the entries.
     * @param array<int,mixed> $parameters Its parameters.
     * @param string $order Order of the entries.
     * @return array<int,CashEntry> Returns the entries of this organization.
     * @throws Exception
     */
    private function read(string $condition, array $parameters, string $order): array
    {
        $from = ' FROM ' . self::TABLE . ' AS fce INNER JOIN ' . CashAccountService::TABLE . ' ON fca_id = fce.fce_fca_id';
        $where = ' WHERE fce.fce_org_id = ? AND ' . preg_replace('/\bfce_/', 'fce.fce_', $condition);
        array_unshift($parameters, $this->accounts->organizationId);

        $lines = array();
        $statement = $this->db->queryPrepared('SELECT fcn.*, center.fcb_uuid AS center, category.fcb_uuid AS category' . $from . '
            INNER JOIN ' . self::TABLE_LINES . ' AS fcn ON fcn_fce_id = fce.fce_id
             LEFT JOIN ' . CashLabelService::TABLE . ' AS center ON center.fcb_id = fcn_fcb_id_center
             LEFT JOIN ' . CashLabelService::TABLE . ' AS category ON category.fcb_id = fcn_fcb_id_category' . $where . ' ORDER BY fcn_fce_id, fcn_position', $parameters);
        while ($row = $statement->fetch()) {
            $lines[(int)$row['fcn_fce_id']][] = new CashLine(Decimal::cents((float)$row['fcn_amount']), (string)$row['center'], (string)$row['category'], (string)$row['fcn_text'], (string)$row['fcn_number'], (float)$row['fcn_tax']);
        }

        $entries = array();
        $receipts = $this->receipts->getAll(array_keys($lines));
        $statement = $this->db->queryPrepared('SELECT fce.*, fca_uuid, (SELECT COUNT(*) FROM ' . PaymentService::table() . ' WHERE fpa_fce_id = fce.fce_id) AS payments, original.fce_uuid AS cancels, second.fce_uuid AS cancelled_by' . $from . '
             LEFT JOIN ' . self::TABLE . ' AS original ON original.fce_id = fce.fce_fce_id_cancels
             LEFT JOIN ' . self::TABLE . ' AS second ON second.fce_fce_id_cancels = fce.fce_id' . $where . ' ORDER BY ' . preg_replace('/\bfce_/', 'fce.fce_', $order), $parameters);
        while ($row = $statement->fetch()) {
            $entries[] = new CashEntry(
                (int)$row['fce_id'],
                (string)$row['fce_uuid'],
                (int)$row['fce_fca_id'],
                (string)$row['fca_uuid'],
                substr((string)$row['fce_date'], 0, 10),
                Decimal::cents((float)$row['fce_amount']),
                (string)$row['fce_partner'],
                (string)$row['fce_purpose'],
                (string)$row['fce_status'],
                $lines[(int)$row['fce_id']] ?? array(),
                (int)$row['fce_number'],
                (int)$row['fce_year'],
                (string)$row['fce_booked_by'],
                substr((string)$row['fce_timestamp_booked'], 0, 19),
                (string)$row['fce_reason'],
                (string)$row['cancels'],
                (string)$row['cancelled_by'],
                (int)$row['fce_position'],
                (string)$row['fce_hash'],
                $receipts[(int)$row['fce_id']] ?? array(),
                (string)$row['fce_no_receipt'],
                (string)$row['fce_transfer'],
                (int)$row['payments']
            );
        }

        return $entries;
    }

    /**
     * @param CashEntry $entry An entry.
     * @return array<int,CashEntry> Returns both sides of its transfer, or only the entry itself. Entries that cancel a transfer
     *         have their own two sides.
     * @throws Exception
     */
    private function getSides(CashEntry $entry): array
    {
        return $entry->transfer === '' ? array($entry) : array_values(array_filter(
            $this->read('fce_transfer = ?', array($entry->transfer), 'fce_id'),
            static fn (CashEntry $side): bool => ($side->cancels === '') === ($entry->cancels === '')
        ));
    }

    /**
     * @param array<string,mixed> $values The values of the form.
     * @return string Returns the UUID that a new entry shall get, empty for a random one.
     * @throws Exception if the form was sent before
     */
    private function readNewUuid(array $values): string
    {
        $uuid = AssociationService::text($values, 'new_uuid', 36, 'PLG_FINANCE_BOOKING');
        if ($uuid !== '' && $this->read('fce_uuid = ?', array($uuid), 'fce_id') !== array()) {
            throw new Exception('PLG_FINANCE_BOOKING_CHANGED');
        }

        return $uuid;
    }

    /**
     * Store the values of an entry that is not final.
     * @param CashEntry|null $old The entry, null for a new draft.
     * @param CashAccount $account The account.
     * @param string $date Day of the payment.
     * @param string $partner Who paid or received the money.
     * @param string $purpose What it was for.
     * @param array<int,CashLine> $lines The parts.
     * @param string $newUuid UUID of a new draft, empty for a random one.
     * @param string $noReceipt Why no receipt is necessary.
     * @param string $transfer UUID of the transfer, if it is one.
     * @return CashEntry Returns the entry as it is in the database now.
     * @throws Exception
     */
    private function write(?CashEntry $old, CashAccount $account, string $date, string $partner, string $purpose, array $lines, string $newUuid = '', string $noReceipt = '', string $transfer = ''): CashEntry
    {
        $record = new Entity($this->db, self::TABLE, 'fce', $old->id ?? 0);
        if ($old === null) {
            $record->setValue('fce_org_id', $this->accounts->organizationId);
            $record->setValue('fce_status', CashEntry::DRAFT);
            $record->setValue('fce_uuid', $newUuid);
        }
        $record->setValue('fce_fca_id', $account->id);
        $record->setValue('fce_date', $date);
        $record->setValue('fce_amount', self::decimal(array_sum(array_column($lines, 'cents'))));
        $record->setValue('fce_partner', $partner);
        $record->setValue('fce_purpose', $purpose);
        $record->setValue('fce_no_receipt', $noReceipt);
        $record->setValue('fce_transfer', $transfer);
        $record->save();
        $id = (int)$record->getValue('fce_id');

        $this->db->queryPrepared('DELETE FROM ' . self::TABLE_LINES . ' WHERE fcn_fce_id = ?', array($id));
        foreach ($lines as $index => $line) {
            $category = $line->category === '' ? null : $this->labels->get($line->category);
            $this->db->queryPrepared(
                'INSERT INTO ' . self::TABLE_LINES . ' (fcn_fce_id, fcn_position, fcn_amount, fcn_fcb_id_center, fcn_fcb_id_category, fcn_text, fcn_number, fcn_tax) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                array($id, $index + 1, self::decimal($line->cents), $line->center === '' ? null : $this->labels->get($line->center)->id, $category?->id, $line->text, $line->number, $line->tax ?? $category->tax ?? 0)
            );
        }

        return $this->read('fce_id = ?', array($id), 'fce_id')[0];
    }

    /**
     * Give an entry the next number of its financial year.
     * @param CashEntry $entry The entry.
     * @param bool $withReceipts True to give its receipts numbers as well.
     * @return void
     * @throws Exception
     */
    private function number(CashEntry $entry, bool $withReceipts = true): void
    {
        $year = $this->getYear($entry->date);
        $number = 1 + (int)$this->db->queryPrepared('SELECT MAX(fce_number) FROM ' . self::TABLE . ' WHERE fce_org_id = ? AND fce_year = ?', array($this->accounts->organizationId, $year))->fetchColumn();
        $this->db->queryPrepared(
            'UPDATE ' . self::TABLE . ' SET fce_status = ?, fce_year = ?, fce_number = ?, fce_booked_by = ?, fce_timestamp_booked = ? WHERE fce_id = ?',
            array(CashEntry::BOOKED, $year, $number, $this->userName, DATETIME_NOW, $entry->id)
        );
        if ($withReceipts) {
            $this->numberReceipts($entry, $year);
        }
        $this->log('booked', $entry->uuid, (string)$number, $year);
    }

    /**
     * Give the parts of an entry the numbers that are written on the receipts, if the club uses them.
     * @param CashEntry $entry The entry.
     * @param int $year Its financial year.
     * @param array<int,CashLine> $old The parts before a change. Their numbers are kept as long as they fit.
     * @return void
     * @throws Exception if the notation needs a cost center with a code
     */
    private function numberReceipts(CashEntry $entry, int $year, array $old = array()): void
    {
        $withCenter = str_contains($this->numbers->getPattern($year), '{KS}');
        $numbers = array();
        // the part that did not change comes before one that only has the same cost center
        foreach (array(true, false) as $isSame) {
            foreach ($entry->lines as $index => $line) {
                foreach (isset($numbers[$index]) ? array() : $old as $key => $before) {
                    if ($before->number !== '' && ($isSame ? $before->center === $line->center && $before->category === $line->category && $before->cents === $line->cents : !$withCenter || $before->center === $line->center)) {
                        $numbers[$index] = $before->number;
                        unset($old[$key]);
                        break;
                    }
                }
            }
        }
        // both sides of a transfer belong to the same paper
        $shared = implode('', array_map(static fn (CashEntry $side): string => $side->getReceiptNumbers(), $entry->transfer === '' ? array() : $this->getSides($entry)));
        foreach ($entry->lines as $index => $line) {
            $number = $numbers[$index] ?? ($shared !== '' ? $shared : $this->numbers->take($year, $entry->transfer === '' ? $line->center : CashNumberService::TRANSFER));
            $this->db->queryPrepared('UPDATE ' . self::TABLE_LINES . ' SET fcn_number = ? WHERE fcn_fce_id = ? AND fcn_position = ?', array($number, $entry->id, $index + 1));
        }
    }

    /**
     * Add an entry to the chain of checksums. From now on it must not be changed.
     * @param string $uuid UUID of the entry.
     * @return void
     * @throws Exception
     */
    private function finish(string $uuid): void
    {
        // the checksum has to be made of what is in the database
        $entry = $this->read('fce_uuid = ?', array($uuid), 'fce_id')[0];
        $last = $this->db->queryPrepared('SELECT fce_position, fce_hash FROM ' . self::TABLE . ' WHERE fce_org_id = ? AND fce_year = ? AND fce_position IS NOT NULL ORDER BY fce_position DESC LIMIT 1', array($this->accounts->organizationId, $entry->year))->fetch();
        $position = (int)($last['fce_position'] ?? 0) + 1;
        $this->db->queryPrepared('UPDATE ' . self::TABLE . ' SET fce_position = ?, fce_hash = ? WHERE fce_id = ?', array($position, $entry->calculateHash($position, (string)($last['fce_hash'] ?? '')), $entry->id));
    }

    /**
     * @param array<string,mixed> $values The values of the form.
     * @return array<int,CashLine> Returns the parts of the entry. One of them may have no amount and gets the rest.
     * @throws Exception if the amounts do not fit together
     */
    private function readLines(array $values): array
    {
        $total = self::readAmount($values, 'amount');
        if ($total === null || $total <= 0 || !in_array($values['direction'] ?? '', array('in', 'out'), true)) {
            throw self::error($total === null ? 'SYS_FIELD_EMPTY' : 'PLG_FINANCE_INVALID_AMOUNT', 'PLG_FINANCE_EXPORT_AMOUNT');
        }

        $parts = array();
        for ($number = 1; $number <= self::MAXIMUM_LINES; ++$number) {
            $part = array(
                self::readAmount($values, 'line_amount_' . $number),
                $this->labels->find($values, 'line_center_' . $number, CashLabel::CENTER)->uuid ?? '',
                $this->labels->find($values, 'line_category_' . $number, CashLabel::CATEGORY)->uuid ?? '',
                AssociationService::text($values, 'line_text_' . $number, 200, 'PLG_FINANCE_BOOKING_LINE_TEXT')
            );
            if ($number === 1 || $part !== array(null, '', '', '')) {
                $parts[] = $part;
            }
        }
        $rest = $total - array_sum(array_column($parts, 0));
        $open = array_keys(array_column($parts, 0), null, true);
        if (count($open) > 1 || ($rest === 0) === ($open !== array())) {
            throw new Exception('PLG_FINANCE_BOOKING_SPLIT_WRONG');
        }

        $sign = $values['direction'] === 'in' ? 1 : -1;

        return array_map(static fn (array $part): CashLine => new CashLine($sign * ($part[0] ?? $rest), $part[1], $part[2], $part[3]), $parts);
    }

    /**
     * @param array<string,mixed> $values The values of the form.
     * @param string $key Name of the value.
     * @return int|null Returns the amount in cents, null if the field is empty.
     * @throws Exception if the text is no amount
     */
    public static function readAmount(array $values, string $key): ?int
    {
        $text = AssociationService::text($values, $key, 20, 'PLG_FINANCE_EXPORT_AMOUNT');
        try {
            return $text === '' ? null : Decimal::cents(Decimal::parse($text));
        } catch (InvalidArgumentException) {
            throw self::error('PLG_FINANCE_INVALID_AMOUNT', 'PLG_FINANCE_EXPORT_AMOUNT');
        }
    }

    /**
     * @param CashEntry $entry An entry that shall have a number.
     * @param CashAccount $account Its account.
     * @return void
     * @throws Exception if something is missing or the day is not allowed
     */
    private function requireComplete(CashEntry $entry, CashAccount $account): void
    {
        if ($entry->purpose === '') {
            throw self::error('SYS_FIELD_EMPTY', 'PLG_FINANCE_BOOKING_PURPOSE');
        }
        $needsCenter = $this->labels->getAll(CashLabel::CENTER, false) !== array();
        // a transfer is neither an income nor an expense
        foreach ($entry->transfer === '' ? $entry->lines : array() as $line) {
            if ($line->category === '' || $needsCenter && $line->center === '') {
                throw self::error('SYS_FIELD_EMPTY', $line->category === '' ? 'PLG_FINANCE_CATEGORY' : 'PLG_FINANCE_CENTER');
            }
        }
        if ($entry->date > DATE_NOW) {
            throw new Exception('PLG_FINANCE_BOOKING_FUTURE');
        }
        if ($entry->date < $account->openingDate) {
            throw new Exception('PLG_FINANCE_BOOKING_BEFORE_OPENING', array($account->name));
        }
        if ($entry->date <= $this->getClosedUntil()) {
            throw new Exception('PLG_FINANCE_BOOKING_CLOSED');
        }
    }

    /**
     * A cash box can not contain less than nothing, not even in between.
     * @param CashAccount $account The account.
     * @param string $date The first day (Y-m-d) on which something has changed.
     * @return void
     * @throws Exception if the cash was not enough at the end of a day
     */
    private function requireCash(CashAccount $account, string $date): void
    {
        if ($account->kind !== CashAccount::CASH) {
            return;
        }
        $balance = $this->getBalance($account, (new \DateTimeImmutable($date))->modify('-1 day')->format('Y-m-d'));
        $statement = $this->db->queryPrepared('SELECT fce_date, SUM(fce_amount) AS amount FROM ' . self::TABLE . ' WHERE fce_fca_id = ? AND fce_status = ? AND fce_date >= ? GROUP BY fce_date ORDER BY fce_date', array($account->id, CashEntry::BOOKED, $date));
        while ($row = $statement->fetch()) {
            $balance += Decimal::cents((float)$row['amount']);
            if ($balance < 0) {
                throw new Exception('PLG_FINANCE_BOOKING_NO_CASH', array($account->name));
            }
        }
    }

    /**
     * @param int $accountId ID of an account.
     * @return void
     * @throws Exception if the current user may not book in it
     */
    private function requireRight(int $accountId): void
    {
        if (!($this->rights[$accountId] ?? false)) {
            throw new Exception('SYS_NO_RIGHTS');
        }
    }

    /**
     * @param CashEntry $old An entry before a change.
     * @param CashEntry $new The same entry afterwards.
     * @return array<string,array{string,string}> Returns the old and the new value by the ID of the text that names it.
     * @throws Exception
     */
    private function compare(CashEntry $old, CashEntry $new): array
    {
        $describe = fn (CashEntry $entry): array => array(
            'PLG_FINANCE_CASH_ACCOUNT' => $this->accounts->getAll()[$entry->accountId]->name,
            'SYS_DATE' => $entry->date,
            'PLG_FINANCE_EXPORT_AMOUNT' => self::decimal($entry->cents),
            'PLG_FINANCE_BOOKING_PARTNER' => $entry->partner,
            'PLG_FINANCE_BOOKING_PURPOSE' => $entry->purpose,
            'PLG_FINANCE_BOOKING_NO_RECEIPT' => $entry->noReceipt,
            'PLG_FINANCE_BOOKING_LINES' => implode('; ', array_map(fn (CashLine $line): string => implode(', ', array_filter(array(
                self::decimal($line->cents),
                $line->number,
                $line->center === '' ? '' : $this->labels->get($line->center)->name,
                $line->category === '' ? '' : $this->labels->get($line->category)->name,
                $line->text
            ), static fn (string $text): bool => $text !== '')), $entry->lines))
        );
        [$before, $after] = array($describe($old), $describe($new));
        $changes = array();
        foreach ($before as $name => $value) {
            if ($value !== $after[$name]) {
                $changes[$name] = array($value, $after[$name]);
            }
        }

        return $changes;
    }

    /**
     * Add a line to the log, which is never changed.
     * @param string $action What was done.
     * @param string $uuid UUID of the entry, empty if it is not about one.
     * @param array<string,mixed>|string $text The changes, or the value that belongs to the action.
     * @param int $year The financial year of a new number or an audit.
     * @return void
     * @throws Exception
     */
    public function log(string $action, string $uuid, array|string $text = '', int $year = 0): void
    {
        $this->db->queryPrepared(
            'INSERT INTO ' . self::TABLE_LOG . ' (fcg_org_id, fcg_entry_uuid, fcg_action, fcg_year, fcg_text, fcg_user_name, fcg_usr_id_create, fcg_timestamp_create) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            array($this->accounts->organizationId, $uuid === '' ? null : $uuid, $action, $year === 0 ? null : $year, is_array($text) ? json_encode($text, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) : $text, $this->userName, BillingService::userId(), DATETIME_NOW)
        );
    }

    /**
     * @param string $date A day (Y-m-d).
     * @return int Returns the calendar year in which its financial year begins.
     */
    private function getYear(string $date): int
    {
        return FinancialYear::containing($date, $this->firstMonth)->year;
    }

    /**
     * @param int $cents An amount in cents.
     * @return string Returns it as the database expects it.
     */
    private static function decimal(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /**
     * @param string $id ID of the message.
     * @param string $label ID of the text that names the value.
     * @return Exception Returns the error.
     */
    private static function error(string $id, string $label): Exception
    {
        global $gL10n;

        return new Exception($id, array($gL10n->get($label)));
    }
}
