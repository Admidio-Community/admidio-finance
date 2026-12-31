<?php
/**
 ***********************************************************************************************
 * Pages of the tariff list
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
use Admidio\UI\Presenter\FormPresenter;
use Admidio\UI\Presenter\PagePresenter;
use AdmidioPlugin\Finance\Calculation\Composition;
use AdmidioPlugin\Finance\Calculation\Decimal;
use AdmidioPlugin\Finance\Calculation\GroupCheck;
use AdmidioPlugin\Finance\Calculation\Options;
use AdmidioPlugin\Finance\Calculation\Tariff;
use AdmidioPlugin\Finance\Entity\TariffRecord;
use AdmidioPlugin\Finance\Service\TariffInput;
use AdmidioPlugin\Finance\Service\TariffService;
use InvalidArgumentException;

/**
 * Builds the list of tariffs and the form for one tariff.
 */
final class TariffPresenter
{
    /**
     * @param Plugin $plugin The plugin, for its addresses, templates and preferences.
     * @param TariffService $service The tariff list of the current organization.
     */
    public function __construct(private readonly Plugin $plugin, private readonly TariffService $service)
    {
    }

    /**
     * Create the page with the tariff list.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createList(): PagePresenter
    {
        global $gL10n, $gCurrentUser;

        $page = PagePresenter::withHtmlIDAndHeadline('adm_finance_tariffs', $gL10n->get('PLG_FINANCE_TARIFFS'));
        $page->addTemplateFolder($this->plugin->getDirectory(Plugin::DIR_TEMPLATES));
        $page->addPageFunctionsMenuItem('menu_item_finance_tariff_add', $gL10n->get('PLG_FINANCE_TARIFF_ADD'), $this->url('edit'), 'bi-plus-circle-fill');
        $page->assignSmartyVariable('tariffs', $this->getCards());
        $page->assignSmartyVariable('findings', $this->getFindings());
        $page->assignSmartyVariable('rules', $this->getRules());
        $page->assignSmartyVariable('urlAdd', $this->url('edit'));
        $page->assignSmartyVariable('urlPreview', $this->url('preview'));
        $page->assignSmartyVariable('urlPreferences', $gCurrentUser->isAdministrator() ? ADMIDIO_URL . FOLDER_MODULES . '/preferences.php?panel=' . $this->plugin->id : '');
        $page->addTemplateFile('finance.tariffs.tpl');

        return $page;
    }

    /**
     * Create the page with the form of a tariff.
     * @param string $uuid UUID of the tariff, empty for a new one.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createForm(string $uuid): PagePresenter
    {
        global $gL10n, $gCurrentSession, $gSettingsManager;

        $record = $this->service->getRecord($uuid);
        $isNew = $record->isNewRecord();
        $id = (int)$record->getValue('ftr_id');
        $language = $gL10n->getLanguage();
        $currency = $gSettingsManager->getString('system_currency');
        $type = $isNew ? Tariff::TYPE_FIXED : (string)$record->getValue('ftr_type', 'database');

        $amount = '';
        if (!$isNew && $type !== Tariff::TYPE_TIERS) {
            $amount = Decimal::format((float)$record->getValue('ftr_amount', 'database'), $language, $type === Tariff::TYPE_FIXED ? 2 : 4, $type === Tariff::TYPE_PERCENT ? 0 : 2);
        }
        $tiers = array_filter(explode(';', (string)$record->getValue('ftr_tiers', 'database')), static fn (string $tier): bool => $tier !== '');

        $page = PagePresenter::withHtmlIDAndHeadline('adm_finance_tariff_edit', $gL10n->get($isNew ? 'PLG_FINANCE_TARIFF_ADD' : 'PLG_FINANCE_TARIFF_EDIT'));
        $page->addTemplateFolder($this->plugin->getDirectory(Plugin::DIR_TEMPLATES));
        $page->addJavascript($this->getFormScript(), true);

        $form = new FormPresenter('adm_finance_tariff_form', 'finance.tariff.edit.tpl', $this->url('save', $uuid), $page);
        $required = array('property' => FormPresenter::FIELD_REQUIRED);

        $form->addInput('ftr_name', $gL10n->get('SYS_NAME'), (string)$record->getValue('ftr_name'), $required + array('maxLength' => 100));
        $form->addSelectBox('ftr_rol_id', $gL10n->get('SYS_ROLE'), $this->escapeEntries($this->service->getRoles((int)$record->getValue('ftr_rol_id'))), $required + array(
            'defaultValue' => (int)$record->getValue('ftr_rol_id'),
            'search' => true,
            'helpTextId' => 'PLG_FINANCE_ROLE_DESC'
        ));
        $form->addSelectBox('ftr_type', $gL10n->get('PLG_FINANCE_TYPE'), $this->getTypes(), $required + array(
            'defaultValue' => $type,
            'showContextDependentFirstEntry' => false,
            'helpTextId' => 'PLG_FINANCE_TYPE_DESC'
        ));
        $form->addInput('ftr_amount', $gL10n->get('PLG_FINANCE_AMOUNT'), $amount, array('maxLength' => 20, 'helpTextId' => array('PLG_FINANCE_AMOUNT_DESC', array(SecurityUtils::encodeHTML($currency)))));
        $form->addMultilineTextInput(
            'ftr_tiers',
            $gL10n->get('PLG_FINANCE_TIERS'),
            implode("\n", array_map(static fn (string $tier): string => Decimal::format((float)$tier, $language), $tiers)),
            4,
            array('helpTextId' => 'PLG_FINANCE_TIERS_DESC')
        );
        $form->addSelectBox('ftr_usf_id', $gL10n->get('PLG_FINANCE_FIELD'), array_map(SecurityUtils::encodeHTML(...), $this->service->getNumberFields()), array(
            'defaultValue' => (int)$record->getValue('ftr_usf_id'),
            'helpTextId' => 'PLG_FINANCE_FIELD_DESC'
        ));
        $form->addSelectBox('ftr_percent_of', $gL10n->get('PLG_FINANCE_PERCENT_OF'), array_map(SecurityUtils::encodeHTML(...), $this->service->getPercentTargets($id)), array(
            'defaultValue' => array_filter(explode(',', (string)$record->getValue('ftr_percent_of', 'database'))),
            'multiselect' => true,
            'helpTextId' => 'PLG_FINANCE_PERCENT_OF_DESC'
        ));
        $replaces = $this->service->getReplaceTargets($id);
        $form->addSelectBox('ftr_per', $gL10n->get('PLG_FINANCE_PER'), array(
            Tariff::PER_MEMBER => $gL10n->get('PLG_FINANCE_PER_MEMBER'),
            Tariff::PER_FAMILY => $gL10n->get('PLG_FINANCE_PER_FAMILY')
        ), array(
            'defaultValue' => $isNew ? Tariff::PER_MEMBER : (string)$record->getValue('ftr_per', 'database'),
            'showContextDependentFirstEntry' => false,
            'helpTextId' => 'PLG_FINANCE_PER_DESC'
        ));
        $form->addSelectBox('ftr_period', $gL10n->get('SYS_CONTRIBUTION_PERIOD'), Role::getCostPeriods(), array(
            'defaultValue' => $isNew ? 1 : (int)$record->getValue('ftr_period'),
            'showContextDependentFirstEntry' => false,
            'helpTextId' => 'PLG_FINANCE_PERIOD_DESC'
        ));
        $form->addInput('ftr_group', $gL10n->get('PLG_FINANCE_GROUP'), SecurityUtils::encodeHTML(self::groupName((string)$record->getValue('ftr_group', 'database'))), array('maxLength' => TariffInput::GROUP_LENGTH, 'helpTextId' => 'PLG_FINANCE_GROUP_DESC'));
        $page->assignSmartyVariable('tariffGroups', $this->getGroups());
        $age = array('type' => 'number', 'minNumber' => 0, 'maxNumber' => 150, 'step' => 1);
        $form->addInput('ftr_age_from', $gL10n->get('PLG_FINANCE_AGE_FROM'), (string)$record->getValue('ftr_age_from'), $age);
        $form->addInput('ftr_age_to', $gL10n->get('PLG_FINANCE_AGE_TO'), (string)$record->getValue('ftr_age_to'), $age + array('helpTextId' => 'PLG_FINANCE_AGE_DESC'));
        $form->addMultilineTextInput('ftr_composition', $gL10n->get('PLG_FINANCE_COMPOSITION'), (string)$record->getValue('ftr_composition'), 3, array('helpTextId' => 'PLG_FINANCE_COMPOSITION_DESC'));
        $form->addCheckbox('ftr_from_two', $gL10n->get('PLG_FINANCE_FROM_TWO'), (int)$record->getValue('ftr_min_people') > 1, array('helpTextId' => 'PLG_FINANCE_FROM_TWO_DESC'));
        $form->addSelectBox('ftr_replaces', $gL10n->get('PLG_FINANCE_REPLACES'), array_map(SecurityUtils::encodeHTML(...), $replaces), array(
            'defaultValue' => array_filter(explode(',', (string)$record->getValue('ftr_replaces', 'database'))),
            'multiselect' => true,
            'helpTextId' => 'PLG_FINANCE_REPLACES_DESC'
        ));
        $year = array('type' => 'number', 'minNumber' => 1900, 'maxNumber' => 9999, 'step' => 1);
        $form->addInput('ftr_year_from', $gL10n->get('PLG_FINANCE_YEAR_FROM'), (string)$record->getValue('ftr_year_from'), $year);
        $form->addInput('ftr_year_to', $gL10n->get('PLG_FINANCE_YEAR_TO'), (string)$record->getValue('ftr_year_to'), $year + array('helpTextId' => 'PLG_FINANCE_YEAR_DESC'));
        $form->addInput('ftr_text', $gL10n->get('PLG_FINANCE_TEXT'), (string)$record->getValue('ftr_text'), array('maxLength' => 140, 'helpTextId' => 'PLG_FINANCE_TEXT_DESC'));
        $form->addSelectBox('ftr_offer', $gL10n->get('PLG_FINANCE_OFFER'), array(
            Tariff::OFFER_SELF => $gL10n->get('PLG_FINANCE_OFFER_SELF'),
            Tariff::OFFER_PAYER => $gL10n->get('PLG_FINANCE_OFFER_PAYER'),
            Tariff::OFFER_BOTH => $gL10n->get('PLG_FINANCE_OFFER_BOTH')
        ), array('defaultValue' => (string)$record->getValue('ftr_offer', 'database'), 'helpTextId' => 'PLG_FINANCE_OFFER_DESC'));
        $form->addSubmitButton('adm_button_save', $gL10n->get('SYS_SAVE'), array('icon' => 'bi-check-lg', 'class' => 'offset-sm-3'));

        $page->assignSmartyVariable('userCreatedName', $record->getNameOfCreatingUser());
        $page->assignSmartyVariable('userCreatedTimestamp', $record->getValue('ftr_timestamp_create'));
        $page->assignSmartyVariable('lastUserEditedName', $record->getNameOfLastEditingUser());
        $page->assignSmartyVariable('lastUserEditedTimestamp', $record->getValue('ftr_timestamp_change'));
        $form->addToHtmlPage();
        $gCurrentSession->addFormObject($form);

        return $page;
    }

    /**
     * @param string $mode Mode of the page.
     * @param string $uuid UUID of a tariff.
     * @return string Returns the address of the page.
     */
    private function url(string $mode, string $uuid = ''): string
    {
        $parameters = array('mode' => $mode);
        if ($uuid !== '') {
            $parameters['uuid'] = $uuid;
        }

        return SecurityUtils::encodeUrl($this->plugin->getUrl('index.php'), $parameters);
    }

    /**
     * @return array<string,string> Returns the translated names of the types.
     */
    private function getTypes(): array
    {
        global $gL10n;

        $types = array();
        foreach (Tariff::TYPES as $type) {
            $types[$type] = $gL10n->get('PLG_FINANCE_TYPE_' . strtoupper($type));
        }

        return $types;
    }

    /**
     * Escape the names in the entries of a select box, because its template prints them as they are.
     * @param array<int,array{int,string,string}> $entries ID, name and group.
     * @return array<int,array{int,string,string}> Returns the entries with translated and escaped names.
     */
    private function escapeEntries(array $entries): array
    {
        return array_map(static fn (array $entry): array => array(
            $entry[0],
            SecurityUtils::encodeHTML(Language::translateIfTranslationStrId($entry[1])),
            Language::translateIfTranslationStrId($entry[2])
        ), $entries);
    }

    /**
     * Prepare the tariffs for the template. All texts are plain and are escaped there.
     * @return array<int,array<string,mixed>> Returns one array per tariff.
     * @throws Exception
     */
    private function getCards(): array
    {
        global $gL10n, $gCurrentSession;

        $language = $gL10n->getLanguage();
        $rows = $this->service->getRows();
        $types = $this->getTypes();
        $cards = array();

        foreach ($rows as $row) {
            $tariff = TariffRecord::toTariff($row);
            $uuid = (string)$row['ftr_uuid'];
            $warnings = array();
            if ($tariff->roleId === null) {
                $warnings[] = $gL10n->get('PLG_FINANCE_ROLE_DELETED');
            } elseif (!$row['rol_valid']) {
                $warnings[] = $gL10n->get('PLG_FINANCE_ROLE_INACTIVE');
            }
            if ($tariff->type === Tariff::TYPE_FIELD && $tariff->fieldId === null) {
                $warnings[] = $gL10n->get('PLG_FINANCE_FIELD_DELETED');
            }

            $tiers = array();
            foreach ($tariff->tiers as $index => $amount) {
                $isLast = $index === count($tariff->tiers) - 1;
                $tiers[] = array(
                    'label' => $gL10n->get($isLast ? 'PLG_FINANCE_TIER_LAST' : 'PLG_FINANCE_TIER', array((string)($index + 1))),
                    'amount' => Money::format($amount)
                );
            }

            $cards[] = array(
                'uuid' => $uuid,
                'name' => $tariff->name,
                'type' => $types[$tariff->type],
                'amount' => match ($tariff->type) {
                    Tariff::TYPE_FIXED => Money::format($tariff->amount),
                    Tariff::TYPE_PERCENT => Decimal::format($tariff->amount, $language, 4, 0) . ' %',
                    Tariff::TYPE_FIELD => Money::format($tariff->amount, 4) . ' × ' . Language::translateIfTranslationStrId((string)$row['usf_name']),
                    default => ''
                },
                'tiers' => $tiers,
                'role' => Language::translateIfTranslationStrId((string)$row['rol_name']),
                'per' => $gL10n->get($tariff->per === Tariff::PER_FAMILY ? 'PLG_FINANCE_PER_FAMILY' : 'PLG_FINANCE_PER_MEMBER'),
                'period' => in_array($tariff->type, array(Tariff::TYPE_FIXED, Tariff::TYPE_TIERS), true) ? Role::getCostPeriods($tariff->period) : '',
                'age' => $this->range($tariff->ageFrom, $tariff->ageTo),
                'years' => $this->range($tariff->yearFrom, $tariff->yearTo),
                'composition' => $tariff->composition instanceof Composition ? explode("\n", $tariff->composition->toText()) : array(),
                'group' => $tariff->isExclusive() ? self::groupName($tariff->group) : '',
                'fromTwo' => $tariff->per === Tariff::PER_FAMILY ? $gL10n->get($tariff->minPeople > 1 ? 'SYS_YES' : 'SYS_NO') : '',
                'percentOf' => array_map(static fn (int $id): string => (string)($rows[$id]['ftr_name'] ?? '?'), $tariff->percentOf),
                'replaces' => array_map(static fn (int $id): string => (string)($rows[$id]['ftr_name'] ?? '?'), $tariff->replaces),
                // the same condition as in the form, so that a missing selection is visible
                'canReplace' => $tariff->per === Tariff::PER_FAMILY && $tariff->type !== Tariff::TYPE_PERCENT && $tariff->period !== -1,
                'isPercent' => $tariff->type === Tariff::TYPE_PERCENT,
                'text' => $tariff->text,
                'warnings' => $warnings,
                'actions' => array(
                    array('id' => 'edit', 'url' => $this->url('edit', $uuid), 'icon' => 'bi bi-pencil-square', 'tooltip' => $gL10n->get('SYS_EDIT')),
                    array(
                        'id' => 'delete',
                        'dataHref' => 'callUrlHideElement(\'adm_finance_tariff_' . $uuid . '\', \'' . $this->url('delete', $uuid) . '\', \'' . $gCurrentSession->getCsrfToken() . '\')',
                        'dataMessage' => $gL10n->get('SYS_WANT_DELETE_ENTRY', array(SecurityUtils::encodeHTML($tariff->name))),
                        'icon' => 'bi bi-trash',
                        'tooltip' => $gL10n->get('SYS_DELETE')
                    )
                )
            );
        }

        return $cards;
    }

    /**
     * @param string $group The stored name of a group.
     * @return string Returns the name, for the default group the translated one.
     */
    public static function groupName(string $group): string
    {
        global $gL10n;

        return $group === '' ? $gL10n->get('PLG_FINANCE_GROUP_DEFAULT') : $group;
    }

    /**
     * @return array<string,string> Returns the names of all groups in use, for suggestions in the form.
     * @throws Exception
     */
    private function getGroups(): array
    {
        $groups = array('' => self::groupName(''));
        foreach ($this->service->getTariffs() as $tariff) {
            $groups[$tariff->groupKey()] ??= $tariff->group;
        }

        return $groups;
    }

    /**
     * Describe overlaps and gaps within the tariff groups. The texts are plain and are escaped in the template.
     * @return array{overlap:array<int,string>,gap:array<int,string>} Returns the texts.
     * @throws Exception
     */
    private function getFindings(): array
    {
        global $gL10n;

        $rows = $this->service->getRows();
        $texts = array(GroupCheck::OVERLAP => array(), GroupCheck::GAP => array());
        foreach (GroupCheck::check($this->service->getTariffs(), (int)date('Y')) as $finding) {
            $first = $finding['tariffs'][0];
            $age = $this->range($finding['from'], $finding['to']);
            $group = self::groupName($first->group);
            if ($finding['type'] === GroupCheck::GAP) {
                $text = $gL10n->get('PLG_FINANCE_GROUP_GAP', array($group, Language::translateIfTranslationStrId((string)$rows[$first->id]['rol_name']), $age));
            } elseif ($age === '') {
                $text = $gL10n->get('PLG_FINANCE_GROUP_OVERLAP_ALL', array($group, $first->name, $finding['tariffs'][1]->name));
            } else {
                $text = $gL10n->get('PLG_FINANCE_GROUP_OVERLAP', array($group, $first->name, $finding['tariffs'][1]->name, $age));
            }
            if ($finding['year'] !== null) {
                $text .= ' (' . $gL10n->get('PLG_FINANCE_RANGE_FROM', array((string)$finding['year'])) . ')';
            }
            $texts[$finding['type']][] = $text;
        }

        return $texts;
    }

    /**
     * Describe an open or closed range.
     * @param int|null $from Lower limit.
     * @param int|null $to Upper limit.
     * @return string Returns the range, empty without limits.
     */
    private function range(?int $from, ?int $to): string
    {
        global $gL10n;

        return match (true) {
            $from === null && $to === null => '',
            $to === null => $gL10n->get('PLG_FINANCE_RANGE_FROM', array((string)$from)),
            $from === null => $gL10n->get('PLG_FINANCE_RANGE_TO', array((string)$to)),
            $from === $to => (string)$from,
            default => $from . '–' . $to
        };
    }

    /**
     * Prepare the rules from the preferences for the template.
     * @return array{error:bool,items:array<int,array{label:string,value:string}>} Returns the rules.
     */
    private function getRules(): array
    {
        global $gL10n, $gSettingsManager;

        try {
            $options = Options::fromSettings((int)date('Y'), $this->plugin->getSettingValues());
        } catch (InvalidArgumentException) {
            return array('error' => true, 'items' => array());
        }


        return array('error' => false, 'items' => array(
            array('label' => $gL10n->get('PLG_FINANCE_SETTING_KEY_DATE'), 'value' => $options->keyDate === Options::KEY_DATE_BIRTHDAY
                ? $gL10n->get('PLG_FINANCE_KEY_DATE_BIRTHDAY') : $options->ageDate()->format($gSettingsManager->getString('system_date'))),
            array('label' => $gL10n->get('PLG_FINANCE_SETTING_TARIFF_KEY_DATE'), 'value' => $gL10n->get($options->tariffKeyDate === Options::KEY_DATE_YEAR_START
                ? 'PLG_FINANCE_TARIFF_KEY_DATE_START' : 'PLG_FINANCE_TARIFF_KEY_DATE_END')),
            array('label' => $gL10n->get('PLG_FINANCE_SETTING_MINIMUM'), 'value' => $options->minimum > 0 ? Money::format($options->minimum) : $gL10n->get('PLG_FINANCE_NONE')),
            array('label' => $gL10n->get('PLG_FINANCE_SETTING_MAXIMUM'), 'value' => $options->maximum === null ? $gL10n->get('PLG_FINANCE_NONE') : Money::format($options->maximum)),
            array('label' => $gL10n->get('PLG_FINANCE_SETTING_ROUND_DOWN'), 'value' => $gL10n->get($options->roundDown ? 'SYS_YES' : 'SYS_NO'))
        ));
    }

    /**
     * @return string Returns the script that shows only the fields of the chosen type.
     */
    private function getFormScript(): string
    {
        return '
            function financeShowFields() {
                const type = $("#ftr_type").val();
                const family = type === "percent" || type === "tiers" || (type === "fixed" && $("#ftr_per").val() === "family");
                $("#ftr_amount_group").toggle(type !== "tiers");
                $("#ftr_tiers_group").toggle(type === "tiers");
                $("#ftr_usf_id_group").toggle(type === "field");
                $("#ftr_percent_of_group").toggle(type === "percent");
                $("#ftr_per_group").toggle(type === "fixed");
                $("#ftr_period_group").toggle(type === "fixed" || type === "tiers");
                $("#ftr_group_group").toggle((type === "fixed" || type === "tiers") && $("#ftr_period").val() !== "-1");
                $("#ftr_composition_group").toggle(family);
                $("#ftr_from_two_group").closest(".row").toggle(family);
                $("#ftr_replaces_group").toggle(family && type !== "percent" && $("#ftr_period").val() !== "-1");
            }
            $("#ftr_group").attr("list", "adm_finance_groups");
            $("#ftr_type, #ftr_per, #ftr_period").on("change", financeShowFields);
            financeShowFields();';
    }
}
