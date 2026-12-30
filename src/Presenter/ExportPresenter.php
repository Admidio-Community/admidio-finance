<?php
/**
 ***********************************************************************************************
 * Lists for a spreadsheet
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Presenter;

use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\Billing\FinancialYear;
use AdmidioPlugin\Finance\Billing\StoredFee;
use AdmidioPlugin\Finance\DirectDebit\CollectionItem;
use AdmidioPlugin\Finance\DirectDebit\Iban;
use AdmidioPlugin\Finance\Export\Table;
use AdmidioPlugin\Finance\Service\BillingService;
use AdmidioPlugin\Finance\Service\CollectionService;
use AdmidioPlugin\Finance\Service\MemberService;
use AdmidioPlugin\Finance\Service\PaymentService;
use AdmidioPlugin\Finance\Service\PaymentRequestService;
use AdmidioPlugin\Finance\Service\PrenotificationService;

/**
 * Chooses the columns of the lists that can be exported.
 */
final class ExportPresenter
{
    /** Key of the ID of the payer in a row. It is replaced by the member number. */
    private const PAYER = 'payer';
    /** Columns of an address for letters. */
    private const ADDRESS = array('SYS_FIRSTNAME' => Table::TEXT, 'SYS_LASTNAME' => Table::TEXT, 'SYS_STREET' => Table::TEXT, 'SYS_POSTCODE' => Table::TEXT, 'SYS_CITY' => Table::TEXT, 'SYS_COUNTRY' => Table::TEXT);
    /** The member number is placed behind these columns. */
    private const NAMES = array('SYS_NAME', 'SYS_LASTNAME', 'PLG_FINANCE_FIELD_DEBTOR');

    /**
     * @param BillingService $billing The stored fees.
     * @param PaymentService $payments The payments.
     * @param MemberService $members For names and addresses.
     * @param CollectionService $collections The collections. It refuses everybody who must not manage accounts.
     * @param PrenotificationService $prenotifications Knows who can be informed by e-mail.
     */
    public function __construct(
        private readonly BillingService $billing,
        private readonly PaymentService $payments,
        private readonly MemberService $members,
        private readonly CollectionService $collections,
        private readonly PrenotificationService $prenotifications
    ) {
    }

    /**
     * @param int $year A calendar year.
     * @param bool $withPayments False if the club has turned off the payments.
     * @return Table Returns the fees of the year.
     * @throws Exception
     */
    public function createFees(int $year, bool $withPayments = true): Table
    {
        $paid = array('PLG_FINANCE_PAID' => Table::AMOUNT, 'PLG_FINANCE_OPEN' => Table::AMOUNT, 'PLG_FINANCE_EXPORT_LAST_PAYMENT' => Table::DATE);

        return $this->createTable('PLG_FINANCE_EXPORT_FILE_FEES', (string)$year, array(
            'SYS_NAME' => Table::TEXT, 'SYS_YEAR' => Table::TEXT, 'PLG_FINANCE_TEXT' => Table::TEXT, 'PLG_FINANCE_EXPORT_FEE' => Table::AMOUNT
        ) + ($withPayments ? $paid : array()) + array('PLG_FINANCE_FEE_REASON' => Table::TEXT), array_map(static fn (array $row): array => array_merge(
            array(self::PAYER => $row['fee']->payerId, $row['name'], $year, $row['fee']->text, $row['fee']->amount),
            $withPayments ? array($row['fee']->paid, $row['fee']->getOpen(), substr($row['fee']->lastPayment, 0, 10)) : array(),
            array($row['fee']->reason)
        ), $this->readRows($this->billing->getFees($year))));
    }

    /**
     * @param int|FinancialYear $year A calendar year for the payments for its fees, also if they were made in another year.
     *                                A financial year for the payments that were made in it, also if they are for other fees.
     * @return Table Returns the payments in the order of their dates.
     * @throws Exception
     */
    public function createPayments(int|FinancialYear $year): Table
    {
        global $gL10n;

        $payments = $this->payments->getPaymentsOfYear($year);
        $rows = array();
        foreach ($this->readRows($this->billing->getFeesById(array_keys($payments))) as $row) {
            foreach ($payments[$row['id']] as $payment) {
                $rows[] = array(self::PAYER => $row['fee']->payerId, $payment['date'], $row['name'], $row['fee']->year, $row['fee']->text, $gL10n->get($payment['amount'] < 0 ? 'PLG_FINANCE_PAYMENT_KIND_RETURN' : 'PLG_FINANCE_PAYMENT_KIND_PAYMENT'), $payment['amount'], $payment['note']);
            }
        }
        // the names are sorted already
        usort($rows, static fn (array $a, array $b): int => $a[0] <=> $b[0]);

        [$file, $name] = $year instanceof FinancialYear ? array('PLG_FINANCE_EXPORT_FILE_RECEIVED', $year->getName()) : array('PLG_FINANCE_EXPORT_FILE_PAYMENTS', (string)$year);

        return $this->createTable($file, $name, array(
            'PLG_FINANCE_PAYMENT_DATE' => Table::DATE, 'SYS_NAME' => Table::TEXT, 'PLG_FINANCE_EXPORT_FEE_YEAR' => Table::TEXT, 'PLG_FINANCE_TEXT' => Table::TEXT,
            'PLG_FINANCE_PAYMENT_KIND' => Table::TEXT, 'PLG_FINANCE_EXPORT_AMOUNT' => Table::AMOUNT, 'PLG_FINANCE_PAYMENT_NOTE' => Table::TEXT
        ), $rows);
    }

    /**
     * @param string $uuid UUID of a collection.
     * @return Table Returns its direct debits in the order of the file for the bank, with complete account numbers.
     * @throws Exception
     */
    public function createCollection(string $uuid): Table
    {
        $collection = $this->collections->getCollection($uuid);

        return $this->createTable('PLG_FINANCE_EXPORT_FILE_COLLECTION', $collection->dueDate, array(
            'PLG_FINANCE_FIELD_DEBTOR' => Table::TEXT, 'PLG_FINANCE_EXPORT_AMOUNT' => Table::AMOUNT, 'PLG_FINANCE_DUE_DATE' => Table::DATE, 'PLG_FINANCE_FIELD_IBAN' => Table::TEXT,
            'PLG_FINANCE_FIELD_BIC' => Table::TEXT, 'PLG_FINANCE_FIELD_MANDATEID' => Table::TEXT, 'PLG_FINANCE_FIELD_MANDATEDATE' => Table::DATE, 'PLG_FINANCE_TEXT' => Table::TEXT,
            'PLG_FINANCE_EXPORT_NOTIFIED' => Table::DATE
        ), array_map(static fn (CollectionItem $item): array => array(
            self::PAYER => $item->userId, $item->name, $item->amount, $collection->dueDate, $item->iban, $item->bic, $item->reference, $item->mandateDate, $item->text, substr($item->notified, 0, 10)
        ), $this->collections->getItems($collection)));
    }

    /**
     * @param string $uuid UUID of a collection.
     * @return Table Returns everybody who could not be informed by e-mail, for letters.
     * @throws Exception
     */
    public function createLetters(string $uuid): Table
    {
        $collection = $this->collections->getCollection($uuid);
        $items = $this->collections->getItems($collection);
        $emails = $this->prenotifications->getEmails($items);
        $items = array_values(array_filter($items, static fn (CollectionItem $item): bool => $item->notified === '' && ($item->isNotifyFailed || !isset($emails[$item->id]))));
        $people = $this->members->getAddresses(array_values(array_filter(array_map(static fn (CollectionItem $item): ?int => $item->userId, $items))));

        return $this->createTable('PLG_FINANCE_EXPORT_FILE_LETTERS', $collection->dueDate, self::ADDRESS + array(
            'PLG_FINANCE_FIELD_DEBTOR' => Table::TEXT, 'PLG_FINANCE_EXPORT_AMOUNT' => Table::AMOUNT, 'PLG_FINANCE_DUE_DATE' => Table::DATE, 'PLG_FINANCE_FIELD_IBAN' => Table::TEXT,
            'PLG_FINANCE_FIELD_MANDATEID' => Table::TEXT, 'PLG_FINANCE_EXPORT_CREDITOR_ID' => Table::TEXT, 'PLG_FINANCE_TEXT' => Table::TEXT
        ), array_map(static fn (CollectionItem $item): array => array_merge(
            array(self::PAYER => $item->userId),
            self::addressRow($people[$item->userId ?? 0] ?? array()),
            array($item->name, $item->amount, $collection->dueDate, Iban::mask($item->iban), $item->reference, $collection->creditor->id, $item->text)
        ), $items));
    }

    /**
     * @param PaymentRequestService $requests The payment requests.
     * @param int $year A calendar year.
     * @return Table Returns everybody who still has to pay and could not be asked by e-mail, for letters.
     * @throws Exception
     */
    public function createRequestLetters(PaymentRequestService $requests, int $year): Table
    {
        $fees = array_map(static fn (array $request): StoredFee => $request['fee'], array_filter($requests->getRequests($year), PaymentRequestPresenter::needsLetter(...)));
        $people = $this->members->getAddresses(array_values(array_filter(array_map(static fn (StoredFee $fee): ?int => $fee->payerId, $fees))));

        return $this->createTable('PLG_FINANCE_EXPORT_FILE_REQUESTS', (string)$year, self::ADDRESS + array(
            'SYS_NAME' => Table::TEXT, 'PLG_FINANCE_OPEN' => Table::AMOUNT, 'PLG_FINANCE_EXPORT_FEE' => Table::AMOUNT, 'PLG_FINANCE_PAID' => Table::AMOUNT, 'PLG_FINANCE_TEXT' => Table::TEXT,
            'PLG_FINANCE_EXPORT_CLUB_NAME' => Table::TEXT, 'PLG_FINANCE_EXPORT_CLUB_IBAN' => Table::TEXT
        ), array_map(static fn (array $row): array => array_merge(
            array(self::PAYER => $row['fee']->payerId),
            self::addressRow($people[$row['fee']->payerId ?? 0] ?? array()),
            array($row['name'], $row['fee']->getOpen(), $row['fee']->amount, $row['fee']->paid, $row['fee']->text, $requests->creditor->name, $requests->creditor->iban)
        ), $this->readRows($fees)));
    }

    /**
     * @param array<string,string> $person Profile fields of a person.
     * @return array<int,string> Returns the values for the columns of ADDRESS.
     */
    private static function addressRow(array $person): array
    {
        return array_map(static fn (string $field): string => $person[$field] ?? '', array('FIRST_NAME', 'LAST_NAME', 'STREET', 'POSTCODE', 'CITY', 'COUNTRY'));
    }

    /**
     * Send a list to the browser.
     * @param Table $table The list.
     * @param string $format One of the formats of the list.
     * @return void
     */
    public static function send(Table $table, string $format): void
    {
        global $gL10n, $gSettingsManager;

        $file = $table->create($format, $gL10n->getLanguage(), $gSettingsManager->getString('system_date'));
        header('Content-Type: ' . ($format === Table::XLSX ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' : 'text/csv; charset=utf-8'));
        header('Content-Disposition: attachment; filename="' . $table->name . '.' . $format . '"');
        header('Content-Length: ' . strlen($file));
        header('Cache-Control: private, no-store');
        echo $file;
    }

    /**
     * @param array<int,StoredFee> $fees Fees.
     * @return array<int,array{id:int,name:string,fee:StoredFee}> Returns the fees sorted by the name of the payer.
     * @throws Exception
     */
    private function readRows(array $fees): array
    {
        $names = $this->members->getNames(array_values(array_filter(array_map(static fn (StoredFee $fee): ?int => $fee->payerId, $fees))));

        return BillingPresenter::sort(array_map(static fn (StoredFee $fee): array => array('id' => $fee->id, 'name' => BillingPresenter::payerName($fee, $names), 'fee' => $fee), array_values($fees)));
    }

    /**
     * @param string $file Text with the name of the file.
     * @param string $suffix Year or date for the name of the file.
     * @param array<string,string> $columns Types by the text of the headline.
     * @param array<int,array<int|string,string|float|int|null>> $rows The values and the ID of the payer.
     * @return Table Returns the list with translated headlines.
     * @throws Exception
     */
    private function createTable(string $file, string $suffix, array $columns, array $rows): Table
    {
        global $gL10n;

        $numbers = $this->members->getMemberNumbers(array_values(array_filter(array_column($rows, self::PAYER))));
        $position = 1 + min(array_keys(array_intersect(array_keys($columns), self::NAMES)));
        if ($numbers !== null) {
            $columns = array_merge(array_slice($columns, 0, $position), array('PLG_FINANCE_FIELD_MEMBERNUMBER' => Table::TEXT), array_slice($columns, $position));
        }
        foreach ($rows as $index => $row) {
            $payerId = $row[self::PAYER];
            unset($row[self::PAYER]);
            if ($numbers !== null) {
                array_splice($row, $position, 0, array($numbers[$payerId ?? 0] ?? ''));
            }
            $rows[$index] = $row;
        }

        return new Table($gL10n->get($file) . '-' . $suffix, array_combine(array_map(static fn (string $key): string => $gL10n->get($key), array_keys($columns)), $columns), $rows);
    }
}
