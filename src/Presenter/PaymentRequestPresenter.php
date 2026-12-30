<?php
/**
 ***********************************************************************************************
 * Page of the payment requests
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Presenter;

use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Plugins\Plugin;
use Admidio\Infrastructure\Utils\SecurityUtils;
use Admidio\UI\Presenter\PagePresenter;
use AdmidioPlugin\Finance\Service\BillingService;
use AdmidioPlugin\Finance\Service\MemberService;
use AdmidioPlugin\Finance\Service\PaymentRequestService;
use DateTimeImmutable;

/**
 * Shows who still has to pay and lets the user choose who gets an e-mail.
 */
final class PaymentRequestPresenter
{
    /** More checkboxes could exceed the limit of PHP for one form. */
    private const MAX_ROWS = 300;
    /** Suggested number of days to pay. */
    private const DAYS = 14;

    /**
     * @param Plugin $plugin The plugin.
     * @param PaymentRequestService $requests The payment requests.
     * @param BillingService $billing For the years.
     * @param MemberService $members For the names.
     */
    public function __construct(private readonly Plugin $plugin, private readonly PaymentRequestService $requests, private readonly BillingService $billing, private readonly MemberService $members)
    {
    }

    /**
     * @param int $year The calendar year.
     * @param array{sent:int,failed:int,left:int}|null $result Numbers for the message after e-mails were sent.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function create(int $year, ?array $result = null): PagePresenter
    {
        global $gL10n, $gCurrentSession, $gCurrentUser;

        $requests = $this->requests->getRequests($year);
        $names = $this->members->getNames(array_values(array_filter(array_map(static fn (array $request): ?int => $request['fee']->payerId, $requests))));
        $payDay = (new DateTimeImmutable(DATE_NOW))->modify('+' . self::DAYS . ' days')->format('Y-m-d');

        $groups = array_fill_keys(array(PaymentRequestService::OPEN, PaymentRequestService::DONE, PaymentRequestService::DEBIT, PaymentRequestService::MISSING), array());
        $example = null;
        foreach ($requests as $request) {
            $fee = $request['fee'];
            if ($example === null && $request['status'] === PaymentRequestService::OPEN) {
                $example = array('email' => $request['email'], 'mail' => $this->requests->createMail($fee, $payDay));
            }
            $groups[$request['status']][] = array(
                'uuid' => $fee->uuid,
                'name' => BillingPresenter::payerName($fee, $names),
                'text' => $fee->text,
                'open' => Money::format($fee->getOpen()),
                'isPartlyPaid' => $fee->payments > 0,
                'email' => $request['email'],
                'isFailed' => $request['isFailed'],
                // after a failure the address should be checked first
                'isSelected' => $request['status'] === PaymentRequestService::OPEN && !$request['isFailed'],
                'requested' => $fee->requested === '' ? '' : PaymentPresenter::formatDate(substr($fee->requested, 0, 10))
            );
        }
        $groups = array_map(BillingPresenter::sort(...), $groups);
        $missing = $groups[PaymentRequestService::MISSING];
        unset($groups[PaymentRequestService::MISSING]);
        // one limit for the whole form
        $rest = self::MAX_ROWS;
        $more = 0;
        foreach ($groups as $status => $rows) {
            $groups[$status] = array_slice($rows, 0, $rest);
            $more += count($rows) - count($groups[$status]);
            $rest -= count($groups[$status]);
        }

        $page = PagePresenter::withHtmlIDAndHeadline('adm_finance_requests', $gL10n->get('PLG_FINANCE_REQUESTS') . ' ' . $year);
        $page->addTemplateFolder($this->plugin->getDirectory(Plugin::DIR_TEMPLATES));
        $years = array();
        foreach ($this->billing->getYears() as $other => $sums) {
            if ($other !== $year && $sums['open'] > 0) {
                $years[$other] = $this->url('requests', array('year' => $other));
            }
        }
        $page->assignSmartyVariable('years', $years);
        $page->assignSmartyVariable('result', $result);
        $page->assignSmartyVariable('hasAccount', $this->requests->hasAccount());
        $page->assignSmartyVariable('urlPreferences', $gCurrentUser->isAdministrator() ? ADMIDIO_URL . FOLDER_MODULES . '/preferences.php?panel=' . $this->plugin->id : '');
        $page->assignSmartyVariable('groups', array_filter($groups));
        $page->assignSmartyVariable('titles', array(
            PaymentRequestService::OPEN => $gL10n->get('PLG_FINANCE_REQUEST_OPEN'),
            PaymentRequestService::DONE => $gL10n->get('PLG_FINANCE_REQUEST_DONE'),
            PaymentRequestService::DEBIT => $gL10n->get('PLG_FINANCE_REQUEST_DEBIT')
        ));
        $page->assignSmartyVariable('more', $more);
        $page->assignSmartyVariable('missing', $missing);
        $page->assignSmartyVariable('hasLetters', count(array_filter($requests, self::needsLetter(...))) > 0);
        $page->assignSmartyVariable('example', $example);
        $page->assignSmartyVariable('today', DATE_NOW);
        $page->assignSmartyVariable('payDay', $payDay);
        $page->assignSmartyVariable('since', date('Y-m-d H:i:s'));
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->assignSmartyVariable('urlSend', $this->url('requests_send', array('year' => $year)));
        $page->assignSmartyVariable('urlText', $this->url('request_text', array('year' => $year)));
        $page->assignSmartyVariable('urlLetters', array(
            'Excel' => $this->url('request_letters', array('year' => $year, 'format' => 'xlsx')),
            'CSV' => $this->url('request_letters', array('year' => $year, 'format' => 'csv'))
        ));
        $page->addTemplateFile('finance.requests.tpl');

        return $page;
    }

    /**
     * @param array{status:string,isFailed:bool} $request An entry of PaymentRequestService::getRequests().
     * @return bool Returns true if this person could not be asked by e-mail.
     */
    public static function needsLetter(array $request): bool
    {
        return $request['status'] === PaymentRequestService::MISSING || ($request['status'] === PaymentRequestService::OPEN && $request['isFailed']);
    }

    /**
     * @param string $mode The mode of the page.
     * @param array<string,mixed> $parameters Further parameters.
     * @return string Returns the address.
     */
    private function url(string $mode, array $parameters): string
    {
        return SecurityUtils::encodeUrl($this->plugin->getUrl('index.php'), array_merge(array('mode' => $mode), $parameters));
    }
}
