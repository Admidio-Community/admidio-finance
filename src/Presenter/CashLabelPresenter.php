<?php
/**
 ***********************************************************************************************
 * Pages with the cost centers and categories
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
use AdmidioPlugin\Finance\CashBook\CashLabel;
use AdmidioPlugin\Finance\Module;
use AdmidioPlugin\Finance\Service\CashLabelService;
use AdmidioPlugin\Finance\Service\CashNumberService;

/**
 * Sets up what the amounts of the cash book belong to.
 */
final class CashLabelPresenter
{
    use PluginPages;

    /** Text IDs of name, description and button of each type. */
    private const TYPES = array(
        CashLabel::CATEGORY => array('PLG_FINANCE_CATEGORIES', 'PLG_FINANCE_CATEGORIES_DESC', 'PLG_FINANCE_CATEGORY_ADD', 'PLG_FINANCE_CATEGORY'),
        CashLabel::CENTER => array('PLG_FINANCE_CENTERS', 'PLG_FINANCE_CENTERS_DESC', 'PLG_FINANCE_CENTER_ADD', 'PLG_FINANCE_CENTER')
    );

    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param CashLabelService $labels The labels.
     * @param CashNumberService $numbers The numbers of the receipts, which can contain the code of a cost center.
     */
    public function __construct(private readonly Plugin $plugin, private readonly CashLabelService $labels, private readonly CashNumberService $numbers)
    {
    }

    /**
     * Create the page with all labels and the notation of the receipt numbers.
     * @param int $year The current financial year.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createList(int $year): PagePresenter
    {
        global $gL10n;

        $groups = array();
        foreach (self::TYPES as $type => [$name, $description, $button]) {
            $groups[] = array(
                'id' => 'adm_finance_' . $type,
                'name' => $gL10n->get($name),
                'description' => $gL10n->get($description),
                'button' => $gL10n->get($button),
                'urlAdd' => $this->url('cash_label_edit', array('type' => $type)),
                'labels' => array_map(fn (CashLabel $label): array => array(
                    'id' => 'adm_finance_cash_label_' . $label->uuid,
                    'name' => $label->name,
                    'kind' => $gL10n->get(CashLabel::KINDS[$type][$label->kind]) . ($label->code === '' ? '' : ' · ' . $gL10n->get('PLG_FINANCE_CENTER_CODE') . ' ' . $label->code) . ($label->isDonation ? ' · ' . $gL10n->get('PLG_FINANCE_DONATIONS') : '') . ($label->tax > 0 ? ' · ' . self::formatRate($label->tax) . ' %' : ''),
                    'isHidden' => $label->isHidden,
                    'actions' => $this->getActions('cash_label', $label->uuid, $label->name)
                ), array_values($this->labels->getAll($type)))
            );
        }

        $page = $this->createPage('adm_finance_cash_labels', $gL10n->get('PLG_FINANCE_LABELS'));
        $page->assignSmartyVariable('groups', $groups);
        $selected = $this->numbers->getPattern();
        $current = $this->numbers->getPattern($year);
        $centers = array_values($this->labels->getAll(CashLabel::CENTER, false));
        $page->assignSmartyVariable('pattern', $selected);
        $page->assignSmartyVariable('example', CashNumberService::format($selected, $year, $centers[0]->code ?? '', 1));
        $page->assignSmartyVariable('fixed', $current === $selected ? '' : $gL10n->get('PLG_FINANCE_RECEIPT_NUMBERS_YEAR', array((string)$year, $current)));
        $page->assignSmartyVariable('urlNumbers', $this->url('cash_numbers'));
        $page->addTemplateFile('finance.cash.labels.tpl');

        return $page;
    }

    /**
     * @param float $rate A tax rate in percent.
     * @return string Returns it without needless zeros, for example "19" or "5,5".
     */
    public static function formatRate(float $rate): string
    {
        global $gL10n;

        return str_replace('.', str_starts_with($gL10n->getLanguage(), 'de') ? ',' : '.', (string)$rate);
    }

    /**
     * Create the page with the form of a label.
     * @param string $uuid UUID of the label, empty for a new one.
     * @param string $type Type of a new one.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createForm(string $uuid, string $type): PagePresenter
    {
        global $gL10n;

        $label = $uuid === '' ? null : $this->labels->get($uuid);
        $type = $label->type ?? (isset(self::TYPES[$type]) ? $type : CashLabel::CATEGORY);
        [, $description, $button, $name] = self::TYPES[$type];
        $page = $this->createPage('adm_finance_cash_label_edit', $gL10n->get($label === null ? $button : $name));
        $form = new FormPresenter('adm_finance_cash_label_form', 'finance.simple.form.tpl', $this->url('cash_label_save', array('uuid' => $uuid, 'type' => $type)), $page);
        $form->addInput('name', $gL10n->get('SYS_NAME'), SecurityUtils::encodeHTML($label->name ?? ''), array('maxLength' => 60, 'property' => FormPresenter::FIELD_REQUIRED));
        $form->addSelectBox('kind', $gL10n->get('PLG_FINANCE_LABEL_KIND'), array_map($gL10n->get(...), CashLabel::KINDS[$type]), array('defaultValue' => $label->kind ?? '', 'property' => FormPresenter::FIELD_REQUIRED, 'helpTextId' => $description));
        $elements = array('name' => 'input', 'kind' => 'select');
        if ($type === CashLabel::CENTER) {
            $form->addInput('code', $gL10n->get('PLG_FINANCE_CENTER_CODE'), SecurityUtils::encodeHTML($label->code ?? ''), array('maxLength' => 10, 'helpTextId' => 'PLG_FINANCE_CENTER_CODE_DESC'));
            $elements['code'] = 'input';
        } elseif ($this->plugin->getSettingValues()[Module::CashDonations->value]) {
            $form->addCheckbox('donation', $gL10n->get('PLG_FINANCE_LABEL_DONATION'), $label->isDonation ?? false, array('helpTextId' => 'PLG_FINANCE_LABEL_DONATION_DESC'));
            $elements['donation'] = 'checkbox';
        }
        if ($type === CashLabel::CATEGORY && $this->plugin->getSettingValues()[Module::CashTax->value]) {
            $form->addInput('tax', $gL10n->get('PLG_FINANCE_LABEL_TAX'), ($label->tax ?? 0.0) > 0 ? self::formatRate($label->tax) : '', array('maxLength' => 5, 'helpTextId' => 'PLG_FINANCE_LABEL_TAX_DESC'));
            $elements['tax'] = 'input';
        }
        $form->addCheckbox('hidden', $gL10n->get('PLG_FINANCE_LABEL_HIDDEN'), $label->isHidden ?? false, array('helpTextId' => 'PLG_FINANCE_LABEL_HIDDEN_DESC'));

        return $this->finishForm($page, $form, $elements + array('hidden' => 'checkbox'), $gL10n->get($name));
    }

    /**
     * Create the page on which the notation of the receipt numbers is selected.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createNumbersForm(): PagePresenter
    {
        global $gL10n;

        $page = $this->createPage('adm_finance_cash_numbers', $gL10n->get('PLG_FINANCE_RECEIPT_NUMBERS'));
        $form = new FormPresenter('adm_finance_cash_numbers_form', 'finance.simple.form.tpl', $this->url('cash_numbers_save'), $page);
        $form->addInput('pattern', $gL10n->get('PLG_FINANCE_RECEIPT_PATTERN'), SecurityUtils::encodeHTML($this->numbers->getPattern()), array('maxLength' => 30, 'helpTextId' => 'PLG_FINANCE_RECEIPT_PATTERN_DESC'));

        return $this->finishForm($page, $form, array('pattern' => 'input'), $gL10n->get('PLG_FINANCE_RECEIPT_NUMBERS'));
    }
}
