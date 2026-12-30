<?php
/**
 ***********************************************************************************************
 * Pages of open items and recurring entries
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
use AdmidioPlugin\Finance\CashBook\CashEntry;
use AdmidioPlugin\Finance\CashBook\CashItem;
use AdmidioPlugin\Finance\CashBook\CashLabel;
use AdmidioPlugin\Finance\CashBook\Recurring;
use AdmidioPlugin\Finance\Service\BillingService;
use AdmidioPlugin\Finance\Service\CashItemService;
use AdmidioPlugin\Finance\Service\CashRecurringService;
use Ramsey\Uuid\Uuid;

/**
 * Shows what is still open and what comes again and again.
 */
final class CashItemPresenter
{
    use PluginPages;

    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param CashItemService $items The open items.
     * @param CashRecurringService $recurring The recurring entries.
     */
    public function __construct(private readonly Plugin $plugin, private readonly CashItemService $items, private readonly CashRecurringService $recurring)
    {
    }

    /**
     * @param bool $isDone True to show the items that are done, false for the open ones.
     * @return PagePresenter Returns the page with the items.
     * @throws Exception
     */
    public function createList(bool $isDone): PagePresenter
    {
        global $gL10n;

        $items = array_filter($this->items->getAll(), static fn (CashItem $item): bool => ($item->getRest() === 0) === $isDone);
        $groups = array();
        foreach (CashItem::KINDS + array(CashItem::EXPENSE => 'PLG_FINANCE_EXPENSES') as $kind => $text) {
            $ofKind = array_filter($items, static fn (CashItem $item): bool => $item->kind === $kind);
            $groups[] = array(
                'id' => 'adm_finance_items_' . $kind,
                'name' => $gL10n->get($text),
                'sum' => Money::format(array_sum(array_map(static fn (CashItem $item): int => $isDone ? $item->paid : $item->getRest(), $ofKind)) / 100),
                'items' => array_map($this->describe(...), array_values($isDone ? array_reverse($ofKind) : $ofKind))
            );
        }
        $page = $this->createPage('adm_finance_cash_items', $gL10n->get('PLG_FINANCE_ITEMS'));
        $page->assignSmartyVariable('groups', $groups);
        $page->assignSmartyVariable('isDone', $isDone);
        $page->assignSmartyVariable('urlAdd', $this->url('cash_item_edit'));
        $page->assignSmartyVariable('urlOther', $this->url('cash_items', array('status' => $isDone ? '' : 'done')));
        $page->assignSmartyVariable('urlRecurring', $this->url('cash_recurring'));
        $page->assignSmartyVariable('urlExpenses', $this->url('cash_expenses'));
        $page->addTemplateFile('finance.cash.items.tpl');

        return $page;
    }

    /**
     * @param CashItem $item An item.
     * @return PagePresenter Returns the page with its entries and with the form to pay it.
     * @throws Exception
     */
    public function createItem(CashItem $item): PagePresenter
    {
        global $gCurrentSession, $gL10n;

        $isSubmitted = $item->status === CashItem::SUBMITTED;
        $isOpen = $item->getRest() > 0 && !$isSubmitted;
        $page = $this->createPage('adm_finance_cash_item', $gL10n->get('PLG_FINANCE_ITEM'));
        $page->assignSmartyVariable('item', $this->describe($item) + array('kind' => $gL10n->get(CashItem::KINDS[$item->kind] ?? 'PLG_FINANCE_EXPENSE'), 'date' => PaymentPresenter::formatDate($item->date), 'amount' => Money::format($item->cents / 100), 'paid' => Money::format($item->paid / 100), 'reason' => $item->reason, 'isDeclined' => $item->status === CashItem::DECLINED));
        $page->assignSmartyVariable('entries', array_map(fn (CashEntry $entry): array => array(
            'text' => $this->nameEntry($entry),
            'status' => $entry->status === CashEntry::BOOKED && $entry->cancelledBy === '' ? '' : $gL10n->get($entry->status === CashEntry::DRAFT ? 'PLG_FINANCE_BOOKING_DRAFT' : 'PLG_FINANCE_BOOKING_CANCELLED'),
            'amount' => Money::format($entry->cents / 100),
            'uuid' => $entry->uuid,
            'url' => $this->url('cash_entry', array('uuid' => $entry->uuid))
        ), $this->items->entries->getEntriesOfItem($item->id)));
        $page->assignSmartyVariable('candidates', $isOpen ? array_map(fn (CashEntry $entry): array => array('uuid' => $entry->uuid, 'text' => $this->nameEntry($entry) . ' · ' . Money::format($entry->cents / 100)), $this->items->getCandidates($item)) : array());
        $page->assignSmartyVariable('isOpen', $isOpen);
        $page->assignSmartyVariable('isEditable', $isOpen && $item->kind !== CashItem::EXPENSE);
        $page->assignSmartyVariable('isSubmitted', $isSubmitted);
        $page->assignSmartyVariable('isOwn', $item->creatorId === BillingService::userId());
        foreach (array('urlEdit' => 'cash_item_edit', 'urlAssign' => 'cash_item_assign', 'urlRelease' => 'cash_item_release', 'urlClose' => 'cash_item_close', 'urlApprove' => 'cash_item_approve', 'urlDecline' => 'cash_item_decline') as $name => $mode) {
            $page->assignSmartyVariable($name, $this->url($mode, array('uuid' => $item->uuid)));
        }
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->addHtmlByTemplate('finance.cash.item.tpl');
        if (!$isOpen) {
            return $page;
        }

        $form = new FormPresenter('adm_finance_cash_item_pay_form', 'finance.simple.form.tpl', $this->url('cash_item_pay_save', array('uuid' => $item->uuid)), $page);
        $this->addAccount($form, 0);
        $form->addInput('date', $gL10n->get('SYS_DATE'), DATE_NOW, array('type' => 'date', 'property' => FormPresenter::FIELD_REQUIRED));
        $this->addAmount($form, $item->getRest());

        return $this->finishForm($page, $form, array('account' => 'select', 'date' => 'input', 'amount' => 'input'), $gL10n->get('PLG_FINANCE_ITEM_PAY'));
    }

    /**
     * @param CashItem|null $item The item, null for a new one.
     * @return PagePresenter Returns the page with the form of an item.
     * @throws Exception
     */
    public function createForm(?CashItem $item): PagePresenter
    {
        global $gL10n;

        $page = $this->createPage('adm_finance_cash_item_edit', $gL10n->get($item === null ? 'PLG_FINANCE_ITEM_ADD' : 'PLG_FINANCE_ITEM'));
        $form = new FormPresenter('adm_finance_cash_item_form', 'finance.simple.form.tpl', $this->url('cash_item_save', array('uuid' => $item->uuid ?? '')), $page);
        $form->addSelectBox('kind', $gL10n->get('PLG_FINANCE_ITEM_KIND'), array_map($gL10n->get(...), CashItem::KINDS), array('defaultValue' => $item->kind ?? '', 'property' => FormPresenter::FIELD_REQUIRED));
        $this->addTexts($form, $item->partner ?? '', $item->purpose ?? '', true);
        $this->addAmount($form, $item->cents ?? 0);
        $form->addInput('date', $gL10n->get('PLG_FINANCE_ITEM_DATE'), $item->date ?? DATE_NOW, array('type' => 'date', 'property' => FormPresenter::FIELD_REQUIRED));
        $form->addInput('due', $gL10n->get('PLG_FINANCE_ITEM_DUE'), $item->due ?? '', array('type' => 'date'));

        return $this->finishForm($page, $form, array('kind' => 'select', 'partner' => 'input', 'purpose' => 'input', 'amount' => 'input', 'date' => 'input', 'due' => 'input') + $this->addLabels($form, $item->category ?? '', $item->center ?? ''), $gL10n->get('PLG_FINANCE_ITEM'));
    }

    /**
     * @return PagePresenter Returns the page with the recurring entries.
     * @throws Exception
     */
    public function createRecurringList(): PagePresenter
    {
        global $gCurrentSession, $gL10n;

        $accounts = $this->recurring->accounts->getAll();
        $page = $this->createPage('adm_finance_cash_recurring', $gL10n->get('PLG_FINANCE_RECURRING'));
        $page->assignSmartyVariable('due', $this->recurring->countDue());
        $page->assignSmartyVariable('urlRun', $this->url('cash_recurring_run'));
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->assignSmartyVariable('groups', array(array(
            'id' => 'adm_finance_recurring',
            'name' => $gL10n->get('PLG_FINANCE_RECURRING'),
            'description' => $gL10n->get('PLG_FINANCE_RECURRING_DESC'),
            'button' => $gL10n->get('PLG_FINANCE_RECURRING_ADD'),
            'urlAdd' => $this->url('cash_recurring_edit'),
            'labels' => array_map(fn (Recurring $recurring): array => array(
                'id' => 'adm_finance_cash_recurring_' . $recurring->uuid,
                'name' => $recurring->purpose . ' · ' . Money::format($recurring->cents / 100),
                'kind' => implode(' · ', array_filter(array(
                    $recurring->partner,
                    $accounts[$recurring->accountId]->name,
                    $gL10n->get(Recurring::INTERVALS[$recurring->months]),
                    $recurring->end !== '' && $recurring->next > $recurring->end ? $gL10n->get('PLG_FINANCE_RECURRING_ENDED') : $gL10n->get('PLG_FINANCE_RECURRING_NEXT') . ': ' . PaymentPresenter::formatDate($recurring->next)
                ))),
                'isHidden' => $accounts[$recurring->accountId]->isHidden,
                'actions' => $this->getActions('cash_recurring', $recurring->uuid, $recurring->purpose)
            ), array_values($this->recurring->getAll()))
        )));
        $page->addTemplateFile('finance.cash.recurring.tpl');

        return $page;
    }

    /**
     * @param Recurring|null $recurring The recurring entry, null for a new one.
     * @return PagePresenter Returns the page with its form.
     * @throws Exception
     */
    public function createRecurringForm(?Recurring $recurring): PagePresenter
    {
        global $gL10n;

        $page = $this->createPage('adm_finance_cash_recurring_edit', $gL10n->get($recurring === null ? 'PLG_FINANCE_RECURRING_ADD' : 'PLG_FINANCE_RECURRING'));
        $form = new FormPresenter('adm_finance_cash_recurring_form', 'finance.simple.form.tpl', $this->url('cash_recurring_save', array('uuid' => $recurring->uuid ?? '')), $page);
        $this->addAccount($form, $recurring->accountId ?? 0);
        $form->addSelectBox('direction', $gL10n->get('PLG_FINANCE_BOOKING_DIRECTION'), array('out' => $gL10n->get('PLG_FINANCE_LABEL_EXPENSE'), 'in' => $gL10n->get('PLG_FINANCE_LABEL_INCOME')), array('defaultValue' => ($recurring->cents ?? -1) < 0 ? 'out' : 'in', 'showContextDependentFirstEntry' => false, 'property' => FormPresenter::FIELD_REQUIRED));
        $this->addAmount($form, abs($recurring->cents ?? 0));
        $this->addTexts($form, $recurring->partner ?? '', $recurring->purpose ?? '', false);
        $form->addSelectBox('months', $gL10n->get('PLG_FINANCE_RECURRING_INTERVAL'), array_map($gL10n->get(...), Recurring::INTERVALS), array('defaultValue' => (string)($recurring->months ?? 1), 'showContextDependentFirstEntry' => false, 'property' => FormPresenter::FIELD_REQUIRED));
        $form->addInput('next', $gL10n->get('PLG_FINANCE_RECURRING_NEXT'), $recurring->next ?? DATE_NOW, array('type' => 'date', 'property' => FormPresenter::FIELD_REQUIRED));
        $form->addInput('end', $gL10n->get('PLG_FINANCE_RECURRING_END'), $recurring->end ?? '', array('type' => 'date'));

        return $this->finishForm($page, $form, array('account' => 'select', 'direction' => 'select', 'amount' => 'input', 'partner' => 'input', 'purpose' => 'input', 'months' => 'select', 'next' => 'input', 'end' => 'input') + $this->addLabels($form, $recurring->category ?? '', $recurring->center ?? ''), $gL10n->get('PLG_FINANCE_RECURRING'));
    }

    /**
     * @return PagePresenter Returns the page with the expenses of the current user.
     * @throws Exception
     */
    public function createExpenses(): PagePresenter
    {
        global $gL10n;

        $own = array_reverse(array_values(array_filter($this->items->getAll(), static fn (CashItem $item): bool => $item->kind === CashItem::EXPENSE && $item->creatorId === BillingService::userId())));
        $page = $this->createPage('adm_finance_cash_expenses', $gL10n->get('PLG_FINANCE_EXPENSES_OWN'));
        $page->assignSmartyVariable('groups', array(array(
            'id' => 'adm_finance_expenses',
            'name' => $gL10n->get('PLG_FINANCE_EXPENSES_OWN'),
            'description' => $gL10n->get('PLG_FINANCE_EXPENSES_DESC'),
            'button' => $gL10n->get('PLG_FINANCE_EXPENSE_ADD'),
            'urlAdd' => $this->url('cash_expense_edit'),
            'labels' => array_map(fn (CashItem $item): array => array(
                'id' => 'adm_finance_cash_expense_' . $item->uuid,
                'name' => $item->purpose . ' · ' . Money::format($item->cents / 100),
                'kind' => implode(' · ', array_filter(array(PaymentPresenter::formatDate($item->date), $this->describeStatus($item), $item->reason))),
                'isHidden' => false,
                'actions' => array()
            ), $own)
        )));
        $page->addTemplateFile('finance.cash.groups.tpl');

        return $page;
    }

    /**
     * @return PagePresenter Returns the page with the form to submit an expense.
     * @throws Exception
     */
    public function createExpenseForm(): PagePresenter
    {
        global $gL10n;

        $page = $this->createPage('adm_finance_cash_expense_edit', $gL10n->get('PLG_FINANCE_EXPENSE_ADD'));
        $this->prepareUpload($page);
        $form = new FormPresenter('adm_finance_cash_expense_form', 'finance.simple.form.tpl', $this->url('cash_expense_save'), $page);
        $form->addInput('new_uuid', '', (string)Uuid::uuid4(), array('property' => FormPresenter::FIELD_HIDDEN));
        $this->addAmount($form, 0);
        $form->addInput('date', $gL10n->get('PLG_FINANCE_EXPENSE_DATE'), DATE_NOW, array('type' => 'date', 'property' => FormPresenter::FIELD_REQUIRED));
        $form->addInput('purpose', $gL10n->get('PLG_FINANCE_EXPENSE_PURPOSE'), '', array('maxLength' => 500, 'property' => FormPresenter::FIELD_REQUIRED));
        $form->addInput('no_receipt', $gL10n->get('PLG_FINANCE_BOOKING_NO_RECEIPT'), '', array('maxLength' => 200));

        return $this->finishForm($page, $form, array('new_uuid' => 'input', 'amount' => 'input', 'date' => 'input', 'purpose' => 'input', 'receipts' => 'receipts', 'no_receipt' => 'input'), $gL10n->get('PLG_FINANCE_EXPENSE'));
    }

    /**
     * @param CashItem $item An expense.
     * @return string Returns how far it is.
     */
    private function describeStatus(CashItem $item): string
    {
        global $gL10n;

        return $gL10n->get(match (true) {
            $item->status === CashItem::SUBMITTED => 'PLG_FINANCE_EXPENSE_SUBMITTED',
            $item->status === CashItem::DECLINED => 'PLG_FINANCE_EXPENSE_DECLINED',
            $item->status === CashItem::CLOSED => 'PLG_FINANCE_EXPENSE_CLOSED',
            $item->getRest() > 0 => 'PLG_FINANCE_EXPENSE_APPROVED',
            default => 'PLG_FINANCE_EXPENSE_REFUNDED'
        });
    }

    /**
     * @param CashItem $item An item.
     * @return array<string,mixed> Returns the texts for the templates.
     */
    private function describe(CashItem $item): array
    {
        return array(
            'partner' => $item->partner,
            'purpose' => $item->purpose,
            'due' => $item->due === '' ? '' : PaymentPresenter::formatDate($item->due),
            'isOverdue' => $item->isOverdue(DATE_NOW),
            'status' => $item->kind === CashItem::EXPENSE ? $this->describeStatus($item) : '',
            'decidedBy' => $item->decidedBy,
            'rest' => Money::format(($item->getRest() > 0 ? $item->getRest() : ($item->status === CashItem::DECLINED ? $item->cents : $item->paid)) / 100),
            'url' => $this->url('cash_item', array('uuid' => $item->uuid))
        );
    }

    /**
     * @param CashEntry $entry An entry.
     * @return string Returns its day, number and purpose.
     */
    private function nameEntry(CashEntry $entry): string
    {
        return implode(' · ', array_filter(array(PaymentPresenter::formatDate($entry->date), $entry->number === 0 ? '' : $entry->number . '/' . $entry->year, $entry->partner, $entry->purpose)));
    }

    /**
     * @param FormPresenter $form The form.
     * @param int $accountId ID of the selected account, 0 for the default.
     * @return void
     * @throws Exception
     */
    private function addAccount(FormPresenter $form, int $accountId): void
    {
        global $gL10n;

        $accounts = array_filter($this->items->accounts->getAll(), static fn (CashAccount $account): bool => !$account->isHidden || $account->id === $accountId);
        $default = array_values(array_filter($accounts, static fn (CashAccount $account): bool => $accountId === 0 ? $account->isDefault : $account->id === $accountId))[0] ?? null;
        $form->addSelectBox('account', $gL10n->get('PLG_FINANCE_CASH_ACCOUNT'), array_map(SecurityUtils::encodeHTML(...), array_column($accounts, 'name', 'uuid')), array('defaultValue' => $default->uuid ?? '', 'property' => FormPresenter::FIELD_REQUIRED));
    }

    /**
     * @param FormPresenter $form The form.
     * @param int $cents The amount in cents, 0 for none.
     * @return void
     * @throws Exception
     */
    private function addAmount(FormPresenter $form, int $cents): void
    {
        global $gL10n;

        $form->addInput('amount', $gL10n->get('PLG_FINANCE_EXPORT_AMOUNT'), $cents === 0 ? '' : Decimal::format($cents / 100, $gL10n->getLanguage()), array('maxLength' => 20, 'property' => FormPresenter::FIELD_REQUIRED));
    }

    /**
     * @param FormPresenter $form The form.
     * @param string $partner Who pays or receives the money.
     * @param string $purpose What it is for.
     * @param bool $isPartnerRequired True if there must be a name.
     * @return void
     * @throws Exception
     */
    private function addTexts(FormPresenter $form, string $partner, string $purpose, bool $isPartnerRequired): void
    {
        global $gL10n;

        $form->addInput('partner', $gL10n->get('PLG_FINANCE_BOOKING_PARTNER'), SecurityUtils::encodeHTML($partner), array('maxLength' => 200, 'property' => $isPartnerRequired ? FormPresenter::FIELD_REQUIRED : FormPresenter::FIELD_DEFAULT));
        $form->addInput('purpose', $gL10n->get('PLG_FINANCE_BOOKING_PURPOSE'), SecurityUtils::encodeHTML($purpose), array('maxLength' => 500, 'property' => FormPresenter::FIELD_REQUIRED));
    }

    /**
     * @param FormPresenter $form The form.
     * @param string $category UUID of the selected category.
     * @param string $center UUID of the selected cost center.
     * @return array<string,string> Returns the kinds of the new elements for finishForm().
     * @throws Exception
     */
    private function addLabels(FormPresenter $form, string $category, string $center): array
    {
        global $gL10n;

        $elements = array();
        foreach (array('category' => array(CashLabel::CATEGORY, 'PLG_FINANCE_CATEGORY', $category), 'center' => array(CashLabel::CENTER, 'PLG_FINANCE_CENTER', $center)) as $name => [$type, $text, $selected]) {
            $labels = array_filter($this->items->labels->getAll($type), static fn (CashLabel $label): bool => !$label->isHidden || $label->uuid === $selected);
            if ($labels !== array()) {
                $form->addSelectBox($name, $gL10n->get($text), array_map(static fn (CashLabel $label): string => SecurityUtils::encodeHTML($label->name), $labels), array('defaultValue' => $selected));
                $elements[$name] = 'select';
            }
        }

        return $elements;
    }
}
