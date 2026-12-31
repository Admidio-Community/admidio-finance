<?php
/**
 ***********************************************************************************************
 * Statements of the bank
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
use AdmidioPlugin\Finance\CashBook\CashLine;
use AdmidioPlugin\Finance\CashBook\Movement;
use AdmidioPlugin\Finance\CashBook\Statement;
use AdmidioPlugin\Finance\CashBook\StatementReader;
use AdmidioPlugin\Finance\DirectDebit\Iban;
use DateTimeImmutable;

/**
 * Keeps what the bank tells and compares it with the cash book. A movement never becomes an entry on its own, it is only
 * connected with one.
 */
final class CashStatementService
{
    public const TABLE = TABLE_PREFIX . '_finance_cash_statements';
    public const TABLE_MOVEMENTS = TABLE_PREFIX . '_finance_cash_movements';

    /** Days between the entry and the movement that still allow to connect them without asking. */
    private const DAYS = 5;
    /** The same if somebody chooses the entry. */
    private const DAYS_CHOICE = 60;

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param CashAccountService $accounts The accounts.
     * @param CashEntryService $entries The entries, which also know the rights of the current user.
     * @param CashRuleService $rules The rules for suggestions.
     */
    public function __construct(private readonly Database $db, private readonly CashAccountService $accounts, private readonly CashEntryService $entries, private readonly CashRuleService $rules)
    {
    }

    /**
     * @return array<int,CashAccount> Returns the accounts in which the user may book and for which there can be statements, by ID.
     * @throws Exception
     */
    public function getAccounts(): array
    {
        return array_filter($this->accounts->getAll(), fn (CashAccount $account): bool => $account->kind !== CashAccount::CASH && !$account->isHidden && ($this->entries->rights[$account->id] ?? false));
    }

    /**
     * Read a file of the bank. Movements that are known already are left out, so files may overlap.
     * @param string $path Path of the file.
     * @param string $accountUuid UUID of the account if the file does not contain its IBAN.
     * @return array{new:int,known:int,before:int,skipped:int,matched:int} Returns how many movements are new, were known, belong
     *         to the time before the cash book, could not be read, and were connected with an entry.
     * @throws Exception if the file can not be read or belongs to another account
     */
    public function import(string $path, string $accountUuid): array
    {
        $result = array('new' => 0, 'known' => 0, 'before' => 0, 'skipped' => 0, 'matched' => 0);
        $statements = StatementReader::read($path);
        usort($statements, static fn (Statement $first, Statement $second): int => array($first->begin, $first->end) <=> array($second->begin, $second->end));

        $this->entries->begin();
        foreach ($statements as $statement) {
            $account = $this->findAccount($statement->iban, $accountUuid);
            // some banks list movements of the days around the period as well
            $dates = array_merge(array($statement->begin, $statement->end), array_column($statement->movements, 'date'));
            $known = $this->countKeys($account, min($dates), max($dates));
            $new = array();
            foreach ($statement->movements as $movement) {
                if ($movement->date < $account->openingDate) {
                    ++$result['before'];
                } elseif (($known[$movement->getKey()] ?? 0) > 0) {
                    // the same payment can really happen twice on a day, so they are counted
                    --$known[$movement->getKey()];
                    ++$result['known'];
                } else {
                    $new[] = $movement;
                }
            }
            $result['skipped'] += $statement->skipped;
            $result['new'] += count($new);
            if ($new !== array() || !$this->isStored($account, $statement)) {
                $this->store($account, $statement, $new);
                $result['matched'] += $this->connect($account);
            }
        }
        $this->db->endTransaction();

        return $result;
    }

    /**
     * @param string $uuid UUID of a movement.
     * @return Movement Returns the movement.
     * @throws Exception if it does not exist or the user may not book in its account
     */
    public function get(string $uuid): Movement
    {
        $movement = $this->read('fcm_uuid = ?', array($uuid))[0] ?? null;
        if ($movement === null || !isset($this->getAccounts()[$movement->accountId])) {
            throw new Exception('PLG_FINANCE_MOVEMENT_GONE');
        }

        return $movement;
    }

    /**
     * @return array<int,Movement> Returns the movements for which there is no entry yet, the first one first.
     * @throws Exception
     */
    public function getOpen(): array
    {
        $ids = array_keys($this->getAccounts());

        return $ids === array() ? array() : $this->read('fcm_fca_id IN (' . Database::getQmForValues($ids) . ') AND fcm_fce_id IS NULL AND fcm_is_ignored = false', $ids);
    }

    /**
     * @param Statement $statement A stored statement.
     * @return array<int,Movement> Returns its movements. Those that an earlier statement contained as well belong to that one.
     * @throws Exception
     */
    public function getMovements(Statement $statement): array
    {
        return $this->read('fcm_fcs_id = (SELECT fcs_id FROM ' . self::TABLE . ' WHERE fcs_uuid = ?)', array($statement->uuid));
    }

    /**
     * Find movements that are decided and older than the club needs the texts of the bank.
     * @param int $months Number of months, 0 for no limit.
     * @return array<int,Movement> Returns the movements that still contain names and account numbers.
     * @throws Exception
     */
    public function getExpired(int $months): array
    {
        return $months < 1 ? array() : $this->read('fcm_key IS NULL AND (fcm_fce_id IS NOT NULL OR fcm_is_ignored = true) AND fcm_date < ?', array((new DateTimeImmutable(DATE_NOW))->modify('-' . $months . ' months')->format('Y-m-d')));
    }

    /**
     * Remove names, account numbers and texts. Day and amount stay for the comparison, and the key recognizes the movement if
     * the same file is read again. It cannot be undone.
     * @param int $months Number of months, 0 for no limit.
     * @return int Returns the number of movements.
     * @throws Exception
     */
    public function clean(int $months): int
    {
        $this->entries->begin();
        $movements = $this->getExpired($months);
        foreach ($movements as $movement) {
            $this->db->queryPrepared('UPDATE ' . self::TABLE_MOVEMENTS . ' SET fcm_key = ?, fcm_partner = NULL, fcm_iban = NULL, fcm_purpose = NULL, fcm_text = NULL, fcm_reference = NULL, fcm_mandate = NULL WHERE fcm_id = ?', array($movement->getKey(), $movement->id));
        }
        $this->db->endTransaction();

        return count($movements);
    }

    /**
     * @param string $uuid UUID of a statement.
     * @return Statement Returns the statement without its movements.
     * @throws Exception if it does not exist or the user may not book in its account
     */
    public function getStatement(string $uuid): Statement
    {
        return array_column($this->getStatements(), null, 'uuid')[$uuid] ?? throw new Exception('PLG_FINANCE_MOVEMENT_GONE');
    }

    /**
     * @param Movement $movement A movement.
     * @return array<int,CashEntry> Returns the entries with the same amount that are not on a statement yet, the closest one first.
     * @throws Exception
     */
    public function getCandidates(Movement $movement): array
    {
        $candidates = array_filter($this->getUnconnected($movement->accountId, self::shift($movement->date, -self::DAYS_CHOICE), self::shift($movement->date, self::DAYS_CHOICE)), static fn (CashEntry $entry): bool => $entry->cents === $movement->cents);
        usort($candidates, static fn (CashEntry $first, CashEntry $second): int => self::getDistance($first->date, $movement->date) <=> self::getDistance($second->date, $movement->date));

        return $candidates;
    }

    /**
     * Use the rules of the club, or else look up how the last payment of the same partner was booked.
     * @param Movement $movement A movement.
     * @return array<int,CashLine> Returns the parts for a new entry, nothing if there is no example.
     * @throws Exception
     */
    public function suggest(Movement $movement): array
    {
        $lines = $this->rules->suggest($movement);
        if ($lines !== array()) {
            return $lines;
        }
        if ($movement->iban === '' && $movement->partner === '') {
            return array();
        }
        $column = $movement->iban === '' ? 'fcm_partner' : 'fcm_iban';
        $uuid = (string)$this->db->queryPrepared(
            'SELECT fce_uuid FROM ' . self::TABLE_MOVEMENTS . ' INNER JOIN ' . CashEntryService::TABLE . ' ON fce_id = fcm_fce_id WHERE fcm_fca_id = ? AND ' . $column . ' = ? AND fcm_amount ' . ($movement->cents < 0 ? '<' : '>') . ' 0 AND fce_status = ? AND fce_transfer IS NULL ORDER BY fcm_date DESC, fcm_id DESC LIMIT 1',
            array($movement->accountId, $movement->iban === '' ? $movement->partner : $movement->iban, CashEntry::BOOKED)
        )->fetchColumn();
        $example = $uuid === '' ? null : $this->entries->get($uuid);
        if ($example === null || $example->isConnected()) {
            return array();
        }

        return self::adapt($example->lines, $movement->cents);
    }

    /**
     * Use the parts of an entry for another amount. The largest part gets the difference.
     * @param array<int,CashLine> $lines The parts.
     * @param int $cents The new amount.
     * @return array<int,CashLine> Returns the new parts, or only the largest one if the others are too large now.
     */
    public static function adapt(array $lines, int $cents): array
    {
        $amounts = array_map(abs(...), array_column($lines, 'cents'));
        $largest = array_search(max($amounts), $amounts, true);
        $rest = $lines[$largest]->cents + $cents - array_sum(array_column($lines, 'cents'));
        if (($rest <=> 0) !== ($cents <=> 0)) {
            $lines = array($lines[$largest]);
            [$largest, $rest] = array(0, $cents);
        }

        return array_map(static fn (CashLine $line, int $index): CashLine => new CashLine($index === $largest ? $rest : $line->cents, $line->center, $line->category, $line->text), $lines, array_keys($lines));
    }

    /**
     * Create an entry for a movement.
     * @param string $uuid UUID of the movement.
     * @param array<string,mixed> $values The values for CashEntryService::save().
     * @param array<string,string> $files Names of receipts by the paths of their files.
     * @return string Returns the UUID of the entry.
     * @throws Exception if a value is wrong or does not fit to the movement
     */
    public function book(string $uuid, array $values, array $files = array()): string
    {
        return $this->bookWith($uuid, fn (): CashEntry => $this->entries->get($this->entries->save('', array('book' => '1') + $values, $files)))->uuid;
    }

    /**
     * Create an entry for a movement in another way. Either everything is stored or nothing.
     * @param string $uuid UUID of the movement.
     * @param callable(Movement):CashEntry $create Creates the entry.
     * @return CashEntry Returns the entry.
     * @throws Exception if somebody has decided about the movement in the meantime or the entry does not fit to it
     */
    public function bookWith(string $uuid, callable $create): CashEntry
    {
        $this->entries->begin();
        $movement = $this->requireOpen($uuid);
        $entry = $create($movement);
        $this->link($movement, $entry);
        $this->db->endTransaction();

        return $entry;
    }

    /**
     * Connect a movement with an entry that exists already.
     * @param string $uuid UUID of the movement.
     * @param string $entryUuid UUID of the entry.
     * @return void
     * @throws Exception if they do not fit together
     */
    public function match(string $uuid, string $entryUuid): void
    {
        $this->entries->begin();
        $movement = $this->requireOpen($uuid);
        $entry = array_column($this->getCandidates($movement), null, 'uuid')[$entryUuid] ?? throw new Exception('PLG_FINANCE_BOOKING_CHANGED');
        $this->link($movement, $entry);
        $this->db->endTransaction();
    }

    /**
     * Take back the decision about a movement. The entry stays as it is.
     * @param string $uuid UUID of the movement.
     * @return void
     * @throws Exception
     */
    public function release(string $uuid): void
    {
        $this->db->queryPrepared('UPDATE ' . self::TABLE_MOVEMENTS . ' SET fcm_fce_id = NULL, fcm_is_ignored = false WHERE fcm_id = ?', array($this->get($uuid)->id));
    }

    /**
     * Note that a movement needs no entry.
     * @param string $uuid UUID of the movement.
     * @return void
     * @throws Exception if there is an entry for it
     */
    public function ignore(string $uuid): void
    {
        $this->entries->begin();
        $this->db->queryPrepared('UPDATE ' . self::TABLE_MOVEMENTS . ' SET fcm_is_ignored = true WHERE fcm_id = ?', array($this->requireOpen($uuid)->id));
        $this->db->endTransaction();
    }

    /**
     * Remove a statement that was read by mistake. The entries stay.
     * @param string $uuid UUID of the statement.
     * @return void
     * @throws Exception if it belongs to a month that is closed or was closed before
     */
    public function delete(string $uuid): void
    {
        $this->entries->begin();
        // a month that was opened again only accepts additional entries
        if ($this->getStatement($uuid)->begin <= $this->entries->getOnceClosedUntil()) {
            throw new Exception('PLG_FINANCE_BOOKING_CLOSED');
        }
        // the movements disappear with it
        $this->db->queryPrepared('DELETE FROM ' . self::TABLE . ' WHERE fcs_uuid = ?', array($uuid));
        $this->db->endTransaction();
    }

    /**
     * @return array<int,Statement> Returns the statements without their movements, the last one first.
     * @throws Exception
     */
    public function getStatements(): array
    {
        $ids = array_keys($this->getAccounts());
        $statements = array();
        $statement = $ids === array() ? null : $this->db->queryPrepared('SELECT * FROM ' . self::TABLE . ' WHERE fcs_fca_id IN (' . Database::getQmForValues($ids) . ') ORDER BY fcs_end DESC, fcs_id DESC', $ids);
        while ($row = $statement?->fetch()) {
            $statements[] = new Statement(
                '',
                (string)$row['fcs_number'],
                substr((string)$row['fcs_begin'], 0, 10),
                substr((string)$row['fcs_end'], 0, 10),
                $row['fcs_opening'] === null ? null : Decimal::cents((float)$row['fcs_opening']),
                $row['fcs_closing'] === null ? null : Decimal::cents((float)$row['fcs_closing']),
                array(),
                0,
                (string)$row['fcs_uuid'],
                (int)$row['fcs_fca_id'],
                (bool)$row['fcs_is_complete']
            );
        }

        return $statements;
    }

    /**
     * Compare the accounts with their statements.
     * @return array<int,array{date:string,bank:int|null,book:int,open:int,gaps:array<int,array{string,string}>,missing:array<int,CashEntry>}>
     *         Returns for each account with statements by its ID: the last day that is compared, the balance of the bank, the one of
     *         the cash book, the number of movements without entry, the gaps between the statements, and the entries that the
     *         bank does not know.
     * @throws Exception
     */
    public function compare(): array
    {
        $statements = $this->getStatements();
        $open = array_count_values(array_column($this->getOpen(), 'accountId'));
        $results = array();
        foreach ($this->getAccounts() as $id => $account) {
            $own = array_values(array_filter($statements, static fn (Statement $statement): bool => $statement->accountId === $id));
            if ($own === array()) {
                continue;
            }
            // the last balance counts, even if a later file has none
            $last = array_values(array_filter($own, static fn (Statement $statement): bool => $statement->closing !== null))[0] ?? $own[0];
            $results[$id] = array(
                'date' => $last->end,
                'bank' => $last->closing,
                'book' => $this->entries->getBalance($account, $last->end),
                'open' => $open[$id] ?? 0,
                'gaps' => Statement::findGaps($own),
                'missing' => array_values($this->getUnconnected($id, max($account->openingDate, min(array_column($own, 'begin'))), $last->end))
            );
        }

        return $results;
    }

    /**
     * @param string $iban The IBAN in the file, empty if there is none.
     * @param string $chosen UUID of the account that was chosen, empty for none.
     * @return CashAccount Returns the account of the file.
     * @throws Exception if it is not clear or not allowed
     */
    private function findAccount(string $iban, string $chosen): CashAccount
    {
        $accounts = $this->getAccounts();
        $account = array_values(array_filter($accounts, static fn (CashAccount $account): bool => $iban !== '' && $account->iban === $iban))[0] ?? null;
        $chosen = array_column($accounts, null, 'uuid')[$chosen] ?? null;
        // an old number of the account in the file says nothing, but another IBAN does
        if ($account === null && $chosen !== null && (!Iban::isValid($iban) || $chosen->iban === '')) {
            $account = $chosen;
        }
        if ($account === null || $chosen !== null && $chosen !== $account) {
            throw new Exception($iban === '' ? 'PLG_FINANCE_STATEMENT_CHOOSE' : 'PLG_FINANCE_STATEMENT_OTHER', array($iban));
        }

        return $account;
    }

    /**
     * @param CashAccount $account An account.
     * @param string $begin First day.
     * @param string $end Last day.
     * @return array<string,int> Returns how often each movement is stored by its key.
     * @throws Exception
     */
    private function countKeys(CashAccount $account, string $begin, string $end): array
    {
        return array_count_values(array_map(static fn (Movement $movement): string => $movement->getKey(), $this->read('fcm_fca_id = ? AND fcm_date BETWEEN ? AND ?', array($account->id, $begin, $end))));
    }

    /**
     * @param CashAccount $account The account.
     * @param Statement $statement A statement without new movements.
     * @return bool Returns true if it tells nothing new.
     * @throws Exception
     */
    private function isStored(CashAccount $account, Statement $statement): bool
    {
        foreach ($this->getStatements() as $other) {
            if ($other->accountId === $account->id && $other->begin <= $statement->begin && $other->end >= $statement->end && ($statement->closing === null || $other->end > $statement->end || $other->closing === $statement->closing)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param CashAccount $account The account.
     * @param Statement $statement The statement.
     * @param array<int,Movement> $movements Its movements that are new.
     * @return void
     * @throws Exception
     */
    private function store(CashAccount $account, Statement $statement, array $movements): void
    {
        $record = new Entity($this->db, self::TABLE, 'fcs');
        $record->setValue('fcs_fca_id', $account->id);
        $record->setValue('fcs_number', $statement->number);
        $record->setValue('fcs_begin', $statement->begin);
        $record->setValue('fcs_end', $statement->end);
        $record->setValue('fcs_opening', self::decimal($statement->opening));
        $record->setValue('fcs_closing', self::decimal($statement->closing));
        $record->setValue('fcs_is_complete', $statement->fits() && $statement->skipped === 0 ? 1 : 0);
        $record->save();
        foreach ($movements as $movement) {
            $row = new Entity($this->db, self::TABLE_MOVEMENTS, 'fcm');
            foreach (array('fcs_id' => (int)$record->getValue('fcs_id'), 'fca_id' => $account->id, 'date' => $movement->date, 'amount' => self::decimal($movement->cents), 'partner' => $movement->partner, 'iban' => $movement->iban, 'purpose' => $movement->purpose, 'text' => $movement->text, 'reference' => $movement->reference, 'mandate' => $movement->mandate) as $name => $value) {
                $row->setValue('fcm_' . $name, $value);
            }
            $row->save();
        }
    }

    /**
     * Connect the open movements of an account with entries that were made before, as far as there is no doubt.
     * @param CashAccount $account The account.
     * @return int Returns the number of new connections.
     * @throws Exception
     */
    private function connect(CashAccount $account): int
    {
        $movements = array_filter($this->getOpen(), static fn (Movement $movement): bool => $movement->accountId === $account->id);
        if ($movements === array()) {
            return 0;
        }
        $dates = array_column($movements, 'date');
        $entries = $this->getUnconnected($account->id, self::shift(min($dates), -self::DAYS), self::shift(max($dates), self::DAYS));
        $isPair = static fn (Movement $movement, CashEntry $entry): bool => $movement->cents === $entry->cents && self::getDistance($movement->date, $entry->date) <= self::DAYS;
        $count = 0;
        foreach ($movements as $movement) {
            $candidates = array_values(array_filter($entries, static fn (CashEntry $entry): bool => $isPair($movement, $entry)));
            // two movements for one entry are a doubt as well
            if (count($candidates) === 1 && count(array_filter($movements, static fn (Movement $other): bool => $isPair($other, $candidates[0]))) === 1) {
                $this->link($movement, $candidates[0]);
                ++$count;
            }
        }

        return $count;
    }

    /**
     * @param int $accountId ID of an account.
     * @param string $begin First day.
     * @param string $end Last day.
     * @return array<int,CashEntry> Returns the booked entries that are not on a statement. A cancelled one and its
     *         cancellation never were in the bank.
     * @throws Exception
     */
    private function getUnconnected(int $accountId, string $begin, string $end): array
    {
        $connected = array();
        $statement = $this->db->queryPrepared('SELECT fcm_fce_id FROM ' . self::TABLE_MOVEMENTS . ' WHERE fcm_fca_id = ? AND fcm_fce_id IS NOT NULL', array($accountId));
        while ($id = $statement->fetchColumn()) {
            $connected[(int)$id] = true;
        }

        return array_filter($this->entries->getEntries($begin, $end, $accountId), static fn (CashEntry $entry): bool => $entry->status === CashEntry::BOOKED && $entry->cancels === '' && $entry->cancelledBy === '' && !isset($connected[$entry->id]));
    }

    /**
     * @param string $uuid UUID of a movement.
     * @return Movement Returns the movement.
     * @throws Exception if somebody has decided about it in the meantime
     */
    private function requireOpen(string $uuid): Movement
    {
        $movement = $this->get($uuid);
        if (!$movement->isOpen()) {
            throw new Exception('PLG_FINANCE_BOOKING_CHANGED');
        }

        return $movement;
    }

    /**
     * @param Movement $movement An open movement.
     * @param CashEntry $entry Its entry.
     * @return void
     * @throws Exception if account or amount are different
     */
    private function link(Movement $movement, CashEntry $entry): void
    {
        if ($entry->accountId !== $movement->accountId || $entry->cents !== $movement->cents) {
            throw new Exception('PLG_FINANCE_MOVEMENT_OTHER');
        }
        $this->db->queryPrepared('UPDATE ' . self::TABLE_MOVEMENTS . ' SET fcm_fce_id = ? WHERE fcm_id = ?', array($entry->id, $movement->id));
    }

    /**
     * @param string $condition Condition for the movements.
     * @param array<int,mixed> $parameters Its parameters.
     * @return array<int,Movement> Returns the movements, the first one first.
     * @throws Exception
     */
    private function read(string $condition, array $parameters): array
    {
        $movements = array();
        $statement = $this->db->queryPrepared('SELECT fcm.*, fce_uuid FROM ' . self::TABLE_MOVEMENTS . ' AS fcm INNER JOIN ' . CashAccountService::TABLE . ' ON fca_id = fcm_fca_id LEFT JOIN ' . CashEntryService::TABLE . ' ON fce_id = fcm_fce_id WHERE fca_org_id = ? AND ' . $condition . ' ORDER BY fcm_date, fcm_id', array_merge(array($this->accounts->organizationId), $parameters));
        while ($row = $statement->fetch()) {
            $movements[] = new Movement(
                substr((string)$row['fcm_date'], 0, 10),
                Decimal::cents((float)$row['fcm_amount']),
                (string)$row['fcm_partner'],
                (string)$row['fcm_iban'],
                (string)$row['fcm_purpose'],
                (string)$row['fcm_text'],
                (string)$row['fcm_reference'],
                (string)$row['fcm_mandate'],
                null,
                (int)$row['fcm_id'],
                (string)$row['fcm_uuid'],
                (int)$row['fcm_fca_id'],
                (string)$row['fce_uuid'],
                (bool)$row['fcm_is_ignored'],
                (string)$row['fcm_key']
            );
        }

        return $movements;
    }

    /**
     * @param string $date A day (Y-m-d).
     * @param int $days Number of days.
     * @return string Returns the day that many days later.
     */
    private static function shift(string $date, int $days): string
    {
        return (new DateTimeImmutable($date))->modify($days . ' days')->format('Y-m-d');
    }

    /**
     * @param string $first A day (Y-m-d).
     * @param string $second Another day.
     * @return int Returns the number of days between them.
     */
    private static function getDistance(string $first, string $second): int
    {
        return (int)(new DateTimeImmutable($first))->diff(new DateTimeImmutable($second))->days;
    }

    /**
     * @param int|null $cents An amount in cents.
     * @return string|null Returns it for the database.
     */
    private static function decimal(?int $cents): ?string
    {
        return $cents === null ? null : number_format($cents / 100, 2, '.', '');
    }
}
