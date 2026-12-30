<?php
/**
 ***********************************************************************************************
 * Page with the use of the finances by the sub-organizations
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
use AdmidioPlugin\Finance\OrganizationUse;

/**
 * Shows one selection for each sub-organization.
 */
final class OrganizationPresenter
{
    use PluginPages;

    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     */
    public function __construct(private readonly Plugin $plugin)
    {
    }

    /**
     * @param array<int,array{name:string,use:OrganizationUse,details:bool}> $children The result of OrganizationService::getChildren().
     * @param bool $isSaved Whether the selection has just been stored.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function create(array $children, bool $isSaved): PagePresenter
    {
        global $gCurrentSession, $gL10n;

        $page = $this->createPage('adm_finance_organizations', $gL10n->get('PLG_FINANCE_ORGANIZATIONS'));
        $form = new FormPresenter('adm_finance_organizations_form', 'finance.organizations.tpl', $this->url('organizations_save'), $page);
        $uses = array();
        foreach (OrganizationUse::cases() as $use) {
            $uses[$use->value] = $gL10n->get($use->getTextId());
        }
        foreach ($children as $id => $child) {
            $form->addSelectBox('use_' . $id, SecurityUtils::encodeHTML($child['name']), $uses, array('defaultValue' => $child['use']->value, 'property' => FormPresenter::FIELD_REQUIRED, 'showContextDependentFirstEntry' => false));
            $form->addCheckbox('details_' . $id, $gL10n->get('PLG_FINANCE_USE_DETAILS'), $child['details'], array('helpTextId' => 'PLG_FINANCE_USE_DETAILS_DESC'));
        }
        $form->addSubmitButton('adm_button_save', $gL10n->get('SYS_SAVE'), array('icon' => 'bi-check-lg', 'class' => 'offset-sm-3'));

        $page->assignSmartyVariable('isSaved', $isSaved);
        $page->assignSmartyVariable('ids', array_keys($children));
        // the checkbox only matters for cash boxes
        $page->addJavascript('
            $("#adm_finance_organizations_form select").on("change", function () {
                $("#" + this.id.replace("use_", "details_") + "_group").toggle(this.value === "' . OrganizationUse::Cash->value . '");
            }).trigger("change");', true);
        $form->addToHtmlPage();
        $gCurrentSession->addFormObject($form);

        return $page;
    }
}
