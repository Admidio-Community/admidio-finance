<?php
/**
 ***********************************************************************************************
 * Page that defines where families and the date of accession come from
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
use AdmidioPlugin\Finance\Service\SourceService;

/**
 * The preferences page of Admidio only knows fixed choices. These two depend on the installation.
 */
final class SourcesPresenter
{
    /**
     * @param Plugin $plugin The plugin, for its addresses, templates and preferences.
     * @param SourceService $service Reads the choices.
     */
    public function __construct(private readonly Plugin $plugin, private readonly SourceService $service)
    {
    }

    /**
     * Create the page with the form.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function create(): PagePresenter
    {
        global $gL10n, $gCurrentSession, $gSettingsManager;

        $settings = $this->plugin->getSettingValues();
        $types = array_map(SecurityUtils::encodeHTML(...), $this->service->getRelationTypes());
        if ($this->service->canCreateRelationType()) {
            $types = array(SourceService::CREATE => $gL10n->get('PLG_FINANCE_RELATION_CREATE', array($gL10n->get('PLG_FINANCE_RELATION_PAYER')))) + $types;
        }

        $page = PagePresenter::withHtmlIDAndHeadline('adm_finance_sources', $gL10n->get('PLG_FINANCE_SOURCES'));
        $page->addTemplateFolder($this->plugin->getDirectory(Plugin::DIR_TEMPLATES));

        $form = new FormPresenter(
            'adm_finance_sources_form',
            'finance.sources.tpl',
            SecurityUtils::encodeUrl($this->plugin->getUrl('index.php'), array('mode' => 'save_sources')),
            $page
        );
        $form->addSelectBox('finance_payer_relation_type', $gL10n->get('PLG_FINANCE_SOURCE_PAYER'), $types, array(
            'defaultValue' => (string)$settings['finance_payer_relation_type'],
            'helpTextId' => 'PLG_FINANCE_SOURCE_PAYER_DESC'
        ));
        $dateFields = array_map(SecurityUtils::encodeHTML(...), $this->service->getDateFields());
        if ($this->service->canCreateEntryField()) {
            $dateFields = array(SourceService::CREATE => $gL10n->get('PLG_FINANCE_RELATION_CREATE', array($gL10n->get('PLG_FINANCE_SOURCE_ENTRY')))) + $dateFields;
        }
        $form->addSelectBox('finance_entry_field', $gL10n->get('PLG_FINANCE_SOURCE_ENTRY'), $dateFields, array(
            'firstEntry' => $gL10n->get('PLG_FINANCE_SOURCE_ENTRY_ROLE'),
            'defaultValue' => (string)$settings['finance_entry_field'],
            'helpTextId' => 'PLG_FINANCE_SOURCE_ENTRY_DESC'
        ));
        $form->addSubmitButton('adm_button_save', $gL10n->get('SYS_SAVE'), array('icon' => 'bi-check-lg', 'class' => 'offset-sm-3'));

        $page->assignSmartyVariable('urlProfileFields', ADMIDIO_URL . FOLDER_MODULES . '/profile-fields.php');
        $page->assignSmartyVariable('urlEntries', (string)$settings['finance_entry_field'] === '' ? '' : SecurityUtils::encodeUrl($this->plugin->getUrl('index.php'), array('mode' => 'entries')));
        $page->assignSmartyVariable('relationsEnabled', $gSettingsManager->getBool('contacts_user_relations_enabled'));
        $form->addToHtmlPage();
        $gCurrentSession->addFormObject($form);

        return $page;
    }
}
