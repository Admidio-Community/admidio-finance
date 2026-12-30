<?php
/**
 ***********************************************************************************************
 * Page with the value added tax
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
use AdmidioPlugin\Finance\CashBook\CashLabel;
use AdmidioPlugin\Finance\CashBook\TaxReport;
use AdmidioPlugin\Finance\Service\CashEntryService;
use AdmidioPlugin\Finance\Service\CashLabelService;
use DateTimeImmutable;

/**
 * Shows the figures for the advance return. It is no return itself.
 */
final class CashTaxPresenter
{
    use PluginPages;

    /**
     * @param Plugin $plugin The plugin, for its addresses, settings and templates.
     * @param CashEntryService $entries The entries.
     * @param CashLabelService $labels Cost centers and categories.
     */
    public function __construct(private readonly Plugin $plugin, private readonly CashEntryService $entries, private readonly CashLabelService $labels)
    {
    }

    /**
     * @param int $year A calendar year, because taxes do not know the financial year of the club.
     * @param string $period "M1" to "M12" for a month, "Q1" to "Q4" for a quarter, everything else for the whole year.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function create(int $year, string $period): PagePresenter
    {
        global $gL10n;

        $periods = array('' => $gL10n->get('PLG_FINANCE_TAX_YEAR'));
        for ($quarter = 1; $quarter <= 4; ++$quarter) {
            $periods['Q' . $quarter] = $gL10n->get('PLG_FINANCE_TAX_QUARTER', array((string)$quarter));
        }
        for ($month = 1; $month <= 12; ++$month) {
            $periods['M' . $month] = sprintf('%02d/%d', $month, $year);
        }
        $period = isset($periods[$period]) ? $period : '';
        $number = (int)substr($period, 1);
        [$first, $last] = match ($period[0] ?? '') {
            'Q' => array($number * 3 - 2, $number * 3),
            'M' => array($number, $number),
            default => array(1, 12)
        };
        $labels = $this->labels->getAll();
        $read = fn (int $year, int $first, int $last): TaxReport => new TaxReport($this->entries->getEntries(sprintf('%d-%02d-01', $year, $first), (new DateTimeImmutable(sprintf('%d-%02d-01', $year, $last)))->format('Y-m-t')), $labels);
        $report = $read($year, $first, $last);
        $isWhole = $period === '';

        $rows = array();
        $sums = array('income' => 0, 'expense' => 0);
        foreach ($report->rates as $rate => $amounts) {
            foreach ($amounts as $kind => $cents) {
                $tax = TaxReport::getTax($cents, (float)$rate);
                $sums[$kind] += $tax;
                if ($cents !== 0) {
                    $rows[$kind][] = array('rate' => CashLabelPresenter::formatRate((float)$rate) . ' %', 'net' => Money::format(($cents - $tax) / 100), 'tax' => Money::format($tax / 100), 'gross' => Money::format($cents / 100));
                }
            }
        }
        $settings = $this->plugin->getSettingValues();
        $limits = array();
        foreach (array(array($year - 1, 'finance_tax_limit_before'), array($year, 'finance_tax_limit_now')) as [$limitYear, $setting]) {
            $turnover = $limitYear === $year && $isWhole ? $report : $read($limitYear, 1, 12);
            $limits[] = array(
                'year' => $limitYear, 'sum' => Money::format($turnover->getTurnover() / 100), 'limit' => Money::format((float)$settings[$setting], 0), 'isAbove' => $turnover->getTurnover() > (int)$settings[$setting] * 100,
                'areas' => array_map(static fn (string $area, int $cents): array => array('name' => $gL10n->get(CashLabel::KINDS[CashLabel::CENTER][$area] ?? 'PLG_FINANCE_TAX_NO_CENTER'), 'amount' => Money::format($cents / 100), 'counts' => $area !== 'ideal'), array_keys($turnover->turnover), $turnover->turnover)
            );
        }

        $page = $this->createPage('adm_finance_cash_tax', $gL10n->get('PLG_FINANCE_TAX') . ' ' . $year);
        $page->assignSmartyVariable('year', $year);
        $page->assignSmartyVariable('urlPrevious', $this->url('cash_tax', array('year' => $year - 1, 'period' => $period)));
        $page->assignSmartyVariable('urlNext', $this->url('cash_tax', array('year' => $year + 1, 'period' => $period)));
        $page->assignSmartyVariable('urlPage', $this->plugin->getUrl('index.php'));
        $page->assignSmartyVariable('periods', $periods);
        $page->assignSmartyVariable('period', $period);
        $page->assignSmartyVariable('groups', array(
            array('title' => $gL10n->get('PLG_FINANCE_TAX_INCOME'), 'rows' => $rows['income'] ?? array(), 'sum' => Money::format($sums['income'] / 100)),
            array('title' => $gL10n->get('PLG_FINANCE_TAX_EXPENSE'), 'rows' => $rows['expense'] ?? array(), 'sum' => Money::format($sums['expense'] / 100))
        ));
        $page->assignSmartyVariable('result', Money::format(abs($sums['income'] - $sums['expense']) / 100));
        $page->assignSmartyVariable('isRefund', $sums['income'] < $sums['expense']);
        $page->assignSmartyVariable('hasRates', array_filter(array_column($labels, 'tax')) !== array());
        $page->assignSmartyVariable('urlLabels', $this->url('cash_labels'));
        $page->assignSmartyVariable('limits', $limits);
        $page->addTemplateFile('finance.cash.tax.tpl');

        return $page;
    }
}
