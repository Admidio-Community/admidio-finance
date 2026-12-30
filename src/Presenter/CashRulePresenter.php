<?php
/**
 ***********************************************************************************************
 * Pages with the rules for suggestions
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
use AdmidioPlugin\Finance\CashBook\CashRule;
use AdmidioPlugin\Finance\Service\CashRuleService;

/**
 * Shows and changes the rules.
 */
final class CashRulePresenter
{
    use PluginPages;

    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param CashRuleService $rules The rules.
     */
    public function __construct(private readonly Plugin $plugin, private readonly CashRuleService $rules)
    {
    }

    /**
     * Create the page with all rules.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createList(): PagePresenter
    {
        global $gL10n;

        $labels = $this->rules->labels->getAll();
        $page = $this->createPage('adm_finance_cash_rules', $gL10n->get('PLG_FINANCE_RULES_CASH'));
        // the template of the cost centers and categories shows any list
        $page->assignSmartyVariable('groups', array(array(
            'id' => 'adm_finance_rules',
            'name' => $gL10n->get('PLG_FINANCE_RULES_CASH'),
            'description' => $gL10n->get('PLG_FINANCE_RULES_CASH_DESC'),
            'button' => $gL10n->get('PLG_FINANCE_RULE_ADD'),
            'urlAdd' => $this->url('cash_statement_rule_edit'),
            'labels' => array_map(fn (CashRule $rule): array => array(
                'id' => 'adm_finance_cash_statement_rule_' . $rule->uuid,
                'name' => $rule->text,
                'kind' => implode(' · ', array_filter(array($gL10n->get($rule->isExpense ? 'PLG_FINANCE_LABEL_EXPENSE' : 'PLG_FINANCE_LABEL_INCOME'), $labels[$rule->category]->name, $labels[$rule->center]->name ?? ''))),
                'isHidden' => $labels[$rule->category]->isHidden,
                'actions' => $this->getActions('cash_statement_rule', $rule->uuid, $rule->text)
            ), array_values($this->rules->getAll()))
        )));
        $page->addTemplateFile('finance.cash.groups.tpl');

        return $page;
    }

    /**
     * Create the page with the form of a rule.
     * @param string $uuid UUID of the rule, empty for a new one.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createForm(string $uuid): PagePresenter
    {
        global $gL10n;

        $rule = $uuid === '' ? null : $this->rules->get($uuid);
        $options = fn (string $type): array => array_map(static fn (CashLabel $label): string => SecurityUtils::encodeHTML($label->name), $this->rules->labels->getAll($type, false));
        $categories = $options(CashLabel::CATEGORY);
        $centers = $options(CashLabel::CENTER);
        $page = $this->createPage('adm_finance_cash_rule', $gL10n->get($rule === null ? 'PLG_FINANCE_RULE_ADD' : 'PLG_FINANCE_RULE'));
        $form = new FormPresenter('adm_finance_cash_rule_form', 'finance.simple.form.tpl', $this->url('cash_statement_rule_save', array('uuid' => $uuid)), $page);
        $form->addInput('text', $gL10n->get('PLG_FINANCE_RULE_TEXT'), SecurityUtils::encodeHTML($rule->text ?? ''), array('maxLength' => 100, 'property' => FormPresenter::FIELD_REQUIRED, 'helpTextId' => 'PLG_FINANCE_RULE_TEXT_DESC'));
        $form->addSelectBox('direction', $gL10n->get('PLG_FINANCE_BOOKING_DIRECTION'), array('out' => $gL10n->get('PLG_FINANCE_LABEL_EXPENSE'), 'in' => $gL10n->get('PLG_FINANCE_LABEL_INCOME')), array('defaultValue' => $rule?->isExpense === false ? 'in' : 'out', 'showContextDependentFirstEntry' => false, 'property' => FormPresenter::FIELD_REQUIRED));
        $form->addSelectBox('category', $gL10n->get('PLG_FINANCE_CATEGORY'), $categories, array('defaultValue' => $rule->category ?? '', 'property' => FormPresenter::FIELD_REQUIRED));
        $elements = array('text' => 'input', 'direction' => 'select', 'category' => 'select');
        if ($centers !== array()) {
            $form->addSelectBox('center', $gL10n->get('PLG_FINANCE_CENTER'), $centers, array('defaultValue' => $rule->center ?? ''));
            $elements['center'] = 'select';
        }

        return $this->finishForm($page, $form, $elements, $gL10n->get('PLG_FINANCE_RULE'), $categories === array() ? $gL10n->get('PLG_FINANCE_BOOKING_NO_CATEGORY') : '');
    }
}
