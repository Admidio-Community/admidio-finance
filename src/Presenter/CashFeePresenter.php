<?php
/**
 ***********************************************************************************************
 * Pages with the payments of fees in the cash book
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
use AdmidioPlugin\Finance\Service\CashFeeService;

/**
 * Shows the payments that still have to be booked and the form for their categories.
 */
final class CashFeePresenter
{
    use PluginPages;

    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param CashFeeService $fees The connection of payments and entries.
     */
    public function __construct(private readonly Plugin $plugin, private readonly CashFeeService $fees)
    {
    }

    /**
     * Create the page with the payments that are not in the cash book yet.
     * @param int $booked Number of entries that have just been booked.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createList(int $booked = 0): PagePresenter
    {
        global $gL10n, $gCurrentSession;

        $groups = array();
        foreach ($this->fees->getUnbooked() as $uuid => $row) {
            // the payments of a collection have the same day and the same note
            $key = $row['date'] . $row['note'];
            $groups[$key] ??= array('title' => PaymentPresenter::formatDate($row['date']) . ($row['note'] === '' ? '' : ' · ' . $row['note']), 'date' => $row['date'], 'cents' => 0, 'rows' => array());
            $groups[$key]['cents'] += $row['cents'];
            $groups[$key]['rows'][] = array('uuid' => $uuid, 'name' => $row['fee']->name, 'text' => $row['fee']->text, 'amount' => Money::format($row['cents'] / 100));
        }

        $page = $this->createPage('adm_finance_cash_fees', $gL10n->get('PLG_FINANCE_CASH_FEES'));
        $page->assignSmartyVariable('booked', $booked);
        $page->assignSmartyVariable('isReady', $this->fees->isReady());
        $page->assignSmartyVariable('accounts', $this->fees->getAccounts());
        $page->assignSmartyVariable('today', DATE_NOW);
        $page->assignSmartyVariable('groups', array_map(static fn (array $group): array => array('sum' => Money::format($group['cents'] / 100), 'uuids' => implode(',', array_column($group['rows'], 'uuid'))) + $group, array_values($groups)));
        $page->assignSmartyVariable('urlSetup', $this->url('cash_fees_setup'));
        $page->assignSmartyVariable('urlSave', $this->url('cash_fees_save'));
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        // one field for all of them, because PHP accepts only a limited number of fields
        $page->addJavascript('
            $(".finance-fees input[type=checkbox]").on("change", function() {
                const form = $(this).closest("form");
                form.find("[name=payments]").val(form.find("input[type=checkbox]:checked").map((index, box) => box.value).get().join(","));
            });', true);
        $page->addTemplateFile('finance.cash.fees.tpl');

        return $page;
    }

    /**
     * Create the page on which the categories for the payments are selected.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createSetup(): PagePresenter
    {
        global $gL10n;

        $options = static fn (array $labels, string $type): array => array_map(static fn (CashLabel $label): string => SecurityUtils::encodeHTML($label->name) . ' (' . $gL10n->get(CashLabel::KINDS[$type][$label->kind]) . ')', $labels);
        $categories = $options($this->fees->labels->getAll(CashLabel::CATEGORY, false), CashLabel::CATEGORY);
        $centers = $options($this->fees->labels->getAll(CashLabel::CENTER, false), CashLabel::CENTER);
        $page = $this->createPage('adm_finance_cash_fees_setup', $gL10n->get('PLG_FINANCE_CASH_FEES_SETUP'));
        $form = new FormPresenter('adm_finance_cash_fees_form', 'finance.simple.form.tpl', $this->url('cash_fees_setup_save'), $page);
        $form->addSelectBox('category', $gL10n->get('PLG_FINANCE_CASH_FEES_CATEGORY'), $categories, array('defaultValue' => $this->fees->labels->getDefault(CashLabel::CATEGORY)->uuid ?? '', 'property' => FormPresenter::FIELD_REQUIRED));
        $elements = array('category' => 'select');
        foreach ($this->fees->getAssociations() as $association) {
            $name = 'association_' . $association->id;
            $form->addSelectBox($name, $gL10n->get('PLG_FINANCE_CASH_FEES_SHARE', array(SecurityUtils::encodeHTML($association->getLabel()))), $categories, array('defaultValue' => $this->fees->getCategory($association), 'property' => FormPresenter::FIELD_REQUIRED, 'helpTextId' => 'PLG_FINANCE_CASH_FEES_SHARE_DESC'));
            $elements[$name] = 'select';
        }
        if ($centers !== array()) {
            $form->addSelectBox('center', $gL10n->get('PLG_FINANCE_CENTER'), $centers, array('defaultValue' => $this->fees->labels->getDefault(CashLabel::CENTER)->uuid ?? '', 'property' => FormPresenter::FIELD_REQUIRED));
            $elements['center'] = 'select';
        }

        return $this->finishForm($page, $form, $elements, $gL10n->get('PLG_FINANCE_CASH_FEES_SETUP'), $categories === array() ? $gL10n->get('PLG_FINANCE_BOOKING_NO_CATEGORY') : '');
    }
}
