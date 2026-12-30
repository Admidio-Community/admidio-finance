<?php
/**
 ***********************************************************************************************
 * Page that connects family roles with their payers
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
use Admidio\UI\Presenter\PagePresenter;
use AdmidioPlugin\Finance\Migration\Family;
use AdmidioPlugin\Finance\Service\FamilyService;
use AdmidioPlugin\Finance\Service\MemberService;
use AdmidioPlugin\Finance\Service\MigrationService;
use AdmidioPlugin\Finance\Service\SourceService;
use DateTimeImmutable;

/**
 * Shows the proposals grouped by what a person has to do, and what has been created so far.
 */
final class FamilyPresenter
{
    /** Longest list on one page. A form with many more fields would be cut off by PHP. */
    public const PAGE_SIZE = 200;

    /** Language keys of the groups. */
    private const STATUSES = array(
        Family::CLEAR => 'PLG_FINANCE_FAMILIES_CLEAR',
        Family::CONFIRM => 'PLG_FINANCE_FAMILIES_CONFIRM',
        Family::CHOOSE => 'PLG_FINANCE_FAMILIES_CHOOSE',
        Family::CONFLICT => 'PLG_FINANCE_FAMILIES_CONFLICT',
        Family::DONE => 'PLG_FINANCE_FAMILIES_DONE'
    );

    /** Language keys that explain what to do in a group. */
    private const HELP = array(
        Family::CLEAR => 'PLG_FINANCE_FAMILIES_CLEAR_DESC',
        Family::CONFIRM => 'PLG_FINANCE_FAMILIES_CONFIRM_DESC',
        Family::CHOOSE => 'PLG_FINANCE_FAMILIES_CHOOSE_DESC',
        Family::CONFLICT => 'PLG_FINANCE_FAMILIES_CONFLICT_DESC',
        Family::DONE => 'PLG_FINANCE_FAMILIES_DONE_DESC'
    );

    /** Language keys of the reasons. */
    private const REASONS = array(
        Family::REASON_SINGLE => 'PLG_FINANCE_FAMILIES_SINGLE',
        Family::REASON_NO_LEADER => 'PLG_FINANCE_FAMILIES_NO_LEADER',
        Family::REASON_NO_IBAN => 'PLG_FINANCE_FAMILIES_NO_IBAN',
        Family::REASON_SEVERAL_LEADERS => 'PLG_FINANCE_FAMILIES_SEVERAL_LEADERS',
        Family::REASON_MINOR => 'PLG_FINANCE_FAMILIES_MINOR',
        Family::REASON_PARTLY => 'PLG_FINANCE_FAMILIES_PARTLY',
        Family::REASON_TWO_FAMILIES => 'PLG_FINANCE_FAMILIES_TWO',
        Family::REASON_OTHER_PAYER => 'PLG_FINANCE_FAMILIES_OTHER_PAYER'
    );

    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param MigrationService $migration Reads the data of Mitgliedsbeitrag.
     * @param FamilyService $families Plans and connects the families.
     * @param MemberService $members For the names.
     * @param SourceService $sources For the name of the relationship type.
     */
    public function __construct(private readonly Plugin $plugin, private readonly MigrationService $migration, private readonly FamilyService $families, private readonly MemberService $members, private readonly SourceService $sources)
    {
    }

    /**
     * Create the page.
     * @param string $status The group to show, empty for the first one that needs work.
     * @param int $linked Number of families that have just been connected.
     * @param int $removed Number of connections that have just been removed.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function create(string $status = '', int $linked = 0, int $removed = 0): PagePresenter
    {
        global $gL10n, $gCurrentSession;

        $source = $this->migration->getMembershipFee();
        $hasType = $this->families->hasRelationType();
        $families = $source !== null && $hasType ? $this->families->getFamilies($source) : array();
        $counts = array_merge(array_fill_keys(Family::STATUSES, 0), array_count_values(array_map(static fn (Family $family): string => $family->status, $families)));
        if (!isset($counts[$status])) {
            $status = (string)(array_key_first(array_filter($counts)) ?? Family::CLEAR);
        }
        $shown = array_slice(array_filter($families, static fn (Family $family): bool => $family->status === $status), 0, self::PAGE_SIZE);
        $runs = $this->families->getRuns();

        $ids = array_column($runs, 'userId');
        foreach ($shown as $family) {
            array_push($ids, ...$family->memberIds);
        }
        $names = $this->members->getNames($ids);

        $page = PagePresenter::withHtmlIDAndHeadline('adm_finance_families', $gL10n->get('PLG_FINANCE_FAMILIES'));
        $page->addTemplateFolder($this->plugin->getDirectory(Plugin::DIR_TEMPLATES));
        $page->assignSmartyVariable('found', $source !== null);
        $page->assignSmartyVariable('prefixMissing', $source !== null && !$source->hasValidPrefixes());
        $page->assignSmartyVariable('hasType', $hasType);
        $relation = $this->sources->getRelationTypes()[(string)$this->plugin->getSettingValues()['finance_payer_relation_type']] ?? '';
        $page->assignSmartyVariable('relation', $relation);
        // a type like "parent" would also be given to the partner of the payer
        $page->assignSmartyVariable('isOwnType', str_contains($relation, $gL10n->get('PLG_FINANCE_RELATION_PAYER')));
        $page->assignSmartyVariable('urlSources', $this->url('sources'));
        $page->assignSmartyVariable('urlLink', $this->url('families_save'));
        $page->assignSmartyVariable('urlUndo', $this->url('families_undo'));
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->assignSmartyVariable('message', match (true) {
            $linked > 0 => $gL10n->get('PLG_FINANCE_FAMILIES_LINKED', array((string)$linked)),
            $removed > 0 => $gL10n->get('PLG_FINANCE_FAMILIES_REMOVED', array((string)$removed)),
            default => ''
        });
        $page->assignSmartyVariable('tabs', array_map(fn (string $key): array => array(
            'label' => $gL10n->get(self::STATUSES[$key]), 'count' => $counts[$key], 'active' => $key === $status, 'url' => $this->url('families', array('status' => $key))
        ), Family::STATUSES));
        $page->assignSmartyVariable('status', $status);
        $page->assignSmartyVariable('help', $gL10n->get(self::HELP[$status]));
        $page->assignSmartyVariable('more', max(0, $counts[$status] - self::PAGE_SIZE));
        $page->assignSmartyVariable('families', array_map(fn (Family $family): array => $this->describe($family, $names), array_values($shown)));
        $page->assignSmartyVariable('runs', array_map(static fn (array $run): array => array(
            'id' => $run['run'],
            'time' => (new DateTimeImmutable($run['time']))->format($GLOBALS['gSettingsManager']->getString('system_date') . ' ' . $GLOBALS['gSettingsManager']->getString('system_time')),
            'user' => $names[$run['userId']] ?? '',
            'count' => $run['count']
        ), $runs));
        $page->addTemplateFile('finance.families.tpl');

        return $page;
    }

    /**
     * Describe a family. All texts are plain and are escaped in the template.
     * @param Family $family The family.
     * @param array<int,string> $names Names by ID of the person.
     * @return array<string,mixed> Returns the texts for the template.
     * @throws Exception
     */
    private function describe(Family $family, array $names): array
    {
        global $gL10n;

        $roleNames = $this->migration->getRoleNames();
        $toNames = static fn (array $ids): array => array_map(static fn (int $id): string => $names[$id] ?? '?', $ids);
        $candidates = array();
        foreach ($family->candidates as $id) {
            $candidates[$id] = $names[$id] ?? '?';
        }

        return array(
            'key' => $family->key(),
            'roles' => array_map(static fn (int $id): string => Language::translateIfTranslationStrId($roleNames[$id] ?? '?'), $family->roleIds),
            'payerId' => $family->payerId,
            'payer' => $family->payerId === null ? '' : ($names[$family->payerId] ?? '?'),
            'others' => $toNames(array_values(array_diff($family->memberIds, array($family->payerId)))),
            'concerned' => $toNames($family->concerned),
            'candidates' => $candidates,
            'reasons' => array_map(static fn (string $reason): string => $gL10n->get(self::REASONS[$reason]), $family->reasons)
        );
    }

    /**
     * @param string $mode The mode of the page.
     * @param array<string,mixed> $parameters Further parameters.
     * @return string Returns the address.
     */
    private function url(string $mode, array $parameters = array()): string
    {
        return SecurityUtils::encodeUrl($this->plugin->getUrl('index.php'), array_merge(array('mode' => $mode), $parameters));
    }
}
