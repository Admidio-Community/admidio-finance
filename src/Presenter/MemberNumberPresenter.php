<?php
/**
 ***********************************************************************************************
 * Page to assign member numbers
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Presenter;

use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Language;
use Admidio\Infrastructure\Plugins\Plugin;
use Admidio\Infrastructure\Utils\SecurityUtils;
use Admidio\UI\Presenter\PagePresenter;
use AdmidioPlugin\Finance\Service\MemberNumberService;

/**
 * Builds the page that shows who has no member number yet and which one is next.
 */
final class MemberNumberPresenter
{
    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param MemberNumberService $numbers The member numbers.
     * @param array<int,string> $roles Names of the roles whose members get a number.
     * @param string $format The format of the numbers.
     * @param bool $withMembershipFee True if Mitgliedsbeitrag is installed as well.
     */
    public function __construct(private readonly Plugin $plugin, private readonly MemberNumberService $numbers, private readonly array $roles, private readonly string $format, private readonly bool $withMembershipFee)
    {
    }

    /**
     * Create the page.
     * @param array{bool,string} $registration The result of RegistrationHintService::describe().
     * @param bool $withRegistration True if an accepted registration gets a number automatically.
     * @param string $status "created" after the profile field was created.
     * @param int $assigned How many numbers have just been assigned.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function create(array $registration, bool $withRegistration, string $status = '', int $assigned = 0): PagePresenter
    {
        global $gL10n, $gCurrentSession, $gCurrentUser;

        $page = PagePresenter::withHtmlIDAndHeadline('adm_finance_numbers', $gL10n->get('PLG_FINANCE_NUMBERS'));
        $page->addTemplateFolder($this->plugin->getDirectory(Plugin::DIR_TEMPLATES));
        $hasField = $this->numbers->hasField();
        $isValid = $this->numbers->hasValidFormat();
        $suggestions = $hasField && $isValid ? $this->numbers->getSuggestions() : array();
        $page->assignSmartyVariable('status', $status);
        $page->assignSmartyVariable('assigned', $assigned);
        $page->assignSmartyVariable('hasField', $hasField);
        $page->assignSmartyVariable('isValid', $isValid);
        $page->assignSmartyVariable('format', $this->format);
        $page->assignSmartyVariable('roles', implode(', ', array_map(Language::translateIfTranslationStrId(...), $this->roles)));
        $page->assignSmartyVariable('withMembershipFee', $this->withMembershipFee);
        $page->assignSmartyVariable('withRegistration', $withRegistration);
        $page->assignSmartyVariable('isRegistrationEffective', $registration[0]);
        $page->assignSmartyVariable('registrationHint', $registration[1]);
        $page->assignSmartyVariable('suggestions', $suggestions);
        $page->assignSmartyVariable('fingerprint', MemberNumberService::getFingerprint($suggestions));
        $page->assignSmartyVariable('duplicates', $this->numbers->getDuplicates());
        $page->assignSmartyVariable('isAdministrator', $gCurrentUser->isAdministrator());
        $page->assignSmartyVariable('canAssign', $this->numbers->canAssign);
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->assignSmartyVariable('urlField', SecurityUtils::encodeUrl($this->plugin->getUrl('index.php'), array('mode' => 'number_field')));
        $page->assignSmartyVariable('urlAssign', SecurityUtils::encodeUrl($this->plugin->getUrl('index.php'), array('mode' => 'number_assign')));
        $page->assignSmartyVariable('urlPreferences', $gCurrentUser->isAdministrator() ? ADMIDIO_URL . FOLDER_MODULES . '/preferences.php?panel=' . $this->plugin->id : '');
        $page->addTemplateFile('finance.numbers.tpl');

        return $page;
    }
}
