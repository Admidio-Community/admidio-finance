<?php
/**
 ***********************************************************************************************
 * Stored fees
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\Billing\Charge;
use AdmidioPlugin\Finance\Billing\FeeRun;
use AdmidioPlugin\Finance\Billing\RunEntry;
use AdmidioPlugin\Finance\Billing\StoredFee;
use AdmidioPlugin\Finance\Calculation\Decimal;
use AdmidioPlugin\Finance\Calculation\Fee;
use InvalidArgumentException;
use Ramsey\Uuid\Uuid;

/**
 * Stores the fees of one organization. Fees of other organizations can neither be read nor changed.
 */
final class BillingService
{
    /** Longest reason for a change by hand. */
    public const REASON_LENGTH = 250;

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The organization whose fees are managed.
     * @param FeeService $fees Calculates the fees.
     * @param MemberService $members For the names.
     * @param YearService $years The closed years.
     */
    public function __construct(private readonly Database $db, private readonly int $organizationId, private readonly FeeService $fees, private readonly MemberService $members, private readonly YearService $years)
    {
    }

    /**
     * Read the stored fees of a year.
     * @param int $year The calendar year.
     * @return array<int,StoredFee> Returns the fees by ID.
     * @throws Exception
     */
    public function getFees(int $year): array
    {
        return $this->read('ffe_year = ?', array($year));
    }

    /**
     * Read the stored fees up to a year.
     * @param int $year The last calendar year.
     * @return array<int,StoredFee> Returns the fees by ID.
     * @throws Exception
     */
    public function getFeesUntil(int $year): array
    {
        return $this->read('ffe_year <= ?', array($year));
    }

    /**
     * Read fees by their IDs.
     * @param array<int,int> $ids IDs of the fees.
     * @return array<int,StoredFee> Returns the fees by ID.
     * @throws Exception
     */
    public function getFeesById(array $ids): array
    {
        $fees = array();
        foreach (array_chunk($ids, 500) as $chunk) {
            $fees += $this->read('ffe_id IN (' . Database::getQmForValues($chunk) . ')', $chunk);
        }

        return $fees;
    }

    /**
     * Protect fees against changes while they are being collected. The caller opens the transaction.
     * @param array<int,int> $ids IDs of the fees.
     * @return void
     * @throws Exception if a fee is already being collected
     */
    public function reserve(array $ids): void
    {
        if ($this->setReserved($ids, true) !== count($ids)) {
            $this->db->rollback();
            throw new Exception('PLG_FINANCE_FEE_RESERVED');
        }
    }

    /**
     * End the protection of reserve().
     * @param array<int,int> $ids IDs of the fees.
     * @return void
     * @throws Exception
     */
    public function release(array $ids): void
    {
        $this->setReserved($ids, false);
    }

    /**
     * Read one fee.
     * @param string $uuid UUID of the fee.
     * @return StoredFee Returns the fee.
     * @throws Exception if the fee does not exist in this organization
     */
    public function getFee(string $uuid): StoredFee
    {
        $fees = $uuid === '' ? array() : $this->read('ffe_uuid = ?', array($uuid));
        if ($fees === array()) {
            throw new Exception('PLG_FINANCE_FEE_NOT_FOUND');
        }

        return reset($fees);
    }

    /**
     * Read the years with stored fees.
     * @return array<int,array{count:int,total:float,open:float}> Returns number, sum and open amount of the fees by year, the latest year first.
     * @throws Exception
     */
    public function getYears(): array
    {
        $statement = $this->db->queryPrepared(
            'SELECT ffe_year, COUNT(*) AS fee_count, SUM(ffe_amount) AS fee_total,
                    SUM(CASE WHEN ffe_amount > COALESCE(paid, 0) THEN ffe_amount - COALESCE(paid, 0) ELSE 0 END) AS fee_open
               FROM ' . self::table() . '
          LEFT JOIN ' . self::sums() . ' ON payment_fee = ffe_id
              WHERE ffe_org_id = ?
           GROUP BY ffe_year
           ORDER BY ffe_year DESC',
            array($this->organizationId, $this->organizationId)
        );

        $years = array();
        while ($row = $statement->fetch()) {
            $years[(int)$row['ffe_year']] = array('count' => (int)$row['fee_count'], 'total' => (float)$row['fee_total'], 'open' => (float)$row['fee_open']);
        }

        return $years;
    }

    /**
     * Calculate the fees of a year and compare them with the stored ones. Nothing is stored.
     * @param int $year The calendar year.
     * @return FeeRun Returns what would be stored.
     * @throws Exception
     * @throws InvalidArgumentException if a preference is invalid
     */
    public function plan(int $year): FeeRun
    {
        ['tariffs' => $tariffs, 'result' => $result, 'notices' => $notices] = $this->fees->calculate($year);

        return FeeRun::plan(
            array_map(static fn (Fee $fee): Charge => Charge::fromFee($fee, $tariffs, $year), $result->fees),
            $this->getFees($year),
            $notices,
            array_keys(array_filter($result->fees, static fn (Fee $fee): bool => $fee->isProvisional))
        );
    }

    /**
     * Store the fees of a year. Either everything is stored or nothing.
     * @param int $year The calendar year.
     * @param string $fingerprint The fingerprint of the plan that was shown.
     * @return int Returns the number of fees that were created or changed.
     * @throws Exception if the plan has changed in the meantime or the year is closed
     * @throws InvalidArgumentException if a preference is invalid
     */
    public function save(int $year, string $fingerprint): int
    {
        $this->years->requireOpen($year);
        $run = $this->plan($year);
        if (!$run->canBeSaved() || !hash_equals($run->getFingerprint(), $fingerprint)) {
            throw new Exception('PLG_FINANCE_RUN_OUTDATED');
        }

        // if anything fails, the open transaction is never committed. The unique key prevents a second fee
        $this->db->startTransaction();
        $names = $this->members->getNames(array_keys($run->entries));
        $count = 0;
        foreach ($run->entries as $payerId => $entry) {
            $charge = $entry->charge;
            if ($entry->status === RunEntry::CREATE) {
                $this->db->queryPrepared(
                    'INSERT INTO ' . self::table() . '
                            (ffe_uuid, ffe_org_id, ffe_usr_id, ffe_name, ffe_year, ffe_amount, ffe_calculated, ffe_text, ffe_items, ffe_is_manual, ffe_usr_id_create, ffe_timestamp_create)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, false, ?, ?)',
                    array((string)Uuid::uuid4(), $this->organizationId, $payerId, mb_substr($names[$payerId] ?? '', 0, 200), $year, $charge->amount, $charge->amount, $charge->text, $charge->items, self::userId(), DATETIME_NOW)
                );
                ++$count;
            } elseif ($entry->status === RunEntry::UPDATE) {
                $this->change($entry->stored, array('ffe_amount' => $charge->amount, 'ffe_calculated' => $charge->amount, 'ffe_text' => $charge->text, 'ffe_items' => $charge->items, 'ffe_name' => mb_substr($names[$payerId] ?? '', 0, 200)));
                ++$count;
            } elseif ($entry->status === RunEntry::MANUAL && $charge !== null) {
                // amount and text stay, but "use the calculated amount" has to lead to the current one
                $this->db->queryPrepared('UPDATE ' . self::table() . ' SET ffe_calculated = ?, ffe_items = ? WHERE ffe_id = ?', array($charge->amount, $charge->items, $entry->stored->id));
            }
        }
        $this->db->endTransaction();

        return $count;
    }

    /**
     * Change a fee by hand. From now on a run does not change it any more.
     * @param string $uuid UUID of the fee.
     * @param array<string,mixed> $values The values "amount", "text" and "reason".
     * @return StoredFee Returns the fee before the change.
     * @throws Exception if a value is missing or wrong
     */
    public function update(string $uuid, array $values): StoredFee
    {
        global $gL10n;

        $fee = $this->getChangeableFee($uuid);
        $texts = array();
        foreach (array('amount' => 'PLG_FINANCE_FEE_AMOUNT', 'text' => 'PLG_FINANCE_TEXT', 'reason' => 'PLG_FINANCE_FEE_REASON') as $name => $label) {
            $texts[$name] = is_string($values[$name] ?? null) ? trim($values[$name]) : '';
            if ($texts[$name] === '') {
                throw new Exception('SYS_FIELD_EMPTY', array($gL10n->get($label)));
            }
        }
        if (mb_strlen($texts['text']) > Charge::TEXT_LENGTH || mb_strlen($texts['reason']) > self::REASON_LENGTH) {
            throw new Exception('SYS_FIELD_INVALID_INPUT', array($gL10n->get(mb_strlen($texts['text']) > Charge::TEXT_LENGTH ? 'PLG_FINANCE_TEXT' : 'PLG_FINANCE_FEE_REASON')));
        }
        try {
            $amount = Decimal::parse($texts['amount']);
        } catch (InvalidArgumentException) {
            throw new Exception('PLG_FINANCE_INVALID_AMOUNT', array($gL10n->get('PLG_FINANCE_FEE_AMOUNT')));
        }
        if ($amount < 0) {
            throw new Exception('PLG_FINANCE_FEE_NEGATIVE');
        }

        $this->change($fee, array('ffe_amount' => $amount, 'ffe_text' => $texts['text'], 'ffe_is_manual' => true, 'ffe_reason' => $texts['reason']));

        return $fee;
    }

    /**
     * Use the calculated amount and text again.
     * @param string $uuid UUID of the fee.
     * @return StoredFee Returns the fee before the change.
     * @throws Exception
     */
    public function reset(string $uuid): StoredFee
    {
        $fee = $this->getChangeableFee($uuid);
        $this->change($fee, array('ffe_amount' => $fee->calculated, 'ffe_text' => Charge::buildText($fee->getItems(), $fee->year), 'ffe_is_manual' => false, 'ffe_reason' => null));

        return $fee;
    }

    /**
     * Delete a fee. If it is still calculated, the next run creates it again.
     * @param string $uuid UUID of the fee.
     * @return StoredFee Returns the deleted fee.
     * @throws Exception
     */
    public function delete(string $uuid): StoredFee
    {
        $fee = $this->getChangeableFee($uuid);
        if ($fee->payments > 0) {
            throw new Exception('PLG_FINANCE_FEE_HAS_PAYMENTS');
        }
        $this->db->queryPrepared('DELETE FROM ' . self::table() . ' WHERE ffe_id = ?', array($fee->id));

        return $fee;
    }

    /**
     * @param string $uuid UUID of the fee.
     * @return StoredFee Returns the fee.
     * @throws Exception if the year is closed or the fee is being collected
     */
    private function getChangeableFee(string $uuid): StoredFee
    {
        $fee = $this->getFee($uuid);
        $this->years->requireOpen($fee->year);
        if ($fee->isReserved) {
            throw new Exception('PLG_FINANCE_FEE_RESERVED');
        }

        return $fee;
    }

    /**
     * @param array<int,int> $ids IDs of the fees.
     * @param bool $isReserved The new value.
     * @return int Returns the number of fees that had the other value.
     * @throws Exception
     */
    private function setReserved(array $ids, bool $isReserved): int
    {
        $count = 0;
        foreach (array_chunk($ids, 500) as $chunk) {
            $count += $this->db->queryPrepared(
                'UPDATE ' . self::table() . ' SET ffe_is_reserved = ' . ($isReserved ? 'true' : 'false') . ' WHERE ffe_is_reserved = ' . ($isReserved ? 'false' : 'true') . ' AND ffe_org_id = ? AND ffe_id IN (' . Database::getQmForValues($chunk) . ')',
                array_merge(array($this->organizationId), $chunk)
            )->rowCount();
        }

        return $count;
    }

    /**
     * Change columns of a fee and remember who did it. A new calculation never overwrites a fee that
     * somebody has just changed by hand, that has just been paid or that is being collected.
     * @param StoredFee $fee The fee.
     * @param array<string,mixed> $columns The new values by column.
     * @return void
     * @throws Exception
     */
    private function change(StoredFee $fee, array $columns): void
    {
        $columns += array('ffe_usr_id_change' => self::userId(), 'ffe_timestamp_change' => DATETIME_NOW);
        $this->db->queryPrepared(
            'UPDATE ' . self::table() . ' SET ' . implode(', ', array_map(static fn (string $column): string => $column . ' = ?', array_keys($columns))) . ' WHERE ffe_id = ?'
                . (isset($columns['ffe_calculated']) ? ' AND ffe_is_manual = false AND ffe_is_reserved = false AND NOT EXISTS (SELECT 1 FROM ' . PaymentService::table() . ' WHERE fpa_ffe_id = ffe_id)' : ''),
            array_merge(array_values($columns), array($fee->id))
        );
    }

    /**
     * @param string $condition Condition of the query.
     * @param array<int,mixed> $parameters Values of the condition.
     * @return array<int,StoredFee> Returns the fees by ID.
     * @throws Exception
     */
    private function read(string $condition, array $parameters): array
    {
        $statement = $this->db->queryPrepared(
            'SELECT * FROM ' . self::table() . ' LEFT JOIN ' . self::sums() . ' ON payment_fee = ffe_id WHERE ffe_org_id = ? AND ' . $condition . ' ORDER BY ffe_id',
            array_merge(array($this->organizationId, $this->organizationId), $parameters)
        );

        $fees = array();
        while ($row = $statement->fetch()) {
            $fees[(int)$row['ffe_id']] = new StoredFee(
                (int)$row['ffe_id'],
                (string)$row['ffe_uuid'],
                $row['ffe_usr_id'] === null ? null : (int)$row['ffe_usr_id'],
                (string)$row['ffe_name'],
                (int)$row['ffe_year'],
                (float)$row['ffe_amount'],
                (float)$row['ffe_calculated'],
                (string)$row['ffe_text'],
                (string)$row['ffe_items'],
                (bool)$row['ffe_is_manual'],
                (string)$row['ffe_reason'],
                (float)$row['paid'],
                (int)$row['payment_count'],
                (string)$row['last_payment'],
                (bool)$row['ffe_is_reserved'],
                substr((string)$row['ffe_timestamp_requested'], 0, 19),
                substr((string)$row['ffe_timestamp_request_failed'], 0, 19)
            );
        }

        return $fees;
    }

    /**
     * @return string Returns a subquery with the sums of the payments. It needs the ID of the organization as parameter.
     */
    private static function sums(): string
    {
        return '(SELECT fpa_ffe_id AS payment_fee, SUM(fpa_amount) AS paid, COUNT(*) AS payment_count, MAX(fpa_date) AS last_payment
                   FROM ' . PaymentService::table() . ' WHERE fpa_org_id = ? GROUP BY fpa_ffe_id) AS payment_sums';
    }

    /**
     * @return int|null Returns the ID of the current user.
     */
    public static function userId(): ?int
    {
        return (int)($GLOBALS['gCurrentUserId'] ?? 0) ?: null;
    }

    /**
     * @return string Returns the name of the table with the fees.
     */
    public static function table(): string
    {
        return TABLE_PREFIX . '_finance_fees';
    }
}
