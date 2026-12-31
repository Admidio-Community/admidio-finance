<?php
/**
 ***********************************************************************************************
 * Pages with the entries of the cash book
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
use Admidio\Infrastructure\Utils\FileSystemUtils;
use Admidio\UI\Presenter\FormPresenter;
use Admidio\UI\Presenter\PagePresenter;
use AdmidioPlugin\Finance\Billing\FinancialYear;
use AdmidioPlugin\Finance\Calculation\Decimal;
use AdmidioPlugin\Finance\CashBook\CashAccount;
use AdmidioPlugin\Finance\CashBook\CashEntry;
use AdmidioPlugin\Finance\CashBook\CashLabel;
use AdmidioPlugin\Finance\CashBook\CashLine;
use AdmidioPlugin\Finance\CashBook\CashReceipt;
use AdmidioPlugin\Finance\CashBook\TaxReport;
use AdmidioPlugin\Finance\Export\Table;
use AdmidioPlugin\Finance\Module;
use AdmidioPlugin\Finance\Service\BillingService;
use AdmidioPlugin\Finance\Service\CashAccountService;
use AdmidioPlugin\Finance\Service\CashEntryService;
use AdmidioPlugin\Finance\Service\CashLabelService;
use AdmidioPlugin\Finance\Service\CashPackageService;
use AdmidioPlugin\Finance\Service\CashReceiptService;
use AdmidioPlugin\Finance\Service\CashReopenService;
use AdmidioPlugin\Finance\Service\CashYearService;
use DateTimeImmutable;
use Ramsey\Uuid\Uuid;

/**
 * Lists, shows, edits and cancels entries, and closes months.
 */
final class CashEntryPresenter
{
    use PluginPages;

    /** Longest list on one page. */
    private const MAXIMUM_ENTRIES = 300;
    /** How many open months can be chosen. */
    private const MAXIMUM_MONTHS = 60;

    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param CashAccountService $accounts The accounts.
     * @param CashLabelService $labels The cost centers and categories.
     * @param CashEntryService $entries The entries.
     * @param bool $isManager True if the user may do more than the rights for single accounts allow.
     */
    public function __construct(private readonly Plugin $plugin, private readonly CashAccountService $accounts, private readonly CashLabelService $labels, private readonly CashEntryService $entries, private readonly bool $isManager)
    {
    }

    /**
     * Create the page with the entries of a year or a month.
     * @param FinancialYear $year The financial year.
     * @param string $accountUuid UUID of an account, empty for all that the user may see.
     * @param string $month A month (Y-m) of the year, empty for all.
     * @param array<int,array{until:string,reason:string,user:string}> $deputies The result of CashDeputyService::getActive().
     * @param bool $canDeputize True if the user may stand in for the treasurer.
     * @param int $deputyDays For how many days.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createList(FinancialYear $year, string $accountUuid, string $month, array $deputies, bool $canDeputize, int $deputyDays): PagePresenter
    {
        global $gCurrentSession, $gL10n;

        $accounts = $this->getAccounts();
        $account = array_column($accounts, null, 'uuid')[$accountUuid] ?? null;
        $months = $year->getMonths();
        [$month, $begin, $end] = $year->getPeriod($month);
        $entries = $this->entries->getEntries($begin, $end, $account->id ?? 0);

        $chosen = $account === null ? $accounts : array($account);
        $before = (new DateTimeImmutable($begin))->modify('-1 day')->format('Y-m-d');
        $kinds = array_map(static fn (CashLabel $label): string => $label->kind, $this->labels->getAll(CashLabel::CATEGORY));
        $transits = array();
        $sums = array_fill_keys(array_keys(CashLabel::KINDS[CashLabel::CATEGORY]), 0) + array('transfer' => 0);
        foreach ($entries as $entry) {
            foreach ($entry->status === CashEntry::BOOKED ? $entry->lines : array() as $line) {
                $sums[$entry->transfer === '' ? $kinds[$line->category] : 'transfer'] += $line->cents;
                if ($entry->transfer === '' && $kinds[$line->category] === CashLabel::TRANSIT) {
                    $transits[$line->category] ??= array(0, 0);
                    $transits[$line->category][$line->cents < 0 ? 1 : 0] += $line->cents;
                }
            }
        }
        $opening = array_sum(array_map(fn (CashAccount $chosen): int => $this->entries->getBalance($chosen, $before), $chosen));
        $totals = array('PLG_FINANCE_CASH_BALANCE_BEFORE' => $opening, 'PLG_FINANCE_LABEL_INCOME' => $sums['income'], 'PLG_FINANCE_LABEL_EXPENSE' => $sums['expense']);
        if ($sums[CashLabel::TRANSIT] !== 0) {
            $totals['PLG_FINANCE_LABEL_TRANSIT'] = $sums[CashLabel::TRANSIT];
        }
        if ($sums['transfer'] !== 0) {
            $totals['PLG_FINANCE_TRANSFERS'] = $sums['transfer'];
        }
        $totals['PLG_FINANCE_CASH_BALANCE_AFTER'] = $opening + array_sum($sums);

        $page = $this->createPage('adm_finance_cash_entries', $gL10n->get('PLG_FINANCE_CASH_BOOK') . ' ' . $year->getName());
        $page->assignSmartyVariable('accounts', array_map(static fn (CashAccount $account): string => $account->name, array_column($accounts, null, 'uuid')));
        $page->assignSmartyVariable('account', $account->uuid ?? '');
        $page->assignSmartyVariable('months', $months);
        $page->assignSmartyVariable('month', $month);
        $page->assignSmartyVariable('year', $year->year);
        $page->assignSmartyVariable('urlFilter', $this->plugin->getUrl('index.php'));
        $page->assignSmartyVariable('urlPrevious', $this->url('cash_entries', array('year' => $year->year - 1, 'account' => $account->uuid ?? '')));
        $page->assignSmartyVariable('urlNext', $this->url('cash_entries', array('year' => $year->year + 1, 'account' => $account->uuid ?? '')));
        $page->assignSmartyVariable('urlAdd', in_array(true, $this->entries->rights, true) ? $this->url('cash_entry_edit', array('account' => $account->uuid ?? '')) : '');
        $bookable = $this->getBookableAccounts();
        $page->assignSmartyVariable('urlTransfer', count($bookable) > 1 ? $this->url('cash_entry_transfer', array('account' => $account->uuid ?? '')) : '');
        $page->assignSmartyVariable('urlCount', self::onlyCash($bookable) !== array() ? $this->url('cash_entry_count', array('account' => $account->uuid ?? '')) : '');
        $export = fn (string $format): string => $this->url('cash_entries_export', array('year' => $year->year, 'account' => $account->uuid ?? '', 'month' => $month, 'format' => $format));
        $page->assignSmartyVariable('exports', array(array('title' => $gL10n->get('PLG_FINANCE_BOOKINGS_EXPORT'), 'note' => $gL10n->get('PLG_FINANCE_BOOKINGS_EXPORT_DESC'), 'xlsx' => $export(Table::XLSX), 'csv' => $export(Table::CSV))));
        $page->assignSmartyVariable('urlAccounts', $this->isManager ? $this->url('cash_accounts') : '');
        $page->assignSmartyVariable('needsCategory', $this->isManager && $kinds === array() ? $this->url('cash_labels') : '');
        $page->assignSmartyVariable('transits', array_map(fn (string $uuid, array $sums): array => array('name' => $this->labels->get($uuid)->name, 'in' => self::money($sums[0]), 'out' => self::money($sums[1]), 'rest' => self::money(array_sum($sums))), array_keys($transits), $transits));
        $page->assignSmartyVariable('totals', array_map(self::money(...), $totals));
        $page->assignSmartyVariable('entries', array_map(fn (CashEntry $entry): array => $this->describe($entry), array_slice($entries, 0, self::MAXIMUM_ENTRIES)));
        $page->assignSmartyVariable('more', max(0, count($entries) - self::MAXIMUM_ENTRIES));
        $ownId = BillingService::userId();
        $shown = array();
        foreach ($deputies as $userId => $deputy) {
            if ($this->isManager || $userId === $ownId) {
                $shown[$userId] = array('until' => PaymentPresenter::formatDate($deputy['until']), 'isOwn' => $userId === $ownId) + $deputy;
            }
        }
        $page->assignSmartyVariable('deputies', $shown);
        $page->assignSmartyVariable('canDeputize', $canDeputize);
        $page->assignSmartyVariable('isDeputyActive', isset($deputies[$ownId]));
        $page->assignSmartyVariable('deputyDays', $deputyDays);
        $page->assignSmartyVariable('urlDeputy', $this->url('cash_entries_deputy'));
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->addTemplateFile('finance.cash.entries.tpl');

        return $page;
    }

    /**
     * Create the list of the entries for a download, with one row for each part of an entry.
     * @param FinancialYear $year The financial year.
     * @param string $accountUuid UUID of an account, empty for all that the user may see.
     * @param string $month A month (Y-m) of the year, empty for all.
     * @return Table Returns the list. Drafts are missing, and cancelled numbers have no amount.
     * @throws Exception
     */
    public function createExport(FinancialYear $year, string $accountUuid, string $month): Table
    {
        [$month, $begin, $end] = $year->getPeriod($month);

        return $this->createTable(array_reverse($this->entries->getEntries($begin, $end, array_column($this->getAccounts(), 'id', 'uuid')[$accountUuid] ?? 0)), $month === '' ? $year->getName() : $month, false);
    }

    /**
     * Create the list of the entries for the package for the auditors. It also shows which file belongs to which entry.
     * @param FinancialYear $year The financial year.
     * @param array<int,CashEntry> $entries The entries whose receipts are in the package.
     * @return Table Returns the list.
     * @throws Exception
     */
    public function createPackageList(FinancialYear $year, array $entries): Table
    {
        return $this->createTable($entries, $year->getName(), true);
    }

    /**
     * @param array<int,CashEntry> $entries The entries.
     * @param string $period The year or month for the name of the file.
     * @param bool $withFiles True for a column with the files of the package and the original names of the receipts.
     * @return Table Returns the list.
     * @throws Exception
     */
    private function createTable(array $entries, string $period, bool $withFiles): Table
    {
        global $gL10n;

        $accounts = $this->accounts->getAll();
        $labels = array_map(static fn (CashLabel $label): string => $label->name, $this->labels->getAll());
        $withTax = $this->plugin->getSettingValues()[Module::CashTax->value];
        $rows = array();
        foreach ($entries as $entry) {
            foreach ($entry->status === CashEntry::DRAFT ? array() : $entry->lines as $line) {
                $rows[] = array(
                    $entry->number, $line->number, $entry->date, $accounts[$entry->accountId]->name, $entry->partner, $entry->purpose,
                    $entry->transfer === '' ? $labels[$line->category] ?? '' : $gL10n->get('PLG_FINANCE_TRANSFER'), $labels[$line->center] ?? '', $line->text,
                    $entry->status === CashEntry::VOIDED ? '' : $line->cents / 100, count($entry->receipts), $entry->noReceipt, $this->describe($entry)['badge'], $entry->bookedBy,
                    ...($withTax ? array((float)$line->tax === 0.0 ? '' : (float)$line->tax, (float)$line->tax === 0.0 || $entry->status === CashEntry::VOIDED ? '' : TaxReport::getTax($line->cents, (float)$line->tax) / 100) : array()),
                    ...($withFiles ? array(CashPackageService::describeReceipts($entry)) : array())
                );
            }
        }
        $columns = array(
            'PLG_FINANCE_BOOKING_NR' => Table::NUMBER, 'PLG_FINANCE_RECEIPT_NUMBER' => Table::TEXT, 'SYS_DATE' => Table::DATE, 'PLG_FINANCE_CASH_ACCOUNT' => Table::TEXT, 'PLG_FINANCE_BOOKING_PARTNER' => Table::TEXT, 'PLG_FINANCE_BOOKING_PURPOSE' => Table::TEXT,
            'PLG_FINANCE_CATEGORY' => Table::TEXT, 'PLG_FINANCE_CENTER' => Table::TEXT, 'PLG_FINANCE_BOOKING_LINE_TEXT' => Table::TEXT, 'PLG_FINANCE_EXPORT_AMOUNT' => Table::AMOUNT,
            'PLG_FINANCE_RECEIPTS' => Table::NUMBER, 'PLG_FINANCE_BOOKING_NO_RECEIPT' => Table::TEXT, 'PLG_FINANCE_BOOKING_STATUS' => Table::TEXT, 'PLG_FINANCE_BOOKING_BY' => Table::TEXT
        ) + ($withTax ? array('PLG_FINANCE_LABEL_TAX' => Table::AMOUNT, 'PLG_FINANCE_TAX_PART' => Table::AMOUNT) : array()) + ($withFiles ? array('PLG_FINANCE_PACKAGE_RECEIPTS' => Table::TEXT) : array());

        return new Table(
            $gL10n->get('PLG_FINANCE_EXPORT_FILE_BOOKINGS') . '-' . preg_replace('/[^0-9]+/', '-', $period),
            array_combine(array_map(static fn (string $id): string => $gL10n->get($id), array_keys($columns)), $columns),
            $rows
        );
    }

    /**
     * Create the page with everything about one entry.
     * @param string $uuid UUID of the entry.
     * @param array<string,mixed>|null $audit What CashAuditPresenter::describeEntry() returns.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createEntry(string $uuid, ?array $audit = null): PagePresenter
    {
        global $gL10n, $gCurrentSession;

        $entry = $this->entries->get($uuid);
        $canBook = $this->entries->canBook($entry);
        $details = array_filter(array(
            'PLG_FINANCE_CASH_ACCOUNT' => $this->accounts->getAll()[$entry->accountId]->name,
            'PLG_FINANCE_RECEIPT_NUMBER' => $entry->getReceiptNumbers(),
            'SYS_DATE' => PaymentPresenter::formatDate($entry->date),
            'PLG_FINANCE_BOOKING_PARTNER' => $entry->partner,
            'PLG_FINANCE_BOOKING_PURPOSE' => $entry->purpose,
            'PLG_FINANCE_BOOKING_NO_RECEIPT' => $entry->noReceipt,
            'PLG_FINANCE_BOOKING_REASON' => $entry->reason
        ));

        $page = $this->createPage('adm_finance_cash_entry', $gL10n->get('PLG_FINANCE_BOOKING'));
        $page->assignSmartyVariable('entry', $this->describe($entry));
        $page->assignSmartyVariable('details', $details);
        $page->assignSmartyVariable('lines', array_map(fn (CashLine $line): array => array('amount' => self::money($line->cents), 'text' => $this->describeLine($line)), $entry->transfer === '' ? $entry->lines : array()));
        $isEditable = $this->entries->isEditable($entry);
        $page->assignSmartyVariable('receipts', array_map(fn (CashReceipt $receipt): array => array(
            'name' => $receipt->name,
            'details' => FileSystemUtils::getHumanReadableBytes($receipt->size) . ' · ' . $receipt->addedBy . ' · ' . self::formatTime($receipt->addedAt),
            'isLate' => $receipt->isLate,
            'icon' => $receipt->type === 'application/pdf' ? 'bi-file-earmark-pdf' : 'bi-file-earmark-image',
            'url' => $this->url('cash_entry_receipt', array('uuid' => $uuid, 'receipt' => $receipt->uuid)),
            'urlRemove' => $isEditable ? $this->url('cash_entry_detach', array('uuid' => $uuid, 'receipt' => $receipt->uuid)) : ''
        ), $entry->receipts));
        $page->assignSmartyVariable('urlAttach', $canBook && count($entry->receipts) < CashReceiptService::MAXIMUM_FILES ? $this->url('cash_entry_attach', array('uuid' => $uuid)) : '');
        $this->prepareUpload($page);
        $page->assignSmartyVariable('hash', $entry->hash);
        $otherSide = $this->entries->getOtherSide($entry);
        $page->assignSmartyVariable('urlOtherSide', $otherSide === null ? '' : $this->url('cash_entry', array('uuid' => $otherSide->uuid)));
        $page->assignSmartyVariable('urlCancels', $this->getLink($entry->cancels));
        $page->assignSmartyVariable('urlCancelledBy', $this->getLink($entry->cancelledBy));
        $page->assignSmartyVariable('urlEdit', $isEditable && !$entry->isConnected() ? $this->url('cash_entry_edit', array('uuid' => $uuid)) : '');
        $page->assignSmartyVariable('urlBook', $canBook && $entry->status === CashEntry::DRAFT ? $this->url('cash_entry_book', array('uuid' => $uuid)) : '');
        $page->assignSmartyVariable('urlDiscard', $canBook && $entry->status === CashEntry::DRAFT ? $this->url('cash_entry_discard', array('uuid' => $uuid)) : '');
        $page->assignSmartyVariable('urlCancel', $canBook && $entry->status === CashEntry::BOOKED && $entry->cancels === '' && $entry->cancelledBy === '' ? $this->url('cash_entry_cancel', array('uuid' => $uuid)) : '');
        $page->assignSmartyVariable('urlList', $this->entries->rights === array() ? '' : $this->url('cash_entries', array('year' => $entry->year === 0 ? '' : $entry->year)));
        $page->assignSmartyVariable('audit', $audit);
        $page->assignSmartyVariable('log', array_map(fn (array $event): array => array(
            'text' => $gL10n->get(self::ACTIONS[$event['action']] ?? 'PLG_FINANCE_BOOKING_LOG'),
            'by' => $event['user'],
            'time' => self::formatTime($event['time']),
            // the old values may contain names that were removed for a reason
            'changes' => $this->isManager ? self::formatChanges($event['changes']) : array()
        ), $this->entries->getLog($uuid)));
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->addTemplateFile('finance.cash.entry.tpl');

        return $page;
    }

    /**
     * @param string $uuid UUID of an entry, empty for none.
     * @return string Returns its address, empty if an auditor may not see it because it belongs to another year.
     */
    private function getLink(string $uuid): string
    {
        try {
            return $uuid === '' ? '' : $this->url('cash_entry', array('uuid' => $this->entries->get($uuid)->uuid));
        } catch (Exception) {
            return '';
        }
    }

    /** Text ID of each action in the log. */
    private const ACTIONS = array(
        'booked' => 'PLG_FINANCE_BOOKING_LOG_BOOKED',
        'changed' => 'PLG_FINANCE_BOOKING_LOG_CHANGED',
        'attached' => 'PLG_FINANCE_BOOKING_LOG_ATTACHED',
        'detached' => 'PLG_FINANCE_BOOKING_LOG_DETACHED',
        'voided' => 'PLG_FINANCE_BOOKING_LOG_VOIDED',
        'cancelled' => 'PLG_FINANCE_BOOKING_LOG_CANCELLED'
    );

    /**
     * Create the page with the form of an entry.
     * @param string $uuid UUID of the entry, empty for a new one.
     * @param string $accountUuid UUID of the account that is chosen for a new one.
     * @param CashEntry|null $template Values for a new entry that the bank has listed. It is always booked in this account.
     * @param string $movementUuid UUID of the movement of the bank.
     * @param string $centerUuid UUID of the cost center that is suggested for a new entry, empty for none.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createForm(string $uuid, string $accountUuid, ?CashEntry $template = null, string $movementUuid = '', string $centerUuid = ''): PagePresenter
    {
        global $gL10n;

        $entry = $uuid === '' ? $template : $this->entries->get($uuid);
        if ($uuid !== '' && !$this->entries->isEditable($entry)) {
            throw new Exception('PLG_FINANCE_BOOKING_FINAL');
        }
        if ($entry !== null && $entry->isConnected()) {
            throw new Exception('PLG_FINANCE_BOOKING_CONNECTED');
        }
        $accounts = array_map(SecurityUtils::encodeHTML(...), array_column($this->getBookableAccounts($entry->accountId ?? 0), 'name', 'uuid'));
        if ($accounts === array()) {
            throw new Exception($this->isManager ? 'PLG_FINANCE_BOOKING_NO_ACCOUNT' : 'SYS_NO_RIGHTS');
        }
        if ($template !== null) {
            $accounts = array_intersect_key($accounts, array($template->accountUuid => ''));
        }
        $isDraft = $template === null && ($entry === null || $entry->status === CashEntry::DRAFT);
        $sign = $entry !== null && $entry->cents > 0 ? 1 : -1;
        $amount = static fn (int $cents): string => Decimal::format($sign * $cents / 100, $gL10n->getLanguage());
        $centers = $this->getOptions(CashLabel::CENTER, $entry);
        $categories = $this->getOptions(CashLabel::CATEGORY, $entry);

        $page = $this->createPage('adm_finance_cash_entry_edit', $gL10n->get($uuid === '' ? 'PLG_FINANCE_BOOKING_ADD' : 'PLG_FINANCE_BOOKING_EDIT'));
        $form = new FormPresenter('adm_finance_cash_entry_form', 'finance.cash.entry.edit.tpl', $template === null ? $this->url('cash_entry_save', array('uuid' => $uuid)) : $this->url('cash_statement_book_save', array('uuid' => $movementUuid)), $page);
        // sending the form twice must not book twice
        $form->addInput('new_uuid', '', $uuid === '' ? (string)Uuid::uuid4() : '', array('property' => FormPresenter::FIELD_HIDDEN));
        $form->addSelectBox('account', $gL10n->get('PLG_FINANCE_CASH_ACCOUNT'), $accounts, array('defaultValue' => $entry->accountUuid ?? (isset($accounts[$accountUuid]) ? $accountUuid : array_key_first($accounts)), 'showContextDependentFirstEntry' => false, 'property' => FormPresenter::FIELD_REQUIRED));
        $form->addSelectBox('direction', $gL10n->get('PLG_FINANCE_BOOKING_DIRECTION'), array('out' => $gL10n->get('PLG_FINANCE_LABEL_EXPENSE'), 'in' => $gL10n->get('PLG_FINANCE_LABEL_INCOME')), array('defaultValue' => $sign === 1 ? 'in' : 'out', 'showContextDependentFirstEntry' => false, 'property' => FormPresenter::FIELD_REQUIRED));
        $form->addInput('amount', $gL10n->get('PLG_FINANCE_EXPORT_AMOUNT'), $entry === null ? '' : $amount($entry->cents), array('maxLength' => 20, 'property' => FormPresenter::FIELD_REQUIRED));
        $form->addInput('date', $gL10n->get('SYS_DATE'), $entry->date ?? DATE_NOW, array('type' => 'date', 'maxDate' => DATE_NOW, 'property' => FormPresenter::FIELD_REQUIRED));
        $form->addInput('partner', $gL10n->get('PLG_FINANCE_BOOKING_PARTNER'), SecurityUtils::encodeHTML($entry->partner ?? ''), array('maxLength' => 200, 'helpTextId' => 'PLG_FINANCE_BOOKING_PARTNER_DESC'));
        $form->addInput('purpose', $gL10n->get('PLG_FINANCE_BOOKING_PURPOSE'), SecurityUtils::encodeHTML($entry->purpose ?? ''), array('maxLength' => 500));
        $lines = $entry->lines ?? array();
        for ($number = 1; $number <= CashEntryService::MAXIMUM_LINES; ++$number) {
            $line = $lines[$number - 1] ?? null;
            $form->addInput('line_amount_' . $number, $gL10n->get('PLG_FINANCE_BOOKING_LINE_AMOUNT'), $line === null || count($lines) === 1 ? '' : $amount($line->cents), array('maxLength' => 20));
            $form->addSelectBox('line_category_' . $number, $gL10n->get('PLG_FINANCE_CATEGORY'), $categories, array('defaultValue' => $line->category ?? ''));
            $form->addSelectBox('line_center_' . $number, $gL10n->get('PLG_FINANCE_CENTER'), $centers, array('defaultValue' => $line->center ?? ($entry === null && $number === 1 ? $centerUuid : '')));
            $form->addInput('line_text_' . $number, $gL10n->get('PLG_FINANCE_BOOKING_LINE_TEXT'), SecurityUtils::encodeHTML($line->text ?? ''), array('maxLength' => 200));
        }
        $form->addInput('no_receipt', $gL10n->get('PLG_FINANCE_BOOKING_NO_RECEIPT'), SecurityUtils::encodeHTML($entry->noReceipt ?? ''), array('maxLength' => 200, 'helpTextId' => 'PLG_FINANCE_BOOKING_NO_RECEIPT_DESC'));
        if ($isDraft) {
            $form->addCheckbox('book', $gL10n->get('PLG_FINANCE_BOOKING_BOOK_NOW'), $entry === null, array('helpTextId' => $this->entries->isFinalAtOnce ? 'PLG_FINANCE_BOOKING_BOOK_FINAL_DESC' : 'PLG_FINANCE_BOOKING_BOOK_MONTH_DESC'));
        }
        $form->addSubmitButton('adm_button_save', $gL10n->get('SYS_SAVE'), array('icon' => 'bi-check-lg', 'class' => 'offset-sm-3'));
        $this->prepareUpload($page);
        $page->assignSmartyVariable('numbers', range(1, CashEntryService::MAXIMUM_LINES));
        $page->assignSmartyVariable('withCenters', count($centers) > 0);
        $page->assignSmartyVariable('isDraft', $isDraft);
        $page->addJavascript('
            let financeLines = ' . max(1, count($lines)) . ';
            function financeShowLines() {
                for (let number = 1; number <= ' . CashEntryService::MAXIMUM_LINES . '; ++number) {
                    $("#adm_finance_line_" + number).toggle(number <= financeLines);
                }
                $("#line_amount_1_group, #line_text_1_group, #adm_finance_split_hint").toggle(financeLines > 1);
                $("#adm_finance_split").toggle(financeLines < ' . CashEntryService::MAXIMUM_LINES . ');
            }
            $("#adm_finance_split").on("click", function() {
                ++financeLines;
                financeShowLines();
                $("#line_amount_" + financeLines).trigger("focus");
            });
            financeShowLines();' . ($entry !== null || !isset($centers[$centerUuid]) ? '' : '
            // an additional part gets the cost center when it is used, because an empty part is ignored
            $("[id^=line_category_]").on("change", function() {
                const center = $("#" + this.id.replace("category", "center"));
                if (this.value !== "" && center.val() === "") {
                    center.val(' . json_encode($centerUuid) . ');
                }
            });'), true);
        $form->addToHtmlPage();
        $GLOBALS['gCurrentSession']->addFormObject($form);

        return $page;
    }

    /**
     * Create the page on which an entry is cancelled.
     * @param string $uuid UUID of the entry.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createCancellation(string $uuid): PagePresenter
    {
        global $gL10n;

        $entry = $this->entries->get($uuid);
        $page = $this->createPage('adm_finance_cash_entry_cancel', $gL10n->get('PLG_FINANCE_BOOKING_CANCEL'));
        $form = new FormPresenter('adm_finance_cash_entry_cancel_form', 'finance.simple.form.tpl', $this->url('cash_entry_cancel_save', array('uuid' => $uuid)), $page);
        $form->addInput('reason', $gL10n->get('PLG_FINANCE_BOOKING_REASON'), '', array('maxLength' => CashEntryService::REASON_LENGTH, 'property' => FormPresenter::FIELD_REQUIRED));
        $elements = array('reason' => 'input');
        if (!$entry->isConnected()) {
            $form->addCheckbox('copy', $gL10n->get('PLG_FINANCE_BOOKING_COPY'), true, array('helpTextId' => 'PLG_FINANCE_BOOKING_COPY_DESC'));
            $elements['copy'] = 'checkbox';
        }
        $description = $this->describe($entry);

        return $this->finishForm($page, $form, $elements, $description['title'] . ' · ' . $description['amount'], $gL10n->get($this->entries->isEditable($entry) ? 'PLG_FINANCE_BOOKING_CANCEL_OPEN_DESC' : 'PLG_FINANCE_BOOKING_CANCEL_FINAL_DESC') . ($entry->transfer === '' ? '' : ' ' . $gL10n->get('PLG_FINANCE_TRANSFER_CANCEL_DESC')) . ($entry->payments === 0 ? '' : ' ' . $gL10n->get('PLG_FINANCE_CASH_FEES_CANCEL_DESC')));
    }

    /**
     * Create the page on which money is moved between two accounts.
     * @param string $accountUuid UUID of the account that is chosen first.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createTransfer(string $accountUuid): PagePresenter
    {
        global $gL10n;

        $accounts = array_map(SecurityUtils::encodeHTML(...), array_column($this->getBookableAccounts(), 'name', 'uuid'));
        if (count($accounts) < 2) {
            throw new Exception('PLG_FINANCE_TRANSFER_NO_ACCOUNTS');
        }
        $page = $this->createPage('adm_finance_cash_transfer', $gL10n->get('PLG_FINANCE_TRANSFER'));
        $form = new FormPresenter('adm_finance_cash_transfer_form', 'finance.simple.form.tpl', $this->url('cash_entry_transfer_save'), $page);
        $form->addInput('new_uuid', '', (string)Uuid::uuid4(), array('property' => FormPresenter::FIELD_HIDDEN));
        $form->addSelectBox('from', $gL10n->get('PLG_FINANCE_TRANSFER_FROM'), $accounts, array('defaultValue' => isset($accounts[$accountUuid]) ? $accountUuid : '', 'property' => FormPresenter::FIELD_REQUIRED));
        $form->addSelectBox('to', $gL10n->get('PLG_FINANCE_TRANSFER_TO'), $accounts, array('property' => FormPresenter::FIELD_REQUIRED));
        $form->addInput('amount', $gL10n->get('PLG_FINANCE_EXPORT_AMOUNT'), '', array('maxLength' => 20, 'property' => FormPresenter::FIELD_REQUIRED));
        $form->addInput('date', $gL10n->get('SYS_DATE'), DATE_NOW, array('type' => 'date', 'maxDate' => DATE_NOW, 'property' => FormPresenter::FIELD_REQUIRED));
        $form->addInput('date_to', $gL10n->get('PLG_FINANCE_TRANSFER_ARRIVAL'), '', array('type' => 'date', 'maxDate' => DATE_NOW, 'helpTextId' => 'PLG_FINANCE_TRANSFER_ARRIVAL_DESC'));
        $form->addInput('purpose', $gL10n->get('PLG_FINANCE_BOOKING_PURPOSE'), '', array('maxLength' => 500));

        return $this->finishForm($page, $form, array('new_uuid' => 'input', 'from' => 'select', 'to' => 'select', 'amount' => 'input', 'date' => 'input', 'date_to' => 'input', 'purpose' => 'input'), $gL10n->get('PLG_FINANCE_TRANSFER'));
    }

    /**
     * Create the page on which the money in a cash box is counted.
     * @param string $accountUuid UUID of the cash box, otherwise the first one is used.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createCount(string $accountUuid): PagePresenter
    {
        global $gL10n;

        $boxes = array_column(self::onlyCash($this->getBookableAccounts()), null, 'uuid');
        $account = $boxes[$accountUuid] ?? reset($boxes);
        if ($account === false) {
            throw new Exception('PLG_FINANCE_COUNT_NO_ACCOUNT');
        }
        $expected = $this->entries->getBalance($account);
        $page = $this->createPage('adm_finance_cash_count', $gL10n->get('PLG_FINANCE_COUNT'));
        $form = new FormPresenter('adm_finance_cash_count_form', 'finance.cash.count.tpl', $this->url('cash_entry_count_save', array('uuid' => $account->uuid)), $page);
        $form->addInput('expected', '', (string)$expected, array('property' => FormPresenter::FIELD_HIDDEN));
        $form->addInput('amount', $gL10n->get('PLG_FINANCE_COUNT_AMOUNT'), '', array('maxLength' => 20, 'property' => FormPresenter::FIELD_REQUIRED));
        $form->addSelectBox('category', $gL10n->get('PLG_FINANCE_CATEGORY'), $this->getOptions(CashLabel::CATEGORY, null), array('helpTextId' => 'PLG_FINANCE_COUNT_CATEGORY_DESC'));
        $elements = array('expected' => 'input', 'amount' => 'input', 'category' => 'select');
        $centers = $this->getOptions(CashLabel::CENTER, null);
        if ($centers !== array()) {
            $form->addSelectBox('center', $gL10n->get('PLG_FINANCE_CENTER'), $centers);
            $elements['center'] = 'select';
        }
        $form->addInput('note', $gL10n->get('PLG_FINANCE_PAYMENT_NOTE'), '', array('maxLength' => 200));
        $page->assignSmartyVariable('boxes', count($boxes) < 2 ? array() : array_map(fn (CashAccount $box): array => array('name' => $box->name, 'url' => $this->url('cash_entry_count', array('account' => $box->uuid)), 'isActive' => $box->uuid === $account->uuid), $boxes));
        $page->assignSmartyVariable('expected', self::money($expected));
        $page->assignSmartyVariable('coins', array_map(static fn (int $cents): array => array('cents' => $cents, 'name' => self::money($cents)), array(20000, 10000, 5000, 2000, 1000, 500, 200, 100, 50, 20, 10, 5, 2, 1)));
        $page->assignSmartyVariable('counts', array_map(fn (array $count): array => array(
            'time' => self::formatTime($count['time']), 'user' => $count['user'], 'note' => $count['note'], 'counted' => self::money($count['counted']),
            'difference' => $count['counted'] === $count['expected'] ? '' : self::money($count['counted'] - $count['expected']),
            'url' => $count['entry'] === '' ? '' : $this->url('cash_entry', array('uuid' => $count['entry']))
        ), array_slice($this->entries->getCounts($account), 0, 12)));
        $page->addJavascript('
            $("#adm_finance_coins input").on("input", function() {
                let cents = 0;
                $("#adm_finance_coins input").each(function() {
                    cents += Math.max(0, Math.round(Number(this.value))) * Number(this.dataset.cents);
                });
                $("#amount").val((cents / 100).toFixed(2).replace(".", ' . json_encode(substr(Decimal::format(0.5, $gL10n->getLanguage()), 1, 1)) . '));
            });', true);

        return $this->finishForm($page, $form, $elements + array('note' => 'input'), $account->name);
    }

    /**
     * Create the page on which months are closed and the checksums are checked.
     * @param FinancialYear $year The financial year to check.
     * @param CashYearService $years Closes years.
     * @param bool $isAudited True if the audit of the year is completed.
     * @param CashReopenService $reopening Opens closed months again.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createMonths(FinancialYear $year, CashYearService $years, bool $isAudited, CashReopenService $reopening): PagePresenter
    {
        global $gL10n, $gCurrentSession;

        $closed = $this->entries->getClosedUntil();
        $days = array_map(static fn (CashAccount $account): string => $account->openingDate, $this->getAccounts());
        $lastMonth = (new DateTimeImmutable(substr(DATE_NOW, 0, 7) . '-01'))->modify('-1 day')->format('Y-m-d');
        $first = $closed !== '' ? $this->entries->getFirstOpenDay() : ($days === array() ? DATE_NOW : min($days));
        $check = $this->entries->check($year->year);

        $page = $this->createPage('adm_finance_cash_months', $gL10n->get('PLG_FINANCE_CLOSE'));
        $page->assignSmartyVariable('closed', $closed === '' ? '' : PaymentPresenter::formatDate($closed));
        $page->assignSmartyVariable('months', array_slice(FinancialYear::getMonthsBetween($first, $lastMonth), 0, self::MAXIMUM_MONTHS, true));
        $page->assignSmartyVariable('urlClose', $this->url('cash_months_close'));
        $lock = $reopening->getLock();
        // the first day of a closed month that nothing depends on, the latest month is offered first
        $openable = max($days === array() ? DATE_NOW : min($days), $lock['end'] === '' ? '' : (new DateTimeImmutable($lock['end']))->modify('+1 day')->format('Y-m-d'));
        $page->assignSmartyVariable('isAdministrator', $reopening->isAdministrator);
        $page->assignSmartyVariable('closedMonths', array_slice(array_reverse(FinancialYear::getMonthsBetween($openable, $closed), true), 0, self::MAXIMUM_MONTHS, true));
        $page->assignSmartyVariable('lock', $lock['reason'] === '' ? '' : $gL10n->get('PLG_FINANCE_REOPEN_LOCKED', array(PaymentPresenter::formatDate($lock['end']))) . ' ' . $gL10n->get($lock['reason']));
        $page->assignSmartyVariable('reasonLength', CashEntryService::REASON_LENGTH);
        $page->assignSmartyVariable('urlReopen', $this->url('cash_months_reopen'));
        $page->assignSmartyVariable('reopenings', array_map(static fn (array $event): array => array(
            'text' => $gL10n->get('PLG_FINANCE_REOPEN_LOG', array(PaymentPresenter::formatDate($event['from']), self::formatTime($event['time']), $event['user'])),
            'reason' => $event['reason']
        ), $reopening->getHistory()));
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->assignSmartyVariable('year', $year->year);
        $page->assignSmartyVariable('yearName', $year->getName());
        $page->assignSmartyVariable('urlPrevious', $this->url('cash_months', array('year' => $year->year - 1)));
        $page->assignSmartyVariable('urlNext', $this->url('cash_months', array('year' => $year->year + 1)));
        $page->assignSmartyVariable('count', $check['count']);
        $page->assignSmartyVariable('hash', $check['hash']);
        $differences = array_map(static fn (string $name): string => $gL10n->get('PLG_FINANCE_CASH_YEAR_DIFFERENT', array($name)), $years->getDifferences($year));
        $page->assignSmartyVariable('problems', array_merge(array_map(static fn (array $problem): string => $gL10n->get(...$problem), $check['problems']), $differences));
        $closing = $years->get($year->year);
        $isReady = $closing === null && $closed >= $year->getEnd();
        $page->assignSmartyVariable('closing', $closing === null ? null : array('time' => self::formatTime($closing['time'])) + $closing);
        $page->assignSmartyVariable('isYearReady', $isReady);
        $page->assignSmartyVariable('isAudited', $isAudited);
        $page->assignSmartyVariable('accounts', CashAuditPresenter::formatBalances($closing['accounts'] ?? ($isReady ? $years->getBalances($year) : array())));
        $page->assignSmartyVariable('transits', array_map(self::money(...), $isReady ? $years->getTransits($year) : array()));
        $page->assignSmartyVariable('urlPackage', $this->url('cash_months_package', array('year' => $year->year)));
        $page->assignSmartyVariable('passwordLength', CashPackageService::PASSWORD_LENGTH);
        $page->assignSmartyVariable('urlHandover', $this->url('cash_handover'));
        $page->assignSmartyVariable('urlYear', $this->url('cash_months_year', array('year' => $year->year)));
        $page->addTemplateFile('finance.cash.months.tpl');

        return $page;
    }

    /**
     * @return array<int,CashAccount> Returns the accounts that the user may see.
     * @throws Exception
     */
    private function getAccounts(): array
    {
        return array_intersect_key($this->accounts->getAll(), $this->entries->rights);
    }

    /**
     * @param int $keptId ID of an account that is returned even if it is hidden.
     * @return array<int,CashAccount> Returns the accounts in which the user may book now.
     * @throws Exception
     */
    private function getBookableAccounts(int $keptId = 0): array
    {
        return array_filter($this->getAccounts(), fn (CashAccount $account): bool => $this->entries->rights[$account->id] && (!$account->isHidden || $account->id === $keptId));
    }

    /**
     * @param array<int,CashAccount> $accounts Accounts.
     * @return array<int,CashAccount> Returns the cash boxes.
     */
    private static function onlyCash(array $accounts): array
    {
        return array_filter($accounts, static fn (CashAccount $account): bool => $account->kind === CashAccount::CASH);
    }

    /**
     * @param string $type CashLabel::CENTER or CashLabel::CATEGORY.
     * @param CashEntry|null $entry The entry that is edited. It keeps labels that are hidden now.
     * @return array<string,string> Returns the names by UUID.
     * @throws Exception
     */
    private function getOptions(string $type, ?CashEntry $entry): array
    {
        global $gL10n;

        $used = array_merge(array_column($entry->lines ?? array(), 'center'), array_column($entry->lines ?? array(), 'category'));
        $options = array();
        foreach ($this->labels->getAll($type) as $uuid => $label) {
            if (!$label->isHidden || in_array($uuid, $used, true)) {
                $options[$uuid] = SecurityUtils::encodeHTML($label->name) . ' (' . $gL10n->get(CashLabel::KINDS[$type][$label->kind]) . ')';
            }
        }

        return $options;
    }

    /**
     * @param CashEntry $entry An entry.
     * @return array<string,mixed> Returns what the lists and the page of the entry show.
     * @throws Exception
     */
    public function describe(CashEntry $entry): array
    {
        global $gL10n;

        $badge = match (true) {
            $entry->status === CashEntry::DRAFT => 'PLG_FINANCE_BOOKING_DRAFT',
            $entry->status === CashEntry::VOIDED => 'PLG_FINANCE_BOOKING_VOID',
            $entry->cancelledBy !== '' => 'PLG_FINANCE_BOOKING_CANCELLED',
            $entry->cancels !== '' => 'PLG_FINANCE_BOOKING_CANCELLATION',
            !$entry->isFinal() => 'PLG_FINANCE_BOOKING_OPEN',
            default => ''
        };

        return array(
            'url' => $this->url('cash_entry', array('uuid' => $entry->uuid)),
            'title' => $entry->number === 0 ? $gL10n->get('PLG_FINANCE_BOOKING_DRAFT') : $gL10n->get('PLG_FINANCE_BOOKING_NUMBER', array((string)$entry->number, (string)$entry->year)),
            'receiptNumbers' => $entry->getReceiptNumbers(),
            'date' => PaymentPresenter::formatDate($entry->date),
            'amount' => self::money($entry->cents),
            'isNegative' => $entry->cents < 0,
            'isInvalid' => $entry->status === CashEntry::VOIDED,
            'name' => $entry->partner !== '' ? $entry->partner : $entry->purpose,
            'purpose' => $entry->partner !== '' ? $entry->purpose : '',
            'account' => $this->accounts->getAll()[$entry->accountId]->name,
            'labels' => $entry->transfer !== '' ? $gL10n->get('PLG_FINANCE_TRANSFER') : implode(' · ', array_unique(array_filter(array_map(fn (CashLine $line): string => $line->category === '' ? '' : $this->labels->get($line->category)->name, $entry->lines)))),
            'badge' => $badge === '' ? '' : $gL10n->get($badge),
            'isDraft' => $entry->status === CashEntry::DRAFT,
            'receipts' => count($entry->receipts),
            'lacksReceipt' => $entry->lacksReceipt(),
            'booked' => $entry->number === 0 ? '' : $gL10n->get('PLG_FINANCE_BOOKING_BOOKED_BY', array($entry->bookedBy, self::formatTime($entry->bookedAt)))
        );
    }

    /**
     * @param CashLine $line A part of an entry.
     * @return string Returns its category, cost center and text.
     * @throws Exception
     */
    private function describeLine(CashLine $line): string
    {
        return implode(' · ', array_filter(array(
            $line->number,
            $line->category === '' ? '' : $this->labels->get($line->category)->name,
            $line->center === '' ? '' : $this->labels->get($line->center)->name,
            $line->text
        ), static fn (string $text): bool => $text !== ''));
    }

    /**
     * @param int $cents An amount in cents.
     * @return string Returns it with the currency.
     */
    private static function money(int $cents): string
    {
        return Money::format($cents / 100);
    }

    /**
     * The log keeps values independent of the language.
     * @param array<string,array{string,string}> $changes The old and new values by the ID of the text that names them.
     * @return array<string,array{string,string}> Returns them in the notation of the user.
     */
    private static function formatChanges(array $changes): array
    {
        global $gL10n;

        foreach ($changes as $name => $values) {
            $changes[$name] = match ($name) {
                'SYS_DATE' => array_map(PaymentPresenter::formatDate(...), $values),
                'PLG_FINANCE_EXPORT_AMOUNT', 'PLG_FINANCE_BOOKING_LINES' => preg_replace_callback('/(?<=^|; )-?\d+\.\d\d(?=$|[,;])/', static fn (array $match): string => Decimal::format((float)$match[0], $gL10n->getLanguage()), $values),
                default => $values
            };
        }

        return $changes;
    }

    /**
     * @param string $time A point in time from the database.
     * @return string Returns it in the notation of the organization.
     */
    public static function formatTime(string $time): string
    {
        global $gSettingsManager;

        return (new DateTimeImmutable($time))->format($gSettingsManager->getString('system_date') . ' ' . $gSettingsManager->getString('system_time'));
    }
}
