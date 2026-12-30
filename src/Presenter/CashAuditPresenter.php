<?php
/**
 ***********************************************************************************************
 * Pages for the audit of the cash book
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Presenter;

use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Plugins\Plugin;
use Admidio\UI\Presenter\PagePresenter;
use AdmidioPlugin\Finance\Billing\FinancialYear;
use AdmidioPlugin\Finance\CashBook\CashAudit;
use AdmidioPlugin\Finance\CashBook\CashEntry;
use AdmidioPlugin\Finance\Service\CashAuditService;
use AdmidioPlugin\Finance\Service\CashDeputyService;
use AdmidioPlugin\Finance\Service\CashEntryService;

/**
 * Shows the entries of a released year with what the auditors say about them.
 */
final class CashAuditPresenter
{
    use PluginPages;

    /** Text ID of each filter. */
    public const FILTERS = array('' => 'SYS_ALL', 'unchecked' => 'PLG_FINANCE_AUDIT_UNCHECKED', 'questions' => 'PLG_FINANCE_AUDIT_QUESTIONS', 'receipts' => 'PLG_FINANCE_BOOKING_LACKS_RECEIPT', 'cancelled' => 'PLG_FINANCE_AUDIT_CANCELLED', 'deputy' => 'PLG_FINANCE_AUDIT_DEPUTY');
    /** Text ID of each event. */
    private const EVENTS = array(
        CashAudit::RELEASED => 'PLG_FINANCE_AUDIT_RELEASED',
        CashAudit::WITHDRAWN => 'PLG_FINANCE_AUDIT_WITHDRAWN',
        CashAudit::COMPLETED => 'PLG_FINANCE_AUDIT_COMPLETED',
        CashAudit::CHECKED => 'PLG_FINANCE_AUDIT_CHECKED',
        CashAudit::UNCHECKED => 'PLG_FINANCE_AUDIT_UNDONE',
        CashAudit::QUESTION => 'PLG_FINANCE_AUDIT_QUESTION',
        CashAudit::ANSWER => 'PLG_FINANCE_AUDIT_ANSWER',
        CashAudit::SETTLED => 'PLG_FINANCE_AUDIT_SETTLED'
    );
    /** Most entries of the list. */
    private const MAXIMUM = 500;

    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param CashEntryService $entries The entries.
     * @param CashAuditService $audits The audits.
     * @param CashEntryPresenter $entryPages Describes the entries.
     */
    public function __construct(private readonly Plugin $plugin, private readonly CashEntryService $entries, private readonly CashAuditService $audits, private readonly CashEntryPresenter $entryPages)
    {
    }

    /**
     * Create the page with the audit of a year.
     * @param FinancialYear $year The financial year.
     * @param string $filter Key of FILTERS.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createList(FinancialYear $year, string $filter): PagePresenter
    {
        global $gL10n, $gCurrentSession, $gCurrentUser;

        $audit = $this->audits->get($year->year);
        // the auditors see nothing before the treasurer has finished
        $entries = $audit->isVisible() ? $this->entries->getEntriesOfYear($year->year) : array();
        $shown = array_filter($entries, static fn (CashEntry $entry): bool => match ($filter) {
            'unchecked' => !$audit->isChecked($entry->uuid),
            'questions' => $audit->getQuestion($entry->uuid) !== '',
            'receipts' => $entry->lacksReceipt(),
            'cancelled' => $entry->status === CashEntry::VOIDED || $entry->cancels !== '' || $entry->cancelledBy !== '',
            'deputy' => str_ends_with($entry->bookedBy, CashDeputyService::MARK),
            default => true
        });
        $result = $audit->getResult();

        $page = $this->createPage('adm_finance_cash_audit', $gL10n->get('PLG_FINANCE_AUDIT') . ' ' . $year->getName());
        $page->assignSmartyVariable('year', $year->year);
        $page->assignSmartyVariable('urlPrevious', $this->url('cash_audit', array('year' => $year->year - 1)));
        $page->assignSmartyVariable('urlNext', $this->url('cash_audit', array('year' => $year->year + 1)));
        $page->assignSmartyVariable('status', $audit->status);
        $page->assignSmartyVariable('isVisible', $audit->isVisible());
        $isYearClosed = $this->audits->years->get($year->year) !== null;
        $page->assignSmartyVariable('isOpen', $audit->isOpen());
        $page->assignSmartyVariable('isYearClosed', $isYearClosed);
        $page->assignSmartyVariable('isManager', $this->audits->isManager && !$isYearClosed);
        $page->assignSmartyVariable('isAuditor', $this->audits->isAuditor && !$isYearClosed);
        $page->assignSmartyVariable('isClosed', $this->entries->getClosedUntil() >= $year->getEnd());
        $page->assignSmartyVariable('own', $this->audits->isAuditor ? $this->audits->countOwn($year->year) : 0);
        $page->assignSmartyVariable('checked', count(array_filter($entries, static fn (CashEntry $entry): bool => $audit->isChecked($entry->uuid))));
        $page->assignSmartyVariable('total', count($entries));
        $page->assignSmartyVariable('questions', $audit->countQuestions());
        $page->assignSmartyVariable('result', $result);
        $page->assignSmartyVariable('auditor', trim($gCurrentUser->getValue('FIRST_NAME', 'database') . ' ' . $gCurrentUser->getValue('LAST_NAME', 'database')));
        $page->assignSmartyVariable('problems', $audit->isVisible() ? array_map(static fn (array $problem): string => $gL10n->get(...$problem), $this->entries->check($year->year)['problems']) : array());
        $page->assignSmartyVariable('accounts', !$audit->isVisible() ? array() : self::formatBalances($this->audits->years->getBalances($year)));
        $page->assignSmartyVariable('entries', array_map(fn (CashEntry $entry): array => $this->entryPages->describe($entry) + array(
            'isChecked' => $audit->isChecked($entry->uuid),
            'question' => $this->describeQuestion($audit, $entry->uuid)
        ), array_slice($shown, 0, self::MAXIMUM)));
        $page->assignSmartyVariable('more', max(0, count($shown) - self::MAXIMUM));
        $page->assignSmartyVariable('filter', $filter);
        $page->assignSmartyVariable('filters', array_map(fn (string $id, string $name): array => array('id' => $id, 'name' => $gL10n->get($name), 'url' => $this->url('cash_audit', array('year' => $year->year, 'filter' => $id))), array_keys(self::FILTERS), self::FILTERS));
        $page->assignSmartyVariable('events', $this->describeEvents($audit, ''));
        $page->assignSmartyVariable('urlReport', $this->url('cash_audit_report', array('year' => $year->year)));
        $page->assignSmartyVariable('urlState', $this->url('cash_audit_state', array('year' => $year->year)));
        $page->assignSmartyVariable('urlEntries', $this->entries->rights === array() ? '' : $this->url('cash_entries'));
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->addTemplateFile('finance.cash.audit.tpl');

        return $page;
    }

    /**
     * Create the report of the auditors for the general meeting. Before the audit is completed it is a preview.
     * @param FinancialYear $year The financial year.
     * @param bool $isPrint True to show the print view.
     * @return PagePresenter Returns the page.
     * @throws Exception if the user may not see the audit
     */
    public function createReport(FinancialYear $year, bool $isPrint): PagePresenter
    {
        global $gCurrentOrganization, $gL10n;

        $audit = $this->audits->get($year->year);
        if (!$audit->isVisible() || !($this->audits->isManager || $this->audits->isAuditor)) {
            throw new Exception('SYS_NO_RIGHTS');
        }
        $entries = $this->entries->getEntriesOfYear($year->year);
        $findings = array();
        foreach ($entries as $entry) {
            $events = array_values(array_filter($this->describeEvents($audit, $entry->uuid), static fn (array $event): bool => $event['text'] !== ''));
            if ($events !== array()) {
                $findings[] = $this->entryPages->describe($entry) + array('events' => $events, 'question' => $this->describeQuestion($audit, $entry->uuid));
            }
        }
        $count = static fn (callable $filter): int => count(array_filter($entries, $filter));
        $result = $audit->getResult();
        $events = $audit->getEvents('');

        $page = $this->createPage('adm_finance_cash_audit_report', $gL10n->get('PLG_FINANCE_AUDIT_REPORT') . ' ' . $year->getName());
        $page->assignSmartyVariable('organization', $gCurrentOrganization->getValue('org_longname', 'database'));
        $page->assignSmartyVariable('period', PaymentPresenter::formatDate($year->getBegin()) . ' – ' . PaymentPresenter::formatDate($year->getEnd()));
        $page->assignSmartyVariable('result', $result);
        $page->assignSmartyVariable('completed', $result === array() ? '' : CashEntryPresenter::formatTime($events[count($events) - 1]['time']));
        $page->assignSmartyVariable('checked', $result['checked'] ?? $count(static fn (CashEntry $entry): bool => $audit->isChecked($entry->uuid)));
        $page->assignSmartyVariable('total', $result['total'] ?? count($entries));
        $page->assignSmartyVariable('facts', array(
            $gL10n->get('PLG_FINANCE_AUDIT_REPORT_LACKING', array((string)$count(static fn (CashEntry $entry): bool => $entry->lacksReceipt()))),
            $gL10n->get('PLG_FINANCE_AUDIT_REPORT_CANCELLED', array((string)$count(static fn (CashEntry $entry): bool => $entry->cancels !== ''))),
            $gL10n->get('PLG_FINANCE_AUDIT_REPORT_DEPUTY', array((string)$count(static fn (CashEntry $entry): bool => str_ends_with($entry->bookedBy, CashDeputyService::MARK))))
        ));
        $page->assignSmartyVariable('accounts', self::formatBalances($this->audits->years->getBalances($year)));
        $page->assignSmartyVariable('transits', array_map(static fn (int $cents): string => Money::format($cents / 100), $this->audits->years->getTransits($year)));
        $page->assignSmartyVariable('findings', $findings);
        $page->assignSmartyVariable('problems', array_map(static fn (array $problem): string => $gL10n->get(...$problem), $this->entries->check($year->year)['problems']));
        $page->addTemplateFile('finance.cash.audit.report.tpl');

        return $this->finishPrint($page, $this->url('cash_audit_report', array('year' => $year->year)), $isPrint);
    }

    /**
     * @param array<string,array{name:string,begin:int,end:int}> $balances Balances in cents.
     * @return array<string,array{name:string,begin:string,end:string}> Returns them with the currency.
     */
    public static function formatBalances(array $balances): array
    {
        return array_map(static fn (array $account): array => array('begin' => Money::format($account['begin'] / 100), 'end' => Money::format($account['end'] / 100)) + $account, $balances);
    }

    /**
     * @param CashEntry $entry An entry.
     * @return array<string,mixed>|null Returns what the page of the entry shows about the audit, null if its year is not audited.
     * @throws Exception
     */
    public function describeEntry(CashEntry $entry): ?array
    {
        $audit = $this->audits->get($entry->year);
        if ($entry->year === 0 || !$audit->isVisible()) {
            return null;
        }
        $question = $audit->getQuestion($entry->uuid);
        $isOpen = $audit->isOpen() && $this->audits->years->get($entry->year) === null;

        return array(
            'isChecked' => $audit->isChecked($entry->uuid),
            'canCheck' => $isOpen && $this->audits->isAuditor,
            'canAnswer' => $isOpen && $question !== '' && $this->entries->canBook($entry),
            'canSettle' => $isOpen && $question !== '' && $this->audits->isAuditor,
            'question' => $this->describeQuestion($audit, $entry->uuid),
            'events' => $this->describeEvents($audit, $entry->uuid),
            'urlSave' => $this->url('cash_audit_save', array('uuid' => $entry->uuid)),
            'urlList' => $this->audits->isManager || $this->audits->isAuditor ? $this->url('cash_audit', array('year' => $entry->year)) : ''
        );
    }

    /**
     * @param CashAudit $audit The audit.
     * @param string $uuid UUID of an entry.
     * @return string Returns what somebody still has to do about it, empty if there is nothing.
     */
    private function describeQuestion(CashAudit $audit, string $uuid): string
    {
        global $gL10n;

        return match ($audit->getQuestion($uuid)) {
            CashAudit::QUESTION => $gL10n->get('PLG_FINANCE_AUDIT_WAITING'),
            CashAudit::ANSWER => $gL10n->get('PLG_FINANCE_AUDIT_ANSWERED'),
            default => $audit->isChanged($uuid) ? $gL10n->get('PLG_FINANCE_AUDIT_CHANGED') : ''
        };
    }

    /**
     * @param CashAudit $audit The audit.
     * @param string $uuid UUID of an entry, empty for the events of the year.
     * @return array<int,array<string,string>> Returns what happened.
     */
    private function describeEvents(CashAudit $audit, string $uuid): array
    {
        global $gL10n;

        return array_map(static fn (array $event): array => array(
            'name' => $gL10n->get(self::EVENTS[$event['action']]),
            'text' => in_array($event['action'], array(CashAudit::QUESTION, CashAudit::ANSWER), true) ? $event['text'] : '',
            'by' => $event['user'] . ' · ' . CashEntryPresenter::formatTime($event['time'])
        ), array_values(array_filter($audit->getEvents($uuid), static fn (array $event): bool => isset(self::EVENTS[$event['action']]))));
    }
}
