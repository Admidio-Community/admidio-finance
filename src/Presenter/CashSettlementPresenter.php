<?php
/**
 ***********************************************************************************************
 * Pages of the settlements of sub-organizations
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
use AdmidioPlugin\Finance\CashBook\CashAccount;
use AdmidioPlugin\Finance\CashBook\CashEntry;
use AdmidioPlugin\Finance\CashBook\CashLabel;
use AdmidioPlugin\Finance\CashBook\CashReceipt;
use AdmidioPlugin\Finance\CashBook\Settlement;
use AdmidioPlugin\Finance\Module;
use AdmidioPlugin\Finance\Service\CashAccountService;
use AdmidioPlugin\Finance\Service\CashLabelService;
use AdmidioPlugin\Finance\Service\CashSettlementService;

/**
 * The sub-organization reports, the parent organization checks and books.
 */
final class CashSettlementPresenter
{
    use PluginPages;

    /** Text and color of each status. */
    private const STATUS = array(
        Settlement::OPEN => array('PLG_FINANCE_SETTLEMENT_OPEN', 'text-bg-warning'),
        Settlement::CONFIRMED => array('PLG_FINANCE_SETTLEMENT_CONFIRMED', 'text-bg-success'),
        Settlement::RETURNED => array('PLG_FINANCE_SETTLEMENT_RETURNED', 'text-bg-danger')
    );

    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param array<int,string> $names Names of the sub-organizations by ID.
     */
    public function __construct(private readonly Plugin $plugin, private readonly array $names)
    {
    }

    /**
     * @param Settlement $settlement A settlement.
     * @return string Returns its period.
     */
    public static function getPeriod(Settlement $settlement): string
    {
        return PaymentPresenter::formatDate($settlement->begin) . ' – ' . PaymentPresenter::formatDate($settlement->end);
    }

    /**
     * @param array<int,Settlement> $settlements The settlements, the latest first.
     * @param array{string,string}|null $period What the sub-organization can report now.
     * @param bool $isParent True for the page of the parent organization.
     * @param bool $withDetails True if the parent organization sees the single entries of this sub-organization.
     * @param bool $withTax True if the parent organization uses value added tax and the sub-organization has to separate the rates.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createList(array $settlements, ?array $period, bool $isParent, bool $withDetails, bool $withTax): PagePresenter
    {
        global $gCurrentSession, $gL10n;

        $page = $this->createPage('adm_finance_settlements', $gL10n->get('PLG_FINANCE_SETTLEMENTS'));
        $page->assignSmartyVariable('isParent', $isParent);
        $page->assignSmartyVariable('withDetails', $withDetails);
        $page->assignSmartyVariable('withTax', $withTax);
        $page->assignSmartyVariable('period', $period === null ? null : array_map(PaymentPresenter::formatDate(...), $period));
        $page->assignSmartyVariable('settlements', array_map($this->describe(...), $settlements));
        $page->assignSmartyVariable('urlSubmit', $this->url('cash_settlement_submit'));
        $page->assignSmartyVariable('urlMonths', $this->url('cash_months'));
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->addTemplateFile('finance.cash.settlements.tpl');

        return $page;
    }

    /**
     * @param Settlement $settlement The settlement.
     * @param array<int,CashEntry>|null $entries The entries behind it, null if only the sums are shown.
     * @param CashAccountService|null $accounts The accounts of the parent organization, null if there is nothing to decide.
     * @param CashLabelService $labels The categories of the current organization.
     * @param int $accountId ID of the account that was used the last time.
     * @param string $centerUuid UUID of the cost center that is suggested for this sub-organization, empty for the one of the fees.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createSettlement(Settlement $settlement, ?array $entries, ?CashAccountService $accounts, CashLabelService $labels, int $accountId, string $centerUuid): PagePresenter
    {
        global $gCurrentSession, $gL10n;

        $money = static fn (int $cents): string => Money::format($cents / 100);
        $sums = $settlement->getSums();
        $page = $this->createPage('adm_finance_settlement', $gL10n->get('PLG_FINANCE_SETTLEMENT') . ' ' . self::getPeriod($settlement));
        $page->assignSmartyVariable('settlement', $this->describe($settlement) + array('opening' => $money($sums['opening']), 'closing' => $money($sums['closing']), 'count' => $sums['count'], 'hash' => $settlement->hash));
        $page->assignSmartyVariable('categories', array_map(static fn (array $category): array => array('name' => $category['name'], 'amounts' => implode(' / ', array_map($money, array_filter(array($category['in'], $category['out']))))), $sums['categories']));
        $page->assignSmartyVariable('entries', $entries === null ? null : array_map(fn (CashEntry $entry): array => array(
            'date' => PaymentPresenter::formatDate($entry->date),
            'number' => $entry->number,
            'partner' => $entry->partner,
            'purpose' => $entry->purpose,
            'amount' => $money($entry->cents),
            'receipts' => array_map(fn (CashReceipt $receipt): array => array('name' => $receipt->name, 'url' => $this->url('cash_settlement_receipt', array('uuid' => $settlement->uuid, 'entry' => $entry->uuid, 'receipt' => $receipt->uuid))), $entry->receipts)
        ), $entries));
        $page->assignSmartyVariable('isReturnable', $accounts !== null);
        $page->assignSmartyVariable('urlReturn', $this->url('cash_settlement_return', array('uuid' => $settlement->uuid)));
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->addHtmlByTemplate('finance.cash.settlement.tpl');
        if ($accounts === null) {
            return $page;
        }

        $names = array();
        foreach ($accounts->getAll() as $account) {
            if ($account->kind === CashAccount::CASH && !$account->isHidden) {
                $names[$account->uuid] = SecurityUtils::encodeHTML($account->name);
            }
        }
        $form = new FormPresenter('adm_finance_settlement_form', 'finance.simple.form.tpl', $this->url('cash_settlement_save', array('uuid' => $settlement->uuid)), $page);
        $form->addSelectBox('account', $gL10n->get('PLG_FINANCE_SETTLEMENT_ACCOUNT'), $names, array('defaultValue' => $accounts->getAll()[$accountId]->uuid ?? '', 'property' => FormPresenter::FIELD_REQUIRED, 'helpTextId' => 'PLG_FINANCE_SETTLEMENT_ACCOUNT_DESC'));
        $elements = array('account' => 'select');
        $centers = array_map(static fn (CashLabel $label): string => SecurityUtils::encodeHTML($label->name), $labels->getAll(CashLabel::CENTER, false));
        if ($centers !== array()) {
            $form->addSelectBox('center', $gL10n->get('PLG_FINANCE_CENTER'), $centers, array('defaultValue' => $centerUuid !== '' ? $centerUuid : $labels->getDefault(CashLabel::CENTER)->uuid ?? '', 'property' => FormPresenter::FIELD_REQUIRED));
            $elements['center'] = 'select';
        }
        $categories = $labels->getAll(CashLabel::CATEGORY, false);
        $options = array_map(static fn (CashLabel $label): string => $label->name, $categories);
        $withTax = $this->plugin->getSettingValues()[Module::CashTax->value];
        $texts = array_map(static fn (CashLabel $label): string => SecurityUtils::encodeHTML($label->name) . ($withTax && $label->tax > 0 ? ' · ' . CashLabelPresenter::formatRate($label->tax) . ' %' : ''), $categories);
        foreach ($sums['categories'] as $index => $category) {
            // the same name usually means the same thing
            $form->addSelectBox('category_' . $index, SecurityUtils::encodeHTML($category['name']) . ' (' . $money($category['in'] + $category['out']) . ')', array(CashSettlementService::BOOKED => $gL10n->get('PLG_FINANCE_SETTLEMENT_BOOKED')) + $texts, array(
                'defaultValue' => (string)array_search(mb_strtolower($category['name']), array_map(mb_strtolower(...), $options), true), 'property' => FormPresenter::FIELD_REQUIRED
            ));
            $elements['category_' . $index] = 'select';
        }
        if ($withTax) {
            $elements['taxes'] = 'taxes';
            $this->addTaxes($page, $sums['categories'], $categories);
        }

        return $this->finishForm($page, $form, $elements, $gL10n->get('PLG_FINANCE_SETTLEMENT_CONFIRM'), $names === array() ? $gL10n->get('PLG_FINANCE_SETTLEMENT_NO_ACCOUNT') : '');
    }

    /**
     * Show the tax that is part of the sums as soon as the categories are selected, calculated like in TaxReport.
     * @param PagePresenter $page The page.
     * @param array<int,array{name:string,kind:string,in:int,out:int}> $sums The sums of the settlement.
     * @param array<string,CashLabel> $categories The categories of the parent organization by UUID.
     * @return void
     * @throws Exception
     */
    private function addTaxes(PagePresenter $page, array $sums, array $categories): void
    {
        global $gL10n, $gSettingsManager;

        $rates = array();
        foreach ($categories as $uuid => $category) {
            if ($category->tax > 0 && $category->kind !== CashLabel::TRANSIT) {
                $isIncome = $category->kind === 'income';
                $rates[$uuid] = array('rate' => $category->tax, 'sign' => $isIncome ? 1 : -1, 'text' => $gL10n->get($isIncome ? 'PLG_FINANCE_TAX_INCOME' : 'PLG_FINANCE_TAX_EXPENSE') . ', ' . CashLabelPresenter::formatRate($category->tax) . ' %');
            }
        }
        $json = static fn (mixed $value): string => (string)json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR);
        $page->addJavascript('
            const rates = ' . $json((object)$rates) . ', cents = ' . $json(array_map(static fn (array $sum): int => $sum['in'] + $sum['out'], $sums)) . ';
            const format = new Intl.NumberFormat(' . $json($gL10n->getLanguageIsoCode()) . ', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            const financeShowTaxes = function() {
                const sums = {};
                cents.forEach(function(value, index) {
                    const category = rates[$("#category_" + index).val()];
                    if (category) {
                        sums[category.text] ??= {rate: category.rate, cents: 0};
                        sums[category.text].cents += category.sign * value;
                    }
                });
                const rows = Object.keys(sums).sort((a, b) => sums[b].rate - sums[a].rate || a.localeCompare(b)).map(function(text) {
                    const sum = sums[text], tax = Math.sign(sum.cents) * Math.round(Math.abs(sum.cents) * sum.rate / (100 + sum.rate));
                    return $("<div>", {class: "d-flex justify-content-between gap-3 border-top py-1"}).append(
                        $("<span>", {class: "text-break", text: text}),
                        $("<span>", {class: "text-nowrap", text: format.format(tax / 100) + " " + ' . $json($gSettingsManager->getString('system_currency')) . '})
                    );
                });
                $("#adm_finance_taxes").empty().append(rows.length > 0 ? rows : $("<div>", {class: "text-body-secondary", text: ' . $json($gL10n->get('PLG_FINANCE_SETTLEMENT_NO_TAX')) . '}));
            };
            $("[id^=category_]").on("change", financeShowTaxes);
            financeShowTaxes();', true);
    }

    /**
     * @param Settlement $settlement A settlement.
     * @return array<string,string> Returns the texts for the templates.
     * @throws Exception
     */
    private function describe(Settlement $settlement): array
    {
        global $gL10n;

        [$status, $color] = self::STATUS[$settlement->status];

        return array(
            'name' => $this->names[$settlement->organizationId] ?? '',
            'period' => self::getPeriod($settlement),
            'status' => $gL10n->get($status),
            'color' => $color,
            'reason' => $settlement->reason,
            'reported' => $gL10n->get('PLG_FINANCE_SETTLEMENT_REPORTED', array(PaymentPresenter::formatDate(substr($settlement->time, 0, 10)), $settlement->user)),
            'decided' => $settlement->decidedAt === '' ? '' : $gL10n->get($settlement->status === Settlement::CONFIRMED ? 'PLG_FINANCE_SETTLEMENT_CONFIRMED_BY' : 'PLG_FINANCE_SETTLEMENT_RETURNED_BY', array(PaymentPresenter::formatDate(substr($settlement->decidedAt, 0, 10)), $settlement->decidedBy)),
            'closing' => Money::format($settlement->getSums()['closing'] / 100),
            'url' => $this->url('cash_settlement', array('uuid' => $settlement->uuid))
        );
    }
}
