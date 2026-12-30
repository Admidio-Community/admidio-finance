<?php
/**
 ***********************************************************************************************
 * Page on which a club chooses the parts of the plugin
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
use AdmidioPlugin\Finance\Module;

/**
 * Builds the form with a switch for every module.
 */
final class ModulePresenter
{
    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param array<string,mixed> $settings The settings after Module::apply().
     */
    public function __construct(private readonly Plugin $plugin, private readonly array $settings)
    {
    }

    /**
     * Create the page.
     * @param bool $isSaved Whether the selection has just been stored.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function create(bool $isSaved = false): PagePresenter
    {
        global $gL10n, $gCurrentSession;

        $page = PagePresenter::withHtmlIDAndHeadline('adm_finance_modules', $gL10n->get('PLG_FINANCE_MODULES'));
        $page->addTemplateFolder($this->plugin->getDirectory(Plugin::DIR_TEMPLATES));
        $page->addJavascript($this->getScript(), true);

        $form = new FormPresenter('adm_finance_modules_form', 'finance.modules.tpl', SecurityUtils::encodeUrl($this->plugin->getUrl('index.php'), array('mode' => 'modules_save')), $page);
        $modules = array();
        foreach (Module::cases() as $module) {
            [$name, $description] = $module->describe();
            $form->addCheckbox($module->value, $gL10n->get($name), $this->settings[$module->value], array('helpTextId' => $description));
            $modules[$module->value] = $module->requires() === null ? '' : $gL10n->get($module->requires()->describe()[0]);
        }
        $form->addSubmitButton('adm_button_save', $gL10n->get('SYS_SAVE'), array('icon' => 'bi-check-lg', 'class' => 'offset-sm-3'));

        $page->assignSmartyVariable('isSaved', $isSaved);
        $page->assignSmartyVariable('modules', $modules);
        $form->addToHtmlPage();
        $gCurrentSession->addFormObject($form);

        return $page;
    }

    /**
     * Turning a module on also turns on what it needs. Turning a module off also turns off what needs it.
     * @return string Returns the script.
     */
    private function getScript(): string
    {
        $required = array();
        foreach (Module::cases() as $module) {
            if ($module->requires() !== null) {
                $required[$module->value] = $module->requires()->value;
            }
        }

        return '
            const required = ' . json_encode($required, JSON_THROW_ON_ERROR) . ';
            $("#adm_finance_modules_form input[type=checkbox]").on("change", function () {
                if (this.checked && required[this.id]) {
                    $("#" + required[this.id]).prop("checked", true).trigger("change");
                }
                if (!this.checked) {
                    Object.keys(required).filter((id) => required[id] === this.id).forEach((id) => $("#" + id).prop("checked", false).trigger("change"));
                }
            });';
    }
}
