<?php
/**
 ***********************************************************************************************
 * Leads through the pages of the guided change from Mitgliedsbeitrag
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Migration;

use Admidio\Application\Navigation;
use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Plugins\Plugin;
use Admidio\UI\Presenter\PagePresenter;
use AdmidioPlugin\Finance\Module;
use AdmidioPlugin\Finance\Presenter\PluginPages;
use AdmidioPlugin\Finance\Service\MigrationService;

/**
 * Adds the step, "back" and "next" to the pages behind the steps and keeps the breadcrumb in the order of the steps.
 * It never completes a step, this is only possible on the page with all steps.
 */
final class WizardNavigation
{
    use PluginPages;

    /** The page with all steps. */
    public const OVERVIEW = 'migration';

    /** Pages that are also used without the wizard. They only belong to it if somebody comes from there. */
    private const SHARED = array('preview', 'run', 'fees', 'paid');

    /** Language keys of the pages. */
    private const TITLES = array(
        self::OVERVIEW => 'PLG_FINANCE_WIZARD_OVERVIEW',
        'families' => 'PLG_FINANCE_FAMILIES',
        'migration_tariffs' => 'PLG_FINANCE_WIZARD_SUGGESTIONS',
        'preview' => 'PLG_FINANCE_PREVIEW',
        'run' => 'PLG_FINANCE_RUN',
        'fees' => 'PLG_FINANCE_FEES',
        'paid' => 'PLG_FINANCE_PAID_FEES'
    );

    /**
     * @param Plugin $plugin The plugin, for its addresses.
     * @param Assistant $assistant Knows the state of the steps.
     * @param MigrationService $migration Reads the data of Mitgliedsbeitrag.
     * @param array<string,mixed> $settings The result of Module::apply().
     */
    public function __construct(private readonly Plugin $plugin, private readonly Assistant $assistant, private readonly MigrationService $migration, private readonly array $settings)
    {
    }

    /**
     * @param string $mode The mode of a page.
     * @param bool $withPayments True if the module for payments is on.
     * @return array{step:string,back:string,next:string}|null Returns the step and the modes of the neighbours, null if
     *         the page does not belong to a step. After the last page of a step follows the overview, "next" is empty if
     *         the page has to be completed with its own button.
     */
    public static function getPlace(string $mode, bool $withPayments): ?array
    {
        $place = match ($mode) {
            'families' => array(Progress::TARIFFS, self::OVERVIEW, 'migration_tariffs'),
            'migration_tariffs' => array(Progress::TARIFFS, 'families', self::OVERVIEW),
            'migration_role' => array(Progress::TARIFFS, 'migration_tariffs', ''),
            'compare' => array(Progress::COMPARE, self::OVERVIEW, self::OVERVIEW),
            'preview' => array(Progress::SWITCH, self::OVERVIEW, 'run'),
            'run' => array(Progress::SWITCH, 'preview', 'fees'),
            'fees' => array(Progress::SWITCH, 'run', $withPayments ? 'paid' : self::OVERVIEW),
            'paid' => array(Progress::SWITCH, 'fees', self::OVERVIEW),
            'migration_finish' => array(Progress::FINISH, self::OVERVIEW, ''),
            default => null
        };

        return $place === null ? null : array('step' => $place[0], 'back' => $place[1], 'next' => $place[2]);
    }

    /**
     * Prepare a page. It has to be called before the page is added to the navigation of Admidio.
     * @param PagePresenter $page The page with its variables.
     * @param string $mode Its mode.
     * @param int $year The year of the page.
     * @param Navigation $navigation The navigation, normally the global $gNavigation.
     * @return void
     * @throws Exception
     */
    public function apply(PagePresenter $page, string $mode, int $year, Navigation $navigation): void
    {
        global $gL10n;

        $place = self::getPlace($mode, (bool)$this->settings[Module::Payments->value]);
        if (($place === null && $mode !== self::OVERVIEW) || !$this->belongsToWizard($mode, $navigation)) {
            return;
        }
        $this->resetPath($navigation);
        if ($place === null) {
            return;
        }

        $page->assignSmartyVariable('wizard', array(
            'step' => $gL10n->get('PLG_FINANCE_WIZARD_STEP', array(
                (string)(array_search($place['step'], Progress::STEPS, true) + 1),
                (string)count(Progress::STEPS),
                $gL10n->get(AssistantPresenter::getTitle($place['step']))
            )),
            'back' => array('text' => $gL10n->get(self::TITLES[$place['back']]), 'url' => $this->url($place['back'], array('year' => $year))),
            'next' => $place['next'] === '' ? null : $this->getNext($page, $mode, $place, $year)
        ));
    }

    /**
     * @param string $mode The mode of the page.
     * @param Navigation $navigation The navigation of Admidio.
     * @return bool Returns true if the page is used for the change.
     * @throws Exception
     */
    private function belongsToWizard(string $mode, Navigation $navigation): bool
    {
        if (!in_array($mode, self::SHARED, true)) {
            return $mode === self::OVERVIEW || $this->assistant->progress->isActive();
        }

        return in_array($this->url(self::OVERVIEW), array_column($navigation->getStack(), 'url'), true)
            && $this->assistant->progress->isActive() && !isset($this->assistant->progress->getStored()[Progress::SWITCH]);
    }

    /**
     * Let the breadcrumb begin with Finance and the wizard, no matter which pages were visited before.
     * @param Navigation $navigation The navigation of Admidio.
     * @return void
     * @throws Exception
     */
    private function resetPath(Navigation $navigation): void
    {
        global $gL10n;

        $navigation->addStartUrl($this->plugin->getUrl('index.php'), $gL10n->get('PLG_FINANCE_NAME'), $this->plugin->icon);
        $navigation->addUrl($this->url(self::OVERVIEW), $gL10n->get('PLG_FINANCE_MIGRATION'));
    }

    /**
     * @param PagePresenter $page The page with its variables.
     * @param string $mode Its mode.
     * @param array{step:string,back:string,next:string} $place The result of getPlace().
     * @param int $year The year of the page.
     * @return array{text:string,url:string,isReady:bool} Returns the button. It is ready if nothing is left to do on the page.
     * @throws Exception
     */
    private function getNext(PagePresenter $page, string $mode, array $place, int $year): array
    {
        global $gL10n;

        $source = $this->migration->getMembershipFee();
        $variable = static fn (string $name): mixed => $page->getSmartyTemplate()->getTemplateVars($name);
        $progress = $place['next'] === self::OVERVIEW ? $this->assistant->getProgress($year) : null;
        $isReady = match ($mode) {
            'families' => $source !== null && $variable('hasType') && $this->assistant->countFamilies($source) === 0,
            'migration_tariffs' => $source !== null && $this->assistant->countTariffs($source) === 0,
            'compare' => $progress?->openDifferences === 0,
            'preview' => !$variable('error') && ($variable('notices') ?? array()) === array(),
            'run' => !$variable('error') && !$variable('isBlocked') && !$variable('canBeSaved'),
            'fees' => $this->assistant->hasFees($year),
            default => $this->assistant->hasFees($year) && $this->assistant->countPayments($year)[PaidFee::READY] === 0
        };
        if ($progress === null) {
            return array('text' => $gL10n->get(self::TITLES[$place['next']]), 'url' => $this->url($place['next'], array('year' => $year)), 'isReady' => $isReady);
        }

        // a step without anything to do is already done, so the next one is waiting on the overview
        $current = $progress->getCurrent() ?? Progress::FINISH;

        return array(
            'text' => $gL10n->get($current === $place['step'] ? 'PLG_FINANCE_WIZARD_CONFIRM' : AssistantPresenter::getTitle($current)),
            'url' => $this->url(self::OVERVIEW, array('year' => $year)) . '#adm_finance_step_' . $current,
            'isReady' => $isReady
        );
    }
}
