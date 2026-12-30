<?php
/**
 ***********************************************************************************************
 * Pages with the accounts of the club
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
use AdmidioPlugin\Finance\Calculation\Decimal;
use AdmidioPlugin\Finance\CashBook\CashAccount;
use AdmidioPlugin\Finance\DirectDebit\Iban;
use AdmidioPlugin\Finance\Service\CashAccountService;

/**
 * Sets up the bank accounts, cash boxes and reserves of the cash book.
 */
final class CashAccountPresenter
{
    use PluginPages;

    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param CashAccountService $accounts The accounts.
     * @param array<int,array{int,string,string}> $roles The roles that can get rights, see TariffService::getRoles().
     */
    public function __construct(private readonly Plugin $plugin, private readonly CashAccountService $accounts, private readonly array $roles)
    {
    }

    /**
     * Create the page with all accounts.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createList(): PagePresenter
    {
        global $gL10n;

        $cards = array();
        foreach ($this->accounts->getAll() as $account) {
            [$kind, $icon] = CashAccount::KINDS[$account->kind];
            $names = array(array(), array());
            foreach (array_intersect_key($account->roles, $this->roles) as $roleId => $canBook) {
                $names[(int)$canBook][] = $this->roles[$roleId][1];
            }
            $cards[] = array(
                'id' => 'adm_finance_cash_account_' . $account->uuid,
                'name' => $account->name,
                'kind' => $gL10n->get($kind),
                'icon' => $icon,
                'isDefault' => $account->isDefault,
                'isHidden' => $account->isHidden,
                'details' => array_filter(array(
                    'PLG_FINANCE_CASH_OPENING' => $gL10n->get('PLG_FINANCE_CASH_OPENING_ON', array(Money::format($account->opening), PaymentPresenter::formatDate($account->openingDate))),
                    'PLG_FINANCE_FIELD_IBAN' => $account->iban === '' ? '' : Iban::format($account->iban),
                    'PLG_FINANCE_CASH_LIMIT' => $account->limit === null ? '' : Money::format($account->limit),
                    'PLG_FINANCE_CASH_PURPOSE' => $account->purpose,
                    'PLG_FINANCE_CASH_BOOKERS' => implode(', ', $names[1]),
                    'PLG_FINANCE_CASH_VIEWERS' => implode(', ', $names[0])
                )),
                'actions' => $this->getActions('cash_account', $account->uuid, $account->name)
            );
        }

        $page = $this->createPage('adm_finance_cash_accounts', $gL10n->get('PLG_FINANCE_CASH_ACCOUNTS'));
        $page->assignSmartyVariable('accounts', $cards);
        $page->assignSmartyVariable('urlAdd', $this->url('cash_account_edit'));
        $page->addTemplateFile('finance.cash.accounts.tpl');

        return $page;
    }

    /**
     * Create the page with the form of an account.
     * @param string $uuid UUID of the account, empty for a new one.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createForm(string $uuid): PagePresenter
    {
        global $gL10n;

        $account = $uuid === '' ? null : $this->accounts->get($uuid);
        $amount = static fn (?float $value): string => $value === null ? '' : Decimal::format($value, $gL10n->getLanguage());
        $page = $this->createPage('adm_finance_cash_account_edit', $gL10n->get($account === null ? 'PLG_FINANCE_CASH_ACCOUNT_ADD' : 'PLG_FINANCE_CASH_ACCOUNT_EDIT'));
        $form = new FormPresenter('adm_finance_cash_account_form', 'finance.simple.form.tpl', $this->url('cash_account_save', array('uuid' => $uuid)), $page);
        $form->addInput('name', $gL10n->get('SYS_NAME'), SecurityUtils::encodeHTML($account->name ?? ''), array('maxLength' => 60, 'property' => FormPresenter::FIELD_REQUIRED));
        $form->addSelectBox('kind', $gL10n->get('PLG_FINANCE_CASH_KIND'), array_map(static fn (array $kind): string => $gL10n->get($kind[0]), $this->accounts->getKinds()), array('defaultValue' => $account->kind ?? CashAccount::BANK, 'showContextDependentFirstEntry' => false, 'property' => FormPresenter::FIELD_REQUIRED));
        $form->addInput('iban', $gL10n->get('PLG_FINANCE_FIELD_IBAN'), Iban::format($account->iban ?? ''), array('maxLength' => 42));
        $form->addInput('opening', $gL10n->get('PLG_FINANCE_CASH_OPENING'), $amount($account->opening ?? 0.0), array('maxLength' => 20, 'helpTextId' => 'PLG_FINANCE_CASH_OPENING_DESC'));
        $form->addInput('opening_date', $gL10n->get('PLG_FINANCE_CASH_OPENING_DATE'), $account->openingDate ?? DATE_NOW, array('type' => 'date', 'property' => FormPresenter::FIELD_REQUIRED, 'helpTextId' => 'PLG_FINANCE_CASH_OPENING_DATE_DESC'));
        $form->addInput('limit', $gL10n->get('PLG_FINANCE_CASH_LIMIT'), $amount($account->limit ?? null), array('maxLength' => 20, 'helpTextId' => 'PLG_FINANCE_CASH_LIMIT_DESC'));
        $form->addInput('purpose', $gL10n->get('PLG_FINANCE_CASH_PURPOSE'), SecurityUtils::encodeHTML($account->purpose ?? ''), array('maxLength' => 250, 'helpTextId' => 'PLG_FINANCE_CASH_PURPOSE_DESC'));
        $form->addCheckbox('default', $gL10n->get('PLG_FINANCE_CASH_DEFAULT'), $account->isDefault ?? false, array('helpTextId' => 'PLG_FINANCE_CASH_DEFAULT_DESC'));
        foreach (array('bookers' => true, 'viewers' => false) as $key => $canBook) {
            $form->addSelectBox($key, $gL10n->get($canBook ? 'PLG_FINANCE_CASH_BOOKERS' : 'PLG_FINANCE_CASH_VIEWERS'), array_map(static fn (array $role): array => array($role[0], SecurityUtils::encodeHTML($role[1]), $role[2]), $this->roles), array(
                'defaultValue' => array_keys($account->roles ?? array(), $canBook, true), 'multiselect' => true, 'helpTextId' => $canBook ? 'PLG_FINANCE_CASH_BOOKERS_DESC' : 'PLG_FINANCE_CASH_VIEWERS_DESC'
            ));
        }
        $form->addCheckbox('hidden', $gL10n->get('PLG_FINANCE_CASH_HIDDEN'), $account->isHidden ?? false, array('helpTextId' => 'PLG_FINANCE_CASH_HIDDEN_DESC'));
        $page->addJavascript('
            function financeShowKind() {
                const isCash = $("#kind").val() === "' . CashAccount::CASH . '";
                $("#iban_group").toggle(!isCash);
                $("#limit_group").toggle(isCash);
            }
            $("#kind").on("change", financeShowKind);
            financeShowKind();', true);

        return $this->finishForm($page, $form, array(
            'name' => 'input', 'kind' => 'select', 'iban' => 'input', 'opening' => 'input', 'opening_date' => 'input', 'limit' => 'input',
            'purpose' => 'input', 'default' => 'checkbox', 'bookers' => 'select', 'viewers' => 'select', 'hidden' => 'checkbox'
        ), $gL10n->get('PLG_FINANCE_CASH_ACCOUNT'));
    }
}
