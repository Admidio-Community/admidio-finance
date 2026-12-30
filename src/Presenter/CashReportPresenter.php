<?php
/**
 ***********************************************************************************************
 * Report of the treasurer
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
use AdmidioPlugin\Finance\CashBook\CashLabel;
use AdmidioPlugin\Finance\CashBook\CashReport;
use AdmidioPlugin\Finance\Export\Table;
use AdmidioPlugin\Finance\Service\CashAccountService;
use AdmidioPlugin\Finance\Service\CashEntryService;
use AdmidioPlugin\Finance\Service\CashLabelService;
use AdmidioPlugin\Finance\Service\CashYearService;
use DateTimeImmutable;

/**
 * Shows the report about a financial year for the board and the general meeting. The browser prints it or saves it as PDF.
 */
final class CashReportPresenter
{
    use PluginPages;

    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param CashAccountService $accounts The accounts.
     * @param CashLabelService $labels The cost centers and categories.
     * @param CashEntryService $entries The entries.
     * @param CashYearService $years The closed years.
     */
    public function __construct(private readonly Plugin $plugin, private readonly CashAccountService $accounts, private readonly CashLabelService $labels, private readonly CashEntryService $entries, private readonly CashYearService $years)
    {
    }

    /**
     * @param FinancialYear $year The financial year.
     * @param FinancialYear $previous The financial year before.
     * @param string $until The last day (Y-m-d) of the report. Another day than one of the year means the whole year.
     * @param CashAudit|null $audit The audit of the year, null if the club does not use this module.
     * @param bool $isPrint True to show the print view.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function create(FinancialYear $year, FinancialYear $previous, string $until, ?CashAudit $audit, bool $isPrint): PagePresenter
    {
        global $gCurrentOrganization, $gL10n;

        $until = $until >= $year->getBegin() && $until <= $year->getEnd() ? $until : $year->getEnd();
        $entries = $this->entries->getEntries($year->getBegin(), $until);
        $labels = $this->labels->getAll();
        $report = new CashReport($entries, $this->entries->getEntries($previous->getBegin(), $previous->getEnd()), $labels);
        $total = $report->getTotal();
        $transit = array_sum(array_map(array_sum(...), $report->transits));

        $before = (new DateTimeImmutable($year->getBegin()))->modify('-1 day')->format('Y-m-d');
        $accounts = array();
        $sums = array('begin' => 0, 'in' => 0, 'out' => 0, 'end' => 0);
        foreach ($this->accounts->getAll() as $account) {
            if ($account->openingDate > $until) {
                continue;
            }
            $row = array('begin' => $this->entries->getBalance($account, $before)) + ($report->accounts[$account->id] ?? array('in' => 0, 'out' => 0)) + array('end' => $this->entries->getBalance($account, $until));
            foreach ($row as $key => $cents) {
                $sums[$key] += $cents;
            }
            $accounts[] = array('name' => $account->name) + array_map(self::money(...), $row);
        }

        $name = static fn (string $uuid): string => $uuid === '' ? $gL10n->get('PLG_FINANCE_REPORT_NO_CENTER') : $labels[$uuid]->name;
        $rows = static fn (array $sums, callable $getName): array => array_map(static fn (string $key, array $row): array => array(
            'name' => $getName($key), 'income' => self::money($row['income']), 'expense' => self::money($row['expense']), 'result' => self::money($row['income'] + $row['expense']), 'before' => self::money($row['before'])
        ), array_map('strval', array_keys($sums)), $sums);

        $page = $this->createPage('adm_finance_cash_report', $gL10n->get('PLG_FINANCE_REPORT_TITLE') . ' ' . $year->getName());
        $page->assignSmartyVariable('organization', $gCurrentOrganization->getValue('org_longname', 'database'));
        $page->assignSmartyVariable('period', PaymentPresenter::formatDate($year->getBegin()) . ' – ' . PaymentPresenter::formatDate($until));
        $page->assignSmartyVariable('today', PaymentPresenter::formatDate(DATE_NOW));
        $page->assignSmartyVariable('year', $year->year);
        $page->assignSmartyVariable('previousName', $previous->getName());
        $page->assignSmartyVariable('urlPrevious', $this->url('cash_report', array('year' => $year->year - 1)));
        $page->assignSmartyVariable('urlNext', $this->url('cash_report', array('year' => $year->year + 1)));
        $page->assignSmartyVariable('urlFilter', $this->plugin->getUrl('index.php'));
        $page->assignSmartyVariable('until', $until);
        $page->assignSmartyVariable('begin', $year->getBegin());
        $page->assignSmartyVariable('end', $year->getEnd());
        $page->assignSmartyVariable('accounts', $accounts);
        $page->assignSmartyVariable('sums', array_map(self::money(...), $sums));
        $page->assignSmartyVariable('groups', array(
            'PLG_FINANCE_REPORT_AREAS' => $rows($report->areas, static fn (string $kind): string => $gL10n->get(CashLabel::KINDS[CashLabel::CENTER][$kind])),
            'PLG_FINANCE_REPORT_CENTERS' => $rows($report->centers, $name),
            'PLG_FINANCE_REPORT_CATEGORIES' => $rows($report->categories, $name)
        ));
        $page->assignSmartyVariable('total', $rows(array('' => $total), static fn (): string => $gL10n->get('PLG_FINANCE_REPORT_SUM'))[0]);
        $page->assignSmartyVariable('transits', array_map(static fn (string $uuid, array $row): array => array('name' => $name($uuid), 'in' => self::money($row['in']), 'out' => self::money($row['out']), 'rest' => self::money($row['in'] + $row['out'])), array_keys($report->transits), $report->transits));
        // what the accounts gained has to be what the categories say, otherwise something is missing in the report
        $page->assignSmartyVariable('difference', $sums['end'] - $sums['begin'] === $total['income'] + $total['expense'] + $transit ? '' : self::money($sums['end'] - $sums['begin'] - $total['income'] - $total['expense'] - $transit));
        $page->assignSmartyVariable('drafts', count(array_filter($entries, static fn (CashEntry $entry): bool => $entry->status === CashEntry::DRAFT)));
        $page->assignSmartyVariable('closing', $this->years->get($year->year));
        $page->assignSmartyVariable('result', $audit?->getResult() ?? array());
        $page->assignSmartyVariable('hash', $this->entries->check($year->year)['hash']);
        $page->assignSmartyVariable('urlJournal', $this->url('cash_entries_export', array('year' => $year->year, 'format' => Table::XLSX)));
        $page->addTemplateFile('finance.cash.report.tpl');

        return $this->finishPrint($page, $this->url('cash_report', array('year' => $year->year, 'until' => $until)), $isPrint);
    }

    /**
     * @param int $cents An amount in cents.
     * @return string Returns it with the currency.
     */
    private static function money(int $cents): string
    {
        return Money::format($cents / 100);
    }
}
