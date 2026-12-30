<?php
/**
 ***********************************************************************************************
 * Open items of the cash book in the database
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
use AdmidioPlugin\Finance\Calculation\Decimal;
use AdmidioPlugin\Finance\CashBook\CashAccount;
use AdmidioPlugin\Finance\CashBook\CashEntry;
use AdmidioPlugin\Finance\CashBook\CashItem;
use AdmidioPlugin\Finance\CashBook\CashLabel;

/**
 * Stores what an organization still has to receive or to pay, and connects it with the entries of the cash book.
 */
final class CashItemService
{
    public const TABLE = TABLE_PREFIX . '_finance_cash_items';

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param CashAccountService $accounts The accounts of the organization.
     * @param CashLabelService $labels Its categories and cost centers.
     * @param CashEntryService $entries Its entries.
     */
    public function __construct(private readonly Database $db, public readonly CashAccountService $accounts, public readonly CashLabelService $labels, public readonly CashEntryService $entries)
    {
    }

    /**
     * @return array<string,CashItem> Returns the items by UUID, the one that is due first at the beginning.
     * @throws Exception
     */
    public function getAll(): array
    {
        $paid = CashEntryService::getPaidSql();
        $items = array();
        $statement = $this->db->queryPrepared('SELECT fit.*, category.fcb_uuid AS category, center.fcb_uuid AS center, ' . $paid . ' AS paid FROM ' . self::TABLE . ' AS fit LEFT JOIN ' . CashLabelService::TABLE . ' AS category ON category.fcb_id = fit_fcb_id_category LEFT JOIN ' . CashLabelService::TABLE . ' AS center ON center.fcb_id = fit_fcb_id_center WHERE fit_org_id = ? ORDER BY COALESCE(fit_due, fit_date), fit_id', array(CashEntry::BOOKED, $this->accounts->organizationId));
        while ($row = $statement->fetch()) {
            $items[(string)$row['fit_uuid']] = new CashItem(
                (int)$row['fit_id'],
                (string)$row['fit_uuid'],
                (string)$row['fit_kind'],
                Decimal::cents((float)$row['fit_amount']),
                Decimal::cents((float)$row['paid']) * ($row['fit_kind'] === CashItem::CLAIM ? 1 : -1),
                (string)$row['fit_partner'],
                (string)$row['fit_purpose'],
                substr((string)$row['fit_date'], 0, 10),
                substr((string)$row['fit_due'], 0, 10),
                (string)$row['fit_status'],
                (string)$row['fit_reason'],
                (string)$row['fit_decided_by'],
                (string)$row['category'],
                (string)$row['center'],
                (int)$row['fit_usr_id_create']
            );
        }

        return $items;
    }

    /**
     * @param string $uuid UUID of an item.
     * @return CashItem Returns the item.
     * @throws Exception if it does not exist in this organization
     */
    public function get(string $uuid): CashItem
    {
        return $this->getAll()[$uuid] ?? throw new Exception('PLG_FINANCE_ITEM_GONE');
    }

    /**
     * @return int Returns how many items should have been paid already.
     * @throws Exception
     */
    public function countOverdue(): int
    {
        return count(array_filter($this->getAll(), static fn (CashItem $item): bool => $item->isOverdue(DATE_NOW)));
    }

    /**
     * @return int Returns how many expenses wait for a decision.
     * @throws Exception
     */
    public function countSubmitted(): int
    {
        return count(array_filter($this->getAll(), static fn (CashItem $item): bool => $item->status === CashItem::SUBMITTED));
    }

    /**
     * Create or change an item.
     * @param string $uuid UUID of the item, empty for a new one.
     * @param array<string,mixed> $values The values kind, amount, partner, purpose, date, due, category and center (UUIDs).
     * @return string Returns the UUID.
     * @throws Exception if a value is wrong or the item was closed
     */
    public function save(string $uuid, array $values): string
    {
        return $this->store($uuid, $values, CashItem::KINDS, CashItem::OPEN);
    }

    /**
     * @param string $uuid UUID of the item, empty for a new one.
     * @param array<string,mixed> $values The values of save().
     * @param array<string,string> $kinds The allowed kinds as keys.
     * @param string $status Status of a new item.
     * @return string Returns the UUID.
     * @throws Exception if a value is wrong or the item can not be changed
     */
    private function store(string $uuid, array $values, array $kinds, string $status): string
    {
        global $gL10n;

        $kind = (string)($values['kind'] ?? '');
        $texts = array(
            'partner' => AssociationService::text($values, 'partner', 200, 'PLG_FINANCE_BOOKING_PARTNER'),
            'purpose' => AssociationService::text($values, 'purpose', 500, 'PLG_FINANCE_BOOKING_PURPOSE'),
            'date' => AssociationMemberService::date($values, 'date', 'SYS_DATE')
        );
        $labels = array('partner' => 'PLG_FINANCE_BOOKING_PARTNER', 'purpose' => 'PLG_FINANCE_BOOKING_PURPOSE', 'date' => 'SYS_DATE');
        foreach ($texts + array('kind' => isset($kinds[$kind]) ? $kind : '') as $name => $text) {
            if ($text === '') {
                throw new Exception('SYS_FIELD_EMPTY', array($gL10n->get($labels[$name] ?? 'PLG_FINANCE_BOOKING_DIRECTION')));
            }
        }
        $cents = self::requireAmount($values);

        $this->entries->begin();
        $record = new Entity($this->db, self::TABLE, 'fit');
        if ($uuid === '') {
            $record->setValue('fit_org_id', $this->accounts->organizationId);
            $record->setValue('fit_status', $status);
        } else {
            $old = $this->get($uuid);
            // the entries would have the wrong direction
            if ($old->status !== CashItem::OPEN || $old->kind === CashItem::EXPENSE || $old->kind !== $kind && $this->entries->getEntriesOfItem($old->id) !== array()) {
                throw new Exception('PLG_FINANCE_ITEM_CHANGED');
            }
            $record->readDataByUuid($uuid);
        }
        foreach ($texts + array(
            'kind' => $kind,
            'amount' => $cents / 100,
            'due' => AssociationMemberService::date($values, 'due', 'PLG_FINANCE_ITEM_DUE'),
            'fcb_id_category' => $this->labels->find($values, 'category', CashLabel::CATEGORY)?->id,
            'fcb_id_center' => $this->labels->find($values, 'center', CashLabel::CENTER)?->id
        ) as $name => $value) {
            $record->setValue('fit_' . $name, $value);
        }
        $record->save();
        $this->db->endTransaction();

        return (string)$record->getValue('fit_uuid');
    }

    /**
     * Submit what the current user has paid for the club. The refund with the receipts is prepared at once as a draft.
     * @param array<string,mixed> $values The values amount, date, purpose, no_receipt and new_uuid.
     * @param CashAccount $account The account that will probably refund it.
     * @param array<string,string> $files Names of the receipts by the paths of their files.
     * @return string Returns the UUID of the item.
     * @throws Exception if a value is wrong or there is neither a receipt nor a reason
     */
    public function submit(array $values, CashAccount $account, array $files): string
    {
        if ($files === array() && AssociationService::text($values, 'no_receipt', 200, 'PLG_FINANCE_BOOKING_NO_RECEIPT') === '') {
            throw new Exception('PLG_FINANCE_EXPENSE_RECEIPT');
        }
        $this->entries->begin();
        $item = $this->get($this->store('', array('kind' => CashItem::EXPENSE, 'partner' => $this->entries->userName, 'due' => '', 'category' => '', 'center' => '') + $values, array(CashItem::EXPENSE => ''), CashItem::SUBMITTED));
        $uuid = $this->entries->save('', array_intersect_key($values, array('no_receipt' => '', 'new_uuid' => '')) + self::getEntryValues($account->uuid, DATE_NOW, -$item->cents, $item->partner, $item->purpose, '', ''), $files);
        $this->entries->setItem($this->entries->get($uuid), $item->id);
        $this->db->endTransaction();

        return $item->uuid;
    }

    /**
     * Allow that an expense is refunded. Nobody approves an own expense.
     * @param CashItem $item The item.
     * @return void
     * @throws Exception if the expense was decided before or belongs to the current user
     */
    public function approve(CashItem $item): void
    {
        if ($item->creatorId === BillingService::userId()) {
            throw new Exception('PLG_FINANCE_EXPENSE_OWN');
        }
        $this->decide($item, CashItem::SUBMITTED, CashItem::OPEN, '');
    }

    /**
     * Refuse to refund an expense. The draft and its receipts are deleted.
     * @param CashItem $item The item.
     * @param string $reason Why it is not refunded.
     * @return void
     * @throws Exception if there is no reason or the expense was decided before
     */
    public function decline(CashItem $item, string $reason): void
    {
        $this->entries->begin();
        $this->decide($item, CashItem::SUBMITTED, CashItem::DECLINED, self::requireReason($reason));
        foreach ($this->entries->getEntriesOfItem($item->id) as $entry) {
            $this->entries->discard($entry->uuid);
        }
        $this->db->endTransaction();
    }

    /**
     * Prepare the entry with which an item is paid.
     * @param CashItem $item The item.
     * @param array<string,mixed> $values The values account (UUID), date and amount.
     * @return string Returns the UUID of the draft.
     * @throws Exception if nothing is expected anymore or a value is wrong
     */
    public function pay(CashItem $item, array $values): string
    {
        $this->entries->begin();
        $item = $this->requireOpen($item);
        $uuid = $this->entries->save('', self::getEntryValues((string)($values['account'] ?? ''), (string)($values['date'] ?? ''), $item->getSign() * self::requireAmount($values), $item->partner, $item->purpose, $item->category, $item->center));
        $this->entries->setItem($this->entries->get($uuid), $item->id);
        $this->db->endTransaction();

        return $uuid;
    }

    /**
     * Find the entries that could belong to an item, because the bank was faster for example.
     * @param CashItem $item The item.
     * @return array<int,CashEntry> Returns entries of the last twelve months that belong to nothing else, the latest first.
     * @throws Exception
     */
    public function getCandidates(CashItem $item): array
    {
        $taken = array_column($this->db->queryPrepared('SELECT fce_uuid FROM ' . CashEntryService::TABLE . ' WHERE fce_org_id = ? AND fce_fit_id IS NOT NULL', array($this->accounts->organizationId))->fetchAll(), 'fce_uuid');

        return array_values(array_filter($this->entries->getEntries((new \DateTimeImmutable(DATE_NOW))->modify('-12 months')->format('Y-m-d'), DATE_NOW), static fn (CashEntry $entry): bool => $entry->cents * $item->getSign() > 0
            && $entry->status !== CashEntry::VOIDED && $entry->cancels === '' && $entry->cancelledBy === '' && !$entry->isConnected() && !in_array($entry->uuid, $taken, true)));
    }

    /**
     * Say that an existing entry belongs to an item.
     * @param CashItem $item The item.
     * @param string $entryUuid UUID of the entry.
     * @return void
     * @throws Exception if the entry does not fit
     */
    public function assign(CashItem $item, string $entryUuid): void
    {
        $this->entries->begin();
        $item = $this->requireOpen($item);
        $entry = array_column($this->getCandidates($item), null, 'uuid')[$entryUuid] ?? throw new Exception('PLG_FINANCE_ITEM_CHANGED');
        $this->entries->setItem($entry, $item->id);
        $this->db->endTransaction();
    }

    /**
     * Undo assign(). The entry itself stays.
     * @param CashItem $item The item.
     * @param string $entryUuid UUID of the entry.
     * @return void
     * @throws Exception if the entry does not belong to the item
     */
    public function release(CashItem $item, string $entryUuid): void
    {
        if ($item->status === CashItem::SUBMITTED) {
            throw new Exception('PLG_FINANCE_EXPENSE_UNDECIDED');
        }
        $this->entries->setItem(array_column($this->entries->getEntriesOfItem($item->id), null, 'uuid')[$entryUuid] ?? throw new Exception('PLG_FINANCE_ITEM_CHANGED'), null);
    }

    /**
     * Do not wait for the rest anymore.
     * @param CashItem $item The item.
     * @param string $reason Why the rest is not paid.
     * @return void
     * @throws Exception if there is no reason
     */
    public function close(CashItem $item, string $reason): void
    {
        $this->decide($item, CashItem::OPEN, CashItem::CLOSED, self::requireReason($reason));
    }

    /**
     * @param CashItem $item The item.
     * @param string $from The status that it must have.
     * @param string $status The new status.
     * @param string $reason The reason, empty for none.
     * @return void
     * @throws Exception if the item was decided or paid in the meantime
     */
    private function decide(CashItem $item, string $from, string $status, string $reason): void
    {
        $this->entries->begin();
        $this->db->queryPrepared('UPDATE ' . self::TABLE . ' SET fit_status = ?, fit_reason = ?, fit_decided_by = ?, fit_timestamp_decided = ? WHERE fit_id = ?', array($status, $reason, $this->entries->userName, DATETIME_NOW, $this->requireOpen($item, $from)->id));
        $this->db->endTransaction();
    }

    /**
     * @param string $reason Text of the user.
     * @return string Returns it without tags.
     * @throws Exception if it is empty or too long
     */
    private static function requireReason(string $reason): string
    {
        global $gL10n;

        $reason = AssociationService::text(array('reason' => strip_tags($reason)), 'reason', CashEntryService::REASON_LENGTH, 'PLG_FINANCE_ITEM_REASON');

        return $reason !== '' ? $reason : throw new Exception('SYS_FIELD_EMPTY', array($gL10n->get('PLG_FINANCE_ITEM_REASON')));
    }

    /**
     * @param array<string,mixed> $values The values of a form.
     * @return int Returns the value amount in cents.
     * @throws Exception if it is missing or not positive
     */
    public static function requireAmount(array $values): int
    {
        global $gL10n;

        $cents = CashEntryService::readAmount($values, 'amount') ?? throw new Exception('SYS_FIELD_EMPTY', array($gL10n->get('PLG_FINANCE_EXPORT_AMOUNT')));

        return $cents > 0 ? $cents : throw new Exception('PLG_FINANCE_INVALID_AMOUNT', array($gL10n->get('PLG_FINANCE_EXPORT_AMOUNT')));
    }

    /**
     * @param string $account UUID of the account.
     * @param string $date Day of the payment (Y-m-d).
     * @param int $cents The amount in cents, negative for money that is spent.
     * @param string $partner Who pays or receives the money.
     * @param string $purpose What it is for.
     * @param string $category UUID of the category, empty for none.
     * @param string $center UUID of the cost center, empty for none.
     * @return array<string,string> Returns the values for CashEntryService::save().
     */
    public static function getEntryValues(string $account, string $date, int $cents, string $partner, string $purpose, string $category, string $center): array
    {
        return array('account' => $account, 'date' => $date, 'direction' => $cents < 0 ? 'out' : 'in', 'amount' => Decimal::format(abs($cents) / 100), 'partner' => $partner, 'purpose' => $purpose, 'line_category_1' => $category, 'line_center_1' => $center);
    }

    /**
     * @param CashItem $item The item as the user has seen it.
     * @param string $status The status that it must have.
     * @return CashItem Returns it as it is in the database now.
     * @throws Exception if nothing is expected anymore
     */
    private function requireOpen(CashItem $item, string $status = CashItem::OPEN): CashItem
    {
        $item = $this->get($item->uuid);

        return $item->status === $status && $item->getRest() > 0 ? $item : throw new Exception('PLG_FINANCE_ITEM_CHANGED');
    }
}
