<?php
/**
 ***********************************************************************************************
 * Payments of fees in the cash book
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\Association\Association;
use AdmidioPlugin\Finance\Billing\StoredFee;
use AdmidioPlugin\Finance\Calculation\Decimal;
use AdmidioPlugin\Finance\CashBook\CashAccount;
use AdmidioPlugin\Finance\CashBook\CashEntry;
use AdmidioPlugin\Finance\CashBook\CashLabel;
use AdmidioPlugin\Finance\CashBook\CashLine;

/**
 * Connects the payments of the fees with the entries of the cash book. Every payment belongs to one entry at most, but an entry
 * can contain many payments, like the credit of a collection. What belongs to an association gets a line of its own.
 */
final class CashFeeService
{
    /**
     * @param Database $db The database, normally the global $gDb.
     * @param BillingService $billing The stored fees.
     * @param PaymentService $payments Their payments.
     * @param CashEntryService $entries The entries.
     * @param CashAccountService $accounts The accounts.
     * @param CashLabelService $labels The categories and cost centers.
     * @param AssociationService $associations The associations.
     */
    public function __construct(
        private readonly Database $db,
        private readonly BillingService $billing,
        private readonly PaymentService $payments,
        private readonly CashEntryService $entries,
        private readonly CashAccountService $accounts,
        public readonly CashLabelService $labels,
        private readonly AssociationService $associations
    ) {
    }

    /**
     * @return array<string,string> Returns the names of the accounts in which the user may book by UUID, the one for the fees first.
     * @throws Exception
     */
    public function getAccounts(): array
    {
        return array_column(array_filter($this->accounts->getAll(), fn (CashAccount $account): bool => !$account->isHidden && ($this->entries->rights[$account->id] ?? false)), 'name', 'uuid');
    }

    /**
     * @return array<int,Association> Returns the associations for which the club collects fees.
     * @throws Exception
     */
    public function getAssociations(): array
    {
        return array_filter($this->associations->getAll(), static fn (Association $association): bool => $association->isCollected);
    }

    /**
     * @return bool Returns true if it is known where the payments belong in the cash book.
     * @throws Exception
     */
    public function isReady(): bool
    {
        if ($this->getAccounts() === array() || $this->labels->getDefault(CashLabel::CATEGORY) === null || $this->labels->getDefault(CashLabel::CENTER) === null && $this->labels->getAll(CashLabel::CENTER, false) !== array()) {
            return false;
        }

        return array_filter($this->getAssociations(), fn (Association $association): bool => $this->getCategory($association) === '') === array();
    }

    /**
     * @param Association $association An association.
     * @return string Returns the UUID of the category for its share, empty if none is selected.
     * @throws Exception
     */
    public function getCategory(Association $association): string
    {
        return (string)array_search($association->labelId, array_map(static fn (CashLabel $label): int => $label->id, $this->labels->getAll(CashLabel::CATEGORY, false)), true);
    }

    /**
     * Store where the payments belong in the cash book.
     * @param array<string,mixed> $values UUIDs of labels: category and center, and association_ with the ID of each association.
     * @return void
     * @throws Exception if a category is missing
     */
    public function saveSetup(array $values): void
    {
        global $gL10n;

        $read = function (string $key, string $type) use ($values, $gL10n): ?CashLabel {
            $uuid = (string)($values[$key] ?? '');
            $label = $uuid === '' ? null : $this->labels->get($uuid);
            if ($label === null ? $this->labels->getAll($type, false) !== array() || $type === CashLabel::CATEGORY : $label->type !== $type) {
                throw new Exception('SYS_FIELD_EMPTY', array($gL10n->get($type === CashLabel::CATEGORY ? 'PLG_FINANCE_CATEGORY' : 'PLG_FINANCE_CENTER')));
            }

            return $label;
        };
        $category = $read('category', CashLabel::CATEGORY);
        $center = $read('center', CashLabel::CENTER);
        $categories = array_map(static fn (Association $association): ?CashLabel => $read('association_' . $association->id, CashLabel::CATEGORY), $this->getAssociations());

        $this->db->startTransaction();
        $this->labels->saveDefaults(array_filter(array($category, $center)));
        foreach ($categories as $id => $label) {
            $this->associations->saveLabel($id, $label->id);
        }
        $this->db->endTransaction();
    }

    /**
     * Read the payments that are not in the cash book yet. Those before its beginning are part of the opening balance.
     * @return array<string,array{id:int,uuid:string,feeId:int,date:string,cents:int,note:string,fee:StoredFee}> Returns the payments by UUID, the first one first.
     * @throws Exception
     */
    public function getUnbooked(): array
    {
        $begin = $this->getBegin();
        if ($begin === '') {
            return array();
        }
        $rows = array();
        $statement = $this->db->queryPrepared('SELECT * FROM ' . PaymentService::table() . ' WHERE fpa_org_id = ? AND fpa_fce_id IS NULL AND fpa_is_skipped = false AND fpa_date >= ? ORDER BY fpa_date, fpa_id', array($this->accounts->organizationId, $begin));
        while ($row = $statement->fetch()) {
            $rows[(string)$row['fpa_uuid']] = array(
                'id' => (int)$row['fpa_id'], 'uuid' => (string)$row['fpa_uuid'], 'feeId' => (int)$row['fpa_ffe_id'], 'date' => substr((string)$row['fpa_date'], 0, 10),
                'cents' => Decimal::cents((float)$row['fpa_amount']), 'note' => (string)$row['fpa_note']
            );
        }
        $fees = $this->billing->getFeesById(array_values(array_unique(array_column($rows, 'feeId'))));

        return array_map(static fn (array $row): array => $row + array('fee' => $fees[$row['feeId']]), $rows);
    }

    /**
     * Record a payment and book it at once.
     * @param string $uuid UUID of the fee.
     * @param array<string,mixed> $values The values for PaymentService::add() and account, which is empty to book it later.
     * @return StoredFee Returns the fee before the payment.
     * @throws Exception if a value is wrong
     */
    public function add(string $uuid, array $values): StoredFee
    {
        $this->entries->begin();
        $this->payments->takeAdded();
        $fee = $this->payments->add($uuid, $values);
        $this->bookAdded((string)($values['account'] ?? ''));
        $this->db->endTransaction();

        return $fee;
    }

    /**
     * Record a payment or a return that the bank has listed and book it.
     * @param StoredFee $fee The fee.
     * @param int $cents The amount in cents, negative for a return.
     * @param string $account UUID of the account.
     * @param string $date Day of the payment (Y-m-d).
     * @param array<int,CashLine> $others Further parts of the entry.
     * @return CashEntry Returns the entry.
     * @throws Exception if a value is wrong
     */
    public function addListed(StoredFee $fee, int $cents, string $account, string $date, array $others): CashEntry
    {
        $this->entries->begin();
        $this->payments->takeAdded();
        $this->payments->add($fee->uuid, array('kind' => $cents < 0 ? PaymentService::RETURN : PaymentService::PAYMENT, 'amount' => number_format(abs($cents) / 100, 2, '.', ''), 'date' => $date, 'note' => '', 'paid' => (string)Decimal::cents($fee->paid)));
        [$entry] = $this->book($this->payments->takeAdded(), $account, '', false, $others);
        $this->db->endTransaction();

        return $entry;
    }

    /**
     * Record that several fees were paid completely and book each payment at once.
     * @param array<mixed> $selection The open amounts, see PaymentService::addAll().
     * @param string $date The date of the payments.
     * @param string $account UUID of the account, empty to book them later.
     * @return int Returns the number of payments.
     * @throws Exception if a value is wrong
     */
    public function addAll(array $selection, string $date, string $account): int
    {
        $this->entries->begin();
        $this->payments->takeAdded();
        $count = $this->payments->addAll($selection, $date);
        $this->bookAdded($account);
        $this->db->endTransaction();

        return $count;
    }

    /**
     * @param string $account UUID of the account, empty if nothing shall be booked.
     * @return void
     * @throws Exception
     */
    private function bookAdded(string $account): void
    {
        $uuids = $this->payments->takeAdded();
        if ($account !== '') {
            $this->book($uuids, $account, '', false);
        }
    }

    /**
     * Put payments into the cash book. Either all are booked or none.
     * @param array<int,string> $uuids UUIDs of payments of getUnbooked().
     * @param string $accountUuid UUID of the account.
     * @param string $date Day of the entry (Y-m-d), empty to take the day of each payment.
     * @param bool $isTogether True for a single entry with all payments.
     * @param array<int,CashLine> $others Further parts of each entry, for example what the bank charges for a return.
     * @return array<int,CashEntry> Returns the entries.
     * @throws Exception if a payment was booked in the meantime or it is not known where it belongs
     */
    public function book(array $uuids, string $accountUuid, string $date, bool $isTogether, array $others = array()): array
    {
        global $gL10n;

        $account = $this->accounts->get($accountUuid);
        $this->entries->begin();
        $rows = $this->select($uuids);
        $groups = $isTogether ? array($rows) : array_map(static fn (array $row): array => array($row), $rows);
        $booked = $this->getBooked(array_column($rows, 'feeId'));
        $names = array_map(static fn (Association $association): string => $association->name, $this->associations->getAll());
        $center = $this->labels->getDefault(CashLabel::CENTER)->uuid ?? '';
        $ownCategory = $this->labels->getDefault(CashLabel::CATEGORY)->uuid ?? throw new Exception('PLG_FINANCE_CASH_FEES_NOT_READY');

        $entries = array();
        foreach ($groups as $group) {
            $sums = $shares = array();
            foreach ($group as $row) {
                $shares[$row['id']] = self::split($row['fee'], $row['cents'], $booked[$row['feeId']] ?? array(0, array()));
                $booked[$row['feeId']] = self::sum($booked[$row['feeId']] ?? array(0, array()), $row['cents'], $shares[$row['id']]);
                foreach ($shares[$row['id']] as $name => $cents) {
                    $id = array_search($name, $names, true);
                    $category = $id === false ? '' : $this->getCategory($this->associations->getAll()[$id]);
                    if ($category === '') {
                        throw new Exception('PLG_FINANCE_CASH_FEES_NO_CATEGORY', array((string)$name));
                    }
                    $sums[$category] = ($sums[$category] ?? 0) + $cents;
                }
                $sums[$ownCategory] = ($sums[$ownCategory] ?? 0) + $row['cents'] - array_sum($shares[$row['id']]);
            }
            $sums = array_filter($sums);
            if (array_sum($sums) === 0) {
                throw new Exception('PLG_FINANCE_INVALID_AMOUNT', array($gL10n->get('PLG_FINANCE_EXPORT_AMOUNT')));
            }
            $first = reset($group);
            $isSingle = count($group) === 1;
            $entry = $this->entries->add(
                $account,
                $date === '' ? max(array_column($group, 'date')) : $date,
                $isSingle ? $first['fee']->name : '',
                $isSingle ? $first['fee']->text . ($first['note'] === '' ? '' : ' (' . $first['note'] . ')') : $gL10n->get('PLG_FINANCE_CASH_FEES_TOGETHER', array((string)count($group))),
                array_merge(array_map(static fn (string $category, int $cents): CashLine => new CashLine($cents, $center, $category), array_keys($sums), $sums), $others),
                $gL10n->get('PLG_FINANCE_CASH_FEES_NO_RECEIPT')
            );
            $entries[] = $entry;
            foreach ($group as $row) {
                $this->db->queryPrepared('UPDATE ' . PaymentService::table() . ' SET fpa_fce_id = ?, fpa_shares = ? WHERE fpa_id = ?', array($entry->id, json_encode($shares[$row['id']], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT), $row['id']));
            }
        }
        $this->db->endTransaction();

        return $entries;
    }

    /**
     * Take payments off the list that are in the cash book already, for example because they were booked by hand.
     * @param array<int,string> $uuids UUIDs of payments of getUnbooked().
     * @return void
     * @throws Exception if a payment was booked in the meantime
     */
    public function skip(array $uuids): void
    {
        $this->entries->begin();
        foreach ($this->select($uuids) as $row) {
            $this->db->queryPrepared('UPDATE ' . PaymentService::table() . ' SET fpa_is_skipped = true WHERE fpa_id = ?', array($row['id']));
        }
        $this->db->endTransaction();
    }

    /**
     * Find out which part of a payment belongs to associations. Their share is paid first, because the club has to pass it on, and
     * it is the last one that is given back.
     * @param StoredFee $fee The fee.
     * @param int $cents The payment in cents, negative for a return.
     * @param array{int,array<string,int>} $booked What was paid before and the shares of the associations in it.
     * @return array<string,int> Returns the shares in this payment by name of the association. The rest belongs to the club.
     */
    public static function split(StoredFee $fee, int $cents, array $booked): array
    {
        $wanted = array();
        foreach ($fee->getItems() as $item) {
            if (($item['association'] ?? '') !== '') {
                $wanted[$item['association']] = ($wanted[$item['association']] ?? 0) + Decimal::cents((float)$item['amount']);
            }
        }
        // whoever pays too much does not pay more to an association
        $rest = max(0, $booked[0] + $cents);
        $shares = array();
        foreach ($wanted as $name => $share) {
            $share = max(0, min($rest, $share));
            $rest -= $share;
            $shares[$name] = $share - ($booked[1][$name] ?? 0);
        }

        return array_filter($shares);
    }

    /**
     * @param array{int,array<string,int>} $booked A sum and its shares.
     * @param int $cents Another payment.
     * @param array<string,int> $shares Its shares.
     * @return array{int,array<string,int>} Returns both together.
     */
    private static function sum(array $booked, int $cents, array $shares): array
    {
        foreach ($shares as $name => $share) {
            $booked[1][$name] = ($booked[1][$name] ?? 0) + $share;
        }

        return array($booked[0] + $cents, $booked[1]);
    }

    /**
     * @param array<int,int> $feeIds IDs of fees.
     * @return array<int,array{int,array<string,int>}> Returns what was paid for them so far, as split() needs it. Payments that
     *         are not in the cash book count only if they never will be.
     * @throws Exception
     */
    private function getBooked(array $feeIds): array
    {
        $booked = array();
        $fees = $this->billing->getFeesById(array_values(array_unique($feeIds)));
        foreach (array_chunk(array_keys($fees), 500) as $ids) {
            $statement = $this->db->queryPrepared('SELECT * FROM ' . PaymentService::table() . ' WHERE fpa_ffe_id IN (' . Database::getQmForValues($ids) . ') AND (fpa_fce_id IS NOT NULL OR fpa_is_skipped = true OR fpa_date < ?) ORDER BY fpa_date, fpa_id', array_merge($ids, array($this->getBegin())));
            while ($row = $statement->fetch()) {
                $id = (int)$row['fpa_ffe_id'];
                $booked[$id] ??= array(0, array());
                $cents = Decimal::cents((float)$row['fpa_amount']);
                $booked[$id] = self::sum($booked[$id], $cents, (string)$row['fpa_fce_id'] === '' ? self::split($fees[$id], $cents, $booked[$id]) : (array)json_decode((string)$row['fpa_shares'], true));
            }
        }

        return $booked;
    }

    /**
     * @param array<int,string> $uuids UUIDs of payments.
     * @return array<string,array{id:int,uuid:string,feeId:int,date:string,cents:int,note:string,fee:StoredFee}> Returns the payments.
     * @throws Exception if one of them is not waiting any more or nothing is selected
     */
    private function select(array $uuids): array
    {
        if ($uuids === array()) {
            throw new Exception('PLG_FINANCE_PAYMENT_NOTHING_SELECTED');
        }
        $rows = array_intersect_key($this->getUnbooked(), array_flip($uuids));
        if (count($rows) !== count(array_unique($uuids))) {
            throw new Exception('PLG_FINANCE_CASH_FEES_OUTDATED');
        }

        return $rows;
    }

    /**
     * @return string Returns the day (Y-m-d) with which the cash book begins, empty if there is no account.
     * @throws Exception
     */
    private function getBegin(): string
    {
        $days = array_column($this->accounts->getAll(), 'openingDate');

        return $days === array() ? '' : min($days);
    }
}
