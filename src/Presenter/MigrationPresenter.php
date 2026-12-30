<?php
/**
 ***********************************************************************************************
 * Page with suggestions for the change from Mitgliedsbeitrag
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
use Admidio\Roles\Entity\Role;
use Admidio\UI\Presenter\PagePresenter;
use AdmidioPlugin\Finance\Calculation\Decimal;
use AdmidioPlugin\Finance\Calculation\Tariff;
use AdmidioPlugin\Finance\Migration\MembershipFee;
use AdmidioPlugin\Finance\Migration\Suggestion;
use AdmidioPlugin\Finance\Module;
use AdmidioPlugin\Finance\Service\MigrationService;
use AdmidioPlugin\Finance\Service\SuggestedTariffService;

/**
 * Shows which tariffs and preferences lead to the same fees.
 */
final class MigrationPresenter
{
    /** Language keys of the sources. */
    private const SOURCES = array(
        Suggestion::FROM_AGE => 'PLG_FINANCE_MIGRATION_AGE',
        Suggestion::FROM_FIXED => 'PLG_FINANCE_MIGRATION_FIXED',
        Suggestion::FROM_FAMILY => 'PLG_FINANCE_MIGRATION_FAMILY',
        Suggestion::FROM_MULTIPLIER => 'PLG_FINANCE_MIGRATION_MULTIPLIER',
        Suggestion::FROM_INDIVIDUAL => 'PLG_FINANCE_MIGRATION_INDIVIDUAL'
    );

    /** Language keys of the notes. */
    private const NOTES = array(
        Suggestion::NOTE_AGE => 'PLG_FINANCE_MIGRATION_NOTE_AGE',
        Suggestion::NOTE_COMMON_ROLE => 'PLG_FINANCE_MIGRATION_NOTE_COMMON_ROLE',
        Suggestion::NOTE_ADDED => 'PLG_FINANCE_MIGRATION_NOTE_ADDED',
        Suggestion::NOTE_PERCENT => 'PLG_FINANCE_MIGRATION_NOTE_PERCENT',
        Suggestion::NOTE_ONE_TIME => 'PLG_FINANCE_MIGRATION_NOTE_ONE_TIME',
        Suggestion::NOTE_INDIVIDUAL => 'PLG_FINANCE_MIGRATION_NOTE_INDIVIDUAL',
        Suggestion::NOTE_AMOUNT_INVALID => 'PLG_FINANCE_MIGRATION_NOTE_AMOUNT_INVALID',
        Suggestion::NOTE_ROLE_MISSING => 'PLG_FINANCE_ROLE_DELETED',
        Suggestion::NOTE_FIELD_MISSING => 'PLG_FINANCE_FIELD_DELETED'
    );

    /** Language keys that explain why a tariff can not be created. */
    private const STATES = array(
        SuggestedTariffService::EXISTS => 'PLG_FINANCE_MIGRATION_EXISTS',
        SuggestedTariffService::COMMON_ROLE => 'PLG_FINANCE_MIGRATION_BY_HAND',
        SuggestedTariffService::WAITING => 'PLG_FINANCE_MIGRATION_WAITING',
        SuggestedTariffService::INCOMPLETE => 'PLG_FINANCE_MIGRATION_INCOMPLETE'
    );

    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param MigrationService $service Reads the data of Mitgliedsbeitrag.
     */
    public function __construct(private readonly Plugin $plugin, private readonly MigrationService $service)
    {
    }

    /**
     * Create the page.
     * @param SuggestedTariffService|null $tariffs Knows which tariffs can be created, null without Mitgliedsbeitrag.
     * @param int $created How many tariffs have just been created.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function create(?SuggestedTariffService $tariffs, int $created = 0): PagePresenter
    {
        global $gL10n, $gCurrentSession;

        $page = PagePresenter::withHtmlIDAndHeadline('adm_finance_migration', $gL10n->get('PLG_FINANCE_MIGRATION'));
        $page->addTemplateFolder($this->plugin->getDirectory(Plugin::DIR_TEMPLATES));
        $source = $this->service->getMembershipFee();
        $page->assignSmartyVariable('found', $source !== null);
        $page->assignSmartyVariable('prefixMissing', $source !== null && !$source->hasValidPrefixes());
        $page->assignSmartyVariable('settings', $source === null ? array() : $this->getSettings($source));
        $states = $tariffs?->getStates() ?? array();
        $page->assignSmartyVariable('suggestions', $source === null ? array() : array_map(fn (Suggestion $suggestion): array => $this->describe($suggestion, $states[SuggestedTariffService::getKey($suggestion)] ?? SuggestedTariffService::INCOMPLETE), $this->service->getSuggestions($source)));
        $page->assignSmartyVariable('canCreate', in_array(SuggestedTariffService::READY, $states, true));
        $page->assignSmartyVariable('created', $created);
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->assignSmartyVariable('urlCreate', SecurityUtils::encodeUrl($this->plugin->getUrl('index.php'), array('mode' => 'migration_save')));
        $page->assignSmartyVariable('urlTariffs', SecurityUtils::encodeUrl($this->plugin->getUrl('index.php'), array('mode' => 'tariffs')));
        $page->assignSmartyVariable('urlFamilies', SecurityUtils::encodeUrl($this->plugin->getUrl('index.php'), array('mode' => 'families')));
        $page->assignSmartyVariable('urlCompare', SecurityUtils::encodeUrl($this->plugin->getUrl('index.php'), array('mode' => 'compare')));
        $page->assignSmartyVariable('urlPaid', !Module::apply($this->plugin->getSettingValues())[Module::Payments->value] ? '' : SecurityUtils::encodeUrl($this->plugin->getUrl('index.php'), array('mode' => 'paid')));
        $page->addTemplateFile('finance.migration.tpl');

        return $page;
    }

    /**
     * Describe the preferences that lead to the same result. All texts are plain and are escaped in the template.
     * @param MembershipFee $source The preferences of Mitgliedsbeitrag.
     * @return array<int,array{label:string,value:string}> Returns the preferences.
     * @throws Exception
     */
    private function getSettings(MembershipFee $source): array
    {
        global $gL10n;

        $offset = $source->getKeyDateOffset();
        $minimum = $source->getMinimum();
        $unclear = $gL10n->get('PLG_FINANCE_MIGRATION_UNCLEAR');
        $field = $source->beginsWithRole() ? '' : $this->service->getEntryFieldName();

        return array(
            array('label' => $gL10n->get('PLG_FINANCE_SETTING_KEY_DATE'), 'value' => $offset === null ? $unclear : $gL10n->get('PLG_FINANCE_KEY_DATE_YEAR_END')),
            array('label' => $gL10n->get('PLG_FINANCE_SETTING_KEY_DATE_OFFSET'), 'value' => $offset === null ? $unclear : (string)$offset),
            array('label' => $gL10n->get('PLG_FINANCE_SETTING_MINIMUM'), 'value' => $minimum === null ? $unclear : Money::format($minimum, 2)),
            array('label' => $gL10n->get('PLG_FINANCE_SETTING_ROUND_DOWN'), 'value' => $gL10n->get($source->isRoundedDown() ? 'SYS_YES' : 'SYS_NO')),
            array('label' => $gL10n->get('PLG_FINANCE_SOURCE_ENTRY'), 'value' => $field === '' ? $gL10n->get('PLG_FINANCE_MIGRATION_BEGIN_ROLE') : $field)
        );
    }

    /**
     * Describe a suggestion.
     * @param Suggestion $suggestion The suggestion.
     * @param string $state One of the constants of SuggestedTariffService.
     * @return array<string,mixed> Returns the texts for the template.
     * @throws Exception
     */
    private function describe(Suggestion $suggestion, string $state): array
    {
        global $gL10n;

        $roleNames = $this->service->getRoleNames();
        $names = array_map(static fn (int $id): string => $roleNames[$id] ?? '?', $suggestion->roleIds);
        $age = $suggestion->ageFrom === null ? '' : $suggestion->ageFrom . '–' . $suggestion->ageTo;
        $amount = '';
        if ($suggestion->amount !== null) {
            $amount = match ($suggestion->type) {
                Tariff::TYPE_PERCENT => Decimal::format($suggestion->amount, $gL10n->getLanguage(), 4, 0) . ' %',
                Tariff::TYPE_FIELD => Money::format($suggestion->amount, 4) . ' × ' . ($this->service->getFieldNames()[$suggestion->fieldId] ?? '?'),
                default => Money::format($suggestion->amount, 2)
            };
        }

        return array(
            'key' => SuggestedTariffService::getKey($suggestion),
            'isReady' => $state === SuggestedTariffService::READY,
            'isWaiting' => $state === SuggestedTariffService::WAITING,
            'exists' => $state === SuggestedTariffService::EXISTS,
            'state' => isset(self::STATES[$state]) ? $gL10n->get(self::STATES[$state]) : '',
            'source' => $gL10n->get(self::SOURCES[$suggestion->source]),
            'name' => Language::translateIfTranslationStrId($suggestion->name),
            'type' => $gL10n->get(match ($suggestion->type) {
                Tariff::TYPE_PERCENT => 'PLG_FINANCE_TYPE_PERCENT',
                Tariff::TYPE_FIELD => 'PLG_FINANCE_TYPE_FIELD',
                default => 'PLG_FINANCE_TYPE_FIXED'
            }),
            'amount' => $amount,
            'role' => count($names) === 1 ? $names[0] : (count($names) > 1 ? $gL10n->get('PLG_FINANCE_MIGRATION_NEW_ROLE') : ''),
            'families' => count($names) > 1 ? $names : array(),
            'per' => $gL10n->get($suggestion->per === Tariff::PER_FAMILY ? 'PLG_FINANCE_PER_FAMILY' : 'PLG_FINANCE_PER_MEMBER'),
            'period' => $suggestion->type === Tariff::TYPE_FIXED ? Role::getCostPeriods($suggestion->period) : '',
            'notes' => array_map(static fn (string $note): string => $gL10n->get(self::NOTES[$note], $note === Suggestion::NOTE_AGE ? array($age) : array()), $suggestion->notes)
        );
    }
}
