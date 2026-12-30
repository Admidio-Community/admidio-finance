<?php
/**
 ***********************************************************************************************
 * Collects fees by direct debit
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\Billing\StoredFee;
use AdmidioPlugin\Finance\DirectDebit\BankingDays;
use AdmidioPlugin\Finance\DirectDebit\Collection;
use AdmidioPlugin\Finance\DirectDebit\CollectionItem;
use AdmidioPlugin\Finance\DirectDebit\CollectionPlan;
use AdmidioPlugin\Finance\DirectDebit\Creditor;
use AdmidioPlugin\Finance\DirectDebit\Debtor;
use AdmidioPlugin\Finance\DirectDebit\MandateReference;
use AdmidioPlugin\Finance\DirectDebit\PlanEntry;
use AdmidioPlugin\Finance\DirectDebit\Purpose;
use AdmidioPlugin\Finance\DirectDebit\SepaFile;
use DateTimeImmutable;
use Ramsey\Uuid\Uuid;

/**
 * Prepares, completes and discards collections of one organization. While a collection is running, its fees
 * are protected against changes and against a second collection. The payments are recorded by the core.
 */
final class CollectionService
{
    /** Days between today and the suggested due date, because payers normally have to be informed 14 days before. */
    public const NOTICE_DAYS = 14;

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The organization that collects.
     * @param BillingService $billing The stored fees.
     * @param PaymentService $payments Records the payments.
     * @param AccountService $accounts The accounts and mandates. Only who may manage them may use this class.
     * @param MemberService $members For names and addresses.
     * @param Creditor $creditor The club as creditor.
     * @param string $currency The currency of the organization. SEPA direct debits only exist in euros.
     * @param bool $withNames True if the purpose contains the names of the people the fee is for.
     */
    public function __construct(
        private readonly Database $db,
        private readonly int $organizationId,
        private readonly BillingService $billing,
        private readonly PaymentService $payments,
        private readonly AccountService $accounts,
        private readonly MemberService $members,
        private readonly Creditor $creditor,
        private readonly string $currency = '€',
        private readonly bool $withNames = false
    ) {
    }

    /**
     * @return array<int,string> Returns the language keys of everything that prevents any collection.
     * @throws Exception
     */
    public function getObstacles(): array
    {
        $issues = $this->creditor->getIssues();
        if (!in_array(strtoupper(trim($this->currency)), array('€', 'EUR', 'EURO', '&EURO;'), true)) {
            $issues[] = 'PLG_FINANCE_CREDITOR_CURRENCY';
        }
        if (!$this->accounts->hasFields()) {
            $issues[] = 'PLG_FINANCE_ACCOUNT_FIELDS_MISSING';
        }

        return $issues;
    }

    /**
     * Find the next possible due date.
     * @param string $wish The wanted day, empty for a suggestion.
     * @param string $today The current day.
     * @return string Returns the wanted day or the next one on which the banks collect.
     */
    public static function getDueDate(string $wish, string $today): string
    {
        $now = new DateTimeImmutable($today);
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $wish);
        if ($date === false || $date->format('Y-m-d') !== $wish || $date > $now->modify('+1 year')) {
            $date = $now->modify('+' . self::NOTICE_DAYS . ' days');
        }

        return BankingDays::next(max($date, $now->modify('+1 day')))->format('Y-m-d');
    }

    /**
     * Check which open fees of a year can be collected. Nothing is stored.
     * @param int $year The calendar year.
     * @param string $dueDate The due date.
     * @param string $today The current day.
     * @return CollectionPlan Returns the plan.
     * @throws Exception
     */
    public function plan(int $year, string $dueDate, string $today = DATE_NOW): CollectionPlan
    {
        $this->checkRights();
        $fees = $this->billing->getFees($year);
        $userIds = array_values(array_filter(array_map(static fn (StoredFee $fee): ?int => $fee->payerId, $fees)));
        $addresses = $this->members->getAddresses($userIds);
        $accounts = array();
        $debtors = array();
        foreach ($userIds as $userId) {
            $accounts[$userId] = $this->accounts->getAccount($userId);
            $address = $addresses[$userId] ?? array();
            $debtors[$userId] = new Debtor(
                $accounts[$userId]->holder !== '' ? $accounts[$userId]->holder : ($address['FIRST_NAME'] ?? '') . ' ' . ($address['LAST_NAME'] ?? ''),
                $address['STREET'] ?? '',
                $address['POSTCODE'] ?? '',
                $address['CITY'] ?? '',
                $address['COUNTRY'] ?? ''
            );
        }

        return CollectionPlan::create($fees, $accounts, $debtors, $this->accounts->getReferences(), $this->getLastCollections(), $dueDate, $today);
    }

    /**
     * Store a collection. Either all direct debits are stored or none.
     * @param int $year The calendar year.
     * @param string $dueDate The due date.
     * @param string $fingerprint The fingerprint of the plan that was shown.
     * @param array<mixed> $skipped UUIDs of the fees that shall not be collected.
     * @return string Returns the UUID of the collection.
     * @throws Exception if the plan has changed or nothing is left
     */
    public function prepare(int $year, string $dueDate, string $fingerprint, array $skipped = array()): string
    {
        $plan = $this->plan($year, $dueDate);
        if ($this->getObstacles() !== array() || self::getDueDate($dueDate, DATE_NOW) !== $dueDate || !hash_equals($plan->getFingerprint(), $fingerprint)) {
            throw new Exception('PLG_FINANCE_COLLECTION_OUTDATED');
        }
        $entries = array_filter($plan->getEntries(PlanEntry::READY), static fn (PlanEntry $entry): bool => !in_array($entry->fee->uuid, $skipped, true));
        if ($entries === array()) {
            throw new Exception('PLG_FINANCE_COLLECTION_EMPTY');
        }

        $people = $this->getPeople($entries);
        $uuid = (string)Uuid::uuid4();
        $this->db->startTransaction();
        // this also prevents that two people collect the same fee at the same time
        $this->billing->reserve(array_keys($entries));
        $this->db->queryPrepared(
            'INSERT INTO ' . self::table() . ' (fco_uuid, fco_org_id, fco_year, fco_due_date, fco_creditor_name, fco_creditor_iban, fco_creditor_bic, fco_creditor_id, fco_usr_id_create, fco_timestamp_create) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            array($uuid, $this->organizationId, $year, $dueDate, $this->creditor->name, $this->creditor->iban, $this->creditor->bic, $this->creditor->id, BillingService::userId(), DATETIME_NOW)
        );
        $id = (int)$this->db->queryPrepared('SELECT fco_id FROM ' . self::table() . ' WHERE fco_uuid = ?', array($uuid))->fetchColumn();
        foreach ($entries as $feeId => $entry) {
            $account = $entry->account;
            $isNewAccount = $account->originalBank !== '' || $account->originalIban !== '';
            $debtor = $entry->debtor;
            $this->db->queryPrepared(
                'INSERT INTO ' . self::itemTable() . '
                        (fci_fco_id, fci_ffe_id, fci_usr_id, fci_amount, fci_name, fci_iban, fci_bic, fci_reference, fci_mandate_date, fci_original_reference, fci_is_new_account, fci_text, fci_street, fci_postcode, fci_city, fci_country)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ' . ($isNewAccount ? 'true' : 'false') . ', ?, ?, ?, ?, ?)',
                array_merge(
                    array($id, $feeId, $entry->fee->payerId, $entry->fee->getOpen(), $debtor->name, $account->iban, $account->bic, $account->reference, $account->date, $account->originalReference, Purpose::create($entry->fee->text, $people[$feeId] ?? array())),
                    // the address is only stored if the bank needs it
                    $entry->needsAddress() ? array($debtor->street, $debtor->postcode, $debtor->city, $debtor->country) : array('', '', '', '')
                )
            );
        }
        $this->db->endTransaction();

        return $uuid;
    }

    /**
     * Read the names for the purpose. Nothing is read if the club does not want them there.
     * @param array<int,PlanEntry> $entries The entries by ID of the fee.
     * @return array<int,array<int,array{string,string}>> Returns first and last names by ID of the fee.
     * @throws Exception
     */
    private function getPeople(array $entries): array
    {
        if (!$this->withNames) {
            return array();
        }
        $ids = array_map(static fn (PlanEntry $entry): array => array_values(array_unique(array_map('intval', array_column($entry->fee->getItems(), 'person')))), $entries);
        $names = $this->members->getAddresses(array_merge(...array_values($ids)));

        return array_map(static fn (array $userIds): array => array_map(static fn (int $userId): array => array($names[$userId]['FIRST_NAME'] ?? '', $names[$userId]['LAST_NAME'] ?? ''), $userIds), $ids);
    }

    /**
     * Create the file for the bank.
     * @param Collection $collection The collection.
     * @return string Returns the content of the file.
     * @throws Exception if the collection is completed, because the complete accounts are not stored any more
     */
    public function getFile(Collection $collection): string
    {
        $this->checkRights();
        if ($collection->isCompleted()) {
            throw new Exception('PLG_FINANCE_COLLECTION_OUTDATED');
        }

        return SepaFile::create($collection, $this->getItems($collection));
    }

    /**
     * Record the payments of a collection and forget the changes that were reported to the bank. After that the
     * complete accounts are not needed any more and are removed from the collection.
     * @param string $uuid UUID of the collection.
     * @param string $today The current day.
     * @return Collection Returns the collection before.
     * @throws Exception if it is not due or was already completed
     */
    public function complete(string $uuid, string $today = DATE_NOW): Collection
    {
        global $gL10n;

        $this->checkRights();
        $collection = $this->getCollection($uuid);
        if ($collection->isCompleted()) {
            throw new Exception('PLG_FINANCE_COLLECTION_OUTDATED');
        }
        if ($collection->dueDate > $today) {
            throw new Exception('PLG_FINANCE_COLLECTION_NOT_DUE');
        }

        $items = $this->getItems($collection);
        $amounts = array();
        $collected = array();
        foreach ($items as $item) {
            $amounts[$item->feeId] = $item->amount;
            if ($item->userId !== null) {
                $collected[$item->userId] = array($item->iban, $item->reference);
            }
        }

        $this->db->startTransaction();
        $changed = $this->db->queryPrepared('UPDATE ' . self::table() . ' SET fco_timestamp_complete = ?, fco_usr_id_complete = ? WHERE fco_id = ? AND fco_timestamp_complete IS NULL', array(DATETIME_NOW, BillingService::userId(), $collection->id));
        if ($changed->rowCount() !== 1) {
            $this->db->rollback();
            throw new Exception('PLG_FINANCE_COLLECTION_OUTDATED');
        }
        $this->payments->addCollected($amounts, $collection->dueDate, $gL10n->get('PLG_FINANCE_COLLECTION'));
        $this->accounts->reportCollected($collected);
        $this->db->queryPrepared('UPDATE ' . self::itemTable() . ' SET fci_iban = RIGHT(fci_iban, 4), fci_bic = NULL, fci_street = NULL, fci_postcode = NULL, fci_city = NULL, fci_country = NULL WHERE fci_fco_id = ?', array($collection->id));
        $this->db->endTransaction();

        return $collection;
    }

    /**
     * Remove a collection that was never carried out. Its fees can be changed and collected again.
     * @param string $uuid UUID of the collection.
     * @return Collection Returns the removed collection.
     * @throws Exception if it is completed
     */
    public function discard(string $uuid): Collection
    {
        $this->checkRights();
        $collection = $this->getCollection($uuid);
        if ($collection->isCompleted()) {
            throw new Exception('PLG_FINANCE_COLLECTION_OUTDATED');
        }
        $feeIds = array_map(static fn (CollectionItem $item): int => $item->feeId, $this->getItems($collection));

        $this->db->startTransaction();
        $deleted = $this->db->queryPrepared('DELETE FROM ' . self::table() . ' WHERE fco_id = ? AND fco_timestamp_complete IS NULL', array($collection->id));
        if ($deleted->rowCount() !== 1) {
            $this->db->rollback();
            throw new Exception('PLG_FINANCE_COLLECTION_OUTDATED');
        }
        $this->billing->release($feeIds);
        $this->db->endTransaction();

        return $collection;
    }

    /**
     * @return array<int,Collection> Returns all collections, the latest one first.
     * @throws Exception
     */
    public function getCollections(): array
    {
        $this->checkRights();

        return $this->read('', array());
    }

    /**
     * @param string $uuid UUID of a collection.
     * @return Collection Returns the collection.
     * @throws Exception if it does not exist in this organization
     */
    public function getCollection(string $uuid): Collection
    {
        $this->checkRights();
        $collections = $uuid === '' ? array() : $this->read(' AND fco_uuid = ?', array($uuid));
        if ($collections === array()) {
            throw new Exception('PLG_FINANCE_COLLECTION_NOT_FOUND');
        }

        return $collections[0];
    }

    /**
     * @param Collection $collection A collection.
     * @return array<int,CollectionItem> Returns its direct debits.
     * @throws Exception
     */
    public function getItems(Collection $collection): array
    {
        $this->checkRights();
        $statement = $this->db->queryPrepared('SELECT * FROM ' . self::itemTable() . ' WHERE fci_fco_id = ? ORDER BY fci_id', array($collection->id));

        $items = array();
        while ($row = $statement->fetch()) {
            $items[] = new CollectionItem(
                (int)$row['fci_id'],
                (int)$row['fci_ffe_id'],
                $row['fci_usr_id'] === null ? null : (int)$row['fci_usr_id'],
                (float)$row['fci_amount'],
                (string)$row['fci_name'],
                (string)$row['fci_iban'],
                (string)$row['fci_bic'],
                (string)$row['fci_reference'],
                substr((string)$row['fci_mandate_date'], 0, 10),
                (string)$row['fci_original_reference'],
                (bool)$row['fci_is_new_account'],
                (string)$row['fci_text'],
                (string)$row['fci_street'],
                (string)$row['fci_postcode'],
                (string)$row['fci_city'],
                (string)$row['fci_country'],
                (string)$row['fci_timestamp_notified'],
                (bool)$row['fci_is_notify_failed']
            );
        }

        return $items;
    }

    /**
     * @return array<string,string> Returns the date of the last completed collection by MandateReference::key().
     * @throws Exception
     */
    private function getLastCollections(): array
    {
        $statement = $this->db->queryPrepared(
            'SELECT fci_reference, MAX(fco_due_date) AS last_date FROM ' . self::itemTable() . ' INNER JOIN ' . self::table() . ' ON fco_id = fci_fco_id
              WHERE fco_org_id = ? AND fco_timestamp_complete IS NOT NULL GROUP BY fci_reference',
            array($this->organizationId)
        );
        $dates = array();
        while ($row = $statement->fetch()) {
            $key = MandateReference::key((string)$row['fci_reference']);
            $dates[$key] = max($dates[$key] ?? '', substr((string)$row['last_date'], 0, 10));
        }

        return $dates;
    }

    /**
     * Read collections. One without direct debits is left out, its fees were deleted after the retention period.
     * @param string $condition Further condition.
     * @param array<int,mixed> $parameters Values of the condition.
     * @return array<int,Collection> Returns the collections, the latest one first.
     * @throws Exception
     */
    private function read(string $condition, array $parameters): array
    {
        $statement = $this->db->queryPrepared(
            'SELECT * FROM ' . self::table() . '
         INNER JOIN (SELECT fci_fco_id, COUNT(*) AS item_count, SUM(fci_amount) AS item_total FROM ' . self::itemTable() . ' GROUP BY fci_fco_id) AS items ON fci_fco_id = fco_id
              WHERE fco_org_id = ?' . $condition . ' ORDER BY fco_due_date DESC, fco_id DESC',
            array_merge(array($this->organizationId), $parameters)
        );

        $collections = array();
        while ($row = $statement->fetch()) {
            $collections[] = new Collection(
                (int)$row['fco_id'],
                (string)$row['fco_uuid'],
                (int)$row['fco_year'],
                substr((string)$row['fco_due_date'], 0, 10),
                new Creditor((string)$row['fco_creditor_name'], (string)$row['fco_creditor_iban'], (string)$row['fco_creditor_bic'], (string)$row['fco_creditor_id']),
                (string)$row['fco_timestamp_create'],
                (string)$row['fco_timestamp_complete'],
                (int)$row['item_count'],
                (float)$row['item_total']
            );
        }

        return $collections;
    }

    /**
     * @return void
     * @throws Exception if the current user may not manage accounts
     */
    public function checkRights(): void
    {
        if (!$this->accounts->canEdit) {
            throw new Exception('SYS_NO_RIGHTS');
        }
    }

    /**
     * @return string Returns the name of the table with the collections.
     */
    public static function table(): string
    {
        return TABLE_PREFIX . '_finance_collections';
    }

    /**
     * @return string Returns the name of the table with the direct debits.
     */
    public static function itemTable(): string
    {
        return TABLE_PREFIX . '_finance_collection_items';
    }
}
