<?php
/**
 ***********************************************************************************************
 * E-mails about the audit and the deputies of the cash book
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\Mail\MailText;

/**
 * Tells the other side that it has something to do. The e-mails contain no data of an entry, only its address.
 */
final class CashMailer
{
    /** Subject and text of the e-mail about each action, and true if the auditors get it. */
    private const MAILS = array(
        'release' => array('PLG_FINANCE_AUDIT_MAIL_RELEASE', true),
        'ask' => array('PLG_FINANCE_AUDIT_MAIL_ASK', false),
        'answer' => array('PLG_FINANCE_AUDIT_MAIL_ANSWER', true),
        'deputy' => array('PLG_FINANCE_DEPUTY_MAIL', false)
    );

    /**
     * @param MailService $mails Sends the e-mails.
     * @param MemberService $members Finds the members of the roles.
     * @param array<int,int> $auditors IDs of the roles of the auditors.
     * @param array<int,int> $managers IDs of the roles that manage the finances.
     */
    public function __construct(private readonly MailService $mails, private readonly MemberService $members, private readonly array $auditors, private readonly array $managers)
    {
    }

    /**
     * Send the e-mails after an action. An error does not stop the action, Admidio writes it to its log.
     * @param string $action What was done. Nothing happens if nobody has to know about it.
     * @param string $subject Which year or entry it is about.
     * @param string $url Address of the page.
     * @return int Returns the number of e-mails that were sent.
     * @throws Exception
     */
    public function notify(string $action, string $subject, string $url): int
    {
        global $gL10n;

        if (!isset(self::MAILS[$action])) {
            return 0;
        }
        [$id, $isForAuditors] = self::MAILS[$action];
        $userIds = array_diff(array_keys($this->members->getCurrentMembers(array_map('intval', $isForAuditors ? $this->auditors : $this->managers))), array(BillingService::userId()));
        $mail = new MailText($gL10n->get('PLG_FINANCE_CASH_BOOK') . ' ' . $this->mails->organizationName . ': ' . $subject, $gL10n->get($id) . "\n\n" . $subject . "\n" . $url);

        return $this->mails->deliver($this->mails->getPeople(array_combine($userIds, $userIds)), static fn (int $userId): bool => true, static fn (int $userId, array $person): MailText => $mail, static function (int $userId): void {
        }, 10.0)['sent'];
    }
}
