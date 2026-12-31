<?php
/**
 ***********************************************************************************************
 * What the pages of the plugin have in common
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Presenter;

use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Plugins\Plugin;
use Admidio\Infrastructure\Utils\FileSystemUtils;
use Admidio\Infrastructure\Utils\SecurityUtils;
use Admidio\UI\Presenter\FormPresenter;
use Admidio\UI\Presenter\PagePresenter;
use AdmidioPlugin\Finance\Service\CashReceiptService;

/**
 * Creates pages, addresses and simple forms. The class needs the property $plugin.
 */
trait PluginPages
{
    /**
     * @param string $id ID of the page.
     * @param string $headline The headline.
     * @return PagePresenter Returns the page.
     */
    private function createPage(string $id, string $headline): PagePresenter
    {
        $page = PagePresenter::withHtmlIDAndHeadline($id, $headline);
        $page->addTemplateFolder($this->plugin->getDirectory(Plugin::DIR_TEMPLATES));

        return $page;
    }

    /**
     * @param string $mode The mode of the page.
     * @param array<string,mixed> $parameters Further parameters. Empty ones are left out.
     * @return string Returns the address.
     */
    private function url(string $mode, array $parameters = array()): string
    {
        return SecurityUtils::encodeUrl($this->plugin->getUrl('index.php'), array('mode' => $mode) + array_filter($parameters, static fn (mixed $value): bool => $value !== ''));
    }

    /**
     * Offer a page to be printed. The print view of the core has no menu and opens the print dialog of the browser.
     * @param PagePresenter $page The page. Its template finds the address of the print view in $urlPrint.
     * @param string $url Address of the page.
     * @param bool $isPrint True to show the print view.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    private function finishPrint(PagePresenter $page, string $url, bool $isPrint): PagePresenter
    {
        $page->assignSmartyVariable('urlPrint', $url . '&print=1');
        $page->assignSmartyVariable('letterhead', array_values(array_filter(array_map(trim(...), explode('|', (string)$this->plugin->getSettingValues()['finance_report_head'])))));
        if ($isPrint) {
            $page->setPrintMode();
            $page->addJavascript('window.print();', true);
        }

        return $page;
    }

    /**
     * @param string $kind Beginning of the modes, e.g. "association" for "association_edit" and "association_delete".
     * @param string $uuid UUID of the entry, which has the ID "adm_finance_" with kind and UUID on the page.
     * @param string $name Its name.
     * @return array<int,array<string,string>> Returns the buttons to edit and to delete the entry.
     */
    private function getActions(string $kind, string $uuid, string $name): array
    {
        global $gL10n, $gCurrentSession;

        return array(
            array('id' => 'edit', 'url' => $this->url($kind . '_edit', array('uuid' => $uuid)), 'icon' => 'bi bi-pencil-square', 'tooltip' => $gL10n->get('SYS_EDIT')),
            array(
                'id' => 'delete',
                'dataHref' => 'callUrlHideElement(\'adm_finance_' . $kind . '_' . $uuid . '\', \'' . $this->url($kind . '_delete', array('uuid' => $uuid)) . '\', \'' . $gCurrentSession->getCsrfToken() . '\')',
                'dataMessage' => $gL10n->get('SYS_WANT_DELETE_ENTRY', array(SecurityUtils::encodeHTML($name))),
                'icon' => 'bi bi-trash',
                'tooltip' => $gL10n->get('SYS_DELETE')
            )
        );
    }

    /**
     * Add the button and the template of a form without special layout.
     * @param PagePresenter $page The page.
     * @param FormPresenter $form The form with its elements.
     * @param array<string,string> $elements Kind of the template by ID of the element. The kind "receipts" is the field for files after prepareUpload().
     * @param string $title Headline of the card.
     * @param string $warning Text above the form, empty for none.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    private function finishForm(PagePresenter $page, FormPresenter $form, array $elements, string $title, string $warning = ''): PagePresenter
    {
        global $gL10n, $gCurrentSession;

        $form->addSubmitButton('adm_button_save', $gL10n->get('SYS_SAVE'), array('icon' => 'bi-check-lg', 'class' => 'offset-sm-3'));
        $page->assignSmartyVariable('kinds', $elements);
        $page->assignSmartyVariable('title', $title);
        $page->assignSmartyVariable('warning', $warning);
        $form->addToHtmlPage();
        $gCurrentSession->addFormObject($form);

        return $page;
    }

    /**
     * Prepare a page for the field with receipts. Photos of phones are often larger than the server allows, so the browser
     * makes them smaller. This also removes the place where they were taken. If it fails, the server removes it.
     * @param PagePresenter $page The page.
     * @return void
     */
    private function prepareUpload(PagePresenter $page): void
    {
        $page->assignSmartyVariable('receiptTypes', implode(',', CashReceiptService::TYPES));
        $page->assignSmartyVariable('receiptSize', FileSystemUtils::getHumanReadableBytes(CashReceiptService::getMaximumSize()));
        $page->addJavascript('
            $("#adm_finance_receipts").on("change", async function() {
                const input = this, chosen = [...input.files], buttons = $(input.form).find("button[type=submit]");
                if (!chosen.some(file => file.type.startsWith("image/"))) {
                    return;
                }
                buttons.prop("disabled", true);
                try {
                    const files = new DataTransfer();
                    for (const file of chosen) {
                        let result = file;
                        if (file.type.startsWith("image/")) {
                            const image = await createImageBitmap(file);
                            const scale = Math.min(1, 2400 / Math.max(image.width, image.height));
                            const canvas = document.createElement("canvas");
                            canvas.width = Math.round(image.width * scale);
                            canvas.height = Math.round(image.height * scale);
                            const context = canvas.getContext("2d");
                            context.fillStyle = "white";
                            context.fillRect(0, 0, canvas.width, canvas.height);
                            context.drawImage(image, 0, 0, canvas.width, canvas.height);
                            const blob = await new Promise(resolve => canvas.toBlob(resolve, "image/jpeg", 0.85));
                            if (blob) {
                                result = new File([blob], file.name.replace(/\.[^.]*$/, "") + ".jpg", {type: "image/jpeg"});
                            }
                        }
                        files.items.add(result);
                    }
                    input.files = files.files;
                } catch (error) {
                    // the server decides about the original files
                } finally {
                    buttons.prop("disabled", false);
                }
            });', true);
    }
}
