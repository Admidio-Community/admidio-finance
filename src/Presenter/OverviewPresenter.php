<?php
/**
 ***********************************************************************************************
 * Start page of the finances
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
use AdmidioPlugin\Finance\Billing\Analysis;
use AdmidioPlugin\Finance\Billing\FinancialYear;
use AdmidioPlugin\Finance\CashBook\CashAccount;
use AdmidioPlugin\Finance\CashBook\CashAudit;
use AdmidioPlugin\Finance\CashBook\CashEntry;
use AdmidioPlugin\Finance\Extension;
use AdmidioPlugin\Finance\Module;
use AdmidioPlugin\Finance\OrganizationContext;
use AdmidioPlugin\Finance\OrganizationUse;
use AdmidioPlugin\Finance\Service\BillingService;
use AdmidioPlugin\Finance\Service\CashAccountService;
use AdmidioPlugin\Finance\Service\CashEntryService;
use AdmidioPlugin\Finance\Service\CashStatementService;

/**
 * Shows the fees of the year, the balances and what is left to do. It has the menu with all pages of the plugin.
 */
final class OverviewPresenter
{
    use PluginPages;

    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param array<string,mixed> $settings The result of Module::apply().
     */
    public function __construct(private readonly Plugin $plugin, private readonly array $settings)
    {
    }

    /**
     * @param BillingService $billing The stored fees.
     * @param bool $hasTariffs True if there is at least one tariff.
     * @param bool $withAssociations True if the club has set up an association.
     * @param CashAccountService $accounts The accounts of the cash book.
     * @param CashEntryService|null $entries Its entries, null if the club does not use the cash book.
     * @param CashStatementService|null $statements Its bank statements.
     * @param CashAudit|null $audit The audit of the year before, null if there is none that is still open.
     * @param bool $withSettlements True if there are settlements between the organization and another one.
     * @param array<int,array{string,int,string}> $tasks Further tasks with the ID of the text, the number and the mode of the page.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function create(BillingService $billing, bool $hasTariffs, bool $withAssociations, CashAccountService $accounts, ?CashEntryService $entries, ?CashStatementService $statements, ?CashAudit $audit, bool $withSettlements, array $tasks): PagePresenter
    {
        global $gL10n, $gCurrentUser;

        $page = $this->createPage('adm_finance_overview', $gL10n->get('PLG_FINANCE_NAME'));
        $isAdministrator = $gCurrentUser->isAdministrator();
        $isCashOnly = OrganizationContext::getUse() === OrganizationUse::Cash;
        $this->addMenu($page, Menu::getGroups($this->settings, Extension::canManageAccounts(), $withAssociations, array_filter(array_merge((array)$this->settings['finance_roles_duty'], (array)$this->settings['finance_roles_exclusive'])) !== array(), $withSettlements, $isCashOnly));

        $year = (int)date('Y');
        $total = Analysis::fromFees($billing->getFees($year))->total;
        $page->assignSmartyVariable('withFees', !$isCashOnly);
        $page->assignSmartyVariable('year', $year);
        $page->assignSmartyVariable('hasTariffs', $hasTariffs);
        $page->assignSmartyVariable('payers', $total['payers']);
        $page->assignSmartyVariable('fees', array_map(static fn (float|int $amount): string => Money::format((float)$amount), array('PLG_FINANCE_ANALYSIS_TOTAL' => $total['amount']) + ($this->settings[Module::Payments->value] ? array('PLG_FINANCE_PAID' => $total['paid'], 'PLG_FINANCE_OVERVIEW_OPEN' => $total['open']) + ($total['overpaid'] > 0 ? array('PLG_FINANCE_FEES_OVERPAID' => $total['overpaid']) : array()) : array())));
        $page->assignSmartyVariable('urlSettings', $this->url('settings'));
        $page->assignSmartyVariable('urlTariff', $this->url('edit'));
        $page->assignSmartyVariable('urlPreview', $this->url('preview'));
        $page->assignSmartyVariable('urlFees', $this->url('fees'));
        // a new installation starts with the core only
        $page->assignSmartyVariable('urlModules', $isAdministrator && array_filter(Module::cases(), fn (Module $module): bool => $this->settings[$module->value]) === array() ? $this->url('modules') : '');

        $page->assignSmartyVariable('balances', $entries === null ? null : array_map(static fn (CashAccount $account): array => array('name' => $account->name, 'amount' => Money::format($entries->getBalance($account, DATE_NOW) / 100)), array_filter($accounts->getAll(), static fn (CashAccount $account): bool => !$account->isHidden)));
        $page->assignSmartyVariable('urlEntries', $this->url('cash_entries'));
        $page->assignSmartyVariable('urlAccounts', $this->url('cash_accounts'));
        $page->assignSmartyVariable('tasks', $this->getTasks($entries, $statements, $audit, $tasks));
        $page->addTemplateFile('finance.overview.tpl');

        return $page;
    }

    /**
     * @param PagePresenter $page The page.
     * @param array<string,array{string,string,array<string,array{string,string}>}> $groups The result of Menu::getGroups().
     * @return void
     * @throws Exception
     */
    private function addMenu(PagePresenter $page, array $groups): void
    {
        global $gL10n;

        foreach ($groups as $name => [$text, $icon, $entries]) {
            // a group with only one page would just be one more click
            $parent = count($entries) > 1 ? 'menu_finance_' . $name : '';
            if ($parent !== '') {
                $page->addPageFunctionsMenuItem($parent, $gL10n->get($text), '#', $icon);
            }
            foreach ($entries as $mode => [$entryText, $entryIcon]) {
                $page->addPageFunctionsMenuItem('menu_item_finance_' . $mode, $gL10n->get($entryText), $this->url($mode), $entryIcon, $parent);
            }
        }
    }

    /**
     * @param CashEntryService|null $entries The entries, null if the club does not use the cash book.
     * @param CashStatementService|null $statements The bank statements.
     * @param CashAudit|null $audit An audit that is still open.
     * @param array<int,array{string,int,string}> $more Further tasks with the ID of the text, the number and the mode of the page.
     * @return array<int,array{text:string,url:string}> Returns what the treasurer still has to do.
     * @throws Exception
     */
    private function getTasks(?CashEntryService $entries, ?CashStatementService $statements, ?CashAudit $audit, array $more): array
    {
        global $gL10n;

        $tasks = array_map(fn (array $task): array => array($task[0], $task[1], $this->url($task[2])), $more);
        if ($entries !== null && $statements !== null) {
            $current = FinancialYear::containing(DATE_NOW, (int)$this->settings['finance_year_begin']);
            $drafts = count(array_filter($entries->getEntries($current->getBegin(), $current->getEnd()), static fn (CashEntry $entry): bool => $entry->status === CashEntry::DRAFT));
            array_unshift(
                $tasks,
                array('PLG_FINANCE_HANDOVER_DRAFTS', $drafts, $this->url('cash_entries')),
                array('PLG_FINANCE_HANDOVER_STATEMENTS', count($statements->getOpen()), $this->url('cash_statements'))
            );
        }
        if ($audit !== null) {
            $tasks[] = array('PLG_FINANCE_OVERVIEW_QUESTIONS', $audit->countQuestions(), $this->url('cash_audit', array('year' => $audit->year, 'filter' => 'questions')));
        }

        return array_map(static fn (array $task): array => array('text' => $gL10n->get($task[0], array((string)$task[1])), 'url' => $task[2]), array_values(array_filter($tasks, static fn (array $task): bool => $task[1] > 0)));
    }
}
