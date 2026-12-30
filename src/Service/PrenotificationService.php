<?php
/**
 ***********************************************************************************************
 * Informs payers before a collection
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\Calculation\Decimal;
use AdmidioPlugin\Finance\DirectDebit\Collection;
use AdmidioPlugin\Finance\DirectDebit\CollectionItem;
use AdmidioPlugin\Finance\DirectDebit\Iban;
use AdmidioPlugin\Finance\Mail\MailKind;
use AdmidioPlugin\Finance\Mail\MailText;

/**
 * Sends every payer of a prepared collection one e-mail with amount and day. Nobody gets it twice.
 */
final class PrenotificationService
{
    /**
     * @param Database $db The database, normally the global $gDb.
     * @param CollectionService $collections The collections. Only who may manage accounts may use this class.
     * @param MemberService $members For names.
     * @param MailService $mails Text and delivery.
     */
    public function __construct(private readonly Database $db, private readonly CollectionService $collections, private readonly MemberService $members, private readonly MailService $mails)
    {
    }

    /**
     * @return MailText Returns the text of the organization, or the standard text.
     * @throws Exception
     */
    public function getText(): MailText
    {
        return $this->mails->getText(MailKind::Prenotification);
    }

    /**
     * Store the text of the organization.
     * @param string $subject The subject.
     * @param string $text The text. If both are empty, the standard text is used again.
     * @return void
     * @throws Exception if something is missing or a placeholder does not exist
     */
    public function saveText(string $subject, string $text): void
    {
        $this->collections->checkRights();
        $this->mails->saveText(MailKind::Prenotification, $subject, $text);
    }

    /**
     * @param array<int,CollectionItem> $items Direct debits.
     * @return array<int,string> Returns the valid e-mail addresses by ID of the direct debit.
     * @throws Exception
     */
    public function getEmails(array $items): array
    {
        return array_map(static fn (array $person): string => $person['EMAIL'], $this->mails->getPeople(self::userIds($items)));
    }

    /**
     * @param Collection $collection A collection.
     * @param CollectionItem $item One of its direct debits.
     * @return MailText Returns the e-mail for this payer.
     * @throws Exception
     */
    public function createMail(Collection $collection, CollectionItem $item): MailText
    {
        $people = $item->userId === null ? array() : $this->members->getAddresses(array($item->userId));

        return $this->fill($this->getText(), $collection, $item, $people[$item->userId] ?? array());
    }

    /**
     * Send the e-mails that were not sent yet. A large club needs several calls, because PHP limits the time.
     * @param string $uuid UUID of the collection.
     * @param bool $isRetry True to try again where the last attempt has failed.
     * @param float $seconds No further e-mail is started after this time.
     * @param string $today The current day.
     * @return array{sent:int,failed:int} Returns the number of e-mails that were sent and that failed.
     * @throws Exception if the collection is completed or the day has come
     */
    public function send(string $uuid, bool $isRetry = false, float $seconds = 15.0, string $today = DATE_NOW): array
    {
        $collection = $this->collections->getCollection($uuid);
        if ($collection->isCompleted() || $collection->dueDate <= $today) {
            throw new Exception('PLG_FINANCE_NOTIFY_TOO_LATE');
        }

        $items = array();
        foreach ($this->collections->getItems($collection) as $item) {
            if ($item->notified === '' && ($isRetry || !$item->isNotifyFailed)) {
                $items[$item->id] = $item;
            }
        }
        $text = $this->getText();

        return $this->mails->deliver(
            $this->mails->getPeople(self::userIds($items)),
            fn (int $id): bool => $this->db->queryPrepared('UPDATE ' . self::table() . ' SET fci_timestamp_notified = ?, fci_is_notify_failed = false WHERE fci_id = ? AND fci_timestamp_notified IS NULL', array(date('Y-m-d H:i:s'), $id))->rowCount() === 1,
            fn (int $id, array $person): MailText => $this->fill($text, $collection, $items[$id], $person),
            fn (int $id) => $this->db->queryPrepared('UPDATE ' . self::table() . ' SET fci_timestamp_notified = NULL, fci_is_notify_failed = true WHERE fci_id = ?', array($id)),
            $seconds
        );
    }

    /**
     * @param array<int,CollectionItem> $items Direct debits.
     * @return array<int,int|null> Returns the IDs of the payers by ID of the direct debit.
     */
    private static function userIds(array $items): array
    {
        return array_combine(array_map(static fn (CollectionItem $item): int => $item->id, $items), array_map(static fn (CollectionItem $item): ?int => $item->userId, $items));
    }

    /**
     * @param MailText $text The text with placeholders.
     * @param Collection $collection The collection.
     * @param CollectionItem $item The direct debit.
     * @param array<string,string> $person Profile fields of the payer.
     * @return MailText Returns the text for this payer.
     */
    private function fill(MailText $text, Collection $collection, CollectionItem $item, array $person): MailText
    {
        global $gL10n, $gSettingsManager;

        $format = $gSettingsManager->getString('system_date');
        $date = static fn (string $day): string => date_create($day)->format($format);
        $iban = Iban::mask($item->iban);

        return $text->fill(array(
            '#fee#' => Decimal::format($item->amount, $gL10n->getLanguage(), 2),
            '#due_day#' => $date($collection->dueDate),
            '#mandate_id#' => $item->reference,
            '#creditor_id#' => $collection->creditor->id,
            '#user_first_name#' => $person['FIRST_NAME'] ?? '',
            '#user_last_name#' => $person['LAST_NAME'] ?? '',
            '#debtor#' => $item->name,
            '#iban_obfuscated#' => $iban,
            '#iban#' => $iban,
            '#mandate_date#' => $date($item->mandateDate),
            '#membership_fee_text#' => $item->text,
            '#organization_long_name#' => $this->mails->organizationName
        ));
    }

    /**
     * @return string Returns the name of the table with the direct debits.
     */
    private static function table(): string
    {
        return TABLE_PREFIX . '_finance_collection_items';
    }
}
