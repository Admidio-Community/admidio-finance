<?php
/**
 ***********************************************************************************************
 * Pages for the export to a tax office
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
use AdmidioPlugin\Finance\Billing\FinancialYear;
use AdmidioPlugin\Finance\Service\CashDatevService;

/**
 * The numbers come from the tax office, so the club only has to copy a list.
 */
final class CashDatevPresenter
{
    use PluginPages;

    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param CashDatevService $datev The numbers and the file.
     */
    public function __construct(private readonly Plugin $plugin, private readonly CashDatevService $datev)
    {
    }

    /**
     * @param FinancialYear $year The financial year.
     * @param string $month A month (Y-m), empty for the whole year.
     * @return PagePresenter Returns the page with the download.
     * @throws Exception
     */
    public function create(FinancialYear $year, string $month): PagePresenter
    {
        global $gL10n;

        $month = $year->getPeriod($month)[0];
        $page = $this->createPage('adm_finance_cash_datev', $gL10n->get('PLG_FINANCE_DATEV') . ' ' . $year->getName());
        $page->assignSmartyVariable('year', $year->year);
        $page->assignSmartyVariable('urlPrevious', $this->url('cash_datev', array('year' => $year->year - 1)));
        $page->assignSmartyVariable('urlNext', $this->url('cash_datev', array('year' => $year->year + 1)));
        $page->assignSmartyVariable('months', $year->getMonths());
        $page->assignSmartyVariable('month', $month);
        $page->assignSmartyVariable('missing', $this->datev->getMissing($year, $month));
        $page->assignSmartyVariable('urlPage', $this->plugin->getUrl('index.php'));
        $page->assignSmartyVariable('urlEdit', $this->url('cash_datev_edit'));
        $page->addTemplateFile('finance.cash.datev.tpl');

        return $page;
    }

    /**
     * @return PagePresenter Returns the page with the form for the numbers.
     * @throws Exception
     */
    public function createForm(): PagePresenter
    {
        global $gL10n;

        $settings = $this->datev->getSettings();
        $page = $this->createPage('adm_finance_cash_datev_edit', $gL10n->get('PLG_FINANCE_DATEV_NUMBERS'));
        $form = new FormPresenter('adm_finance_cash_datev_form', 'finance.simple.form.tpl', $this->url('cash_datev_save'), $page);
        $elements = array();
        foreach (CashDatevService::VALUES as $key => [, $label]) {
            $form->addInput($key, $gL10n->get($label), $settings[$key], array('maxLength' => 7) + ($key === 'chart' ? array('helpTextId' => 'PLG_FINANCE_DATEV_CHART_DESC') : array('property' => FormPresenter::FIELD_REQUIRED)));
            $elements[$key] = 'input';
        }
        foreach ($this->datev->getTargets() as $id => $name) {
            $form->addInput('number_' . $id, SecurityUtils::encodeHTML($name), $settings['numbers'][$id] ?? '', array('maxLength' => 8) + ($id === CashDatevService::TRANSIT ? array('helpTextId' => 'PLG_FINANCE_DATEV_TRANSIT_DESC') : array()));
            $elements['number_' . $id] = 'input';
            if ($this->datev->isCategory($id)) {
                $form->addInput('key_' . $id, SecurityUtils::encodeHTML($name) . ': ' . $gL10n->get('PLG_FINANCE_DATEV_KEY'), $settings['keys'][$id] ?? '', array('maxLength' => 4));
                $elements['key_' . $id] = 'input';
            }
        }

        return $this->finishForm($page, $form, $elements, $gL10n->get('PLG_FINANCE_DATEV_NUMBERS_DESC'));
    }
}
