<?php
/**
 ***********************************************************************************************
 * Page with the sums of the stored fees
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
use AdmidioPlugin\Finance\Billing\Analysis;
use AdmidioPlugin\Finance\DirectDebit\Account;
use AdmidioPlugin\Finance\Export\Table;
use AdmidioPlugin\Finance\Service\AccountService;
use AdmidioPlugin\Finance\Service\BillingService;

/**
 * Shows how much the tariffs bring in and how much of it is paid. No names appear, so the list can be passed on.
 */
final class AnalysisPresenter
{
    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param BillingService $billing The stored fees.
     * @param AccountService|null $accounts The accounts of the payers, null if the club does not use direct debits.
     * @param bool $withPayments False if the club has turned off the payments.
     */
    public function __construct(private readonly Plugin $plugin, private readonly BillingService $billing, private readonly ?AccountService $accounts, private readonly bool $withPayments = true)
    {
    }

    /**
     * Create the page.
     * @param int $year The calendar year.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function create(int $year): PagePresenter
    {
        global $gL10n;

        $analysis = $this->analyse($year);
        $page = PagePresenter::withHtmlIDAndHeadline('adm_finance_analysis', $gL10n->get('PLG_FINANCE_ANALYSIS') . ' ' . $year);
        $page->addTemplateFolder($this->plugin->getDirectory(Plugin::DIR_TEMPLATES));
        $page->assignSmartyVariable('year', $year);
        $page->assignSmartyVariable('urlPrevious', $this->url('analysis', array('year' => $year - 1)));
        $page->assignSmartyVariable('urlNext', $this->url('analysis', array('year' => $year + 1)));
        $page->assignSmartyVariable('urlRun', $this->url('run', array('year' => $year)));
        $page->assignSmartyVariable('isEmpty', $analysis->total['payers'] === 0);
        $page->assignSmartyVariable('withPayments', $this->withPayments);
        $page->assignSmartyVariable('percent', $analysis->getPaidPercent());
        $page->assignSmartyVariable('total', self::describe($analysis->total));
        $ways = array();
        if ($analysis->debit !== null && $analysis->transfer !== null) {
            $ways[] = array('title' => $gL10n->get('PLG_FINANCE_ANALYSIS_DEBIT'), 'sums' => self::describe($analysis->debit));
            $ways[] = array('title' => $gL10n->get('PLG_FINANCE_ANALYSIS_TRANSFER'), 'sums' => self::describe($analysis->transfer));
        }
        $page->assignSmartyVariable('ways', $ways);
        $page->assignSmartyVariable('tariffs', array_map(static fn (array $row): array => array('name' => $row['name'], 'count' => $row['count'], 'amount' => Money::format($row['amount'])), self::getRows($analysis)));
        $passed = array_sum(array_column($analysis->associations, 'amount'));
        $page->assignSmartyVariable('associations', array_map(static fn (array $row): array => array('name' => $row['name'], 'count' => $row['count'], 'amount' => Money::format($row['amount'])), $analysis->associations));
        $page->assignSmartyVariable('sumClub', Money::format($analysis->total['amount'] - $passed));
        $page->assignSmartyVariable('sumAssociations', Money::format((float)$passed));
        $page->assignSmartyVariable('exports', array(array(
            'title' => $gL10n->get('PLG_FINANCE_ANALYSIS_TARIFFS'),
            'xlsx' => $this->url('analysis_export', array('year' => $year, 'format' => Table::XLSX)),
            'csv' => $this->url('analysis_export', array('year' => $year, 'format' => Table::CSV))
        )));
        $page->addTemplateFile('finance.analysis.tpl');

        return $page;
    }

    /**
     * @param int $year The calendar year.
     * @return Table Returns the sums of the tariffs for a spreadsheet.
     * @throws Exception
     */
    public function createExport(int $year): Table
    {
        global $gL10n;

        $analysis = $this->analyse($year);
        $rows = array_map(static fn (array $row): array => array($row['name'], $row['count'] ?? '', $row['amount']), array_merge(self::getRows($analysis), $analysis->associations));
        $rows[] = array($gL10n->get('PLG_FINANCE_ANALYSIS_TOTAL'), '', $analysis->total['amount']);
        $columns = array($gL10n->get('PLG_FINANCE_TARIFF') => Table::TEXT, $gL10n->get('PLG_FINANCE_ANALYSIS_COUNT') => Table::NUMBER, $gL10n->get('PLG_FINANCE_EXPORT_AMOUNT') => Table::AMOUNT);
        if ($analysis->associations !== array()) {
            // nobody may count these amounts as income of the club
            $columns[$gL10n->get('PLG_FINANCE_ASSOCIATION')] = Table::TEXT;
            $first = count($rows) - 1 - count($analysis->associations);
            foreach ($rows as $index => $row) {
                $rows[$index][] = $analysis->associations[$index - $first]['association'] ?? '';
            }
        }

        return new Table($gL10n->get('PLG_FINANCE_ANALYSIS_FILE') . '-' . $year, $columns, $rows);
    }

    /**
     * @param int $year The calendar year.
     * @return Analysis Returns the sums of the stored fees.
     * @throws Exception
     */
    private function analyse(int $year): Analysis
    {
        $payerIds = null;
        if ($this->accounts !== null && $this->accounts->hasFields()) {
            $payerIds = array_keys(array_filter($this->accounts->getAccounts(), static fn (Account $account): bool => $account->iban !== ''));
        }

        return Analysis::fromFees($this->billing->getFees($year), $payerIds);
    }

    /**
     * @param Analysis $analysis The sums.
     * @return array<int,array{name:string,count:int|null,amount:float}> Returns the tariffs of the club and what else has
     *         changed the total. Together with the amounts for associations they add up to the total.
     */
    private static function getRows(Analysis $analysis): array
    {
        global $gL10n;

        $rows = $analysis->tariffs;
        foreach (array('PLG_FINANCE_ANALYSIS_ROUNDING' => $analysis->rounding, 'PLG_FINANCE_ANALYSIS_MANUAL' => $analysis->manual) as $text => $amount) {
            if ($amount !== 0.0 && $amount !== 0) {
                $rows[] = array('name' => $gL10n->get($text), 'count' => null, 'amount' => (float)$amount);
            }
        }

        return $rows;
    }

    /**
     * @param array{payers:int,openPayers:int,amount:float,paid:float,open:float,overpaid:float} $sums Sums of the analysis.
     * @return array{payers:int,openPayers:int,amount:string,paid:string,open:string,overpaid:string} Returns them with
     *         the currency. "overpaid" is empty if nobody has paid too much.
     */
    private static function describe(array $sums): array
    {
        return array(
            'payers' => $sums['payers'], 'openPayers' => $sums['openPayers'], 'amount' => Money::format($sums['amount']), 'paid' => Money::format($sums['paid']),
            'open' => Money::format($sums['open']), 'overpaid' => $sums['overpaid'] > 0 ? Money::format($sums['overpaid']) : ''
        );
    }

    /**
     * @param string $mode The mode of the page.
     * @param array<string,mixed> $parameters Further parameters.
     * @return string Returns the address.
     */
    private function url(string $mode, array $parameters): string
    {
        return SecurityUtils::encodeUrl($this->plugin->getUrl('index.php'), array('mode' => $mode) + $parameters);
    }
}
