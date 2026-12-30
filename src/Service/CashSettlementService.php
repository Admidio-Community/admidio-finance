<?php
/**
 ***********************************************************************************************
 * Settlements between the cash boxes of a sub-organization and the parent organization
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
use AdmidioPlugin\Finance\CashBook\CashLabel;
use AdmidioPlugin\Finance\CashBook\CashLine;
use AdmidioPlugin\Finance\CashBook\Settlement;

/**
 * The sub-organization reports what it has closed. The parent organization has one account for its cash boxes, in which
 * the sums are booked. Afterwards this account contains exactly what the sub-organization has.
 */
final class CashSettlementService
{
    public const TABLE = TABLE_PREFIX . '_finance_cash_settlements';
    /** Selected instead of a category if the money was already booked as a transfer. */
    public const BOOKED = 'booked';

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param CashAccountService $accounts The accounts of the current organization.
     * @param CashLabelService $labels Its categories and cost centers.
     * @param CashEntryService $entries Its entries.
     * @param bool $isManager True if the current user manages the finances.
     */
    public function __construct(private readonly Database $db, private readonly CashAccountService $accounts, private readonly CashLabelService $labels, private readonly CashEntryService $entries, private readonly bool $isManager)
    {
    }

    /**
     * @param array<int,int> $organizationIds IDs of sub-organizations.
     * @return array<int,Settlement> Returns their settlements, the latest first.
     * @throws Exception
     */
    public function getAll(array $organizationIds): array
    {
        if ($organizationIds === array()) {
            return array();
        }

        $statement = $this->db->queryPrepared('SELECT * FROM ' . self::TABLE . ' WHERE fch_org_id IN (' . Database::getQmForValues($organizationIds) . ') ORDER BY fch_end DESC, fch_id DESC', $organizationIds);

        return array_map(static fn (array $row): Settlement => new Settlement(
            (string)$row['fch_uuid'],
            (int)$row['fch_org_id'],
            substr((string)$row['fch_begin'], 0, 10),
            substr((string)$row['fch_end'], 0, 10),
            (string)$row['fch_data'],
            (string)$row['fch_hash'],
            (string)$row['fch_status'],
            (string)$row['fch_reason'],
            (int)$row['fch_fca_id'],
            (string)$row['fch_user_name'],
            substr((string)$row['fch_timestamp_create'], 0, 19),
            (string)$row['fch_decided_by'],
            substr((string)$row['fch_timestamp_decided'], 0, 19)
        ), $statement->fetchAll());
    }

    /**
     * @param string $uuid UUID of a settlement.
     * @param array<int,int> $organizationIds IDs of the sub-organizations that the user may see.
     * @return Settlement Returns the settlement.
     * @throws Exception if there is no such settlement
     */
    public function get(string $uuid, array $organizationIds): Settlement
    {
        foreach ($this->getAll($organizationIds) as $settlement) {
            if ($settlement->uuid === $uuid) {
                return $settlement;
            }
        }

        throw new Exception('PLG_FINANCE_SETTLEMENT_GONE');
    }

    /**
     * Find out what the current organization can report next.
     * @return array{string,string}|null Returns the first and the last day (Y-m-d), null if there is nothing new or a settlement is not decided yet.
     * @throws Exception
     */
    public function getNextPeriod(): ?array
    {
        $valid = array_values(array_filter($this->getAll(array($this->accounts->organizationId)), static fn (Settlement $settlement): bool => $settlement->status !== Settlement::RETURNED));
        $openings = array_map(static fn (CashAccount $account): string => $account->openingDate, $this->accounts->getAll());
        $end = $this->entries->getClosedUntil();
        if ($openings === array() || $end === '' || ($valid[0]->status ?? '') === Settlement::OPEN) {
            return null;
        }
        $begin = $valid === array() ? min($openings) : (new \DateTimeImmutable($valid[0]->end))->modify('+1 day')->format('Y-m-d');

        return $begin > $end ? null : array($begin, $end);
    }

    /**
     * Add up a period of the current organization. The text is always the same as long as nothing has changed.
     * @param string $begin First day (Y-m-d).
     * @param string $end Last day (Y-m-d).
     * @return string Returns the balances and the sums of each category in cents, see Settlement::getSums().
     * @throws Exception
     */
    public function calculate(string $begin, string $end): string
    {
        $before = (new \DateTimeImmutable($begin))->modify('-1 day')->format('Y-m-d');
        $balance = fn (string $date): int => array_sum(array_map(fn (CashAccount $account): int => $this->entries->getBalance($account, $date), $this->accounts->getAll()));
        $entries = array_filter($this->entries->getEntries($begin, $end), static fn (CashEntry $entry): bool => $entry->status === CashEntry::BOOKED);
        $sums = array();
        foreach ($entries as $entry) {
            // money between two cash boxes changes nothing for the parent organization
            foreach ($entry->transfer === '' ? $entry->lines : array() as $line) {
                $sums[$line->category] ??= array('in' => 0, 'out' => 0);
                $sums[$line->category][$line->cents < 0 ? 'out' : 'in'] += $line->cents;
            }
        }
        $categories = array();
        foreach (array_intersect_key($this->labels->getAll(CashLabel::CATEGORY), $sums) as $uuid => $label) {
            $categories[] = array('name' => $label->name, 'kind' => $label->kind) + $sums[$uuid];
        }
        $hashes = array_column($entries, 'hash');
        sort($hashes);

        return json_encode(array('opening' => $balance($before), 'closing' => $balance($end), 'count' => count($entries), 'hash' => hash('sha256', implode('', $hashes)), 'categories' => $categories), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Report everything that was closed and not reported yet to the parent organization.
     * @return string Returns the UUID of the settlement.
     * @throws Exception if there is nothing to report
     */
    public function submit(): string
    {
        $this->requireManager();
        $this->entries->begin();
        $period = $this->getNextPeriod();
        if ($period === null) {
            throw new Exception('PLG_FINANCE_SETTLEMENT_NOTHING');
        }
        $data = $this->calculate(...$period);
        $record = new Entity($this->db, self::TABLE, 'fch');
        foreach (array('org_id' => $this->accounts->organizationId, 'begin' => $period[0], 'end' => $period[1], 'hash' => hash('sha256', $data), 'status' => Settlement::OPEN, 'user_name' => $this->entries->userName) as $name => $value) {
            $record->setValue('fch_' . $name, $value);
        }
        // names of categories must stay as they are
        $record->setValue('fch_data', $data, false);
        $record->save();
        $this->entries->log('settled', '', $period[1]);
        $this->db->endTransaction();

        return (string)$record->getValue('fch_uuid');
    }

    /**
     * Book the sums of a settlement in the current organization, which is the parent organization.
     * @param Settlement $settlement The settlement.
     * @param self $source The service of the sub-organization.
     * @param string $name Name of the sub-organization.
     * @param string $purpose Text for the entries.
     * @param array<string,mixed> $values The UUIDs account and center, and category_ with the position of each category from 0, or BOOKED.
     * @return void
     * @throws Exception if something is missing, was changed or does not fit to the balance of the account
     */
    public function confirm(Settlement $settlement, self $source, string $name, string $purpose, array $values): void
    {
        global $gL10n;

        $this->requireManager();
        $this->entries->begin();
        $settlement = $this->requireOpen($settlement);
        if (!hash_equals($settlement->hash, hash('sha256', $settlement->data)) || $source->calculate($settlement->begin, $settlement->end) !== $settlement->data) {
            throw new Exception('PLG_FINANCE_SETTLEMENT_CHANGED');
        }
        $sums = $settlement->getSums();
        $account = $this->accounts->get((string)($values['account'] ?? ''));
        $centerId = (string)($values['center'] ?? '');
        $center = $centerId === '' ? '' : $this->labels->get($centerId)->uuid;
        $lines = array('in' => array(), 'out' => array());
        foreach ($sums['categories'] as $index => $category) {
            $selected = (string)($values['category_' . $index] ?? '');
            if ($selected === self::BOOKED) {
                continue;
            }
            $label = $selected === '' ? null : $this->labels->get($selected);
            if ($label?->type !== CashLabel::CATEGORY) {
                throw new Exception('SYS_FIELD_EMPTY', array($category['name']));
            }
            foreach (array_keys($lines) as $direction) {
                if ($category[$direction] !== 0) {
                    $lines[$direction][] = new CashLine($category[$direction], $center, $label->uuid, $category['name']);
                }
            }
        }

        // a closed month of the parent organization stays closed
        $date = max($settlement->end, $this->entries->getFirstOpenDay());
        $total = array_sum(array_column(array_merge(...array_values($lines)), 'cents'));
        $differences = array_map(fn (string $day): int => $sums['closing'] - $total - $this->entries->getBalance($account, $day), array($settlement->end, $date));
        if (!in_array(0, $differences, true)) {
            throw new Exception('PLG_FINANCE_SETTLEMENT_DIFFERENCE', array($account->name, Decimal::format($differences[0] / 100, $gL10n->getLanguage())));
        }
        foreach (array_filter($lines) as $side) {
            $this->entries->add($account, $date, $name, $purpose, $side, $purpose);
        }
        $this->decide($settlement, Settlement::CONFIRMED, '', $account->id);
        $this->db->endTransaction();
    }

    /**
     * Send a settlement back. The sub-organization corrects its entries and reports again.
     * @param Settlement $settlement The settlement.
     * @param string $reason What is wrong.
     * @return void
     * @throws Exception if there is no reason or somebody else has already decided
     */
    public function return(Settlement $settlement, string $reason): void
    {
        $this->requireManager();
        $reason = AssociationService::text(array('reason' => $reason), 'reason', CashEntryService::REASON_LENGTH, 'PLG_FINANCE_SETTLEMENT_REASON');
        if ($reason === '') {
            throw new Exception('SYS_FIELD_EMPTY', array('PLG_FINANCE_SETTLEMENT_REASON'));
        }
        $this->entries->begin();
        $this->decide($this->requireOpen($settlement), Settlement::RETURNED, $reason, 0);
        $this->db->endTransaction();
    }

    /**
     * @param Settlement $settlement The settlement as the user has seen it.
     * @return Settlement Returns it as it is in the database now.
     * @throws Exception if it is already decided
     */
    private function requireOpen(Settlement $settlement): Settlement
    {
        $settlement = $this->get($settlement->uuid, array($settlement->organizationId));
        if ($settlement->status !== Settlement::OPEN) {
            throw new Exception('PLG_FINANCE_BOOKING_CHANGED');
        }

        return $settlement;
    }

    /**
     * @param Settlement $settlement The settlement.
     * @param string $status The new status.
     * @param string $reason Why it was returned.
     * @param int $accountId ID of the account in which it was booked, 0 for none.
     * @return void
     * @throws Exception
     */
    private function decide(Settlement $settlement, string $status, string $reason, int $accountId): void
    {
        $this->db->queryPrepared(
            'UPDATE ' . self::TABLE . ' SET fch_status = ?, fch_reason = ?, fch_fca_id = ?, fch_decided_by = ?, fch_timestamp_decided = ? WHERE fch_uuid = ?',
            array($status, $reason, $accountId === 0 ? null : $accountId, $this->entries->userName, DATETIME_NOW, $settlement->uuid)
        );
        $this->entries->log('settlement', '', array('uuid' => $settlement->uuid, 'status' => $status, 'hash' => $settlement->hash));
    }

    /**
     * @return void
     * @throws Exception if the current user does not manage the finances
     */
    private function requireManager(): void
    {
        if (!$this->isManager) {
            throw new Exception('SYS_NO_RIGHTS');
        }
    }
}
