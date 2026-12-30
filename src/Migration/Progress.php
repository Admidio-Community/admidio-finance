<?php
/**
 ***********************************************************************************************
 * The steps of the guided change from Mitgliedsbeitrag
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Migration;

/**
 * Decides which steps are done and which one can be confirmed. It knows nothing about the database.
 *
 * A step is done if somebody has confirmed it or if there is nothing to do in it.
 */
final class Progress
{
    public const PREPARE = 'prepare';
    public const SETTINGS = 'settings';
    public const TARIFFS = 'tariffs';
    public const COMPARE = 'compare';
    public const SWITCH = 'switch';
    public const FINISH = 'finish';

    /** All steps in their order. */
    public const STEPS = array(self::PREPARE, self::SETTINGS, self::TARIFFS, self::COMPARE, self::SWITCH, self::FINISH);

    /**
     * @param array<string,string> $stored The confirmed steps with a value that is not empty, see ProgressService::getStored().
     * @param int $openSettings Settings that differ from Mitgliedsbeitrag or are not clear.
     * @param int $openTariffs Suggested tariffs that do not exist and families without a confirmed payer.
     * @param bool $hasTariffs True if there is at least one tariff.
     * @param bool $hasOldFees True if Mitgliedsbeitrag has stored fees.
     * @param int|null $openDifferences Differences without an explanation, null if they are unknown.
     * @param bool $hasFees True if Finance has stored the fees of the compared year.
     * @param int $openPayments Payments that can be taken over.
     * @param bool $isOldEnabled True if Mitgliedsbeitrag is still enabled in this organization.
     * @param bool $isOldPresent True if Mitgliedsbeitrag has not been removed from the installation.
     * @param int $openOrganizations Other organizations that still depend on Mitgliedsbeitrag.
     */
    public function __construct(
        private readonly array $stored,
        public readonly int $openSettings = 0,
        public readonly int $openTariffs = 0,
        public readonly bool $hasTariffs = true,
        public readonly bool $hasOldFees = true,
        public readonly ?int $openDifferences = 0,
        public readonly bool $hasFees = true,
        public readonly int $openPayments = 0,
        public readonly bool $isOldEnabled = false,
        public readonly bool $isOldPresent = false,
        public readonly int $openOrganizations = 0
    ) {
    }

    /**
     * @param string $step One of STEPS.
     * @return bool Returns true if nothing is left to do in this step.
     */
    public function isDone(string $step): bool
    {
        // everything before the switch belongs to the past afterwards, for example the fees of the year before
        if (isset($this->stored[self::SWITCH]) && !in_array($step, array(self::SWITCH, self::FINISH), true)) {
            return true;
        }

        return match ($step) {
            self::SETTINGS => isset($this->stored[$step]) || $this->openSettings === 0,
            self::TARIFFS => isset($this->stored[$step]) || $this->openTariffs === 0,
            self::COMPARE => isset($this->stored[$step]) || !$this->hasOldFees,
            // two active plugins could collect the same fees
            self::SWITCH => isset($this->stored[$step]) && !$this->isOldEnabled,
            default => isset($this->stored[$step])
        };
    }

    /**
     * @return string|null Returns the first step that is not done, null after the last one.
     */
    public function getCurrent(): ?string
    {
        foreach (self::STEPS as $step) {
            if (!$this->isDone($step)) {
                return $step;
            }
        }

        return null;
    }

    /**
     * @param string $step One of STEPS.
     * @return bool Returns true if it is the current step and nothing prevents that it is confirmed.
     */
    public function canConfirm(string $step): bool
    {
        return $step === $this->getCurrent() && match ($step) {
            self::TARIFFS => $this->hasTariffs,
            self::COMPARE => $this->openDifferences === 0,
            self::SWITCH => ($this->hasFees || !$this->hasOldFees) && $this->openPayments === 0 && !$this->isOldEnabled,
            self::FINISH => !$this->isOldPresent && $this->openOrganizations === 0,
            default => true
        };
    }
}
