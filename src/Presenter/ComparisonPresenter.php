<?php
/**
 ***********************************************************************************************
 * Page that compares the fees of Mitgliedsbeitrag with the new ones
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
use AdmidioPlugin\Finance\Migration\Comparison;
use AdmidioPlugin\Finance\Migration\ComparisonRow;
use AdmidioPlugin\Finance\Service\ComparisonService;
use AdmidioPlugin\Finance\Service\FeeService;
use AdmidioPlugin\Finance\Service\MemberService;
use InvalidArgumentException;

/**
 * Shows one row per payer. Differences stay open until somebody explains them.
 */
final class ComparisonPresenter
{
    public const OPEN = 'open';
    public const EXPLAINED = 'explained';
    public const SAME = 'same';
    public const STATUSES = array(self::OPEN, self::EXPLAINED, self::SAME);

    /** Longest list on one page. */
    public const PAGE_SIZE = 200;

    /** Language keys of the groups. */
    private const LABELS = array(
        self::OPEN => 'PLG_FINANCE_COMPARE_OPEN',
        self::EXPLAINED => 'PLG_FINANCE_COMPARE_EXPLAINED',
        self::SAME => 'PLG_FINANCE_COMPARE_SAME'
    );

    /** Language keys of the possible reasons. */
    private const NOTES = array(
        Comparison::NOTE_OTHER_PAYER => 'PLG_FINANCE_COMPARE_OTHER_PAYER',
        Comparison::NOTE_UNREADABLE => 'PLG_FINANCE_COMPARE_UNREADABLE',
        Comparison::NOTE_PROVISIONAL => 'PLG_FINANCE_COMPARE_PROVISIONAL',
        Comparison::NOTE_ENTRY => 'PLG_FINANCE_COMPARE_ENTRY',
        Comparison::NOTE_EXIT => 'PLG_FINANCE_COMPARE_EXIT',
        Comparison::NOTE_FAMILY_EXIT => 'PLG_FINANCE_COMPARE_FAMILY_EXIT',
        Comparison::NOTE_DISCOUNT => 'PLG_FINANCE_COMPARE_DISCOUNT'
    );

    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param ComparisonService $service The stored fees and explanations.
     * @param FeeService $fees The new fees.
     * @param MemberService $members For the names.
     */
    public function __construct(private readonly Plugin $plugin, private readonly ComparisonService $service, private readonly FeeService $fees, private readonly MemberService $members)
    {
    }

    /**
     * Compare the fees of a year.
     * @param int $year The calendar year.
     * @return array{rows:array<int,ComparisonRow>,former:int,found:bool} Returns the rows by payer and the number of
     *         stored fees of people who are no members in this year.
     * @throws Exception
     * @throws InvalidArgumentException if a preference is invalid
     */
    public function getRows(int $year): array
    {
        $old = $this->service->getOldFees();
        if ($old === null) {
            return array('rows' => array(), 'former' => 0, 'found' => false);
        }
        $calculation = $this->fees->calculate($year);

        return array(
            'rows' => Comparison::compare($year, $calculation['people'], $calculation['result']->fees, $old),
            'former' => count(array_diff_key($old, $calculation['people'])),
            'found' => true
        );
    }

    /**
     * Whether the comparison year is not the current year. Mitgliedsbeitrag stores one fee per person without a year,
     * so the page cannot know the year of the stored fees. It only warns, because in January the previous year can be
     * the right one.
     * @param int $year The calendar year of the comparison.
     * @param int $currentYear The current calendar year.
     * @return bool Returns true if the page should warn.
     */
    public static function isOtherYear(int $year, int $currentYear): bool
    {
        return $year !== $currentYear;
    }

    /**
     * Create the page.
     * @param int $year The calendar year.
     * @param string $status The group to show, empty for the first one with rows.
     * @param int|null $currentYear The current year, only for tests.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function create(int $year, string $status = '', ?int $currentYear = null): PagePresenter
    {
        global $gL10n, $gCurrentSession;

        $currentYear ??= (int)date('Y');

        $isInvalid = false;
        $data = array('rows' => array(), 'former' => 0, 'found' => true);
        try {
            $data = $this->getRows($year);
        } catch (InvalidArgumentException) {
            $isInvalid = true;
        }

        $texts = $this->service->getExplanations($year, $data['rows']);
        $groups = array_fill_keys(self::STATUSES, array());
        foreach ($data['rows'] as $id => $row) {
            $groups[$row->isSame() ? self::SAME : (isset($texts[$id]) ? self::EXPLAINED : self::OPEN)][$id] = $row;
        }
        if (!isset($groups[$status])) {
            $status = (string)(array_key_first(array_filter($groups)) ?? self::OPEN);
        }

        $names = $this->members->getNames(array_keys($groups[$status]));
        $rows = array_map(fn (ComparisonRow $row): array => $this->describe($row, $names, $texts), array_values($groups[$status]));
        usort($rows, static fn (array $a, array $b): int => strcoll(mb_strtolower($a['name']), mb_strtolower($b['name'])) ?: $a['id'] <=> $b['id']);

        $page = PagePresenter::withHtmlIDAndHeadline('adm_finance_comparison', $gL10n->get('PLG_FINANCE_COMPARE') . ' ' . $year);
        $page->addTemplateFolder($this->plugin->getDirectory(Plugin::DIR_TEMPLATES));
        $page->assignSmartyVariable('error', $isInvalid);
        $page->assignSmartyVariable('found', $data['found']);
        $page->assignSmartyVariable('former', $data['former']);
        $page->assignSmartyVariable('year', $year);
        $page->assignSmartyVariable('currentYear', $currentYear);
        $page->assignSmartyVariable('isOtherYear', self::isOtherYear($year, $currentYear));
        $page->assignSmartyVariable('urlPrevious', $this->url('compare', array('year' => $year - 1)));
        $page->assignSmartyVariable('urlNext', $this->url('compare', array('year' => $year + 1)));
        $page->assignSmartyVariable('urlPreview', $this->url('preview', array('year' => $year)));
        $page->assignSmartyVariable('urlSave', $this->url('compare_save', array('year' => $year, 'status' => $status)));
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->assignSmartyVariable('maxLength', ComparisonService::MAX_LENGTH);
        $page->assignSmartyVariable('tabs', array_map(fn (string $key): array => array(
            'label' => $gL10n->get(self::LABELS[$key]), 'count' => count($groups[$key]), 'active' => $key === $status, 'url' => $this->url('compare', array('year' => $year, 'status' => $key))
        ), self::STATUSES));
        $page->assignSmartyVariable('totalOld', Money::format(array_sum(array_map(static fn (ComparisonRow $row): float => $row->old ?? 0.0, $data['rows']))));
        $page->assignSmartyVariable('totalNew', Money::format(array_sum(array_map(static fn (ComparisonRow $row): float => $row->new ?? 0.0, $data['rows']))));
        $page->assignSmartyVariable('canExplain', $status !== self::SAME);
        $page->assignSmartyVariable('more', max(0, count($rows) - self::PAGE_SIZE));
        $page->assignSmartyVariable('rows', array_slice($rows, 0, self::PAGE_SIZE));
        $page->addTemplateFile('finance.comparison.tpl');

        return $page;
    }

    /**
     * Describe a row. All texts are plain and are escaped in the template.
     * @param ComparisonRow $row The row.
     * @param array<int,string> $names Names by ID of the person.
     * @param array<int,string> $texts Explanations by payer.
     * @return array<string,mixed> Returns the texts for the template.
     */
    private function describe(ComparisonRow $row, array $names, array $texts): array
    {
        global $gL10n;

        $difference = $row->difference();

        return array(
            'id' => $row->payerId,
            'name' => $names[$row->payerId] ?? '?',
            'old' => $row->old === null ? '–' : Money::format($row->old),
            'new' => $row->new === null ? '–' : Money::format($row->new),
            'difference' => $difference === 0.0 ? '' : ($difference > 0 ? '+' : '') . Money::format($difference),
            'notes' => array_map(static fn (string $note): string => $gL10n->get(self::NOTES[$note]), $row->notes),
            'text' => $texts[$row->payerId] ?? ''
        );
    }

    /**
     * @param string $mode The mode of the page.
     * @param array<string,mixed> $parameters Further parameters.
     * @return string Returns the address.
     */
    private function url(string $mode, array $parameters): string
    {
        return SecurityUtils::encodeUrl($this->plugin->getUrl('index.php'), array_merge(array('mode' => $mode), $parameters));
    }
}
