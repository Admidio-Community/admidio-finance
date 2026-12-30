<?php
/**
 ***********************************************************************************************
 * Pages of the donations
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
use AdmidioPlugin\Finance\CashBook\DonationCertificate;
use AdmidioPlugin\Finance\CashBook\DonationNotice;
use AdmidioPlugin\Finance\Service\CashDonationService;

/**
 * Shows the donations of a year and prints certificates in the official German wording.
 */
final class CashDonationPresenter
{
    use PluginPages;

    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param CashDonationService $donations The donations.
     */
    public function __construct(private readonly Plugin $plugin, private readonly CashDonationService $donations)
    {
    }

    /**
     * @param int $year A calendar year.
     * @return PagePresenter Returns the page with donations and certificates.
     * @throws Exception
     */
    public function createList(int $year): PagePresenter
    {
        global $gL10n;

        $notice = $this->donations->getNotice();
        $certificates = $this->donations->getCertificates($year);
        $page = $this->createPage('adm_finance_cash_donations', $gL10n->get('PLG_FINANCE_DONATIONS') . ' ' . $year);
        $page->assignSmartyVariable('year', $year);
        $page->assignSmartyVariable('urlPrevious', $this->url('cash_donations', array('year' => $year - 1)));
        $page->assignSmartyVariable('urlNext', $this->url('cash_donations', array('year' => $year + 1)));
        $page->assignSmartyVariable('donations', array_map(fn (array $donation): array => array(
            'partner' => $donation['entry']->partner !== '' ? $donation['entry']->partner : $gL10n->get('PLG_FINANCE_DONATION_UNKNOWN'),
            'text' => PaymentPresenter::formatDate($donation['entry']->date) . ' · ' . $donation['entry']->purpose,
            'amount' => Money::format($donation['cents'] / 100),
            'number' => $donation['certificate'] === '' ? '' : self::getNumber($certificates[$donation['certificate']]),
            'url' => $donation['certificate'] === '' ? '' : $this->url('cash_donation', array('uuid' => $donation['certificate']))
        ), $this->donations->getDonations($year)));
        $page->assignSmartyVariable('certificates', array_map(fn (DonationCertificate $certificate): array => array(
            'text' => self::getNumber($certificate) . ' · ' . $certificate->name,
            'amount' => Money::format($certificate->cents / 100),
            'isRevoked' => $certificate->reason !== '',
            'url' => $this->url('cash_donation', array('uuid' => $certificate->uuid))
        ), array_values($certificates)));
        $page->assignSmartyVariable('hasCategory', $this->donations->hasCategory());
        $page->assignSmartyVariable('urlLabels', $this->url('cash_labels'));
        $page->assignSmartyVariable('isReady', $notice->isValid(DATE_NOW));
        $page->assignSmartyVariable('validUntil', $notice->isValid(DATE_NOW) ? PaymentPresenter::formatDate($notice->getEnd()) : '');
        $page->assignSmartyVariable('urlNotice', $this->url('cash_donation_notice'));
        $page->assignSmartyVariable('urlEdit', $this->plugin->getUrl('index.php'));
        $page->addTemplateFile('finance.cash.donations.tpl');

        return $page;
    }

    /**
     * @param int $year The calendar year of the donations.
     * @param array<int,string> $uuids UUIDs of the entries.
     * @return PagePresenter Returns the page with the form of a new certificate.
     * @throws Exception
     */
    public function createForm(int $year, array $uuids): PagePresenter
    {
        global $gL10n;

        $donations = array_values($this->donations->select($year, $uuids));
        $names = array_unique(array_filter(array_map(static fn (array $donation): string => $donation['entry']->partner, $donations)));
        $page = $this->createPage('adm_finance_cash_donation_edit', $gL10n->get('PLG_FINANCE_DONATION_ADD'));
        $form = new FormPresenter('adm_finance_cash_donation_form', 'finance.simple.form.tpl', $this->url('cash_donation_save', array('year' => $year)), $page);
        $form->addInput('entries', '', implode(',', $uuids), array('property' => FormPresenter::FIELD_HIDDEN));
        $name = (string)(reset($names) ?: '');
        $form->addInput('name', $gL10n->get('SYS_NAME'), SecurityUtils::encodeHTML($name), array('maxLength' => 200, 'property' => FormPresenter::FIELD_REQUIRED));
        $form->addMultilineTextInput('address', $gL10n->get('SYS_ADDRESS'), SecurityUtils::encodeHTML($name === '' ? '' : $this->donations->findAddress($name)), 3, array('maxLength' => 500, 'property' => FormPresenter::FIELD_REQUIRED));
        $elements = array('entries' => 'input', 'name' => 'input', 'address' => 'multiline');
        foreach ($donations as $index => $donation) {
            $id = 'waiver_' . ($index + 1);
            $form->addCheckbox($id, $gL10n->get('PLG_FINANCE_DONATION_WAIVER') . ': ' . PaymentPresenter::formatDate($donation['entry']->date) . ', ' . Money::format($donation['cents'] / 100), false, $index === 0 ? array('helpTextId' => 'PLG_FINANCE_DONATION_WAIVER_DESC') : array());
            $elements[$id] = 'checkbox';
        }

        return $this->finishForm($page, $form, $elements, $gL10n->get('PLG_FINANCE_DONATION_CERTIFICATE'), count($names) > 1 ? $gL10n->get('PLG_FINANCE_DONATION_NAMES') : '');
    }

    /**
     * @return PagePresenter Returns the page with the form for the notice of the tax office.
     * @throws Exception
     */
    public function createNoticeForm(): PagePresenter
    {
        global $gCurrentOrganization, $gL10n;

        $notice = $this->donations->getNotice();
        $letterhead = trim((string)$this->plugin->getSettingValues()['finance_report_head']);
        $default = $letterhead !== '' ? implode("\n", array_map(trim(...), explode('|', $letterhead))) : (string)$gCurrentOrganization->getValue('org_longname', 'database');
        $page = $this->createPage('adm_finance_cash_donation_notice', $gL10n->get('PLG_FINANCE_DONATION_NOTICE'));
        $form = new FormPresenter('adm_finance_cash_donation_notice_form', 'finance.simple.form.tpl', $this->url('cash_donation_notice_save'), $page);
        $required = array('property' => FormPresenter::FIELD_REQUIRED);
        $form->addMultilineTextInput('issuer', $gL10n->get('PLG_FINANCE_DONATION_ISSUER'), SecurityUtils::encodeHTML($notice->issuer !== '' ? $notice->issuer : $default), 3, $required + array('maxLength' => 500));
        $form->addInput('place', $gL10n->get('SYS_CITY'), SecurityUtils::encodeHTML($notice->place), $required + array('maxLength' => 60));
        $form->addSelectBox('kind', $gL10n->get('PLG_FINANCE_DONATION_NOTICE_KIND'), array(DonationNotice::EXEMPTION => $gL10n->get('PLG_FINANCE_DONATION_EXEMPTION'), DonationNotice::STATUTES => $gL10n->get('PLG_FINANCE_DONATION_STATUTES')), $required + array('defaultValue' => $notice->kind));
        $form->addInput('office', $gL10n->get('PLG_FINANCE_DONATION_OFFICE'), SecurityUtils::encodeHTML($notice->office), $required + array('maxLength' => 100));
        $form->addInput('taxNumber', $gL10n->get('PLG_FINANCE_DONATION_TAX_NUMBER'), SecurityUtils::encodeHTML($notice->taxNumber), $required + array('maxLength' => 40));
        $form->addInput('date', $gL10n->get('PLG_FINANCE_DONATION_NOTICE_DATE'), $notice->date, $required + array('type' => 'date'));
        $form->addInput('period', $gL10n->get('PLG_FINANCE_DONATION_PERIOD'), SecurityUtils::encodeHTML($notice->period), array('maxLength' => 20, 'helpTextId' => 'PLG_FINANCE_DONATION_PERIOD_DESC'));
        $form->addInput('purposes', $gL10n->get('PLG_FINANCE_DONATION_PURPOSES'), SecurityUtils::encodeHTML($notice->purposes), $required + array('maxLength' => 250, 'helpTextId' => 'PLG_FINANCE_DONATION_PURPOSES_DESC'));
        $form->addCheckbox('hasDeductibleFees', $gL10n->get('PLG_FINANCE_DONATION_FEES'), $notice->hasDeductibleFees, array('helpTextId' => 'PLG_FINANCE_DONATION_FEES_DESC'));

        return $this->finishForm($page, $form, array('issuer' => 'multiline', 'place' => 'input', 'kind' => 'select', 'office' => 'input', 'taxNumber' => 'input', 'date' => 'input', 'period' => 'input', 'purposes' => 'input', 'hasDeductibleFees' => 'checkbox'), $gL10n->get('PLG_FINANCE_DONATION_NOTICE'));
    }

    /**
     * @param DonationCertificate $certificate A certificate.
     * @param bool $isPrint True to show the print view.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createCertificate(DonationCertificate $certificate, bool $isPrint): PagePresenter
    {
        global $gCurrentSession, $gL10n;

        // the official order begins with the issuer, so nothing may stand above it on paper
        $page = $this->createPage('adm_finance_cash_donation', $isPrint ? '' : $gL10n->get('PLG_FINANCE_DONATION_CERTIFICATE') . ' ' . self::getNumber($certificate));
        $date = static fn (string $date): string => date('d.m.Y', strtotime($date));
        $euro = static fn (int $cents): string => number_format($cents / 100, 2, ',', '.') . ' €';
        $gifts = $certificate->gifts;
        $page->assignSmartyVariable('certificate', $certificate);
        $page->assignSmartyVariable('number', self::getNumber($certificate));
        $page->assignSmartyVariable('issuer', explode("\n", $certificate->notice->issuer));
        $page->assignSmartyVariable('address', explode("\n", $certificate->address));
        $page->assignSmartyVariable('amount', $euro($certificate->cents));
        $page->assignSmartyVariable('words', DonationNotice::spell($certificate->cents));
        $page->assignSmartyVariable('isCollective', count($gifts) > 1);
        $page->assignSmartyVariable('begin', $date($gifts[0]['date']));
        $page->assignSmartyVariable('end', $date($gifts[count($gifts) - 1]['date']));
        $page->assignSmartyVariable('gifts', array_map(static fn (array $gift): array => array('date' => $date($gift['date']), 'waiver' => $gift['waiver'], 'amount' => $euro($gift['cents'])), $gifts));
        $page->assignSmartyVariable('isExemption', $certificate->notice->kind === DonationNotice::EXEMPTION);
        $page->assignSmartyVariable('noticeDate', $date($certificate->notice->date));
        $page->assignSmartyVariable('issued', $date($certificate->date));
        $page->assignSmartyVariable('urlRevoke', $this->url('cash_donation_revoke', array('uuid' => $certificate->uuid)));
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->addTemplateFile('finance.cash.donation.tpl');

        return $this->finishPrint($page, $this->url('cash_donation', array('uuid' => $certificate->uuid)), $isPrint);
    }

    /**
     * @param DonationCertificate $certificate A certificate.
     * @return string Returns its number with the year.
     */
    private static function getNumber(DonationCertificate $certificate): string
    {
        return $certificate->number . '/' . $certificate->year;
    }
}
