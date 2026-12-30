<?php
/**
 ***********************************************************************************************
 * Page with the text of an e-mail
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Presenter;

use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Plugins\Plugin;
use Admidio\UI\Presenter\PagePresenter;
use AdmidioPlugin\Finance\Mail\MailKind;
use AdmidioPlugin\Finance\Service\MailService;

/**
 * Shows the text of an e-mail and the placeholders that can be used.
 */
final class MailPresenter
{
    /**
     * @param Plugin $plugin The plugin.
     * @param MailService $mails The texts.
     */
    public function __construct(private readonly Plugin $plugin, private readonly MailService $mails)
    {
    }

    /**
     * @param MailKind $kind The kind of the e-mail.
     * @param string $urlSave The address that saves the text.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createText(MailKind $kind, string $urlSave): PagePresenter
    {
        global $gL10n, $gCurrentSession;

        $text = $this->mails->getText($kind);
        $page = PagePresenter::withHtmlIDAndHeadline('adm_finance_mail_text', $gL10n->get($kind === MailKind::Prenotification ? 'PLG_FINANCE_NOTIFY_TEXT' : 'PLG_FINANCE_REQUEST_TEXT'));
        $page->addTemplateFolder($this->plugin->getDirectory(Plugin::DIR_TEMPLATES));
        $page->assignSmartyVariable('subject', $text->subject);
        $page->assignSmartyVariable('text', $text->text);
        $page->assignSmartyVariable('required', self::describePlaceholders($kind->getRequired()));
        // #iban# only exists for texts from Mitgliedsbeitrag
        $page->assignSmartyVariable('optional', self::describePlaceholders(array_diff($kind->getOptional(), array('#iban#'))));
        $page->assignSmartyVariable('urlSave', $urlSave);
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->addTemplateFile('finance.mail.text.tpl');

        return $page;
    }

    /**
     * @param array<int,string> $names Placeholders.
     * @return array<string,string> Returns their descriptions.
     * @throws Exception
     */
    private static function describePlaceholders(array $names): array
    {
        global $gL10n;

        $descriptions = array();
        foreach ($names as $name) {
            $descriptions[$name] = $gL10n->get('PLG_FINANCE_PLACEHOLDER_' . strtoupper(trim($name, '#')));
        }

        return $descriptions;
    }
}
