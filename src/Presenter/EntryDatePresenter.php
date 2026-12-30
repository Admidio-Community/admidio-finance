<?php
/**
 ***********************************************************************************************
 * Page to enter missing dates of accession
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
use AdmidioPlugin\Finance\Service\EntryDateService;
use DateTimeImmutable;

/**
 * Builds the page that suggests a date of accession for everybody who has none.
 */
final class EntryDatePresenter
{
    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param EntryDateService $entries The suggestions.
     */
    public function __construct(private readonly Plugin $plugin, private readonly EntryDateService $entries)
    {
    }

    /**
     * Create the page.
     * @param int $entered How many dates have just been entered.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function create(int $entered = 0): PagePresenter
    {
        global $gL10n, $gCurrentSession, $gSettingsManager;

        $format = static fn (string $date): string => $date === '' ? '' : (new DateTimeImmutable($date))->format($gSettingsManager->getString('system_date'));
        $suggestions = $this->entries->getSuggestions();
        $page = PagePresenter::withHtmlIDAndHeadline('adm_finance_entries', $gL10n->get('PLG_FINANCE_ENTRIES'));
        $page->addTemplateFolder($this->plugin->getDirectory(Plugin::DIR_TEMPLATES));
        $page->assignSmartyVariable('entered', $entered);
        $page->assignSmartyVariable('hasField', $this->entries->field !== null);
        $page->assignSmartyVariable('canEdit', $this->entries->canEdit);
        $page->assignSmartyVariable('total', count($suggestions));
        $page->assignSmartyVariable('people', array_map(static fn (array $person): array => $person + array('dateText' => $format($person['date']), 'laterText' => $format($person['later'])), array_slice($suggestions, 0, EntryDateService::LIMIT)));
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->assignSmartyVariable('urlSave', SecurityUtils::encodeUrl($this->plugin->getUrl('index.php'), array('mode' => 'entries_save')));
        $page->assignSmartyVariable('urlSources', SecurityUtils::encodeUrl($this->plugin->getUrl('index.php'), array('mode' => 'sources')));
        $page->addTemplateFile('finance.entries.tpl');

        return $page;
    }
}
