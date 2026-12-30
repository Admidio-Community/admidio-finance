<?php
/**
 ***********************************************************************************************
 * Handles the pages of the guided change from Mitgliedsbeitrag
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Migration;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Plugins\Plugin;
use Admidio\Infrastructure\Utils\SecurityUtils;
use Admidio\UI\Presenter\PagePresenter;
use AdmidioPlugin\Finance\Presenter\MigrationPresenter;
use AdmidioPlugin\Finance\Service\FamilyService;
use AdmidioPlugin\Finance\Service\MemberService;
use AdmidioPlugin\Finance\Service\MigrationService;
use AdmidioPlugin\Finance\Service\SuggestedTariffService;
use AdmidioPlugin\Finance\Service\TariffService;

/**
 * Everything that index.php does for the modes that begin with "migration". Only administrators get here.
 */
final class AssistantController
{
    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The current organization.
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param array<string,mixed> $settings The result of Module::apply().
     * @param Assistant $assistant Knows the state of the steps.
     * @param MigrationService $migration Reads the data of Mitgliedsbeitrag.
     * @param TariffService $tariffs The tariff list.
     * @param FamilyService $families Knows the payers.
     * @param MemberService $members For the names.
     */
    public function __construct(
        private readonly Database $db,
        private readonly int $organizationId,
        private readonly Plugin $plugin,
        private readonly array $settings,
        private readonly Assistant $assistant,
        private readonly MigrationService $migration,
        private readonly TariffService $tariffs,
        private readonly FamilyService $families,
        private readonly MemberService $members
    ) {
    }

    /**
     * Save something if the mode ends with "_save".
     * @param string $mode The mode, which ends with "_save".
     * @param int $year The year of the page.
     * @param array<mixed> $post The values of the form.
     * @return array<string,mixed> Returns the parameters of the page that follows.
     * @throws Exception
     */
    public function save(string $mode, int $year, array $post): array
    {
        SecurityUtils::validateCsrfToken(is_string($post['adm_csrf_token'] ?? null) ? $post['adm_csrf_token'] : '');

        $text = static fn (string $name): string => is_string($post[$name] ?? null) ? $post[$name] : '';
        $year = $this->assistant->getYear($year);
        if ($mode === 'migration_step_save') {
            // the browser requires these ticks as well
            $ticks = is_array($post['confirm'] ?? null) ? $post['confirm'] : array();
            if (count($ticks) !== count(AssistantPresenter::getConfirmations($text('step')))) {
                throw new Exception('PLG_FINANCE_WIZARD_NOT_CONFIRMED');
            }
            $this->assistant->confirm($text('step'), $year);

            return array('mode' => 'migration', 'year' => $year);
        }
        if ($mode === 'migration_finish_save') {
            if (!$this->assistant->getProgress($year)->canConfirm(Progress::FINISH)) {
                throw new Exception('PLG_FINANCE_WIZARD_CHANGED');
            }
            if ($text('confirm') !== '1') {
                throw new Exception('PLG_FINANCE_WIZARD_NOT_CONFIRMED');
            }
            $this->cleanup()->delete($text('fingerprint'));

            return array('mode' => 'migration');
        }

        $source = $this->migration->getMembershipFee() ?? throw new Exception('PLG_FINANCE_MIGRATION_NOT_FOUND');
        if ($mode === 'migration_settings_save') {
            if ($this->assistant->getProgress($year)->getCurrent() !== Progress::SETTINGS) {
                throw new Exception('PLG_FINANCE_WIZARD_CHANGED');
            }
            if ($this->assistant->transfer->apply($source)) {
                $this->assistant->progress->store(Progress::SETTINGS, DATE_NOW);
            }

            return array('mode' => 'migration', 'year' => $year);
        }
        if ($mode === 'migration_role_save') {
            (new CommonRoleService($this->db, $this->organizationId, $this->families, $this->suggested($source)))->create($source, $this->getSuggestion($source, $text('key')), $text('fingerprint'));

            return array('mode' => 'migration_tariffs', 'added' => 1);
        }

        return array('mode' => 'migration_tariffs', 'added' => $this->suggested($source)->create(is_array($post['tariff'] ?? null) ? $post['tariff'] : array()));
    }

    /**
     * Create one of the pages.
     * @param string $mode The mode, which does not end with "_save".
     * @param int $year The year of the page.
     * @param string $key Key of a suggestion for the page of a common role.
     * @param int $added How many tariffs have just been created.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createPage(string $mode, int $year, string $key, int $added): PagePresenter
    {
        $source = $this->migration->getMembershipFee();
        $pages = new AssistantPresenter($this->plugin, $this->assistant, $this->settings);
        if ($mode === 'migration_tariffs') {
            return (new MigrationPresenter($this->plugin, $this->migration))->create($source === null ? null : $this->suggested($source), $added);
        }
        if ($mode === 'migration_role') {
            if ($source === null) {
                throw new Exception('PLG_FINANCE_MIGRATION_NOT_FOUND');
            }
            $suggestion = $this->getSuggestion($source, $key);
            $suggested = $this->suggested($source);
            $plan = $suggested->isWaiting($suggestion) ? null : (new CommonRoleService($this->db, $this->organizationId, $this->families, $suggested))->plan($source, $suggestion);

            return $pages->createRole($suggestion, $plan, $suggested->isWaiting($suggestion), $this->members->getNames(array_keys($plan ?? array())));
        }

        $year = $this->assistant->getYear($year);
        if ($mode === 'migration_finish') {
            if (!$this->assistant->getProgress($year)->canConfirm(Progress::FINISH)) {
                throw new Exception('PLG_FINANCE_WIZARD_CHANGED');
            }

            return $pages->createFinish($this->cleanup()->plan());
        }

        return $pages->create($year, $source);
    }

    /**
     * @param MembershipFee $source The preferences of Mitgliedsbeitrag.
     * @return SuggestedTariffService Returns the service with all suggestions.
     * @throws Exception
     */
    private function suggested(MembershipFee $source): SuggestedTariffService
    {
        return new SuggestedTariffService($this->db, $this->tariffs, $this->migration->getSuggestions($source));
    }

    /**
     * @param MembershipFee $source The preferences of Mitgliedsbeitrag.
     * @param string $key The value of SuggestedTariffService::getKey().
     * @return Suggestion Returns the suggestion with several roles.
     * @throws Exception if it has changed in the meantime
     */
    private function getSuggestion(MembershipFee $source, string $key): Suggestion
    {
        foreach ($this->migration->getSuggestions($source) as $suggestion) {
            if (count($suggestion->roleIds) > 1 && hash_equals(SuggestedTariffService::getKey($suggestion), $key)) {
                return $suggestion;
            }
        }

        throw new Exception('PLG_FINANCE_WIZARD_CHANGED');
    }

    /**
     * @return CleanupService Returns the service that deletes the old data.
     */
    private function cleanup(): CleanupService
    {
        return new CleanupService($this->db, $this->organizationId, $this->settings);
    }
}
