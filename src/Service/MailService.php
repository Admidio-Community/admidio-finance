<?php
/**
 ***********************************************************************************************
 * Texts and delivery of the e-mails
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Email;
use Admidio\Infrastructure\Entity\Text;
use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Utils\StringUtils;
use AdmidioPlugin\Finance\Mail\MailKind;
use AdmidioPlugin\Finance\Mail\MailText;
use Closure;
use Throwable;

/**
 * Keeps the texts of one organization and sends e-mails one by one. Who gets one and what is remembered is up to
 * the services that use it.
 */
final class MailService
{
    /** The mail server probably does not work after so many errors in a row. */
    private const MAX_ERRORS = 3;

    /** @var Closure Sends one e-mail: address, first name, last name, subject and text. Throws if that fails. */
    private readonly Closure $send;

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The organization whose texts are used.
     * @param MemberService $members For names and e-mail addresses.
     * @param string $organizationName Name of the organization.
     * @param Closure|null $send Replaces the mail delivery of Admidio, for tests.
     */
    public function __construct(
        private readonly Database $db,
        private readonly int $organizationId,
        private readonly MemberService $members,
        public readonly string $organizationName,
        ?Closure $send = null
    ) {
        $this->send = $send ?? self::sendMail(...);
    }

    /**
     * @param MailKind $kind The kind of the e-mail.
     * @return MailText Returns the text of the organization, or the standard text.
     * @throws Exception
     */
    public function getText(MailKind $kind): MailText
    {
        global $gL10n;

        $stored = (string)$this->readText($kind)->getValue('txt_text', 'database');
        [$subject, $text] = $kind->getStandard();

        return $stored !== '' ? MailText::fromText($stored) : new MailText($gL10n->get($subject), (string)preg_replace('~<br\s*/?>~', "\n", $gL10n->get($text)));
    }

    /**
     * Store the text of the organization.
     * @param MailKind $kind The kind of the e-mail.
     * @param string $subject The subject.
     * @param string $text The text. If both are empty, the standard text is used again.
     * @return void
     * @throws Exception if something is missing or a placeholder does not exist
     */
    public function saveText(MailKind $kind, string $subject, string $text): void
    {
        $new = new MailText(trim($subject), trim(str_replace("\r\n", "\n", $text)));
        $record = $this->readText($kind);
        if ($new->subject === '' && $new->text === '') {
            if (!$record->isNewRecord()) {
                $record->delete();
            }
            return;
        }
        if ($new->subject === '' || $new->text === '') {
            throw new Exception('PLG_FINANCE_NOTIFY_TEXT_EMPTY');
        }
        if (str_contains($new->toText(), '<')) {
            throw new Exception('PLG_FINANCE_NOTIFY_TEXT_HTML');
        }
        if ($new->getMissing($kind) !== array()) {
            throw new Exception('PLG_FINANCE_NOTIFY_TEXT_MISSING', array(implode(', ', $new->getMissing($kind))));
        }
        if ($new->getUnknown($kind) !== array()) {
            throw new Exception('PLG_FINANCE_NOTIFY_TEXT_UNKNOWN', array(implode(', ', $new->getUnknown($kind))));
        }
        $record->setValue('txt_name', $kind->value);
        $record->setValue('txt_org_id', $this->organizationId);
        $record->setValue('txt_text', $new->toText());
        $record->save();
    }

    /**
     * Find out who can get an e-mail.
     * @param array<int,int|null> $userIds IDs of people by any key, null for deleted people.
     * @return array<int,array<string,string>> Returns the profile fields of everybody with a valid e-mail address by the same keys.
     * @throws Exception
     */
    public function getPeople(array $userIds): array
    {
        $addresses = $this->members->getAddresses(array_values(array_filter($userIds)));
        $people = array();
        foreach ($userIds as $key => $userId) {
            $person = $addresses[$userId ?? 0] ?? array();
            $person['EMAIL'] = trim($person['EMAIL'] ?? '');
            if ($person['EMAIL'] !== '' && StringUtils::strValidCharacters($person['EMAIL'], 'email')) {
                $people[$key] = $person;
            }
        }

        return $people;
    }

    /**
     * Send one e-mail to each person. A large club needs several calls, because PHP limits the time.
     * @param array<int,array<string,string>> $people The result of getPeople().
     * @param Closure $claim Reserves the e-mail with this key before it is sent, so that two clicks never send it twice. Returns false if it must not be sent.
     * @param Closure $compose Returns the MailText for a key and its person.
     * @param Closure $fail Remembers that the e-mail with this key was not sent.
     * @param float $seconds No further e-mail is started after this time.
     * @return array{sent:int,failed:int} Returns the number of e-mails that were sent and that failed.
     */
    public function deliver(array $people, Closure $claim, Closure $compose, Closure $fail, float $seconds): array
    {
        global $gLogger;

        $end = microtime(true) + $seconds;
        $result = array('sent' => 0, 'failed' => 0);
        $errors = 0;
        foreach ($people as $key => $person) {
            if ($errors >= self::MAX_ERRORS || microtime(true) > $end) {
                break;
            }
            if (!$claim($key)) {
                continue;
            }
            $mail = $compose($key, $person);
            try {
                ($this->send)($person['EMAIL'], $person['FIRST_NAME'] ?? '', $person['LAST_NAME'] ?? '', $mail->subject, $mail->text);
                ++$result['sent'];
                $errors = 0;
            } catch (Throwable $exception) {
                $fail($key);
                $gLogger->warning('Finance: e-mail was not sent: ' . $exception->getMessage(), array('id' => $key));
                ++$result['failed'];
                ++$errors;
            }
        }

        return $result;
    }

    /**
     * @param MailKind $kind The kind of the e-mail.
     * @return Text Returns the stored text, or a new record.
     * @throws Exception
     */
    private function readText(MailKind $kind): Text
    {
        $text = new Text($this->db);
        $text->readDataByColumns(array('txt_name' => $kind->value, 'txt_org_id' => $this->organizationId));

        return $text;
    }

    /**
     * Send an e-mail with the mail settings of Admidio.
     * @param string $address The address.
     * @param string $firstName First name.
     * @param string $lastName Last name.
     * @param string $subject The subject.
     * @param string $text The text.
     * @return void
     * @throws Throwable if it could not be sent
     */
    private static function sendMail(string $address, string $firstName, string $lastName, string $subject, string $text): void
    {
        global $gSettingsManager;

        $mail = new Email();
        $mail->setSender($gSettingsManager->getString('mail_sender_email'), $gSettingsManager->getString('mail_sender_name'));
        if (!$mail->addRecipient($address, $firstName, $lastName)) {
            throw new Exception('SYS_EMAIL_INVALID', array($address));
        }
        $mail->setSubject($subject);
        $mail->setText($text);
        $mail->sendEmail();
    }
}
