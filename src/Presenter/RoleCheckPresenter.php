<?php
/**
 ***********************************************************************************************
 * Page with the check of the roles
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
use AdmidioPlugin\Finance\Service\RoleCheckService;

/**
 * Builds the page that shows who is in no role with a tariff or in roles that exclude each other.
 */
final class RoleCheckPresenter
{
    /**
     * @param Plugin $plugin The plugin, for its templates.
     * @param RoleCheckService $check Finds the people.
     * @param array<int,array{int,string,string}> $roles ID, name and category of all roles by ID.
     */
    public function __construct(private readonly Plugin $plugin, private readonly RoleCheckService $check, private readonly array $roles)
    {
    }

    /**
     * Create the page.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function create(): PagePresenter
    {
        global $gL10n, $gCurrentUser;

        $page = PagePresenter::withHtmlIDAndHeadline('adm_finance_roles', $gL10n->get('PLG_FINANCE_ROLES'));
        $page->addTemplateFolder($this->plugin->getDirectory(Plugin::DIR_TEMPLATES));
        $page->assignSmartyVariable('checks', array(
            array('id' => 'duty', 'title' => $gL10n->get('PLG_FINANCE_ROLES_DUTY'), 'description' => $gL10n->get('PLG_FINANCE_ROLES_DUTY_DESC'), 'roles' => $this->names($this->check->dutyRoles), 'people' => $this->people($this->check->getWithoutTariff())),
            array('id' => 'exclusive', 'title' => $gL10n->get('PLG_FINANCE_ROLES_CONFLICT'), 'description' => $gL10n->get('PLG_FINANCE_ROLES_CONFLICT_DESC'), 'roles' => $this->names($this->check->exclusiveRoles), 'people' => $this->people($this->check->getConflicts()))
        ));
        $page->assignSmartyVariable('urlPreferences', $gCurrentUser->isAdministrator() ? ADMIDIO_URL . FOLDER_MODULES . '/preferences.php?panel=' . $this->plugin->id : '');
        $page->addTemplateFile('finance.roles.tpl');

        return $page;
    }

    /**
     * @param array<int,int> $roleIds IDs of roles.
     * @return string Returns their names, separated by commas.
     */
    private function names(array $roleIds): string
    {
        return implode(', ', array_map(static fn (array $role): string => Language::translateIfTranslationStrId($role[1]), array_intersect_key($this->roles, array_flip($roleIds))));
    }

    /**
     * @param array<int,array{name:string,uuid:string,roles:array<int,int>}> $people The people of the service.
     * @return array<int,array{name:string,url:string,roles:string}> Returns the values for the template.
     */
    private function people(array $people): array
    {
        return array_map(fn (array $person): array => array(
            'name' => $person['name'],
            'url' => SecurityUtils::encodeUrl(ADMIDIO_URL . FOLDER_MODULES . '/profile/profile.php', array('user_uuid' => $person['uuid'])),
            'roles' => $this->names($person['roles'])
        ), $people);
    }
}
