<?php
/**
 ***********************************************************************************************
 * Preview of the fees of one year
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
use AdmidioPlugin\Finance\Calculation\Decimal;
use AdmidioPlugin\Finance\Calculation\Fee;
use AdmidioPlugin\Finance\Calculation\Notice;
use AdmidioPlugin\Finance\Calculation\Tariff;
use AdmidioPlugin\Finance\Service\FeeService;
use AdmidioPlugin\Finance\Service\MemberService;
use AdmidioPlugin\Finance\Service\SourceService;
use InvalidArgumentException;

/**
 * Shows what every payer would have to pay and why. Nothing is saved.
 */
final class PreviewPresenter
{
    /** Language keys of the notices. */
    private const NOTICES = array(
        Notice::PAYER_MISSING => 'PLG_FINANCE_NOTICE_PAYER_MISSING',
        Notice::PAYER_INACTIVE => 'PLG_FINANCE_NOTICE_PAYER_INACTIVE',
        Notice::PAYER_CHAIN => 'PLG_FINANCE_NOTICE_PAYER_CHAIN',
        Notice::PAYER_AMBIGUOUS => 'PLG_FINANCE_NOTICE_PAYER_AMBIGUOUS',
        Notice::PAYER_MUTUAL => 'PLG_FINANCE_NOTICE_PAYER_MUTUAL',
        Notice::RELATION_MISSING => 'PLG_FINANCE_NOTICE_RELATION_MISSING',
        Notice::PAYER_LEAVES => 'PLG_FINANCE_NOTICE_PAYER_LEAVES',
        Notice::ROLE_GAP => 'PLG_FINANCE_NOTICE_ROLE_GAP',
        Notice::BIRTHDAY_MISSING => 'PLG_FINANCE_NOTICE_BIRTHDAY_MISSING',
        Notice::BIRTHDAY_PLACE => 'PLG_FINANCE_NOTICE_BIRTHDAY_MISSING',
        Notice::TARIFF_CONFLICT => 'PLG_FINANCE_NOTICE_TARIFF_CONFLICT',
        Notice::TARIFF_CHANGED => 'PLG_FINANCE_NOTICE_TARIFF_CHANGED',
        Notice::FIELD_INVALID => 'PLG_FINANCE_NOTICE_FIELD_INVALID',
        Notice::TARIFF_INCOMPLETE => 'PLG_FINANCE_NOTICE_TARIFF_INCOMPLETE',
        Notice::NEGATIVE_TOTAL => 'PLG_FINANCE_NOTICE_NEGATIVE_TOTAL'
    );

    /**
     * @param Plugin $plugin The plugin, for its addresses, templates and preferences.
     * @param FeeService $fees Calculates the fees of the current organization.
     * @param MemberService $members For the names.
     * @param SourceService $sources The relationship types.
     */
    public function __construct(private readonly Plugin $plugin, private readonly FeeService $fees, private readonly MemberService $members, private readonly SourceService $sources)
    {
    }

    /**
     * Create the page.
     * @param int $year The calendar year.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function create(int $year): PagePresenter
    {
        global $gL10n, $gCurrentUser;

        $page = PagePresenter::withHtmlIDAndHeadline('adm_finance_preview', $gL10n->get('PLG_FINANCE_PREVIEW') . ' ' . $year);
        $page->addTemplateFolder($this->plugin->getDirectory(Plugin::DIR_TEMPLATES));
        $page->assignSmartyVariable('year', $year);
        $page->assignSmartyVariable('urlRun', SecurityUtils::encodeUrl($this->plugin->getUrl('index.php'), array('mode' => 'run', 'year' => $year)));
        $page->assignSmartyVariable('urlPrevious', $this->url($year - 1));
        $page->assignSmartyVariable('urlNext', $this->url($year + 1));
        $page->assignSmartyVariable('urlPreferences', $gCurrentUser->isAdministrator() ? ADMIDIO_URL . FOLDER_MODULES . '/preferences.php?panel=' . $this->plugin->id : '');
        $page->assignSmartyVariable('urlSources', $gCurrentUser->isAdministrator() ? SecurityUtils::encodeUrl($this->plugin->getUrl('index.php'), array('mode' => 'sources')) : '');
        $page->assignSmartyVariable('relation', $this->sources->getRelationTypes()[(string)$this->plugin->getSettingValues()['finance_payer_relation_type']] ?? '');
        foreach ($this->getData($year) as $name => $value) {
            $page->assignSmartyVariable($name, $value);
        }
        $page->addTemplateFile('finance.preview.tpl');

        return $page;
    }

    /**
     * Calculate the fees and prepare them for the template. All texts are plain and are escaped there.
     * @param int $year The calendar year.
     * @return array{error:bool,total:string,isProvisional:bool,fees:array<int,array<string,mixed>>,notices:array<int,array<string,mixed>>} Returns the data.
     * @throws Exception
     */
    public function getData(int $year): array
    {
        global $gL10n;

        try {
            ['tariffs' => $tariffs, 'people' => $people, 'result' => $result, 'notices' => $notices] = $this->fees->calculate($year);
        } catch (InvalidArgumentException) {
            return array('error' => true, 'total' => '', 'isProvisional' => false, 'fees' => array(), 'notices' => array());
        }

        $ids = array_keys($people);
        foreach ($notices as $notice) {
            array_push($ids, ...$notice->personIds, ...array_keys($notice->payers), ...array_merge(...array_values($notice->payers)));
        }
        $names = $this->members->getNames($ids);

        $fees = array_map(fn (Fee $fee): array => $this->describeFee($fee, $tariffs, $names), array_values($result->fees));
        usort($fees, static fn (array $a, array $b): int => strcoll(mb_strtolower($a['name']), mb_strtolower($b['name'])) ?: $a['id'] <=> $b['id']);

        return array(
            'error' => false,
            'total' => Money::format(array_sum(array_map(static fn (Fee $fee): float => $fee->amount, $result->fees))),
            'isProvisional' => array_filter($notices, static fn (Notice $notice): bool => $notice->isProvisional()) !== array(),
            'fees' => $fees,
            'notices' => $this->describeNotices($notices, $tariffs, $names)
        );
    }

    /**
     * Prepare the notices. Notices that name tariffs per person are joined, so that there is one line per person.
     * @param array<int,Notice> $notices The notices.
     * @param array<int,Tariff> $tariffs The tariffs by ID.
     * @param array<int,string> $names Names by ID of the person.
     * @return array<int,array<string,mixed>> Returns the texts for the template.
     */
    private function describeNotices(array $notices, array $tariffs, array $names): array
    {
        global $gL10n;

        $entries = array();
        foreach ($notices as $index => $notice) {
            $text = $gL10n->get(self::NOTICES[$notice->code]);
            $key = $notice->tariffIds === array() ? $index : self::NOTICES[$notice->code];
            $entries[$key] ??= array(
                'text' => $text,
                'people' => $notice->payers === array() && $notice->tariffIds === array() ? self::names($notice->personIds, $names) : '',
                'tariff' => $notice->tariffId === null ? '' : ($tariffs[$notice->tariffId]->name ?? ''),
                'withRelation' => $notice->payers !== array(),
                'lines' => array()
            );
            foreach ($notice->payers as $id => $payerIds) {
                $entries[$key]['lines'][$id] = array('person' => $names[$id] ?? '?', 'details' => array($payerIds === array()
                    ? $gL10n->get('PLG_FINANCE_NOTICE_NO_PAYER') : $gL10n->get('PLG_FINANCE_NOTICE_ENTERED_PAYERS') . ' ' . self::names($payerIds, $names)));
            }
            if ($notice->tariffIds !== array()) {
                $id = $notice->personIds[0];
                $entries[$key]['lines'][$id] ??= array('person' => $names[$id] ?? '?', 'details' => array());
                array_push($entries[$key]['lines'][$id]['details'], ...self::describeTariffs($notice, $tariffs));
            }
        }

        return array_values($entries);
    }

    /**
     * Describe what is unclear about the tariffs of one person.
     * @param Notice $notice A notice with tariffs.
     * @param array<int,Tariff> $tariffs The tariffs by ID.
     * @return array<int,string> Returns the texts.
     */
    private static function describeTariffs(Notice $notice, array $tariffs): array
    {
        global $gL10n;

        $concerned = array_map(static fn (int $id): Tariff => $tariffs[$id], $notice->tariffIds);
        if (in_array($notice->code, array(Notice::TARIFF_CONFLICT, Notice::TARIFF_CHANGED), true)) {
            $list = implode(', ', array_map(static fn (Tariff $tariff): string => $tariff->name, $concerned));
            return array($gL10n->get($notice->code === Notice::TARIFF_CONFLICT ? 'PLG_FINANCE_NOTICE_CONFLICT' : 'PLG_FINANCE_NOTICE_LEFT_OUT', array(TariffPresenter::groupName($concerned[0]->group), $list)));
        }

        $texts = array();
        foreach ($concerned as $tariff) {
            // the tariffs of a group exclude each other, therefore the group is named and not every tariff
            $isGroup = $notice->code === Notice::BIRTHDAY_MISSING && $tariff->isExclusive();
            $texts[$isGroup ? 'group ' . $tariff->groupKey() : $tariff->id] ??= match (true) {
                $isGroup => $gL10n->get('PLG_FINANCE_NOTICE_BIRTHDAY_GROUP', array(TariffPresenter::groupName($tariff->group))),
                $notice->code === Notice::BIRTHDAY_PLACE => $gL10n->get('PLG_FINANCE_NOTICE_BIRTHDAY_PLACE', array($tariff->name)),
                default => $gL10n->get('PLG_FINANCE_NOTICE_BIRTHDAY_TARIFF', array($tariff->name))
            };
        }

        return array_values($texts);
    }

    /**
     * @param array<int,int> $ids IDs of people.
     * @param array<int,string> $names Names by ID of the person.
     * @return string Returns the names in one line.
     */
    private static function names(array $ids, array $names): string
    {
        return implode('; ', array_map(static fn (int $id): string => $names[$id] ?? '?', $ids));
    }

    /**
     * Describe the fee of one payer.
     * @param Fee $fee The fee.
     * @param array<int,Tariff> $tariffs The tariffs by ID.
     * @param array<int,string> $names Names by ID of the person.
     * @return array<string,mixed> Returns the texts for the template.
     */
    private function describeFee(Fee $fee, array $tariffs, array $names): array
    {
        global $gL10n;

        $items = array();
        foreach ($fee->items as $item) {
            $details = array();
            if ($item->place !== null) {
                $details[] = $gL10n->get('PLG_FINANCE_TIER', array((string)$item->place));
            }
            if ($item->share < 1.0) {
                $details[] = $gL10n->get('PLG_FINANCE_SHARE', array((string)(int)round($item->share * 12)));
            }
            $items[] = array(
                'tariff' => $tariffs[$item->tariffId]->name,
                'person' => $names[$item->personId] ?? '?',
                'details' => implode(', ', $details),
                'amount' => Money::format(Decimal::round($item->amount))
            );
        }

        return array(
            'id' => $fee->payerId,
            'name' => $names[$fee->payerId] ?? '?',
            'amount' => Money::format($fee->amount),
            'calculated' => $fee->amount === $fee->calculated ? '' : Money::format($fee->calculated),
            'isProvisional' => $fee->isProvisional,
            'items' => $items
        );
    }

    /**
     * @param int $year The calendar year.
     * @return string Returns the address of the preview.
     */
    private function url(int $year): string
    {
        return SecurityUtils::encodeUrl($this->plugin->getUrl('index.php'), array('mode' => 'preview', 'year' => $year));
    }
}
