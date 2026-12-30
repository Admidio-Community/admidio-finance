<?php
/**
 ***********************************************************************************************
 * The page with everything that is set up once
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
use Admidio\UI\Presenter\PagePresenter;
use AdmidioPlugin\Finance\OrganizationContext;
use AdmidioPlugin\Finance\OrganizationUse;

/**
 * Leads to the pages of Menu::getSettings() and to the preferences of Admidio.
 */
final class SettingsPresenter
{
    use PluginPages;

    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param array<string,mixed> $settings The result of Module::apply().
     */
    public function __construct(private readonly Plugin $plugin, private readonly array $settings)
    {
    }

    /**
     * @param bool $withMigration True if the settings of Mitgliedsbeitrag can be taken over.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function create(bool $withMigration): PagePresenter
    {
        global $gCurrentOrganization, $gCurrentUser, $gL10n;

        $isAdministrator = $gCurrentUser->isAdministrator();
        $entries = array();
        foreach (Menu::getSettings($this->settings, $isAdministrator, $withMigration, $gCurrentOrganization->isParentOrganization(), OrganizationContext::getUse() === OrganizationUse::Cash) as $mode => [$name, $description, $icon]) {
            $entries[] = array('id' => $mode, 'name' => $name, 'description' => $description, 'icon' => $icon, 'url' => $this->url($mode));
        }
        // only administrators can open the preferences of Admidio
        if ($isAdministrator) {
            $entries[] = array('id' => 'preferences', 'name' => 'PLG_FINANCE_SETUP_MORE', 'description' => 'PLG_FINANCE_SETUP_MORE_DESC', 'icon' => 'bi-gear', 'url' => SecurityUtils::encodeUrl(ADMIDIO_URL . FOLDER_MODULES . '/preferences.php', array('panel' => $this->plugin->id)));
        }

        $page = $this->createPage('adm_finance_settings', $gL10n->get('SYS_SETTINGS'));
        $page->assignSmartyVariable('entries', $entries);
        $page->addTemplateFile('finance.settings.tpl');

        return $page;
    }
}
