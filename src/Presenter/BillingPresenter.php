<?php
/**
 ***********************************************************************************************
 * Pages for the stored fees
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
use Admidio\UI\Presenter\FormPresenter;
use Admidio\UI\Presenter\PagePresenter;
use AdmidioPlugin\Finance\Billing\Charge;
use AdmidioPlugin\Finance\Billing\FinancialYear;
use AdmidioPlugin\Finance\Billing\RunEntry;
use AdmidioPlugin\Finance\Billing\StoredFee;
use AdmidioPlugin\Finance\Calculation\Decimal;
use AdmidioPlugin\Finance\Export\Table;
use AdmidioPlugin\Finance\Service\BillingService;
use AdmidioPlugin\Finance\Service\MemberService;
use AdmidioPlugin\Finance\Service\YearService;
use InvalidArgumentException;

/**
 * Builds the fee run, the list of the stored fees and the form for one fee.
 */
final class BillingPresenter
{
    /** Language keys of the groups of a run: title and explanation. */
    private const GROUPS = array(
        RunEntry::CREATE => array('PLG_FINANCE_RUN_CREATE', 'PLG_FINANCE_RUN_CREATE_DESC'),
        RunEntry::UPDATE => array('PLG_FINANCE_RUN_UPDATE', 'PLG_FINANCE_RUN_UPDATE_DESC'),
        RunEntry::PROVISIONAL => array('PLG_FINANCE_RUN_PROVISIONAL', 'PLG_FINANCE_RUN_PROVISIONAL_DESC'),
        RunEntry::PAID => array('PLG_FINANCE_RUN_PAID', 'PLG_FINANCE_RUN_PAID_DESC'),
        RunEntry::MANUAL => array('PLG_FINANCE_RUN_MANUAL', 'PLG_FINANCE_RUN_MANUAL_DESC'),
        RunEntry::GONE => array('PLG_FINANCE_RUN_GONE', 'PLG_FINANCE_RUN_GONE_DESC'),
        RunEntry::SAME => array('PLG_FINANCE_RUN_SAME', 'PLG_FINANCE_RUN_SAME_DESC')
    );

    /** Language keys of the messages after an action. */
    private const MESSAGES = array(
        'changed' => 'PLG_FINANCE_FEE_CHANGED', 'reset' => 'PLG_FINANCE_FEE_RESET_DONE', 'deleted' => 'PLG_FINANCE_FEE_DELETED',
        'payment' => 'PLG_FINANCE_PAYMENT_ADDED', 'closed' => 'PLG_FINANCE_YEAR_CLOSED_DONE', 'opened' => 'PLG_FINANCE_YEAR_OPENED_DONE'
    );

    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param BillingService $billing The stored fees of the current organization.
     * @param MemberService $members For the names.
     * @param YearService $years The closed years.
     * @param FinancialYear|null $financialYear The financial year that begins in the shown year, null if the club has turned off the payments.
     */
    public function __construct(private readonly Plugin $plugin, private readonly BillingService $billing, private readonly MemberService $members, private readonly YearService $years, private readonly ?FinancialYear $financialYear = null)
    {
    }

    /**
     * Create the page that shows what a fee run would store.
     * @param int $year The calendar year.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createRun(int $year): PagePresenter
    {
        global $gL10n, $gCurrentSession, $gCurrentUser;

        $page = $this->createPage('adm_finance_run', $gL10n->get('PLG_FINANCE_RUN') . ' ' . $year, 'run', $year);
        $page->assignSmartyVariable('urlPreferences', $gCurrentUser->isAdministrator() ? ADMIDIO_URL . FOLDER_MODULES . '/preferences.php?panel=' . $this->plugin->id : '');
        $page->assignSmartyVariable('urlPreview', $this->url('preview', array('year' => $year)));
        $page->assignSmartyVariable('urlFees', $this->url('fees', array('year' => $year)));
        $page->assignSmartyVariable('urlSave', $this->url('run_save', array('year' => $year)));
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());

        try {
            $run = $this->billing->plan($year);
        } catch (InvalidArgumentException) {
            $run = null;
        }
        $isClosed = $this->years->isClosed($year);
        $page->assignSmartyVariable('isClosed', $isClosed);
        $page->assignSmartyVariable('error', $run === null);
        if ($run !== null) {
            $names = $this->members->getNames(array_keys($run->entries));
            $groups = array();
            foreach (self::GROUPS as $status => [$title, $description]) {
                $entries = $run->getEntries($status);
                if ($entries !== array()) {
                    $rows = array_map(fn (RunEntry $entry): array => $this->describeEntry($entry, $names), array_values($entries));
                    $groups[] = array(
                        'status' => $status,
                        'title' => $gL10n->get($title),
                        'description' => $gL10n->get($description),
                        'total' => Money::format(array_sum(array_map(self::amount(...), $entries))),
                        'rows' => self::sort($rows)
                    );
                }
            }
            $page->assignSmartyVariable('groups', $groups);
            $page->assignSmartyVariable('isBlocked', $run->isBlocked);
            $page->assignSmartyVariable('openNotices', $run->openNotices);
            $page->assignSmartyVariable('canBeSaved', $run->canBeSaved() && !$isClosed);
            $page->assignSmartyVariable('saveCount', count($run->getEntries(RunEntry::CREATE)) + count($run->getEntries(RunEntry::UPDATE)));
            $page->assignSmartyVariable('fingerprint', $run->getFingerprint());
        }
        $page->addTemplateFile('finance.run.tpl');

        return $page;
    }

    /**
     * Create the page with the stored fees of a year.
     * @param int $year The calendar year.
     * @param int $saved Number of fees that have just been stored.
     * @param string $message Key of the message about the last action.
     * @param int $paid Number of payments that have just been recorded.
     * @param int $expired Number of fees whose retention period is over.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createList(int $year, int $saved = 0, string $message = '', int $paid = 0, int $expired = 0): PagePresenter
    {
        global $gL10n, $gCurrentSession, $gCurrentUser;

        $withPayments = $this->financialYear !== null;
        $fees = $this->billing->getFees($year);
        $history = $this->years->getHistory($year);
        $ids = array();
        foreach ($fees as $fee) {
            array_push($ids, ...array_column($fee->getItems(), 'person'));
            if ($fee->payerId !== null) {
                $ids[] = $fee->payerId;
            }
        }
        $names = $this->members->getNames(array_merge($ids, array_filter(array_column($history, 'userId'))));

        $page = $this->createPage('adm_finance_fees', $gL10n->get('PLG_FINANCE_FEES') . ' ' . $year, 'fees', $year);
        $page->assignSmartyVariable('message', match (true) {
            $paid > 0 => $gL10n->get('PLG_FINANCE_PAYMENTS_ADDED', array((string)$paid)),
            $saved > 0 => $gL10n->get('PLG_FINANCE_RUN_SAVED', array((string)$saved)),
            isset(self::MESSAGES[$message]) => $gL10n->get(self::MESSAGES[$message]),
            default => ''
        });
        $page->assignSmartyVariable('urlRun', $this->url('run', array('year' => $year)));
        $page->assignSmartyVariable('urlReset', $this->url('fee_reset'));
        $page->assignSmartyVariable('urlDelete', $this->url('fee_delete'));
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->assignSmartyVariable('expired', $expired);
        $page->assignSmartyVariable('urlRetention', $this->url('retention'));
        $exports = array();
        foreach (array('fees_export' => 'PLG_FINANCE_FEES', 'payments_export' => 'PLG_FINANCE_EXPORT_PAYMENTS', 'received_export' => 'PLG_FINANCE_EXPORT_RECEIVED') as $mode => $title) {
            if ($mode !== 'fees_export' && !$withPayments) {
                continue;
            }
            $exports[] = array('title' => $gL10n->get($title), 'note' => $mode === 'fees_export' ? '' : $gL10n->get($title . '_DESC', $mode === 'received_export' ? array(PaymentPresenter::formatDate($this->financialYear->getBegin()), PaymentPresenter::formatDate($this->financialYear->getEnd())) : array((string)$year)), 'xlsx' => $this->url($mode, array('year' => $year, 'format' => Table::XLSX)), 'csv' => $this->url($mode, array('year' => $year, 'format' => Table::CSV)));
        }
        $page->assignSmartyVariable('exports', $exports);
        $page->assignSmartyVariable('urlPayments', $this->url('payments', array('year' => $year)));
        $page->assignSmartyVariable('withPayments', $withPayments);
        $page->assignSmartyVariable('hasOpen', $withPayments && array_filter($fees, static fn (StoredFee $fee): bool => $fee->isOpen() && !$fee->isReserved) !== array());
        $page->assignSmartyVariable('sums', array(
            'amount' => Money::format(array_sum(array_map(static fn (StoredFee $fee): float => $fee->amount, $fees))),
            'paid' => Money::format(array_sum(array_map(static fn (StoredFee $fee): float => $fee->paid, $fees))),
            'open' => Money::format(array_sum(array_map(static fn (StoredFee $fee): float => max(0.0, $fee->getOpen()), $fees)))
        ));
        $groups = array(
            'open' => array('PLG_FINANCE_FEES_OPEN', static fn (StoredFee $fee): bool => $fee->isOpen()),
            'overpaid' => array('PLG_FINANCE_FEES_OVERPAID', static fn (StoredFee $fee): bool => $fee->getOpen() < 0),
            'paid' => array('PLG_FINANCE_FEES_PAID', static fn (StoredFee $fee): bool => !$fee->isOpen() && $fee->getOpen() >= 0)
        );
        if (!$withPayments) {
            $groups = array('all' => array('PLG_FINANCE_FEES', static fn (StoredFee $fee): bool => true));
        }
        $page->assignSmartyVariable('groups', array_filter(array_map(fn (string $status, array $group): array => array(
            'status' => $status,
            'title' => $gL10n->get($group[0]),
            'fees' => self::sort(array_map(fn (StoredFee $fee): array => $this->describeFee($fee, $names), array_values(array_filter($fees, $group[1]))))
        ), array_keys($groups), $groups), static fn (array $group): bool => $group['fees'] !== array()));
        $page->assignSmartyVariable('isClosed', $history[0]['closed'] ?? false);
        $page->assignSmartyVariable('canOpen', $gCurrentUser->isAdministrator());
        $page->assignSmartyVariable('urlClose', $this->url('year_close', array('year' => $year)));
        $page->assignSmartyVariable('urlOpen', $this->url('year_open', array('year' => $year)));
        $page->assignSmartyVariable('reasonLength', YearService::REASON_LENGTH);
        $page->assignSmartyVariable('history', array_map(static fn (array $entry): array => array(
            'text' => $gL10n->get($entry['closed'] ? 'PLG_FINANCE_YEAR_LOG_CLOSED' : 'PLG_FINANCE_YEAR_LOG_OPENED', array(PaymentPresenter::formatDate($entry['time']), $names[$entry['userId']] ?? '?')),
            'reason' => $entry['reason']
        ), $history));
        $years = array();
        foreach ($this->billing->getYears() as $other => $sum) {
            if ($other !== $year) {
                $years[] = array('year' => $other, 'count' => $sum['count'], 'total' => Money::format($sum['total']), 'open' => $withPayments && $sum['open'] > 0 ? Money::format($sum['open']) : '', 'url' => $this->url('fees', array('year' => $other)));
            }
        }
        $page->assignSmartyVariable('years', $years);
        $page->addTemplateFile('finance.fees.tpl');

        return $page;
    }

    /**
     * Create the page with the form of a fee.
     * @param string $uuid UUID of the fee.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createForm(string $uuid): PagePresenter
    {
        global $gL10n, $gCurrentSession, $gSettingsManager;

        $fee = $this->billing->getFee($uuid);
        $page = PagePresenter::withHtmlIDAndHeadline('adm_finance_fee_edit', $gL10n->get('PLG_FINANCE_FEE_EDIT'));
        $page->addTemplateFolder($this->plugin->getDirectory(Plugin::DIR_TEMPLATES));

        $form = new FormPresenter('adm_finance_fee_form', 'finance.fee.edit.tpl', $this->url('fee_save', array('uuid' => $fee->uuid)), $page);
        $form->addInput('amount', $gL10n->get('PLG_FINANCE_FEE_AMOUNT') . ' (' . $gSettingsManager->getString('system_currency') . ')', Decimal::format($fee->amount, $gL10n->getLanguage()), array('property' => FormPresenter::FIELD_REQUIRED, 'maxLength' => 15));
        $form->addInput('text', $gL10n->get('PLG_FINANCE_TEXT'), SecurityUtils::encodeHTML($fee->text), array('property' => FormPresenter::FIELD_REQUIRED, 'maxLength' => Charge::TEXT_LENGTH));
        $form->addInput('reason', $gL10n->get('PLG_FINANCE_FEE_REASON'), SecurityUtils::encodeHTML($fee->reason), array('property' => FormPresenter::FIELD_REQUIRED, 'maxLength' => BillingService::REASON_LENGTH, 'helpTextId' => 'PLG_FINANCE_FEE_REASON_DESC'));
        $form->addSubmitButton('adm_button_save', $gL10n->get('SYS_SAVE'), array('icon' => 'bi-check-lg', 'class' => 'offset-sm-3'));

        $page->assignSmartyVariable('payer', self::payerName($fee, $this->members->getNames(array_filter(array($fee->payerId)))) . ' · ' . $fee->year);
        $page->assignSmartyVariable('calculated', Money::format($fee->calculated));
        $form->addToHtmlPage();
        $gCurrentSession->addFormObject($form);

        return $page;
    }

    /**
     * Create a page with the links to the year before and after.
     * @param string $id ID of the page.
     * @param string $headline The headline.
     * @param string $mode The mode of the page.
     * @param int $year The calendar year.
     * @return PagePresenter Returns the page.
     */
    private function createPage(string $id, string $headline, string $mode, int $year): PagePresenter
    {
        $page = PagePresenter::withHtmlIDAndHeadline($id, $headline);
        $page->addTemplateFolder($this->plugin->getDirectory(Plugin::DIR_TEMPLATES));
        $page->assignSmartyVariable('year', $year);
        $page->assignSmartyVariable('urlPrevious', $this->url($mode, array('year' => $year - 1)));
        $page->assignSmartyVariable('urlNext', $this->url($mode, array('year' => $year + 1)));

        return $page;
    }

    /**
     * Describe an entry of a run. All texts are plain and are escaped in the template.
     * @param RunEntry $entry The entry.
     * @param array<int,string> $names Names by ID of the person.
     * @return array<string,mixed> Returns the texts for the template.
     */
    private function describeEntry(RunEntry $entry, array $names): array
    {
        global $gL10n;

        $old = $entry->stored === null ? '' : Money::format($entry->stored->amount);
        $new = $entry->charge === null ? '' : Money::format($entry->charge->amount);
        $note = match (true) {
            $entry->status === RunEntry::UPDATE && $old === $new => $gL10n->get('PLG_FINANCE_RUN_SAME_AMOUNT'),
            $entry->status === RunEntry::UPDATE => $gL10n->get('PLG_FINANCE_RUN_BEFORE', array($old)),
            $entry->status === RunEntry::MANUAL && $new === '' => $gL10n->get('PLG_FINANCE_RUN_NOT_CALCULATED'),
            $entry->status === RunEntry::PAID || $entry->status === RunEntry::MANUAL => $gL10n->get('PLG_FINANCE_RUN_CALCULATED', array($new)),
            $entry->status === RunEntry::PROVISIONAL && $old !== '' => $gL10n->get('PLG_FINANCE_RUN_STORED', array($old)),
            default => ''
        };

        return array(
            'id' => $entry->payerId,
            'name' => $names[$entry->payerId] ?? '?',
            'text' => in_array($entry->status, array(RunEntry::PAID, RunEntry::MANUAL, RunEntry::GONE), true) ? $entry->stored->text : ($entry->charge->text ?? ''),
            'amount' => Money::format(self::amount($entry)),
            'note' => $note
        );
    }

    /**
     * @param RunEntry $entry An entry of a run.
     * @return float Returns the amount that is valid if the run is stored.
     */
    private static function amount(RunEntry $entry): float
    {
        return in_array($entry->status, array(RunEntry::PAID, RunEntry::MANUAL, RunEntry::GONE), true) ? $entry->stored->amount : ($entry->charge->amount ?? 0.0);
    }

    /**
     * Describe a stored fee. All texts are plain and are escaped in the template.
     * @param StoredFee $fee The fee.
     * @param array<int,string> $names Names by ID of the person.
     * @return array<string,mixed> Returns the texts for the template.
     */
    private function describeFee(StoredFee $fee, array $names): array
    {
        global $gL10n;

        $items = array();
        foreach ($fee->getItems() as $item) {
            $details = array();
            if ($item['place'] !== null) {
                $details[] = $gL10n->get('PLG_FINANCE_TIER', array((string)$item['place']));
            }
            if ($item['months'] < 12) {
                $details[] = $gL10n->get('PLG_FINANCE_SHARE', array((string)$item['months']));
            }
            $items[] = array('tariff' => $item['tariff'], 'person' => $names[$item['person']] ?? '?', 'details' => implode(', ', $details), 'amount' => Money::format((float)$item['amount']));
        }

        return array(
            'id' => $fee->id,
            'uuid' => $fee->uuid,
            'name' => self::payerName($fee, $names),
            'amount' => Money::format($fee->amount),
            'calculated' => Money::format($fee->calculated),
            'text' => $fee->text,
            'isManual' => $fee->isManual,
            'reason' => $fee->reason,
            'items' => $items,
            'sums' => PaymentPresenter::describeSums($fee),
            'hasPayments' => $fee->payments > 0,
            'isReserved' => $fee->isReserved,
            'urlPayment' => $this->url('payment', array('uuid' => $fee->uuid)),
            'urlEdit' => $this->url('fee_edit', array('uuid' => $fee->uuid))
        );
    }

    /**
     * @param StoredFee $fee A fee.
     * @param array<int,string> $names Names by ID of the person.
     * @return string Returns the name of the payer, also if the person was deleted.
     */
    public static function payerName(StoredFee $fee, array $names): string
    {
        global $gL10n;

        return $fee->payerId !== null ? ($names[$fee->payerId] ?? $fee->name) : $fee->name . ' (' . $gL10n->get('PLG_FINANCE_FEE_PERSON_DELETED') . ')';
    }

    /**
     * @param array<int,array<string,mixed>> $rows Rows with "name" and "id".
     * @return array<int,array<string,mixed>> Returns the rows sorted by name.
     */
    public static function sort(array $rows): array
    {
        usort($rows, static fn (array $a, array $b): int => strcoll(mb_strtolower($a['name']), mb_strtolower($b['name'])) ?: $a['id'] <=> $b['id']);

        return $rows;
    }

    /**
     * @param string $mode The mode of the page.
     * @param array<string,mixed> $parameters Further parameters.
     * @return string Returns the address.
     */
    private function url(string $mode, array $parameters = array()): string
    {
        return SecurityUtils::encodeUrl($this->plugin->getUrl('index.php'), array_merge(array('mode' => $mode), $parameters));
    }
}
