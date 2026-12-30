<?php
/**
 ***********************************************************************************************
 * Pages for payments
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
use AdmidioPlugin\Finance\Billing\StoredFee;
use AdmidioPlugin\Finance\Calculation\Decimal;
use AdmidioPlugin\Finance\Service\BillingService;
use AdmidioPlugin\Finance\Service\CashFeeService;
use AdmidioPlugin\Finance\Service\MemberService;
use AdmidioPlugin\Finance\Service\PaymentService;
use AdmidioPlugin\Finance\Service\RetentionService;
use AdmidioPlugin\Finance\Service\YearService;
use DateTimeImmutable;

/**
 * Builds the page with the payments of a fee, the page to record many payments at once and the page with the
 * fees whose retention period is over.
 */
final class PaymentPresenter
{
    use PluginPages;

    /** Number of fees that are shown at once. PHP accepts only a limited number of fields in a form. */
    private const MAX_ROWS = 300;

    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param BillingService $billing The stored fees of the current organization.
     * @param PaymentService $payments The payments of the current organization.
     * @param YearService $years The closed years.
     * @param MemberService $members For the names.
     * @param CashFeeService|null $cash The connection with the cash book, null if the club does not use it.
     */
    public function __construct(private readonly Plugin $plugin, private readonly BillingService $billing, private readonly PaymentService $payments, private readonly YearService $years, private readonly MemberService $members, private readonly ?CashFeeService $cash = null)
    {
    }

    /**
     * Create the page with the payments of a fee and the form for a new one.
     * @param string $uuid UUID of the fee.
     * @param bool $isDeleted Whether a payment has just been deleted.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createForm(string $uuid, bool $isDeleted = false): PagePresenter
    {
        global $gL10n, $gCurrentSession, $gSettingsManager;

        $fee = $this->billing->getFee($uuid);
        $payments = $this->payments->getPayments($fee);
        $names = $this->members->getNames(array_filter(array($fee->payerId, ...array_column($payments, 'userId'))));

        $page = $this->createPage('adm_finance_payment', $gL10n->get('PLG_FINANCE_PAYMENTS'));
        $form = new FormPresenter('adm_finance_payment_form', 'finance.payment.tpl', $this->url('payment_save', array('uuid' => $fee->uuid)), $page);
        $kinds = array(PaymentService::PAYMENT => $gL10n->get('PLG_FINANCE_PAYMENT_KIND_PAYMENT'));
        if ($fee->paid > 0) {
            $kinds[PaymentService::RETURN] = $gL10n->get('PLG_FINANCE_PAYMENT_KIND_RETURN');
        }
        $form->addInput('paid', 'paid', (string)Decimal::cents($fee->paid), array('property' => FormPresenter::FIELD_HIDDEN));
        $form->addSelectBox('kind', $gL10n->get('PLG_FINANCE_PAYMENT_KIND'), $kinds, array('property' => FormPresenter::FIELD_REQUIRED, 'defaultValue' => PaymentService::PAYMENT, 'showContextDependentFirstEntry' => false, 'helpTextId' => 'PLG_FINANCE_PAYMENT_KIND_DESC'));
        $form->addInput('amount', $gL10n->get('PLG_FINANCE_FEE_AMOUNT') . ' (' . $gSettingsManager->getString('system_currency') . ')', $fee->isOpen() ? Decimal::format($fee->getOpen(), $gL10n->getLanguage()) : '', array('property' => FormPresenter::FIELD_REQUIRED, 'maxLength' => 15, 'helpTextId' => 'PLG_FINANCE_PAYMENT_AMOUNT_DESC'));
        $form->addInput('date', $gL10n->get('PLG_FINANCE_PAYMENT_DATE'), DATE_NOW, array('type' => 'date', 'property' => FormPresenter::FIELD_REQUIRED));
        $form->addInput('note', $gL10n->get('PLG_FINANCE_PAYMENT_NOTE'), '', array('maxLength' => PaymentService::NOTE_LENGTH));
        $accounts = $this->getCashAccounts();
        if (count($accounts) > 0) {
            $form->addSelectBox('account', $gL10n->get('PLG_FINANCE_CASH_ACCOUNT'), array_map(SecurityUtils::encodeHTML(...), $accounts), array('defaultValue' => array_key_first($accounts), 'showContextDependentFirstEntry' => false, 'helpTextId' => 'PLG_FINANCE_CASH_FEES_ACCOUNT_DESC'));
        }
        $page->assignSmartyVariable('withAccount', count($accounts) > 0);
        $form->addSubmitButton('adm_button_save', $gL10n->get('PLG_FINANCE_PAYMENT_ADD'), array('icon' => 'bi-check-lg', 'class' => 'offset-sm-3'));

        $page->assignSmartyVariable('payer', BillingPresenter::payerName($fee, $names) . ' · ' . $fee->year);
        $page->assignSmartyVariable('isDeleted', $isDeleted);
        $page->assignSmartyVariable('isClosed', $this->years->isClosed($fee->year));
        $page->assignSmartyVariable('sums', self::describeSums($fee));
        $page->assignSmartyVariable('urlDelete', $this->url('payment_delete'));
        $page->assignSmartyVariable('sessionToken', $gCurrentSession->getCsrfToken());
        $page->assignSmartyVariable('payments', array_map(fn (array $payment): array => array(
            'uuid' => $payment['uuid'],
            'date' => self::formatDate($payment['date']),
            'amount' => Money::format($payment['amount']),
            'isReturn' => $payment['amount'] < 0,
            'note' => $payment['note'],
            'isBooked' => $payment['entry'] !== '',
            'urlEntry' => $payment['entry'] === '' || $this->cash === null ? '' : $this->url('cash_entry', array('uuid' => $payment['entry'])),
            'user' => $names[$payment['userId']] ?? ''
        ), $payments));
        $form->addToHtmlPage();
        $gCurrentSession->addFormObject($form);

        return $page;
    }

    /**
     * Create the page to record that several fees were paid.
     * @param int $year The calendar year.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createSelection(int $year): PagePresenter
    {
        global $gL10n, $gCurrentSession;

        $fees = array_filter($this->billing->getFees($year), static fn (StoredFee $fee): bool => $fee->isOpen() && !$fee->isReserved);
        $rows = $this->describeFees($fees);

        $page = $this->createPage('adm_finance_payments', $gL10n->get('PLG_FINANCE_PAYMENTS_ADD') . ' ' . $year);
        $page->assignSmartyVariable('urlSave', $this->url('payments_save', array('year' => $year)));
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->assignSmartyVariable('accounts', $this->getCashAccounts());
        $page->assignSmartyVariable('today', DATE_NOW);
        $page->assignSmartyVariable('fees', array_slice($rows, 0, self::MAX_ROWS));
        $page->assignSmartyVariable('more', max(0, count($rows) - self::MAX_ROWS));
        $page->addTemplateFile('finance.payments.tpl');

        return $page;
    }

    /**
     * Create the page with the fees whose retention period is over.
     * @param RetentionService $retention The retention period.
     * @param int $deleted Number of fees that have just been deleted.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createRetention(RetentionService $retention, int $deleted = 0): PagePresenter
    {
        global $gL10n, $gCurrentSession;

        $fees = $retention->getExpired();
        $rows = $this->describeFees($fees);

        $page = $this->createPage('adm_finance_retention', $gL10n->get('PLG_FINANCE_RETENTION'));
        $page->assignSmartyVariable('years', $retention->years);
        $page->assignSmartyVariable('deleted', $deleted);
        $page->assignSmartyVariable('fees', $rows);
        $page->assignSmartyVariable('fingerprint', RetentionService::getFingerprint($fees));
        $page->assignSmartyVariable('urlDelete', $this->url('retention_delete'));
        $page->assignSmartyVariable('urlPreferences', ADMIDIO_URL . FOLDER_MODULES . '/preferences.php?panel=' . $this->plugin->id);
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->addTemplateFile('finance.retention.tpl');

        return $page;
    }

    /**
     * @return array<string,string> Returns the accounts for a payment by UUID, the last entry is for booking it later. It is empty if
     *         the cash book is not used or not ready for payments.
     * @throws Exception
     */
    private function getCashAccounts(): array
    {
        global $gL10n;

        return $this->cash?->isReady() ? $this->cash->getAccounts() + array('' => $gL10n->get('PLG_FINANCE_CASH_FEES_LATER')) : array();
    }

    /**
     * Show a date in the format of the organization.
     * @param string $date A date or a timestamp of the database.
     * @return string Returns the date.
     */
    public static function formatDate(string $date): string
    {
        global $gSettingsManager;

        return (new DateTimeImmutable($date))->format($gSettingsManager->getString('system_date'));
    }

    /**
     * @param StoredFee $fee A fee.
     * @return array{amount:string,paid:string,open:string,isOpen:bool,isOverpaid:bool} Returns the amounts for the template.
     */
    public static function describeSums(StoredFee $fee): array
    {
        return array(
            'amount' => Money::format($fee->amount),
            'paid' => Money::format($fee->paid),
            'open' => Money::format(abs($fee->getOpen())),
            'isOpen' => $fee->isOpen(),
            'isOverpaid' => $fee->getOpen() < 0
        );
    }

    /**
     * @param array<int,StoredFee> $fees Some fees.
     * @return array<int,array<string,mixed>> Returns the texts for the template, sorted by name.
     * @throws Exception
     */
    private function describeFees(array $fees): array
    {
        $names = $this->members->getNames(array_filter(array_map(static fn (StoredFee $fee): ?int => $fee->payerId, $fees)));

        return BillingPresenter::sort(array_map(static fn (StoredFee $fee): array => array(
            'id' => $fee->id,
            'uuid' => $fee->uuid,
            'year' => $fee->year,
            'name' => BillingPresenter::payerName($fee, $names),
            'text' => $fee->text,
            'cents' => Decimal::cents($fee->getOpen()),
            'hasPayments' => $fee->payments > 0,
            'sums' => self::describeSums($fee)
        ), array_values($fees)));
    }
}
