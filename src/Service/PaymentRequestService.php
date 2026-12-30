<?php
/**
 ***********************************************************************************************
 * Asks payers to transfer their fees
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
use AdmidioPlugin\Finance\Calculation\Decimal;
use AdmidioPlugin\Finance\DirectDebit\Creditor;
use AdmidioPlugin\Finance\DirectDebit\Iban;
use AdmidioPlugin\Finance\Mail\MailKind;
use AdmidioPlugin\Finance\Mail\MailText;
use DateTimeImmutable;

/**
 * Sends the selected payers an e-mail with the open amount of their fee and the account of the club.
 */
final class PaymentRequestService
{
    /** Not asked yet. */
    public const OPEN = 'open';
    /** Already asked, can be asked again. */
    public const DONE = 'done';
    /** Has an account for direct debits, so normally nobody asks. */
    public const DEBIT = 'debit';
    /** Has no valid e-mail address. */
    public const MISSING = 'missing';

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param BillingService $billing The stored fees.
     * @param MemberService $members For the member numbers.
     * @param MailService $mails Text and delivery.
     * @param AccountService|null $accounts The accounts of the payers, null if the club does not use direct debits.
     * @param Creditor $creditor The club and its account.
     */
    public function __construct(
        private readonly Database $db,
        private readonly BillingService $billing,
        private readonly MemberService $members,
        private readonly MailService $mails,
        private readonly ?AccountService $accounts,
        public readonly Creditor $creditor
    ) {
    }

    /**
     * Read who still has to pay. Fees that are being collected are left out.
     * @param int $year The calendar year.
     * @return array<int,array{fee:StoredFee,status:string,email:string,isFailed:bool}> Returns the fees by ID.
     * @throws Exception
     */
    public function getRequests(int $year): array
    {
        $fees = $this->getOpenFees($year);
        $people = $this->mails->getPeople(self::userIds($fees));
        $accounts = $this->accounts !== null && $this->accounts->hasFields() ? $this->accounts->getAccounts() : array();

        return array_map(static function (StoredFee $fee) use ($people, $accounts): array {
            $email = $people[$fee->id]['EMAIL'] ?? '';

            return array(
                'fee' => $fee,
                'status' => match (true) {
                    $fee->requested !== '' => self::DONE,
                    $fee->payerId !== null && ($accounts[$fee->payerId]->iban ?? '') !== '' => self::DEBIT,
                    $email === '' => self::MISSING,
                    default => self::OPEN
                },
                'email' => $email,
                'isFailed' => $fee->requestFailed !== '' && $fee->requestFailed > $fee->requested
            );
        }, $fees);
    }

    /**
     * @param StoredFee $fee A fee.
     * @param string $payDay The day until which the payer should pay.
     * @return MailText Returns the e-mail for this payer.
     * @throws Exception
     */
    public function createMail(StoredFee $fee, string $payDay): MailText
    {
        return $this->fill($this->mails->getText(MailKind::PaymentRequest), $fee, $payDay, $this->mails->getPeople(array($fee->id => $fee->payerId))[$fee->id] ?? array(), $this->getNumbers(array($fee)));
    }

    /**
     * Send the e-mails to the selected payers. A large club needs several calls with the same values, because PHP limits the time.
     * @param int $year The calendar year.
     * @param array<int,string> $uuids UUIDs of the fees.
     * @param string $payDay The day until which the payers should pay.
     * @param string $since When the selection was shown. Whoever was asked after that is skipped, so nobody gets the e-mail twice.
     * @param float $seconds No further e-mail is started after this time.
     * @param string $today The current day.
     * @return array{sent:int,failed:int,left:int} Returns the number of e-mails that were sent, that failed and that are still to be sent.
     * @throws Exception if the account of the club is missing or a date is wrong
     */
    public function send(int $year, array $uuids, string $payDay, string $since, float $seconds = 15.0, string $today = DATE_NOW): array
    {
        if (!$this->hasAccount()) {
            throw new Exception('PLG_FINANCE_CREDITOR_IBAN_INVALID');
        }
        if (!self::isTime($payDay, 'Y-m-d') || $payDay < $today) {
            throw new Exception('PLG_FINANCE_REQUEST_DAY_INVALID');
        }
        if (!self::isTime($since, 'Y-m-d H:i:s') || $since > date('Y-m-d H:i:s')) {
            throw new Exception('SYS_INVALID_PAGE_VIEW');
        }

        $fees = array_filter($this->getOpenFees($year), static fn (StoredFee $fee): bool => in_array($fee->uuid, $uuids, true) && $fee->requested < $since && $fee->requestFailed < $since);
        $people = $this->mails->getPeople(self::userIds($fees));
        $text = $this->mails->getText(MailKind::PaymentRequest);
        $numbers = $this->getNumbers($fees);
        $result = $this->mails->deliver(
            $people,
            fn (int $id): bool => $this->db->queryPrepared(
                'UPDATE ' . BillingService::table() . ' SET ffe_timestamp_requested = ?, ffe_timestamp_request_failed = NULL
                  WHERE ffe_id = ? AND ffe_is_reserved = false AND (ffe_timestamp_requested IS NULL OR ffe_timestamp_requested < ?)',
                array(date('Y-m-d H:i:s'), $id, $since)
            )->rowCount() === 1,
            fn (int $id, array $person): MailText => $this->fill($text, $fees[$id], $payDay, $person, $numbers),
            fn (int $id) => $this->db->queryPrepared('UPDATE ' . BillingService::table() . ' SET ffe_timestamp_requested = ?, ffe_timestamp_request_failed = ? WHERE ffe_id = ?', array($fees[$id]->requested ?: null, date('Y-m-d H:i:s'), $id)),
            $seconds
        );

        return $result + array('left' => max(0, count($people) - $result['sent'] - $result['failed']));
    }

    /**
     * @return bool Returns true if the account of the club can be named in the e-mails.
     */
    public function hasAccount(): bool
    {
        return Iban::isValid($this->creditor->iban);
    }

    /**
     * @param string $value A date or time.
     * @param string $format The expected format.
     * @return bool Returns true if it exists and has this format.
     */
    private static function isTime(string $value, string $format): bool
    {
        $time = DateTimeImmutable::createFromFormat('!' . $format, $value);

        return $time !== false && $time->format($format) === $value;
    }

    /**
     * @param int $year The calendar year.
     * @return array<int,StoredFee> Returns the fees by ID that are not paid and not being collected.
     * @throws Exception
     */
    private function getOpenFees(int $year): array
    {
        return array_filter($this->billing->getFees($year), static fn (StoredFee $fee): bool => $fee->isOpen() && !$fee->isReserved);
    }

    /**
     * @param array<int,StoredFee> $fees Fees.
     * @return array<int,string> Returns the member numbers by user ID.
     * @throws Exception
     */
    private function getNumbers(array $fees): array
    {
        return $this->members->getMemberNumbers(array_values(array_filter(self::userIds($fees)))) ?? array();
    }

    /**
     * @param array<int,StoredFee> $fees Fees.
     * @return array<int,int|null> Returns the IDs of the payers by the same keys.
     */
    private static function userIds(array $fees): array
    {
        return array_map(static fn (StoredFee $fee): ?int => $fee->payerId, $fees);
    }

    /**
     * @param MailText $text The text with placeholders.
     * @param StoredFee $fee The fee.
     * @param string $payDay The day until which the payer should pay.
     * @param array<string,string> $person Profile fields of the payer.
     * @param array<int,string> $numbers Member numbers by user ID.
     * @return MailText Returns the text for this payer.
     */
    private function fill(MailText $text, StoredFee $fee, string $payDay, array $person, array $numbers): MailText
    {
        global $gL10n, $gSettingsManager;

        $amount = static fn (float $value): string => Decimal::format($value, $gL10n->getLanguage(), 2);

        return $text->fill(array(
            '#fee#' => $amount($fee->getOpen()),
            '#pay_day#' => date_create($payDay)->format($gSettingsManager->getString('system_date')),
            '#creditor_iban#' => trim(chunk_split($this->creditor->iban, 4, ' ')),
            '#creditor_name#' => $this->creditor->name,
            '#creditor_bic#' => $this->creditor->bic,
            '#user_first_name#' => $person['FIRST_NAME'] ?? '',
            '#user_last_name#' => $person['LAST_NAME'] ?? '',
            '#membership_fee_text#' => $fee->text,
            '#year#' => (string)$fee->year,
            '#total#' => $amount($fee->amount),
            '#paid#' => $amount($fee->paid),
            '#member_number#' => $numbers[$fee->payerId ?? 0] ?? '',
            '#organization_long_name#' => $this->mails->organizationName
        ));
    }
}
