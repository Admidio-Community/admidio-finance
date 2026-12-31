<?php
/**
 ***********************************************************************************************
 * Finds out which steps of the change from Mitgliedsbeitrag are left
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Migration;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\Presenter\ComparisonPresenter;
use AdmidioPlugin\Finance\Service\BillingService;
use AdmidioPlugin\Finance\Service\ComparisonService;
use AdmidioPlugin\Finance\Service\FamilyService;
use AdmidioPlugin\Finance\Service\MigrationService;
use AdmidioPlugin\Finance\Service\PaidFeeService;
use AdmidioPlugin\Finance\Service\SuggestedTariffService;
use AdmidioPlugin\Finance\Service\TariffService;
use InvalidArgumentException;

/**
 * Collects the state from the services that do the work and stores the steps that a person has confirmed.
 */
final class Assistant
{
    public readonly ProgressService $progress;
    public readonly OldPlugin $old;
    public readonly SettingsTransfer $transfer;

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The current organization.
     * @param array<string,mixed> $settings The values of Plugin::getSettingValues().
     * @param MigrationService $migration Reads the data of Mitgliedsbeitrag.
     * @param TariffService $tariffs The tariff list.
     * @param FamilyService $families Knows the payers.
     * @param ComparisonPresenter $comparison Compares the fees.
     * @param BillingService $billing The stored fees.
     * @param PaidFeeService $paid Knows what is already paid.
     */
    public function __construct(
        private readonly Database $db,
        private readonly int $organizationId,
        array $settings,
        private readonly MigrationService $migration,
        private readonly TariffService $tariffs,
        private readonly FamilyService $families,
        private readonly ComparisonPresenter $comparison,
        private readonly BillingService $billing,
        private readonly PaidFeeService $paid
    ) {
        $this->progress = new ProgressService($db, $organizationId);
        $this->old = new OldPlugin($db);
        $this->transfer = new SettingsTransfer($db, $organizationId, $settings);
    }

    /**
     * @param int $wish The year of the page.
     * @return int Returns the year of the confirmed comparison, or the wanted year as long as there is none.
     * @throws Exception
     */
    public function getYear(int $wish): int
    {
        return (int)($this->progress->getStored()[Progress::COMPARE] ?? $wish);
    }

    /**
     * @param int $year The year of getYear().
     * @return Progress Returns the state of all steps.
     * @throws Exception
     */
    public function getProgress(int $year): Progress
    {
        $stored = $this->progress->getStored();
        $isEnabled = $this->old->isEnabled(array($this->organizationId));
        $isPresent = $this->old->isInstalled() || $this->old->isLegacy();
        $waiting = count($this->progress->getWaitingFor());
        // nothing of this matters after the switch, and the comparison is slow
        if (isset($stored[Progress::SWITCH])) {
            return new Progress($stored, isOldEnabled: $isEnabled, isOldPresent: $isPresent, openOrganizations: $waiting);
        }

        $source = $this->migration->getMembershipFee();
        $differences = $this->countDifferences($year);
        $payments = $this->countPayments($year);

        return new Progress(
            $stored,
            $source === null ? 0 : count(array_filter($this->transfer->plan($source), static fn (array $row): bool => !$row['isSame'])),
            $source === null ? 0 : $this->countTariffs($source) + $this->countFamilies($source),
            $this->tariffs->getTariffs() !== array(),
            ((new ComparisonService($this->db, $this->organizationId))->getOldFees() ?? array()) !== array(),
            $differences,
            $this->hasFees($year),
            $payments[PaidFee::READY],
            $isEnabled,
            $isPresent,
            $waiting
        );
    }

    /**
     * Remember that a step is done.
     * @param string $step One of Progress::STEPS except the last one, which CleanupService completes.
     * @param int $year The year of getYear().
     * @return void
     * @throws Exception if it is not the turn of this step or something is left to do
     */
    public function confirm(string $step, int $year): void
    {
        if ($step === Progress::FINISH || !$this->getProgress($year)->canConfirm($step)) {
            throw new Exception('PLG_FINANCE_WIZARD_CHANGED');
        }
        // the switch belongs to the compared year, also if there was nothing to compare
        if ($step === Progress::SWITCH && !isset($this->progress->getStored()[Progress::COMPARE])) {
            $this->progress->store(Progress::COMPARE, (string)$year);
        }
        $this->progress->store($step, $step === Progress::COMPARE ? (string)$year : DATE_NOW);
    }

    /**
     * @param MembershipFee $source The preferences of Mitgliedsbeitrag.
     * @return int Returns how many suggested tariffs do not exist.
     * @throws Exception
     */
    public function countTariffs(MembershipFee $source): int
    {
        $states = (new SuggestedTariffService($this->db, $this->tariffs, $this->migration->getSuggestions($source)))->getStates();

        return count(array_filter($states, static fn (string $state): bool => $state !== SuggestedTariffService::EXISTS));
    }

    /**
     * @param MembershipFee $source The preferences of Mitgliedsbeitrag.
     * @return int Returns how many families have no confirmed payer.
     * @throws Exception
     */
    public function countFamilies(MembershipFee $source): int
    {
        return count(array_filter($this->families->getFamilies($source), static fn (Family $family): bool => $family->status !== Family::DONE));
    }

    /**
     * @param int $year The calendar year.
     * @return int|null Returns how many differences have no explanation, null if the fees can not be calculated.
     * @throws Exception
     */
    private function countDifferences(int $year): ?int
    {
        try {
            $rows = $this->comparison->getRows($year)['rows'];
        } catch (InvalidArgumentException) {
            return null;
        }
        $open = array_filter($rows, static fn (ComparisonRow $row): bool => !$row->isSame());

        return count(array_diff_key($open, (new ComparisonService($this->db, $this->organizationId))->getExplanations($year, $rows)));
    }

    /**
     * @param int $year The calendar year.
     * @return bool Returns true if Finance has stored fees of this year.
     * @throws Exception
     */
    public function hasFees(int $year): bool
    {
        return $this->billing->getFees($year) !== array();
    }

    /**
     * @param int $year The calendar year.
     * @return array<string,int> Returns the number of payments of Mitgliedsbeitrag by their status.
     * @throws Exception
     */
    public function countPayments(int $year): array
    {
        $rows = $this->paid->plan($year)['rows'] ?? array();

        return array_merge(array_fill_keys(PaidFee::STATUSES, 0), array_count_values(array_map(static fn (PaidFee $row): string => $row->status, array_values($rows))));
    }
}
