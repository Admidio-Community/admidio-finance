<?php
/**
 ***********************************************************************************************
 * Recurring entries of the cash book in the database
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
use AdmidioPlugin\Finance\CashBook\CashLabel;
use AdmidioPlugin\Finance\CashBook\Recurring;

/**
 * Stores the recurring entries of an organization and prepares the drafts that are due.
 */
final class CashRecurringService
{
    public const TABLE = TABLE_PREFIX . '_finance_cash_recurring';

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param CashAccountService $accounts The accounts of the organization.
     * @param CashLabelService $labels Its categories and cost centers.
     * @param CashEntryService $entries Its entries.
     */
    public function __construct(private readonly Database $db, public readonly CashAccountService $accounts, public readonly CashLabelService $labels, private readonly CashEntryService $entries)
    {
    }

    /**
     * @return array<string,Recurring> Returns the recurring entries by UUID, the next one first.
     * @throws Exception
     */
    public function getAll(): array
    {
        $recurring = array();
        $statement = $this->db->queryPrepared('SELECT fcw.*, category.fcb_uuid AS category, center.fcb_uuid AS center FROM ' . self::TABLE . ' AS fcw LEFT JOIN ' . CashLabelService::TABLE . ' AS category ON category.fcb_id = fcw_fcb_id_category LEFT JOIN ' . CashLabelService::TABLE . ' AS center ON center.fcb_id = fcw_fcb_id_center WHERE fcw_org_id = ? ORDER BY fcw_next, fcw_id', array($this->accounts->organizationId));
        while ($row = $statement->fetch()) {
            $recurring[(string)$row['fcw_uuid']] = new Recurring(
                (string)$row['fcw_uuid'],
                (int)$row['fcw_fca_id'],
                Decimal::cents((float)$row['fcw_amount']),
                (string)$row['fcw_partner'],
                (string)$row['fcw_purpose'],
                (int)$row['fcw_months'],
                (int)$row['fcw_day'],
                substr((string)$row['fcw_next'], 0, 10),
                substr((string)$row['fcw_end'], 0, 10),
                (string)$row['category'],
                (string)$row['center']
            );
        }

        return $recurring;
    }

    /**
     * @param string $uuid UUID of a recurring entry.
     * @return Recurring Returns it.
     * @throws Exception if it does not exist in this organization
     */
    public function get(string $uuid): Recurring
    {
        return $this->getAll()[$uuid] ?? throw new Exception('PLG_FINANCE_RECURRING_GONE');
    }

    /**
     * Create or change a recurring entry. Drafts that exist already stay as they are.
     * @param string $uuid UUID of the recurring entry, empty for a new one.
     * @param array<string,mixed> $values The values account, category and center (UUIDs), direction (in or out), amount,
     *        partner, purpose, months, next and end.
     * @return void
     * @throws Exception if a value is wrong
     */
    public function save(string $uuid, array $values): void
    {
        global $gL10n;

        $old = $uuid === '' ? null : $this->get($uuid);
        $account = $this->accounts->get((string)($values['account'] ?? ''));
        $purpose = AssociationService::text($values, 'purpose', 500, 'PLG_FINANCE_BOOKING_PURPOSE');
        $cents = CashItemService::requireAmount($values);
        $months = (int)($values['months'] ?? 0);
        $next = AssociationMemberService::date($values, 'next', 'PLG_FINANCE_RECURRING_NEXT');
        if ($purpose === '' || $next === '' || !isset(Recurring::INTERVALS[$months])) {
            throw new Exception('SYS_FIELD_EMPTY', array($gL10n->get($purpose === '' ? 'PLG_FINANCE_BOOKING_PURPOSE' : ($next === '' ? 'PLG_FINANCE_RECURRING_NEXT' : 'PLG_FINANCE_RECURRING_INTERVAL'))));
        }
        // nobody can book in a closed month
        if ($next < $this->entries->getFirstOpenDay()) {
            throw new Exception('PLG_FINANCE_BOOKING_CLOSED');
        }

        $record = new Entity($this->db, self::TABLE, 'fcw');
        if ($old !== null) {
            $record->readDataByUuid($uuid);
        }
        foreach (array(
            'org_id' => $this->accounts->organizationId,
            'fca_id' => $account->id,
            'amount' => (($values['direction'] ?? '') === 'in' ? 1 : -1) * $cents / 100,
            'partner' => AssociationService::text($values, 'partner', 200, 'PLG_FINANCE_BOOKING_PARTNER'),
            'purpose' => $purpose,
            'months' => $months,
            'day' => $old?->next === $next ? $old->day : (int)substr($next, 8),
            'next' => $next,
            'end' => AssociationMemberService::date($values, 'end', 'PLG_FINANCE_RECURRING_END'),
            'fcb_id_category' => $this->labels->find($values, 'category', CashLabel::CATEGORY)?->id,
            'fcb_id_center' => $this->labels->find($values, 'center', CashLabel::CENTER)?->id
        ) as $name => $value) {
            $record->setValue('fcw_' . $name, $value);
        }
        $record->save();
    }

    /**
     * @param string $uuid UUID of a recurring entry.
     * @return void
     * @throws Exception if it does not exist in this organization
     */
    public function delete(string $uuid): void
    {
        $this->db->queryPrepared('DELETE FROM ' . self::TABLE . ' WHERE fcw_org_id = ? AND fcw_uuid = ?', array($this->accounts->organizationId, $this->get($uuid)->uuid));
    }

    /**
     * @return int Returns how many drafts can be prepared now.
     * @throws Exception
     */
    public function countDue(): int
    {
        return array_sum(array_map(static fn (Recurring $recurring): int => count($recurring->getDue(DATE_NOW)[0]), $this->getAll()));
    }

    /**
     * Prepare a draft for every day that is due.
     * @return int Returns the number of new drafts.
     * @throws Exception
     */
    public function createDrafts(): int
    {
        $count = 0;
        // whoever is second finds nothing that is due
        $this->entries->begin();
        foreach ($this->getAll() as $recurring) {
            [$days, $next] = $recurring->getDue(DATE_NOW);
            foreach ($days as $day) {
                $this->entries->save('', CashItemService::getEntryValues($this->accounts->getAll()[$recurring->accountId]->uuid, $day, $recurring->cents, $recurring->partner, $recurring->purpose, $recurring->category, $recurring->center));
                ++$count;
            }
            if ($days !== array()) {
                $this->db->queryPrepared('UPDATE ' . self::TABLE . ' SET fcw_next = ? WHERE fcw_uuid = ?', array($next, $recurring->uuid));
            }
        }
        $this->db->endTransaction();

        return $count;
    }
}
