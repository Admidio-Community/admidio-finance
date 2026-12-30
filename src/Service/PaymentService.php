<?php
/**
 ***********************************************************************************************
 * Payments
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
use AdmidioPlugin\Finance\Billing\StoredFee;
use AdmidioPlugin\Finance\Calculation\Decimal;
use DateTimeImmutable;
use InvalidArgumentException;
use Ramsey\Uuid\Uuid;

/**
 * Records payments for the stored fees of one organization. A returned payment is stored as a negative amount,
 * so that the payment itself stays visible.
 */
final class PaymentService
{
    /** Money was received. */
    public const PAYMENT = 'payment';
    /** Money was given or debited back. */
    public const RETURN = 'return';

    /** Longest note. */
    public const NOTE_LENGTH = 250;

    /** @var array<int,string> UUIDs of the payments since the last call of takeAdded() */
    private array $added = array();

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The organization whose payments are managed.
     * @param BillingService $billing The stored fees.
     * @param YearService $years The closed years.
     */
    public function __construct(private readonly Database $db, private readonly int $organizationId, private readonly BillingService $billing, private readonly YearService $years)
    {
    }

    /**
     * Read the payments of a fee.
     * @param StoredFee $fee The fee.
     * @return array<int,array{uuid:string,date:string,amount:float,note:string,userId:int,time:string,entry:string}> Returns the payments in the order of
     *         their dates. "entry" is the UUID of the entry in the cash book.
     * @throws Exception
     */
    public function getPayments(StoredFee $fee): array
    {
        $statement = $this->db->queryPrepared('SELECT fpa.*, fce_uuid FROM ' . self::table() . ' AS fpa LEFT JOIN ' . CashEntryService::TABLE . ' ON fce_id = fpa_fce_id WHERE fpa_org_id = ? AND fpa_ffe_id = ? ORDER BY fpa_date, fpa_id', array($this->organizationId, $fee->id));

        $payments = array();
        while ($row = $statement->fetch()) {
            $payments[] = array(
                'uuid' => (string)$row['fpa_uuid'], 'date' => substr((string)$row['fpa_date'], 0, 10), 'amount' => (float)$row['fpa_amount'],
                'note' => (string)$row['fpa_note'], 'userId' => (int)$row['fpa_usr_id_create'], 'time' => (string)$row['fpa_timestamp_create'], 'entry' => (string)$row['fce_uuid']
            );
        }

        return $payments;
    }

    /**
     * Read the payments of a year at once.
     * @param int|FinancialYear $year A calendar year for all payments for its fees, a financial year for all payments that were made in it.
     * @return array<int,array<int,array{date:string,amount:float,note:string}>> Returns the payments in the order of their dates by ID of the fee.
     * @throws Exception
     */
    public function getPaymentsOfYear(int|FinancialYear $year): array
    {
        [$condition, $values] = $year instanceof FinancialYear ? array('fpa_date BETWEEN ? AND ?', array($year->getBegin(), $year->getEnd())) : array('ffe_year = ?', array($year));
        $statement = $this->db->queryPrepared(
            'SELECT fpa_ffe_id, fpa_date, fpa_amount, fpa_note FROM ' . self::table() . ' INNER JOIN ' . BillingService::table() . ' ON ffe_id = fpa_ffe_id
              WHERE fpa_org_id = ? AND ffe_org_id = ? AND ' . $condition . ' ORDER BY fpa_date, fpa_id',
            array_merge(array($this->organizationId, $this->organizationId), $values)
        );

        $payments = array();
        while ($row = $statement->fetch()) {
            $payments[(int)$row['fpa_ffe_id']][] = array('date' => substr((string)$row['fpa_date'], 0, 10), 'amount' => (float)$row['fpa_amount'], 'note' => (string)$row['fpa_note']);
        }

        return $payments;
    }

    /**
     * Record a payment or a return.
     * @param string $uuid UUID of the fee.
     * @param array<string,mixed> $values The values "kind", "amount", "date", "note" and "paid", which is the sum in
     *                                    cents that was shown. It prevents that a payment is recorded twice.
     * @return StoredFee Returns the fee before the payment.
     * @throws Exception if a value is missing or wrong
     */
    public function add(string $uuid, array $values): StoredFee
    {
        global $gL10n;

        $fee = $this->billing->getFee($uuid);
        $text = static fn (string $name): string => is_string($values[$name] ?? null) ? trim($values[$name]) : '';
        if ($text('paid') !== (string)Decimal::cents($fee->paid)) {
            throw new Exception('PLG_FINANCE_PAYMENT_OUTDATED');
        }
        if (!in_array($text('kind'), array(self::PAYMENT, self::RETURN), true)) {
            throw new Exception('PLG_FINANCE_INVALID_SELECTION');
        }
        try {
            $amount = Decimal::parse($text('amount'));
        } catch (InvalidArgumentException) {
            throw new Exception('PLG_FINANCE_INVALID_AMOUNT', array($gL10n->get('PLG_FINANCE_FEE_AMOUNT')));
        }
        if ($amount <= 0) {
            throw new Exception('PLG_FINANCE_PAYMENT_NOT_POSITIVE');
        }
        if ($text('kind') === self::RETURN && Decimal::cents($amount) > Decimal::cents($fee->paid)) {
            throw new Exception('PLG_FINANCE_RETURN_TOO_HIGH');
        }
        if (mb_strlen($text('note')) > self::NOTE_LENGTH) {
            throw new Exception('SYS_FIELD_INVALID_INPUT', array($gL10n->get('PLG_FINANCE_PAYMENT_NOTE')));
        }

        $this->insert($fee, $text('kind') === self::RETURN ? -$amount : $amount, self::date($text('date')), $text('note'));

        return $fee;
    }

    /**
     * Record that several fees were paid completely. Either all payments are recorded or none.
     * @param array<mixed> $selection The open amount in cents that was shown, by UUID of the fee.
     * @param string $date The date of the payments.
     * @return int Returns the number of payments.
     * @throws Exception if nothing is selected or an open amount has changed
     */
    public function addAll(array $selection, string $date): int
    {
        if ($selection === array()) {
            throw new Exception('PLG_FINANCE_PAYMENT_NOTHING_SELECTED');
        }

        $date = self::date($date);
        $fees = array();
        foreach ($selection as $uuid => $open) {
            $fee = $this->billing->getFee((string)$uuid);
            if (!$fee->isOpen() || $fee->isReserved || $open !== (string)Decimal::cents($fee->getOpen())) {
                throw new Exception('PLG_FINANCE_PAYMENT_OUTDATED');
            }
            $fees[] = $fee;
        }

        $this->db->startTransaction();
        foreach ($fees as $fee) {
            $this->insert($fee, $fee->getOpen(), $date, '');
        }
        $this->db->endTransaction();

        return count($fees);
    }

    /**
     * @return array<int,string> Returns the UUIDs of the payments that this object has recorded since the last call.
     */
    public function takeAdded(): array
    {
        [$added, $this->added] = array($this->added, array());

        return $added;
    }

    /**
     * Record the amounts of a collection. What was collected counts, even if somebody has paid as well in the
     * meantime: then the fee is shown as overpaid. The caller opens the transaction.
     * @param array<int,float> $amounts The collected amounts by ID of the fee.
     * @param string $date The date of the payments.
     * @param string $note A note.
     * @return void
     * @throws Exception
     */
    public function addCollected(array $amounts, string $date, string $note): void
    {
        $date = self::date($date);
        foreach ($this->billing->getFeesById(array_keys($amounts)) as $id => $fee) {
            $this->insert($fee, $amounts[$id], $date, $note);
        }
        $this->billing->release(array_keys($amounts));
    }

    /**
     * Record payments that were taken over from another plugin. Either all are recorded or none.
     * @param array<int,array{fee:StoredFee,amount:float,date:string,note:string}> $entries The payments.
     * @return void
     * @throws Exception if a date is invalid
     */
    public function addTransferred(array $entries): void
    {
        foreach ($entries as $entry) {
            self::date($entry['date']);
        }

        $run = (string)Uuid::uuid4();
        $this->db->startTransaction();
        foreach ($entries as $entry) {
            $this->insert($entry['fee'], $entry['amount'], $entry['date'], mb_substr($entry['note'], 0, self::NOTE_LENGTH), $run);
        }
        $this->db->endTransaction();
    }

    /**
     * Read what was taken over so far.
     * @return array<int,array{run:string,time:string,userId:int,count:int,year:int}> Returns the newest one first.
     * @throws Exception
     */
    public function getRuns(): array
    {
        $statement = $this->db->queryPrepared(
            'SELECT fpa_run, MIN(fpa_timestamp_create) AS time, MIN(fpa_usr_id_create) AS user_id, COUNT(*) AS number, MIN(ffe_year) AS year
               FROM ' . self::table() . ' INNER JOIN ' . BillingService::table() . ' ON ffe_id = fpa_ffe_id
              WHERE fpa_org_id = ? AND fpa_run IS NOT NULL
           GROUP BY fpa_run
           ORDER BY MIN(fpa_id) DESC',
            array($this->organizationId)
        );

        $runs = array();
        while ($row = $statement->fetch()) {
            $runs[] = array('run' => (string)$row['fpa_run'], 'time' => (string)$row['time'], 'userId' => (int)$row['user_id'], 'count' => (int)$row['number'], 'year' => (int)$row['year']);
        }

        return $runs;
    }

    /**
     * Delete the payments of one run. All others stay.
     * @param string $run The run of getRuns().
     * @return int Returns the number of deleted payments.
     * @throws Exception if the year is closed or a return would remain without a payment
     */
    public function undo(string $run): int
    {
        $statement = $this->db->queryPrepared('SELECT fpa_ffe_id, SUM(fpa_amount) AS amount, COUNT(*) AS number FROM ' . self::table() . ' WHERE fpa_org_id = ? AND fpa_run = ? GROUP BY fpa_ffe_id', array($this->organizationId, $run));
        $sums = array();
        $count = 0;
        while ($row = $statement->fetch()) {
            $sums[(int)$row['fpa_ffe_id']] = (float)$row['amount'];
            $count += (int)$row['number'];
        }

        if ((int)$this->db->queryPrepared('SELECT COUNT(*) FROM ' . self::table() . ' WHERE fpa_org_id = ? AND fpa_run = ? AND fpa_fce_id IS NOT NULL', array($this->organizationId, $run))->fetchColumn() > 0) {
            throw new Exception('PLG_FINANCE_PAYMENT_BOOKED');
        }
        $years = array();
        foreach ($this->billing->getFeesById(array_keys($sums)) as $id => $fee) {
            $years[$fee->year] = true;
            if (Decimal::cents($fee->paid) < Decimal::cents($sums[$id])) {
                throw new Exception('PLG_FINANCE_PAID_HAS_RETURN', array($fee->name));
            }
        }
        foreach (array_keys($years) as $year) {
            $this->years->requireOpen($year);
        }
        $this->db->queryPrepared('DELETE FROM ' . self::table() . ' WHERE fpa_org_id = ? AND fpa_run = ?', array($this->organizationId, $run));

        return $count;
    }

    /**
     * Delete a payment that was recorded by mistake.
     * @param string $uuid UUID of the payment.
     * @return StoredFee Returns the fee before the payment was deleted.
     * @throws Exception if the payment does not exist, the year is closed or a return would remain without a payment
     */
    public function delete(string $uuid): StoredFee
    {
        $row = $this->db->queryPrepared(
            'SELECT fpa_id, fpa_amount, fpa_fce_id, ffe_uuid FROM ' . self::table() . ' INNER JOIN ' . BillingService::table() . ' ON ffe_id = fpa_ffe_id WHERE fpa_org_id = ? AND fpa_uuid = ?',
            array($this->organizationId, $uuid)
        )->fetch();
        if ($row === false) {
            throw new Exception('PLG_FINANCE_PAYMENT_NOT_FOUND');
        }
        // the money would stay in the cash book
        if ((string)$row['fpa_fce_id'] !== '') {
            throw new Exception('PLG_FINANCE_PAYMENT_BOOKED');
        }

        $fee = $this->billing->getFee((string)$row['ffe_uuid']);
        $this->years->requireOpen($fee->year);
        if (Decimal::cents($fee->paid) < Decimal::cents((float)$row['fpa_amount'])) {
            throw new Exception('PLG_FINANCE_PAYMENT_HAS_RETURN');
        }
        $this->db->queryPrepared('DELETE FROM ' . self::table() . ' WHERE fpa_id = ?', array((int)$row['fpa_id']));

        return $fee;
    }

    /**
     * @param StoredFee $fee The fee.
     * @param float $amount The amount, negative for a return.
     * @param string $date The date.
     * @param string $note A note.
     * @param string|null $run Identifies payments that were taken over together.
     * @return void
     * @throws Exception
     */
    private function insert(StoredFee $fee, float $amount, string $date, string $note, ?string $run = null): void
    {
        $uuid = (string)Uuid::uuid4();
        $this->db->queryPrepared(
            'INSERT INTO ' . self::table() . ' (fpa_uuid, fpa_org_id, fpa_ffe_id, fpa_date, fpa_amount, fpa_note, fpa_run, fpa_usr_id_create, fpa_timestamp_create) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            array($uuid, $this->organizationId, $fee->id, $date, $amount, $note === '' ? null : $note, $run, BillingService::userId(), DATETIME_NOW)
        );
        $this->added[] = $uuid;
    }

    /**
     * Check a date.
     * @param string $text The date of the form, e.g. "2026-12-31".
     * @return string Returns the date.
     * @throws Exception if the date is invalid or in the future
     */
    private static function date(string $text): string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $text);
        if ($date === false || $date->format('Y-m-d') !== $text || $text < '1901-01-01' || $text > DATE_NOW) {
            throw new Exception('PLG_FINANCE_PAYMENT_DATE_INVALID');
        }

        return $text;
    }

    /**
     * @return string Returns the name of the table with the payments.
     */
    public static function table(): string
    {
        return TABLE_PREFIX . '_finance_payments';
    }
}
