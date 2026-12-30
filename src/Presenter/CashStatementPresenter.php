<?php
/**
 ***********************************************************************************************
 * Pages for the statements of the bank
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Presenter;

use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Plugins\Plugin;
use Admidio\Infrastructure\Utils\FileSystemUtils;
use Admidio\Infrastructure\Utils\SecurityUtils;
use Admidio\UI\Presenter\FormPresenter;
use Admidio\UI\Presenter\PagePresenter;
use AdmidioPlugin\Finance\Billing\StoredFee;
use AdmidioPlugin\Finance\Calculation\Decimal;
use AdmidioPlugin\Finance\CashBook\CashEntry;
use AdmidioPlugin\Finance\CashBook\CashLabel;
use AdmidioPlugin\Finance\CashBook\Movement;
use AdmidioPlugin\Finance\CashBook\Statement;
use AdmidioPlugin\Finance\Service\CashAccountService;
use AdmidioPlugin\Finance\Service\CashMatchService;
use AdmidioPlugin\Finance\Service\CashReceiptService;
use AdmidioPlugin\Finance\Service\CashStatementService;

/**
 * Reads statements and shows what is missing in the cash book.
 */
final class CashStatementPresenter
{
    use PluginPages;

    /** Most movements, entries and statements of a list. */
    private const MAXIMUM = 100;
    /** Most entries that are offered for a movement. */
    private const MAXIMUM_CANDIDATES = 5;

    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param CashAccountService $accounts The accounts.
     * @param CashStatementService $statements The statements.
     * @param CashMatchService|null $matches Finds the fees, null if payments are not recorded or it is not known where they belong.
     */
    public function __construct(private readonly Plugin $plugin, private readonly CashAccountService $accounts, private readonly CashStatementService $statements, private readonly ?CashMatchService $matches = null)
    {
    }

    /**
     * Create the page with the comparison, the open movements and the statements.
     * @param array<string,int>|null $result What CashStatementService::import() has just returned.
     * @param int $expired Number of movements whose names are not necessary anymore.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createList(?array $result, int $expired): PagePresenter
    {
        global $gL10n, $gCurrentSession;

        $comparison = array();
        foreach ($this->statements->compare() as $id => $row) {
            $comparison[] = array(
                'name' => $this->accounts->getAll()[$id]->name,
                'date' => PaymentPresenter::formatDate($row['date']),
                'bank' => $row['bank'] === null ? '' : self::money($row['bank']),
                'book' => self::money($row['book']),
                'difference' => $row['bank'] === null || $row['bank'] === $row['book'] ? '' : self::money($row['bank'] - $row['book']),
                'gaps' => array_map(static fn (array $gap): string => PaymentPresenter::formatDate($gap[0]) . ' – ' . PaymentPresenter::formatDate($gap[1]), $row['gaps']),
                'missing' => array_map($this->describeEntry(...), array_slice($row['missing'], 0, self::MAXIMUM)),
                'missingCount' => count($row['missing'])
            );
        }
        $open = $this->statements->getOpen();

        $page = $this->createPage('adm_finance_cash_statements', $gL10n->get('PLG_FINANCE_STATEMENTS'));
        $page->assignSmartyVariable('result', $result);
        $page->assignSmartyVariable('accounts', array_column($this->statements->getAccounts(), 'name', 'uuid'));
        $page->assignSmartyVariable('comparison', $comparison);
        $page->assignSmartyVariable('open', array_map(fn (Movement $movement): array => $this->describe($movement) + array(
            'candidates' => array_map($this->describeEntry(...), array_slice($this->statements->getCandidates($movement), 0, self::MAXIMUM_CANDIDATES)),
            'payments' => array_map($this->describePayments(...), $this->matches?->getPayments($movement) ?? array()),
            'fees' => array_map(fn (StoredFee $fee): array => array('url' => $this->url('cash_statement_fee', array('uuid' => $movement->uuid, 'fee' => $fee->uuid)), 'title' => self::describeFee($movement, $fee)), $this->matches?->suggest($movement) ?? array()),
            'urlFee' => $this->matches === null ? '' : $this->url('cash_statement_fee', array('uuid' => $movement->uuid))
        ), array_slice($open, 0, self::MAXIMUM)));
        $page->assignSmartyVariable('openCount', count($open));
        $page->assignSmartyVariable('statements', array_map($this->describeStatement(...), array_slice($this->statements->getStatements(), 0, self::MAXIMUM)));
        $page->assignSmartyVariable('expired', $expired);
        $page->assignSmartyVariable('urlClean', $this->url('cash_statement_clean'));
        $page->assignSmartyVariable('urlRules', $this->url('cash_statement_rules'));
        $page->assignSmartyVariable('urlImport', $this->url('cash_statement_import'));
        $page->assignSmartyVariable('urlAccounts', $this->url('cash_accounts'));
        $page->assignSmartyVariable('maximumSize', FileSystemUtils::getHumanReadableBytes(CashReceiptService::getMaximumSize()));
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->addTemplateFile('finance.cash.statements.tpl');

        return $page;
    }

    /**
     * Create the page with the movements of a statement.
     * @param string $uuid UUID of the statement.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createStatement(string $uuid): PagePresenter
    {
        global $gL10n, $gCurrentSession;

        $statement = $this->statements->getStatement($uuid);
        $page = $this->createPage('adm_finance_cash_statement', $gL10n->get('PLG_FINANCE_STATEMENT'));
        $page->assignSmartyVariable('statement', $this->describeStatement($statement));
        $page->assignSmartyVariable('movements', array_map($this->describe(...), $this->statements->getMovements($statement)));
        $page->assignSmartyVariable('urlDelete', $this->url('cash_statement_delete', array('uuid' => $uuid)));
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->addTemplateFile('finance.cash.statement.tpl');

        return $page;
    }

    /**
     * Create the page on which a movement is assigned to a fee.
     * @param Movement $movement A movement.
     * @param string $feeUuid UUID of the fee that is chosen first, empty for none.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createFeeForm(Movement $movement, string $feeUuid): PagePresenter
    {
        global $gL10n;

        $fees = array_column($this->matches->getChoices($movement), null, 'uuid');
        uasort($fees, static fn (StoredFee $first, StoredFee $second): int => strcasecmp($first->name, $second->name) ?: $second->year <=> $first->year);
        $cents = isset($fees[$feeUuid]) ? $this->matches->getAmount($movement, $fees[$feeUuid]) : abs($movement->cents);
        $isReturn = $movement->cents < 0;
        $title = $this->describe($movement);

        $page = $this->createPage('adm_finance_cash_statement_fee', $gL10n->get($isReturn ? 'PLG_FINANCE_MATCH_RETURN' : 'PLG_FINANCE_MATCH_FEE'));
        $form = new FormPresenter('adm_finance_cash_statement_fee_form', 'finance.simple.form.tpl', $this->url('cash_statement_fee_save', array('uuid' => $movement->uuid)), $page);
        $form->addSelectBox('fee', $gL10n->get('PLG_FINANCE_EXPORT_FEE'), array_map(static fn (StoredFee $fee): string => SecurityUtils::encodeHTML(self::describeFee($movement, $fee)), $fees), array('defaultValue' => isset($fees[$feeUuid]) ? $feeUuid : '', 'property' => FormPresenter::FIELD_REQUIRED));
        $form->addInput('amount', $gL10n->get('PLG_FINANCE_FEE_AMOUNT'), Decimal::format($cents / 100, $gL10n->getLanguage()), array('maxLength' => 20, 'property' => FormPresenter::FIELD_REQUIRED, 'helpTextId' => $isReturn ? 'PLG_FINANCE_MATCH_RETURN_DESC' : 'PLG_FINANCE_MATCH_AMOUNT_DESC'));
        $form->addSelectBox('category', $gL10n->get('PLG_FINANCE_MATCH_CATEGORY'), array_map(static fn (CashLabel $label): string => SecurityUtils::encodeHTML($label->name), $this->matches->fees->labels->getAll(CashLabel::CATEGORY, false)));

        return $this->finishForm($page, $form, array('fee' => 'select', 'amount' => 'input', 'category' => 'select'), implode(' · ', array_filter(array($title['amount'], $title['date'], $title['name'], $title['purpose']))));
    }

    /**
     * @param Movement $movement A movement.
     * @return CashEntry Returns the values for its entry, with the categories that were used the last time.
     * @throws Exception
     */
    public function createTemplate(Movement $movement): CashEntry
    {
        return new CashEntry(0, '', $movement->accountId, $this->accounts->getAll()[$movement->accountId]->uuid, $movement->date, $movement->cents, $movement->partner, $movement->purpose === '' ? $movement->text : $movement->purpose, CashEntry::DRAFT, $this->statements->suggest($movement));
    }

    /**
     * @param Movement $movement A movement.
     * @return array<string,mixed> Returns what the templates show.
     * @throws Exception
     */
    private function describe(Movement $movement): array
    {
        global $gL10n;

        return array(
            'date' => PaymentPresenter::formatDate($movement->date),
            'amount' => self::money($movement->cents),
            'isNegative' => $movement->cents < 0,
            'name' => $movement->partner !== '' ? $movement->partner : ($movement->text !== '' ? $movement->text : $gL10n->get('PLG_FINANCE_MOVEMENT_NAMELESS')),
            'purpose' => $movement->purpose,
            'account' => $this->accounts->getAll()[$movement->accountId]->name,
            'isIgnored' => $movement->isIgnored,
            'urlEntry' => $movement->entryUuid === '' ? '' : $this->url('cash_entry', array('uuid' => $movement->entryUuid)),
            'urlBook' => $this->url('cash_statement_book', array('uuid' => $movement->uuid)),
            'urlDecide' => $this->url('cash_statement_decide', array('uuid' => $movement->uuid))
        );
    }

    /**
     * @param CashEntry $entry An entry.
     * @return array<string,string> Returns what the templates show.
     */
    private function describeEntry(CashEntry $entry): array
    {
        global $gL10n;

        return array(
            'uuid' => $entry->uuid,
            'title' => $gL10n->get('PLG_FINANCE_BOOKING_NUMBER', array((string)$entry->number, (string)$entry->year)) . ' · ' . PaymentPresenter::formatDate($entry->date),
            'name' => $entry->partner !== '' ? $entry->partner : $entry->purpose,
            'amount' => self::money($entry->cents),
            'url' => $this->url('cash_entry', array('uuid' => $entry->uuid))
        );
    }

    /**
     * @param array{uuids:array<int,string>,cents:int,date:string,name:string} $payments Payments of fees that belong together.
     * @return array<string,string> Returns what the templates show.
     */
    private function describePayments(array $payments): array
    {
        global $gL10n;

        return array(
            'uuids' => implode(',', $payments['uuids']),
            'title' => implode(' · ', array_filter(array($payments['name'], PaymentPresenter::formatDate($payments['date']), count($payments['uuids']) === 1 ? '' : $gL10n->get('PLG_FINANCE_PAID_COUNT', array((string)count($payments['uuids']))))))
        );
    }

    /**
     * @param Movement $movement A movement.
     * @param StoredFee $fee A fee it can belong to.
     * @return string Returns name, year and the amount that can be paid or returned.
     */
    private static function describeFee(Movement $movement, StoredFee $fee): string
    {
        global $gL10n;

        return $fee->name . ' · ' . $fee->year . ' · ' . $gL10n->get($movement->cents < 0 ? 'PLG_FINANCE_MATCH_PAID' : 'PLG_FINANCE_MATCH_OPEN', array(Money::format($movement->cents < 0 ? $fee->paid : $fee->getOpen())));
    }

    /**
     * @param Statement $statement A stored statement.
     * @return array<string,mixed> Returns what the templates show.
     * @throws Exception
     */
    private function describeStatement(Statement $statement): array
    {
        return array(
            'url' => $this->url('cash_statement', array('uuid' => $statement->uuid)),
            'account' => $this->accounts->getAll()[$statement->accountId]->name,
            'number' => $statement->number,
            'period' => PaymentPresenter::formatDate($statement->begin) . ' – ' . PaymentPresenter::formatDate($statement->end),
            'closing' => $statement->closing === null ? '' : self::money($statement->closing),
            'isComplete' => $statement->isComplete
        );
    }

    /**
     * @param int $cents An amount in cents.
     * @return string Returns it with the currency.
     */
    private static function money(int $cents): string
    {
        return Money::format($cents / 100);
    }
}
