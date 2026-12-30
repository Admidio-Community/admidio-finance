<?php
/**
 ***********************************************************************************************
 * Record for the next treasurer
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
use AdmidioPlugin\Finance\CashBook\CashAccount;
use AdmidioPlugin\Finance\CashBook\CashEntry;
use AdmidioPlugin\Finance\Module;
use AdmidioPlugin\Finance\Service\CashAccountService;
use AdmidioPlugin\Finance\Service\CashEntryService;
use AdmidioPlugin\Finance\Service\CashStatementService;
use AdmidioPlugin\Finance\Service\CashYearService;

/**
 * Shows balances, open points and a checklist when somebody else becomes treasurer. The page is printed and signed.
 */
final class CashHandoverPresenter
{
    use PluginPages;

    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param CashAccountService $accounts The accounts.
     * @param CashEntryService $entries The entries.
     * @param CashStatementService $statements The bank statements.
     * @param CashYearService $years The closed years.
     * @param array<string,mixed> $settings The result of Module::apply().
     */
    public function __construct(private readonly Plugin $plugin, private readonly CashAccountService $accounts, private readonly CashEntryService $entries, private readonly CashStatementService $statements, private readonly CashYearService $years, private readonly array $settings)
    {
    }

    /**
     * @param FinancialYear $year The current financial year.
     * @param bool $isPrint True to show the print view.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function create(FinancialYear $year, bool $isPrint): PagePresenter
    {
        global $gCurrentOrganization, $gL10n;

        $previous = new FinancialYear($year->year - 1, (int)$this->settings['finance_year_begin']);
        $entries = $this->entries->getEntries($previous->getBegin(), '9999-12-31');
        $closed = $this->entries->getClosedUntil();
        $accounts = $this->accounts->getAll();

        $points = array(
            $gL10n->get($closed === '' ? 'PLG_FINANCE_CLOSE_NONE' : 'PLG_FINANCE_CLOSE_UNTIL', array($closed === '' ? '' : PaymentPresenter::formatDate($closed))),
            $gL10n->get($this->years->get($previous->year) === null ? 'PLG_FINANCE_HANDOVER_YEAR_OPEN' : 'PLG_FINANCE_HANDOVER_YEAR_CLOSED', array($previous->getName())),
            $gL10n->get('PLG_FINANCE_HANDOVER_DRAFTS', array((string)count(array_filter($entries, static fn (CashEntry $entry): bool => $entry->status === CashEntry::DRAFT)))),
            $gL10n->get('PLG_FINANCE_HANDOVER_RECEIPTS', array($previous->getName(), (string)count(array_filter($entries, static fn (CashEntry $entry): bool => $entry->lacksReceipt())))),
            $gL10n->get('PLG_FINANCE_HANDOVER_STATEMENTS', array((string)count($this->statements->getOpen())))
        );
        foreach ($this->years->getTransits($year) as $name => $cents) {
            $points[] = $gL10n->get('PLG_FINANCE_HANDOVER_TRANSIT', array($name, Money::format($cents / 100)));
        }
        $hasCash = array_filter($accounts, static fn (CashAccount $account): bool => $account->kind === CashAccount::CASH && !$account->isHidden) !== array();
        $checklist = array_keys(array_filter(array(
            'PLG_FINANCE_HANDOVER_ROLES' => true,
            'PLG_FINANCE_HANDOVER_LOGIN' => true,
            'PLG_FINANCE_HANDOVER_BANK' => true,
            'PLG_FINANCE_HANDOVER_DEBIT' => $this->settings[Module::DirectDebit->value],
            'PLG_FINANCE_HANDOVER_ASSOCIATION' => $this->settings[Module::Associations->value],
            'PLG_FINANCE_HANDOVER_CASH' => $hasCash,
            'PLG_FINANCE_HANDOVER_TAX' => true,
            'PLG_FINANCE_HANDOVER_PAPERS' => true,
            'PLG_FINANCE_HANDOVER_BACKUP' => true
        )));

        $page = $this->createPage('adm_finance_cash_handover', $gL10n->get('PLG_FINANCE_HANDOVER'));
        $page->assignSmartyVariable('organization', $gCurrentOrganization->getValue('org_longname', 'database'));
        $page->assignSmartyVariable('today', PaymentPresenter::formatDate(DATE_NOW));
        $page->assignSmartyVariable('balances', array_map(fn (CashAccount $account): array => array('name' => $account->name, 'amount' => Money::format($this->entries->getBalance($account, DATE_NOW) / 100)), $accounts));
        $page->assignSmartyVariable('points', $points);
        $page->assignSmartyVariable('checklist', array_map($gL10n->get(...), $checklist));
        $page->addTemplateFile('finance.cash.handover.tpl');

        return $this->finishPrint($page, $this->url('cash_handover'), $isPrint);
    }
}
