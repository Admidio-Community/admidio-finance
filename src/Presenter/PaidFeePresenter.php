<?php
/**
 ***********************************************************************************************
 * Page that takes over the paid fees of Mitgliedsbeitrag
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
use AdmidioPlugin\Finance\Migration\PaidFee;
use AdmidioPlugin\Finance\Service\MemberService;
use AdmidioPlugin\Finance\Service\PaidFeeService;
use AdmidioPlugin\Finance\Service\PaymentService;
use DateTimeImmutable;

/**
 * Shows the payments grouped by what a person has to do, and what has been taken over so far.
 */
final class PaidFeePresenter
{
    /** Longest list on one page. A form with many more fields would be cut off by PHP. */
    public const PAGE_SIZE = 200;

    /** Language keys of the groups. */
    private const STATUSES = array(
        PaidFee::READY => 'PLG_FINANCE_PAID_READY',
        PaidFee::CHECK => 'PLG_FINANCE_PAID_CHECK',
        PaidFee::BLOCKED => 'PLG_FINANCE_PAID_BLOCKED',
        PaidFee::DONE => 'PLG_FINANCE_PAID_DONE'
    );

    /** Language keys that explain what to do in a group. */
    private const HELP = array(
        PaidFee::READY => 'PLG_FINANCE_PAID_READY_DESC',
        PaidFee::CHECK => 'PLG_FINANCE_PAID_CHECK_DESC',
        PaidFee::BLOCKED => 'PLG_FINANCE_PAID_BLOCKED_DESC',
        PaidFee::DONE => 'PLG_FINANCE_PAID_DONE_DESC'
    );

    /** Language keys of the notes. */
    private const NOTES = array(
        PaidFee::NOTE_AMOUNT => 'PLG_FINANCE_PAID_NOTE_AMOUNT',
        PaidFee::NOTE_YEAR => 'PLG_FINANCE_PAID_NOTE_YEAR',
        PaidFee::NOTE_NO_FEE => 'PLG_FINANCE_PAID_NOTE_NO_FEE',
        PaidFee::NOTE_NO_AMOUNT => 'PLG_FINANCE_PAID_NOTE_NO_AMOUNT',
        PaidFee::NOTE_DATE => 'PLG_FINANCE_PAID_NOTE_DATE',
        PaidFee::NOTE_RESERVED => 'PLG_FINANCE_PAID_NOTE_RESERVED'
    );

    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param PaidFeeService $service Plans the takeover.
     * @param PaymentService $payments For the previous takeovers.
     * @param MemberService $members For the names.
     */
    public function __construct(private readonly Plugin $plugin, private readonly PaidFeeService $service, private readonly PaymentService $payments, private readonly MemberService $members)
    {
    }

    /**
     * Create the page.
     * @param int $year The calendar year.
     * @param string $status The group to show, empty for the first one with entries.
     * @param int $added Number of payers whose payments have just been taken over.
     * @param int $removed Number of payments that have just been removed.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function create(int $year, string $status = '', int $added = 0, int $removed = 0): PagePresenter
    {
        global $gL10n, $gCurrentSession, $gSettingsManager;

        $plan = $this->service->plan($year);
        $rows = $plan['rows'] ?? array();
        $counts = array_merge(array_fill_keys(PaidFee::STATUSES, 0), array_count_values(array_map(static fn (PaidFee $row): string => $row->status, $rows)));
        if (!isset($counts[$status])) {
            $status = (string)(array_key_first(array_filter($counts)) ?? PaidFee::READY);
        }
        $shown = array_filter($rows, static fn (PaidFee $row): bool => $row->status === $status);
        $runs = $this->payments->getRuns();

        $ids = array_merge(array_keys($shown), array_column($runs, 'userId'));
        foreach ($shown as $row) {
            array_push($ids, ...array_column($row->payments, 'person'));
        }
        $names = $this->members->getNames($ids);
        uksort($shown, static fn (int $a, int $b): int => strcoll(mb_strtolower($names[$a] ?? '?'), mb_strtolower($names[$b] ?? '?')) ?: $a <=> $b);

        $page = PagePresenter::withHtmlIDAndHeadline('adm_finance_paid', $gL10n->get('PLG_FINANCE_PAID_FEES') . ' ' . $year);
        $page->addTemplateFolder($this->plugin->getDirectory(Plugin::DIR_TEMPLATES));
        $page->assignSmartyVariable('found', $plan !== null);
        $page->assignSmartyVariable('hasFees', ($plan['fees'] ?? 0) > 0);
        $page->assignSmartyVariable('unpaid', $plan['unpaid'] ?? 0);
        $page->assignSmartyVariable('year', $year);
        $page->assignSmartyVariable('urlPrevious', $this->url('paid', array('year' => $year - 1)));
        $page->assignSmartyVariable('urlNext', $this->url('paid', array('year' => $year + 1)));
        $page->assignSmartyVariable('urlRun', $this->url('run', array('year' => $year)));
        $page->assignSmartyVariable('urlSave', $this->url('paid_save', array('year' => $year)));
        $page->assignSmartyVariable('urlUndo', $this->url('paid_undo', array('year' => $year)));
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->assignSmartyVariable('message', match (true) {
            $added > 0 => $gL10n->get('PLG_FINANCE_PAID_ADDED', array((string)$added)),
            $removed > 0 => $gL10n->get('PLG_FINANCE_PAID_REMOVED', array((string)$removed)),
            default => ''
        });
        $page->assignSmartyVariable('tabs', array_map(fn (string $key): array => array(
            'label' => $gL10n->get(self::STATUSES[$key]), 'count' => $counts[$key], 'active' => $key === $status, 'url' => $this->url('paid', array('year' => $year, 'status' => $key))
        ), PaidFee::STATUSES));
        $page->assignSmartyVariable('help', $gL10n->get(self::HELP[$status]));
        $page->assignSmartyVariable('canSelect', $status === PaidFee::READY || $status === PaidFee::CHECK);
        $page->assignSmartyVariable('isChecked', $status === PaidFee::READY);
        $page->assignSmartyVariable('more', max(0, count($shown) - self::PAGE_SIZE));
        $page->assignSmartyVariable('rows', array_map(fn (PaidFee $row): array => $this->describe($row, $names), array_values(array_slice($shown, 0, self::PAGE_SIZE, true))));
        $page->assignSmartyVariable('runs', array_map(static fn (array $run): array => array(
            'id' => $run['run'],
            'year' => $run['year'],
            'time' => (new DateTimeImmutable($run['time']))->format($gSettingsManager->getString('system_date') . ' ' . $gSettingsManager->getString('system_time')),
            'user' => $names[$run['userId']] ?? '',
            'count' => $run['count']
        ), $runs));
        $page->addTemplateFile('finance.paid.tpl');

        return $page;
    }

    /**
     * Describe the payments of a payer. All texts are plain and are escaped in the template.
     * @param PaidFee $row The payments.
     * @param array<int,string> $names Names by ID of the person.
     * @return array<string,mixed> Returns the texts for the template.
     */
    private function describe(PaidFee $row, array $names): array
    {
        global $gL10n, $gSettingsManager;

        return array(
            'id' => $row->payerId,
            'name' => $names[$row->payerId] ?? '?',
            'key' => $row->getFingerprint(),
            'fee' => $row->fee === null ? '–' : Money::format($row->fee->amount),
            'paid' => Money::format($row->getPaid()),
            'payments' => array_map(static fn (array $payment): string => implode(' · ', array_filter(array(
                $payment['person'] === $row->payerId ? '' : ($names[$payment['person']] ?? '?'),
                $payment['amount'] === null ? '–' : Money::format($payment['amount']),
                $payment['date'] === null ? '–' : (new DateTimeImmutable($payment['date']))->format($gSettingsManager->getString('system_date'))
            ), static fn (string $text): bool => $text !== '')), $row->payments),
            'notes' => array_map(static fn (string $note): string => $gL10n->get(self::NOTES[$note]), $row->notes)
        );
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
