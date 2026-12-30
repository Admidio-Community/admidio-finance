<?php
/**
 ***********************************************************************************************
 * Pages for accounts and mandates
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
use AdmidioPlugin\Finance\DirectDebit\Account;
use AdmidioPlugin\Finance\DirectDebit\Iban;
use AdmidioPlugin\Finance\DirectDebit\MandateReference;
use AdmidioPlugin\Finance\Service\AccountService;
use AdmidioPlugin\Finance\Service\FeeService;
use AdmidioPlugin\Finance\Service\MemberService;

/**
 * Builds the page that shows for whom a direct debit is possible, and the form for one account.
 */
final class AccountPresenter
{
    use PluginPages;

    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param AccountService $accounts The accounts and mandates.
     * @param FeeService $fees The fees, for the payers.
     * @param MemberService $members For the names and the families.
     * @param string $relationType UUID of the relationship type between members and their payer.
     */
    public function __construct(private readonly Plugin $plugin, private readonly AccountService $accounts, private readonly FeeService $fees, private readonly MemberService $members, private readonly string $relationType)
    {
    }

    /**
     * @return array<int,int> Returns the IDs of all people who have to pay something this year.
     * @throws Exception
     */
    public function getPayerIds(): array
    {
        return array_keys($this->fees->calculate((int)date('Y'))['result']->charged());
    }

    /**
     * Create the overview.
     * @param string $status "saved" or "created" after something was done.
     * @param int $assigned Number of references that have just been given.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createList(string $status = '', int $assigned = 0): PagePresenter
    {
        global $gL10n, $gCurrentSession, $gCurrentUser;

        $page = $this->createPage('adm_finance_accounts', $gL10n->get('PLG_FINANCE_ACCOUNTS'));
        $hasFields = $this->accounts->hasFields();
        $page->assignSmartyVariable('hasFields', $hasFields);
        $page->assignSmartyVariable('status', $status);
        $page->assignSmartyVariable('assigned', $assigned);
        $page->assignSmartyVariable('isAdministrator', $gCurrentUser->isAdministrator());
        $page->assignSmartyVariable('canEdit', $this->accounts->canEdit);
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->assignSmartyVariable('urlFields', $this->url('account_fields'));
        $page->assignSmartyVariable('urlAssign', $this->url('account_assign'));
        if ($hasFields) {
            $this->assignPayers($page);
        }
        $page->addTemplateFile('finance.accounts.tpl');

        return $page;
    }

    /**
     * Create the form for the account and the mandate of one person.
     * @param string $userUuid UUID of the person.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createForm(string $userUuid): PagePresenter
    {
        global $gL10n, $gCurrentSession;

        if (!$this->accounts->hasFields()) {
            throw new Exception('PLG_FINANCE_ACCOUNT_FIELDS_MISSING');
        }
        $userId = (int)$this->accounts->getUser($userUuid)->getValue('usr_id');
        $account = $this->accounts->getAccount($userId);

        $page = $this->createPage('adm_finance_account', $gL10n->get('PLG_FINANCE_ACCOUNT_EDIT'));
        $form = new FormPresenter('adm_finance_account_form', 'finance.account.edit.tpl', $this->url('account_save', array('uuid' => $userUuid)), $page);
        $kinds = array(Account::CORRECT => $gL10n->get('PLG_FINANCE_ACCOUNT_KIND_CORRECT'));
        if ($account->iban !== '' && $account->reference !== '' && $account->date !== '') {
            $kinds[Account::AMEND] = $gL10n->get('PLG_FINANCE_ACCOUNT_KIND_AMEND');
        }
        if ($account->reference !== '') {
            $kinds[Account::RENEW] = $gL10n->get('PLG_FINANCE_ACCOUNT_KIND_RENEW');
        }
        $form->addInput('fingerprint', 'fingerprint', AccountService::getFingerprint($account), array('property' => FormPresenter::FIELD_HIDDEN));
        // without a mandate there is nothing to choose
        $hasKinds = count($kinds) > 1;
        if ($hasKinds) {
            $form->addSelectBox('kind', $gL10n->get('PLG_FINANCE_ACCOUNT_KIND'), $kinds, array('property' => FormPresenter::FIELD_REQUIRED, 'defaultValue' => Account::CORRECT, 'showContextDependentFirstEntry' => false, 'helpTextId' => 'PLG_FINANCE_ACCOUNT_KIND_DESC'));
        } else {
            $form->addInput('kind', 'kind', Account::CORRECT, array('property' => FormPresenter::FIELD_HIDDEN));
        }
        $page->assignSmartyVariable('hasKinds', $hasKinds);
        $form->addInput('iban', $gL10n->get('PLG_FINANCE_FIELD_IBAN'), Iban::format($account->iban), array('maxLength' => 42));
        $form->addInput('bic', $gL10n->get('PLG_FINANCE_FIELD_BIC'), SecurityUtils::encodeHTML($account->bic), array('maxLength' => 14, 'helpTextId' => 'PLG_FINANCE_ACCOUNT_BIC_DESC'));
        $form->addInput('bank', $gL10n->get('PLG_FINANCE_FIELD_BANK'), SecurityUtils::encodeHTML($account->bank), array('maxLength' => AccountService::TEXT_LENGTH));
        $form->addInput('holder', $gL10n->get('PLG_FINANCE_FIELD_DEBTOR'), SecurityUtils::encodeHTML($account->holder), array('maxLength' => AccountService::TEXT_LENGTH, 'helpTextId' => 'PLG_FINANCE_ACCOUNT_HOLDER_DESC'));
        $form->addInput('reference', $gL10n->get('PLG_FINANCE_FIELD_MANDATEID'), SecurityUtils::encodeHTML($account->reference), array('maxLength' => MandateReference::LENGTH, 'helpTextId' => $gL10n->get('PLG_FINANCE_ACCOUNT_REFERENCE_DESC', array(SecurityUtils::encodeHTML($this->accounts->suggestReference($userId))))));
        $form->addInput('date', $gL10n->get('PLG_FINANCE_FIELD_MANDATEDATE'), $account->date, array('type' => 'date', 'helpTextId' => 'PLG_FINANCE_ACCOUNT_DATE_DESC'));
        $form->addSubmitButton('adm_button_save', $gL10n->get('SYS_SAVE'), array('icon' => 'bi-check-lg', 'class' => 'offset-sm-3'));

        $page->assignSmartyVariable('name', $this->members->getNames(array($userId))[$userId] ?? '');
        $page->assignSmartyVariable('change', $this->describeChange($account));
        $form->addToHtmlPage();
        $gCurrentSession->addFormObject($form);

        return $page;
    }

    /**
     * Sort the payers into groups.
     * @param PagePresenter $page The page.
     * @return void
     * @throws Exception
     */
    private function assignPayers(PagePresenter $page): void
    {
        global $gL10n;

        $payerIds = $this->getPayerIds();
        $names = $this->members->getNames($payerIds);
        $uuids = $this->members->getUuids($payerIds);
        $references = $this->accounts->getReferences();
        $others = $this->getFamilyAccounts($payerIds);

        $groups = array('incomplete' => array(), 'none' => array(), 'ready' => array());
        foreach ($payerIds as $userId) {
            $account = $this->accounts->getAccount($userId);
            $issues = $account->isEmpty() ? array() : array_map(static fn (string $issue): string => $gL10n->get('PLG_FINANCE_ACCOUNT_' . $issue), $account->getIssues(DATE_NOW));
            if ($account->reference !== '' && $references[MandateReference::key($account->reference)] > 1) {
                $issues[] = $gL10n->get('PLG_FINANCE_ACCOUNT_REFERENCE_USED');
            }
            if ($account->iban === '' && isset($others[$userId])) {
                $issues[] = $gL10n->get('PLG_FINANCE_ACCOUNT_AT_MEMBER', array(implode('; ', $others[$userId])));
            }
            $group = $issues !== array() ? 'incomplete' : ($account->isEmpty() ? 'none' : 'ready');
            $groups[$group][] = array(
                'name' => $names[$userId] ?? '',
                'iban' => Iban::mask($account->iban),
                'holder' => $account->holder,
                'reference' => $account->reference,
                'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/D', $account->date) === 1 ? PaymentPresenter::formatDate($account->date) : $account->date,
                'issues' => $issues,
                'hasChange' => $account->hasChange(),
                'url' => $this->url('account_edit', array('uuid' => $uuids[$userId] ?? ''))
            );
        }

        $suggestions = array();
        foreach ($this->accounts->canEdit ? $this->accounts->suggestReferences($payerIds) : array() as $userId => $reference) {
            $suggestions[] = array('name' => $names[$userId] ?? '', 'reference' => $reference);
        }
        $page->assignSmartyVariable('groups', array_map(BillingPresenter::sort(...), $groups));
        $page->assignSmartyVariable('titles', array(
            'incomplete' => $gL10n->get('PLG_FINANCE_ACCOUNTS_INCOMPLETE'),
            'none' => $gL10n->get('PLG_FINANCE_ACCOUNTS_NONE'),
            'ready' => $gL10n->get('PLG_FINANCE_ACCOUNTS_READY')
        ));
        $page->assignSmartyVariable('suggestions', BillingPresenter::sort($suggestions));
    }

    /**
     * Find accounts that are stored at a member of the family instead of the payer.
     * @param array<int,int> $payerIds IDs of the payers.
     * @return array<int,array<int,string>> Returns the names of these members by the ID of their payer.
     * @throws Exception
     */
    private function getFamilyAccounts(array $payerIds): array
    {
        $members = array();
        foreach ($this->members->getPayers($this->relationType) as $userId => $ids) {
            if ($this->accounts->getAccount($userId)->iban !== '') {
                foreach (array_intersect($ids, $payerIds) as $payerId) {
                    $members[$payerId][] = $userId;
                }
            }
        }
        $names = $members === array() ? array() : $this->members->getNames(array_values(array_unique(array_merge(...array_values($members)))));

        return array_map(static fn (array $ids): array => array_map(static fn (int $id): string => $names[$id] ?? '', $ids), $members);
    }

    /**
     * @param Account $account An account.
     * @return string Returns what the bank will be told, empty if nothing.
     */
    private function describeChange(Account $account): string
    {
        global $gL10n;

        $parts = array();
        if ($account->originalBank !== '') {
            $parts[] = $gL10n->get('PLG_FINANCE_ACCOUNT_CHANGE_BANK');
        }
        if ($account->originalIban !== '') {
            $parts[] = $gL10n->get('PLG_FINANCE_ACCOUNT_CHANGE_IBAN', array(Iban::mask(Iban::normalize($account->originalIban))));
        }
        if ($account->originalReference !== '') {
            $parts[] = $gL10n->get('PLG_FINANCE_ACCOUNT_CHANGE_REFERENCE', array($account->originalReference));
        }

        return implode(', ', $parts);
    }
}
