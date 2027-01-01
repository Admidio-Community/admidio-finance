<?php
/**
 ***********************************************************************************************
 * Shows the steps of the guided change from Mitgliedsbeitrag
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Migration;

use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Plugins\Plugin;
use Admidio\Infrastructure\Plugins\PluginRegistry;
use Admidio\UI\Presenter\PagePresenter;
use AdmidioPlugin\Finance\Module;
use AdmidioPlugin\Finance\Presenter\Money;
use AdmidioPlugin\Finance\Presenter\PaymentPresenter;
use AdmidioPlugin\Finance\Presenter\PluginPages;
use AdmidioPlugin\Finance\Service\SourceService;
use AdmidioPlugin\Finance\Service\SuggestedTariffService;

/**
 * Builds the page with all steps, the preview of a common role and the list of everything that is deleted at the end.
 * All texts are plain and are escaped in the templates.
 */
final class AssistantPresenter
{
    use PluginPages;

    /** Language keys of title and description by step. */
    private const TEXTS = array(
        Progress::PREPARE => array('PLG_FINANCE_WIZARD_PREPARE', 'PLG_FINANCE_WIZARD_PREPARE_DESC'),
        Progress::SETTINGS => array('PLG_FINANCE_WIZARD_SETTINGS', 'PLG_FINANCE_WIZARD_SETTINGS_DESC'),
        Progress::TARIFFS => array('PLG_FINANCE_WIZARD_TARIFFS', 'PLG_FINANCE_WIZARD_TARIFFS_DESC'),
        Progress::COMPARE => array('PLG_FINANCE_WIZARD_COMPARE', 'PLG_FINANCE_WIZARD_COMPARE_DESC'),
        Progress::SWITCH => array('PLG_FINANCE_WIZARD_SWITCH', 'PLG_FINANCE_WIZARD_SWITCH_DESC'),
        Progress::FINISH => array('PLG_FINANCE_WIZARD_FINISH', 'PLG_FINANCE_WIZARD_FINISH_DESC')
    );

    /** Language keys of what a person has to confirm. */
    private const CONFIRMATIONS = array(
        Progress::PREPARE => array('PLG_FINANCE_WIZARD_CONFIRM_BACKUP', 'PLG_FINANCE_WIZARD_CONFIRM_COLLECTED'),
        Progress::SETTINGS => array('PLG_FINANCE_WIZARD_CONFIRM_SETTINGS'),
        Progress::TARIFFS => array('PLG_FINANCE_WIZARD_CONFIRM_TARIFFS'),
        Progress::COMPARE => array('PLG_FINANCE_WIZARD_CONFIRM_COMPARE'),
        Progress::SWITCH => array('PLG_FINANCE_WIZARD_CONFIRM_SWITCH')
    );

    /** Language keys of the settings. */
    private const SETTINGS = array(
        'finance_age_key_date' => 'PLG_FINANCE_SETTING_KEY_DATE',
        'finance_age_key_date_offset' => 'PLG_FINANCE_SETTING_KEY_DATE_OFFSET',
        'finance_minimum_amount' => 'PLG_FINANCE_SETTING_MINIMUM',
        'finance_round_down' => 'PLG_FINANCE_SETTING_ROUND_DOWN',
        'finance_entry_field' => 'PLG_FINANCE_SOURCE_ENTRY',
        'finance_member_number_format' => 'PLG_FINANCE_SETTING_NUMBER_FORMAT'
    );

    /** Language keys of the key dates. */
    private const KEY_DATES = array(
        'year_end' => 'PLG_FINANCE_KEY_DATE_YEAR_END',
        'year_start' => 'PLG_FINANCE_KEY_DATE_YEAR_START',
        'birthday' => 'PLG_FINANCE_KEY_DATE_BIRTHDAY'
    );

    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param Assistant $assistant Knows the state of the steps.
     * @param array<string,mixed> $settings The result of Module::apply().
     */
    public function __construct(private readonly Plugin $plugin, private readonly Assistant $assistant, private readonly array $settings)
    {
    }

    /**
     * @param string $step One of Progress::STEPS.
     * @return array<int,string> Returns the language keys of what has to be confirmed.
     */
    public static function getConfirmations(string $step): array
    {
        return self::CONFIRMATIONS[$step] ?? array();
    }

    /**
     * @param string $step One of Progress::STEPS.
     * @return string Returns the language key of its title.
     */
    public static function getTitle(string $step): string
    {
        return self::TEXTS[$step][0];
    }

    /**
     * Create the page with all steps.
     * @param int $year The compared year.
     * @param MembershipFee|null $source The preferences of Mitgliedsbeitrag, null if there are none.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function create(int $year, ?MembershipFee $source): PagePresenter
    {
        global $gCurrentSession, $gL10n;

        $isActive = $this->assistant->progress->isActive();
        $isFinished = !$isActive && isset($this->assistant->progress->getStored()[Progress::FINISH]);
        $progress = $isActive ? $this->assistant->getProgress($year) : null;
        $current = $progress?->getCurrent();
        $steps = array();
        foreach ($progress === null ? array() : Progress::STEPS as $step) {
            $isCurrent = $step === $current;
            $steps[] = array(
                'id' => $step,
                'title' => $gL10n->get(self::TEXTS[$step][0]),
                'text' => $gL10n->get(self::TEXTS[$step][1]),
                'isDone' => $progress->isDone($step),
                'isCurrent' => $isCurrent,
                'confirmations' => $isCurrent && $step !== Progress::FINISH && $progress->canConfirm($step) ? array_map(static fn (string $key): string => $gL10n->get($key), self::getConfirmations($step)) : array()
            ) + ($isCurrent ? $this->describe($step, $progress, $year, $source) : array('notes' => array(), 'links' => array(), 'rows' => array(), 'canApply' => false));
        }
        $done = count(array_filter($steps, static fn (array $step): bool => $step['isDone']));

        $page = $this->createPage('adm_finance_migration_steps', $gL10n->get('PLG_FINANCE_MIGRATION'));
        $page->assignSmartyVariable('isActive', $isActive);
        $page->assignSmartyVariable('isFinished', $isFinished);
        $page->assignSmartyVariable('steps', $steps);
        $page->assignSmartyVariable('done', $done);
        $page->assignSmartyVariable('percent', (int)round($done / count(Progress::STEPS) * 100));
        $page->assignSmartyVariable('urlConfirm', $this->url('migration_step_save', array('year' => $year)));
        $page->assignSmartyVariable('urlApply', $this->url('migration_settings_save', array('year' => $year)));
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->addTemplateFile('finance.migration.steps.tpl');

        return $page;
    }

    /**
     * Create the preview of a common role.
     * @param Suggestion $suggestion The suggestion with several roles.
     * @param array<int,array{begin:string,end:string}>|null $members The result of CommonRoleService::plan().
     * @param bool $isWaiting True if other tariffs have to be created first.
     * @param array<int,string> $names Names by ID of the person.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createRole(Suggestion $suggestion, ?array $members, bool $isWaiting, array $names): PagePresenter
    {
        global $gCurrentSession, $gL10n;

        $rows = array();
        foreach ($members ?? array() as $id => $period) {
            $rows[] = array('name' => $names[$id] ?? '?', 'begin' => PaymentPresenter::formatDate($period['begin']), 'end' => $period['end'] >= '9999' ? '' : PaymentPresenter::formatDate($period['end']));
        }
        usort($rows, static fn (array $a, array $b): int => strcoll(mb_strtolower($a['name']), mb_strtolower($b['name'])));

        $page = $this->createPage('adm_finance_migration_role', $gL10n->get('PLG_FINANCE_WIZARD_ROLE'));
        $page->assignSmartyVariable('name', $suggestion->name);
        $page->assignSmartyVariable('families', count($suggestion->roleIds));
        $page->assignSmartyVariable('rows', $rows);
        $page->assignSmartyVariable('problem', match (true) {
            $isWaiting => $gL10n->get('PLG_FINANCE_MIGRATION_WAITING'),
            $members === null => $gL10n->get('PLG_FINANCE_WIZARD_ROLE_FAMILIES'),
            $members === array() => $gL10n->get('PLG_FINANCE_WIZARD_ROLE_EMPTY'),
            default => ''
        });
        $page->assignSmartyVariable('key', SuggestedTariffService::getKey($suggestion));
        $page->assignSmartyVariable('fingerprint', CommonRoleService::getFingerprint($members ?? array()));
        $page->assignSmartyVariable('urlSave', $this->url('migration_role_save'));
        $page->assignSmartyVariable('urlFamilies', $this->url('families'));
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->addTemplateFile('finance.migration.role.tpl');

        return $page;
    }

    /**
     * Create the list of everything that is deleted at the end.
     * @param array{preferences:array<int,string>,texts:array<int,string>,role:array{id:int,name:string,count:int}|null,keptRole:string,menu:array{id:int,name:string}|null,fields:array<int,array{name:string,count:int}>} $plan
     *        The result of CleanupService::plan().
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createFinish(array $plan): PagePresenter
    {
        global $gCurrentOrganization, $gCurrentSession, $gL10n;

        $groups = array();
        if ($plan['fields'] !== array()) {
            $groups[] = array('title' => $gL10n->get('PLG_FINANCE_WIZARD_DELETE_FIELDS'), 'entries' => array_map(static fn (array $field): string => $gL10n->get('PLG_FINANCE_WIZARD_DELETE_VALUES', array($field['name'], (string)$field['count'])), array_values($plan['fields'])));
        }
        if ($plan['role'] !== null) {
            $groups[] = array('title' => $gL10n->get('PLG_FINANCE_WIZARD_DELETE_ROLE'), 'entries' => array($gL10n->get('PLG_FINANCE_WIZARD_DELETE_MEMBERS', array($plan['role']['name'], (string)$plan['role']['count']))));
        }
        if ($plan['menu'] !== null) {
            $groups[] = array('title' => $gL10n->get('PLG_FINANCE_WIZARD_DELETE_MENU'), 'entries' => array($plan['menu']['name']));
        }
        if ($plan['texts'] !== array()) {
            $groups[] = array('title' => $gL10n->get('PLG_FINANCE_WIZARD_DELETE_TEXTS'), 'entries' => $plan['texts']);
        }
        if ($plan['preferences'] !== array()) {
            $groups[] = array('title' => $gL10n->get('PLG_FINANCE_WIZARD_DELETE_SETTINGS'), 'entries' => $plan['preferences']);
        }

        $page = $this->createPage('adm_finance_migration_finish', $gL10n->get('PLG_FINANCE_WIZARD_FINISH'));
        $page->assignSmartyVariable('organization', (string)$gCurrentOrganization->getValue('org_longname', 'database'));
        $page->assignSmartyVariable('groups', $groups);
        $page->assignSmartyVariable('keptRole', $plan['keptRole']);
        $page->assignSmartyVariable('fingerprint', CleanupService::getFingerprint($plan));
        $page->assignSmartyVariable('urlSave', $this->url('migration_finish_save'));
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->addTemplateFile('finance.migration.finish.tpl');

        return $page;
    }

    /**
     * Describe what is left to do in the current step.
     * @param string $step The step.
     * @param Progress $progress The state of all steps.
     * @param int $year The compared year.
     * @param MembershipFee|null $source The preferences of Mitgliedsbeitrag.
     * @return array{notes:array<int,array{text:string,isWarning:bool}>,links:array<int,array{text:string,url:string,icon:string,isPrimary:bool}>,rows:array<int,array<string,string>>,canApply:bool} Returns the
     *         notes, the links to the pages, the settings, and if they can be taken over.
     * @throws Exception
     */
    private function describe(string $step, Progress $progress, int $year, ?MembershipFee $source): array
    {
        global $gL10n;

        $notes = array();
        $links = array();
        $rows = array();
        $canApply = false;
        $note = static function (string $key, array $values = array(), bool $isWarning = true) use (&$notes, $gL10n): void {
            $notes[] = array('text' => $gL10n->get($key, array_map(strval(...), $values)), 'isWarning' => $isWarning);
        };
        $link = static function (string $text, string $url, string $icon, bool $isPrimary = false) use (&$links): void {
            $links[] = array('text' => $text, 'url' => $url, 'icon' => $icon, 'isPrimary' => $isPrimary);
        };

        if ($step === Progress::SETTINGS && $source !== null) {
            $plan = $this->assistant->transfer->plan($source);
            foreach ($plan as $name => $row) {
                $rows[] = array(
                    'label' => $gL10n->get(self::SETTINGS[$name]),
                    'old' => $this->formatSetting($name, $row['old']),
                    'new' => match (true) {
                        $row['problem'] === SettingsTransfer::RESTART => $gL10n->get('PLG_FINANCE_WIZARD_RESTART'),
                        $row['new'] === null => $gL10n->get('PLG_FINANCE_MIGRATION_UNCLEAR'),
                        default => $this->formatSetting($name, $row['new'])
                    },
                    'state' => $row['problem'] !== '' ? 'unclear' : ($row['isSame'] ? 'same' : 'change')
                );
            }
            $canApply = in_array('change', array_column($rows, 'state'), true);
            if (in_array('unclear', array_column($rows, 'state'), true)) {
                $note('PLG_FINANCE_WIZARD_SETTINGS_UNCLEAR');
                $link($gL10n->get('SYS_SETTINGS'), ADMIDIO_URL . FOLDER_MODULES . '/preferences.php?panel=' . $this->plugin->id, 'bi-gear');
            }
        } elseif ($step === Progress::TARIFFS && $source !== null) {
            $tariffs = $this->assistant->countTariffs($source);
            $families = $this->assistant->countFamilies($source);
            if (!$source->hasValidPrefixes()) {
                $note('PLG_FINANCE_MIGRATION_PREFIX_MISSING');
            }
            $note('PLG_FINANCE_WIZARD_OPEN_FAMILIES', array($families), $families > 0);
            $note('PLG_FINANCE_WIZARD_OPEN_TARIFFS', array($tariffs), $tariffs > 0);
            // the common role needs the payers
            $link($gL10n->get('PLG_FINANCE_FAMILIES'), $this->url('families'), 'bi-people-fill', $families > 0);
            $link($gL10n->get('PLG_FINANCE_WIZARD_SUGGESTIONS'), $this->url('migration_tariffs'), 'bi-list-check', $families === 0 && $tariffs > 0);
        } elseif ($step === Progress::COMPARE) {
            if ($progress->openDifferences === null) {
                $note('PLG_FINANCE_WIZARD_NOT_CALCULATED');
            } else {
                $note('PLG_FINANCE_WIZARD_OPEN_DIFFERENCES', array($progress->openDifferences, $year), $progress->openDifferences > 0);
            }
            $link($gL10n->get('PLG_FINANCE_COMPARE') . ' ' . $year, $this->url('compare', array('year' => $year)), 'bi-arrow-left-right', $progress->openDifferences !== 0);
            $link($gL10n->get('PLG_FINANCE_WIZARD_OTHER_YEAR', array((string)($year - 1))), $this->url('migration', array('year' => $year - 1)), 'bi-chevron-left');
            $link($gL10n->get('PLG_FINANCE_WIZARD_OTHER_YEAR', array((string)($year + 1))), $this->url('migration', array('year' => $year + 1)), 'bi-chevron-right');
        } elseif ($step === Progress::SWITCH) {
            $this->describeSwitch($progress, $year, $note, $link);
        } elseif ($step === Progress::FINISH) {
            $this->describeFinish($progress, $note, $link);
        }

        return array('notes' => $notes, 'links' => $links, 'rows' => $rows, 'canApply' => $canApply);
    }

    /**
     * Describe what is left before Finance is responsible.
     * @param Progress $progress The state of all steps.
     * @param int $year The compared year.
     * @param callable $note Adds a note.
     * @param callable $link Adds a link.
     * @return void
     * @throws Exception
     */
    private function describeSwitch(Progress $progress, int $year, callable $note, callable $link): void
    {
        global $gL10n;

        // the switch is confirmed, but somebody has enabled the old plugin again
        $isConfirmed = isset($this->assistant->progress->getStored()[Progress::SWITCH]);
        if (!$isConfirmed && $progress->hasOldFees) {
            if (!$progress->hasFees) {
                $note('PLG_FINANCE_WIZARD_NO_FEES', array($year));
                $link($gL10n->get('PLG_FINANCE_PREVIEW') . ' ' . $year, $this->url('preview', array('year' => $year)), 'bi-calculator', true);
            } else {
                $counts = $this->assistant->countPayments($year);
                $note('PLG_FINANCE_WIZARD_OPEN_PAYMENTS', array($counts[PaidFee::READY], $year), $counts[PaidFee::READY] > 0);
                $rest = $counts[PaidFee::CHECK] + $counts[PaidFee::BLOCKED];
                if ($rest > 0) {
                    $note('PLG_FINANCE_WIZARD_CHECK_PAYMENTS', array($rest));
                }
                if ($this->settings[Module::Payments->value]) {
                    $link($gL10n->get('PLG_FINANCE_PAID_FEES'), $this->url('paid', array('year' => $year)), 'bi-cash-coin', $counts[PaidFee::READY] > 0);
                } elseif ($counts[PaidFee::READY] + $rest > 0) {
                    $note('PLG_FINANCE_WIZARD_PAYMENTS_OFF');
                    $link($gL10n->get('PLG_FINANCE_MODULES'), $this->url('modules'), 'bi-toggles', true);
                }
            }
        }
        if ($progress->isOldEnabled) {
            $note('PLG_FINANCE_WIZARD_DISABLE');
            if (!$this->assistant->old->keepsData()) {
                $note('PLG_FINANCE_WIZARD_UNINSTALL_PAGE');
            }
            $link($gL10n->get('PLG_FINANCE_WIZARD_PLUGINS'), $this->getPluginsUrl(), 'bi-puzzle');
        }
    }

    /**
     * Describe what is left before the old data can be deleted.
     * @param Progress $progress The state of all steps.
     * @param callable $note Adds a note.
     * @param callable $link Adds a link.
     * @return void
     * @throws Exception
     */
    private function describeFinish(Progress $progress, callable $note, callable $link): void
    {
        global $gL10n;

        $old = $this->assistant->old;
        $note('PLG_FINANCE_WIZARD_USABLE', array(), false);
        // version 6 and the older betas of version 7 have a page that deletes the data even if Finance needs them
        if ($progress->isOldPresent && !$old->keepsData()) {
            $note('PLG_FINANCE_WIZARD_UNINSTALL_PAGE');
        }
        // the removal affects every organization at once
        if ($progress->openOrganizations > 0) {
            $note('PLG_FINANCE_WIZARD_WAITING', array(implode(', ', $this->assistant->progress->getWaitingFor())));
        } elseif ($old->isInstalled()) {
            $enabled = PluginRegistry::getEnabledOrganizations(OldPlugin::ID);
            if ($enabled !== array()) {
                $note('PLG_FINANCE_WIZARD_ENABLED', array(implode(', ', $enabled)));
            }
            $note($old->keepsData() ? 'PLG_FINANCE_WIZARD_REMOVE' : 'PLG_FINANCE_WIZARD_KEEP');
        } elseif ($old->isLegacy()) {
            $note('PLG_FINANCE_WIZARD_REMOVE_LEGACY');
        }
        if ($progress->isOldPresent) {
            $link($gL10n->get('PLG_FINANCE_WIZARD_PLUGINS'), $this->getPluginsUrl(), 'bi-puzzle');
        }
        if ($progress->canConfirm(Progress::FINISH)) {
            $link($gL10n->get('PLG_FINANCE_WIZARD_SHOW_LIST'), $this->url('migration_finish'), 'bi-list-check', true);
        }
    }

    /**
     * @return string Returns the address of the plugin manager of Admidio.
     */
    private function getPluginsUrl(): string
    {
        return ADMIDIO_URL . FOLDER_MODULES . '/plugins.php';
    }

    /**
     * @param string $name Name of the setting.
     * @param string $value The stored value.
     * @return string Returns the text for the page.
     * @throws Exception
     */
    private function formatSetting(string $name, string $value): string
    {
        global $gCurrentOrgId, $gDb, $gL10n;

        return match ($name) {
            'finance_age_key_date' => isset(self::KEY_DATES[$value]) ? $gL10n->get(self::KEY_DATES[$value]) : $value,
            'finance_minimum_amount' => is_numeric(str_replace(',', '.', $value)) ? Money::format((float)str_replace(',', '.', $value), 2) : $value,
            'finance_round_down' => $gL10n->get($value === '1' ? 'SYS_YES' : 'SYS_NO'),
            'finance_entry_field' => $value === '' ? $gL10n->get('PLG_FINANCE_MIGRATION_BEGIN_ROLE') : ((new SourceService($gDb, (int)$gCurrentOrgId))->getDateFields()[$value] ?? '?'),
            default => $value
        };
    }
}
