<?php
/**
 ***********************************************************************************************
 * Pages for new members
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
use AdmidioPlugin\Finance\Calculation\Newcomer;
use AdmidioPlugin\Finance\Service\AdmissionService;
use AdmidioPlugin\Finance\Service\MemberNumberService;
use AdmidioPlugin\Finance\Service\MemberService;
use DateTimeImmutable;

/**
 * Shows who is new and what is missing for the first fee, and the form to enter it.
 */
final class AdmissionPresenter
{
    use PluginPages;

    /** Beginning of the names of the form elements for profile fields. */
    public const FIELD_PREFIX = 'field_';

    /** The periods that can be chosen, in months. */
    public const MONTHS = array(3, 12);

    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param AdmissionService $admissions Finds and completes new members.
     * @param MemberNumberService $numbers The member numbers.
     * @param MemberService $members For names and UUIDs.
     * @param bool $withMembershipFee True if Mitgliedsbeitrag is installed, which can assign numbers as well.
     */
    public function __construct(private readonly Plugin $plugin, private readonly AdmissionService $admissions, private readonly MemberNumberService $numbers, private readonly MemberService $members, private readonly bool $withMembershipFee)
    {
    }

    /**
     * Create the page with the new members.
     * @param int $months How far to look back.
     * @param bool $isSaved True if somebody has just been completed.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createList(int $months, bool $isSaved = false): PagePresenter
    {
        global $gL10n, $gCurrentUser;

        $newcomers = $this->admissions->getNewcomers((new DateTimeImmutable(DATE_NOW))->modify('-' . $months . ' months')->format('Y-m-d'));
        $ids = array_keys($newcomers);
        $names = $this->members->getNames(array_merge($ids, ...array_map(static fn (Newcomer $newcomer): array => $newcomer->payerIds ?? array(), array_values($newcomers))));
        $uuids = $this->members->getUuids($ids);
        $groups = array('missing' => array(), 'complete' => array());
        foreach ($newcomers as $newcomer) {
            $missing = $newcomer->getMissing(DATE_NOW);
            $numberNames = implode(', ', array_map(self::getFieldName(...), $newcomer->emptyNumbers));
            $groups[$missing === array() ? 'complete' : 'missing'][] = array(
                'name' => $names[$newcomer->id] ?? '?',
                'begin' => PaymentPresenter::formatDate($newcomer->begin),
                'number' => (string)$newcomer->number,
                'payer' => $newcomer->payerIds === null ? '' : implode('; ', array_map(static fn (int $id): string => $names[$id] ?? '?', $newcomer->payerIds)),
                'missing' => array_map(static fn (string $code): string => $gL10n->get('PLG_FINANCE_NEW_MISSING_' . strtoupper($code), $code === Newcomer::FIELD ? array($numberNames) : array()), $missing),
                'edit' => $this->getEditTitle($newcomer),
                'isEditMain' => array_diff($missing, array(Newcomer::ACCOUNT)) !== array(),
                'isAccountMain' => $missing === array(Newcomer::ACCOUNT),
                'isWithoutAccount' => $newcomer->isWithoutAccount(DATE_NOW),
                'urlAccount' => $this->admissions->canEdit && $newcomer->hasAccount !== null && $newcomer->paysSelf(DATE_NOW) && !$newcomer->isAccountReady ? $this->url('account_edit', array('uuid' => $uuids[$newcomer->id] ?? '')) : '',
                'urlEdit' => $this->canComplete($newcomer) ? $this->url('newcomer', array('uuid' => $uuids[$newcomer->id] ?? '')) : '',
                'urlProfile' => SecurityUtils::encodeUrl(ADMIDIO_URL . FOLDER_MODULES . '/profile/profile.php', array('user_uuid' => $uuids[$newcomer->id] ?? ''))
            );
        }

        $page = $this->createPage('adm_finance_newcomers', $gL10n->get('PLG_FINANCE_NEW'));
        $page->assignSmartyVariable('isSaved', $isSaved);
        $page->assignSmartyVariable('groups', array(
            array('id' => 'missing', 'title' => $gL10n->get('PLG_FINANCE_NEW_INCOMPLETE'), 'people' => $groups['missing']),
            array('id' => 'complete', 'title' => $gL10n->get('PLG_FINANCE_NEW_COMPLETE'), 'people' => $groups['complete'])
        ));
        $page->assignSmartyVariable('periods', array_map(fn (int $value): array => array('title' => $gL10n->get('PLG_FINANCE_NEW_MONTHS', array((string)$value)), 'isCurrent' => $value === $months, 'url' => $this->url('newcomers', array('months' => $value))), self::MONTHS));
        $page->assignSmartyVariable('canEdit', $this->admissions->canEdit);
        $page->assignSmartyVariable('hasNumbers', $this->numbers->canCreateNumbers());
        $page->assignSmartyVariable('hasEntry', $this->admissions->hasEntryField());
        $page->assignSmartyVariable('hasFamilies', $this->admissions->hasFamilies());
        $page->assignSmartyVariable('isMissingAccountFields', $this->admissions->isMissingAccountFields());
        $page->assignSmartyVariable('urlAccounts', $this->url('accounts'));
        $page->assignSmartyVariable('urlNumbers', $this->url('numbers'));
        $page->assignSmartyVariable('urlSources', $gCurrentUser->isAdministrator() ? $this->url('sources') : '');
        $page->addTemplateFile('finance.newcomers.tpl');

        return $page;
    }

    /**
     * Create the page with the form for one person. It contains only what is still missing.
     * @param string $uuid UUID of the person.
     * @return PagePresenter Returns the page.
     * @throws Exception if the person is no current member or nothing is missing
     */
    public function createForm(string $uuid): PagePresenter
    {
        global $gL10n, $gCurrentSession, $gProfileFields;

        $newcomer = $this->admissions->getByUuid($uuid);
        if (!$this->canComplete($newcomer)) {
            throw new Exception($this->admissions->canEdit ? 'PLG_FINANCE_NEW_GONE' : 'SYS_NO_RIGHTS');
        }

        $page = $this->createPage('adm_finance_newcomer', $this->getEditTitle($newcomer));
        $form = new FormPresenter('adm_finance_newcomer_form', 'finance.newcomer.edit.tpl', $this->url('newcomer_save', array('uuid' => $uuid)), $page);
        if ($newcomer->birthday === null) {
            $form->addInput('birthday', $gL10n->get('SYS_BIRTHDAY'), '', array('type' => 'date', 'helpTextId' => 'PLG_FINANCE_NEW_BIRTHDAY_DESC'));
        }
        if ($newcomer->canHavePayer()) {
            $form->addSelectBox('payer', $gL10n->get('PLG_FINANCE_NEW_PAYER'), array_map(SecurityUtils::encodeHTML(...), $this->admissions->getCandidates($newcomer->id)), array('firstEntry' => array('0', $gL10n->get('PLG_FINANCE_NEW_PAYS_SELF')), 'defaultValue' => '0', 'showContextDependentFirstEntry' => false, 'search' => true, 'helpTextId' => 'PLG_FINANCE_NEW_PAYER_DESC'));
        }
        if ($newcomer->entry === '') {
            $form->addInput('entry', $gL10n->get('PLG_FINANCE_SOURCE_ENTRY'), $newcomer->begin, array('type' => 'date', 'helpTextId' => 'PLG_FINANCE_NEW_ENTRY_DESC'));
        }
        if ($newcomer->number === '') {
            $form->addCheckbox('number', $gL10n->get('PLG_FINANCE_NEW_NUMBER', array($this->numbers->getNext())), !$this->withMembershipFee, array('helpTextId' => $this->withMembershipFee ? 'PLG_FINANCE_NUMBERS_MEMBERSHIP_FEE' : 'PLG_FINANCE_NEW_NUMBER_DESC'));
        }
        $profileFields = array();
        foreach ($newcomer->getEmptyFields(DATE_NOW) as $name) {
            $type = match ($gProfileFields->getProperty($name, 'usf_type')) {
                'EMAIL' => 'email',
                'NUMBER' => 'number',
                default => 'text'
            };
            // the browser must not suggest the address of the person who fills in the form
            $form->addInput(self::FIELD_PREFIX . $name, self::getFieldName($name), '', array('type' => $type, 'maxLength' => 255, 'autocomplete' => 'off') + (in_array($name, $newcomer->emptyNumbers, true) ? array('helpTextId' => 'PLG_FINANCE_NEW_FIELD_DESC') : array()));
            $profileFields[] = self::FIELD_PREFIX . $name;
        }
        $page->assignSmartyVariable('profileFields', $profileFields);
        $form->addSubmitButton('adm_button_save', $gL10n->get('SYS_SAVE'), array('icon' => 'bi-check-lg', 'class' => 'offset-sm-3'));

        $page->assignSmartyVariable('name', $this->members->getNames(array($newcomer->id))[$newcomer->id] ?? '?');
        $page->assignSmartyVariable('begin', PaymentPresenter::formatDate($newcomer->begin));
        $page->assignSmartyVariable('isMinor', $newcomer->canHavePayer() && $newcomer->isMinor(DATE_NOW));
        $form->addToHtmlPage();
        $gCurrentSession->addFormObject($form);

        return $page;
    }

    /**
     * @param Newcomer $newcomer A new member.
     * @return bool Returns true if the form can enter something.
     */
    private function canComplete(Newcomer $newcomer): bool
    {
        return $this->admissions->canEdit && ($newcomer->canHavePayer() || $newcomer->birthday === null || $newcomer->entry === '' || $newcomer->number === '' || $newcomer->getEmptyFields(DATE_NOW) !== array());
    }

    /**
     * @param Newcomer $newcomer A new member.
     * @return string Returns what the form is for. The account has a page of its own.
     */
    private function getEditTitle(Newcomer $newcomer): string
    {
        global $gL10n;

        return $gL10n->get(array_diff($newcomer->getMissing(DATE_NOW), array(Newcomer::ACCOUNT)) === array() ? 'PLG_FINANCE_NEW_SET_PAYER' : 'PLG_FINANCE_NEW_EDIT');
    }

    /**
     * @param string $name Internal name of a profile field.
     * @return string Returns the translated name.
     */
    private static function getFieldName(string $name): string
    {
        global $gProfileFields;

        return (string)$gProfileFields->getProperty($name, 'usf_name');
    }
}
