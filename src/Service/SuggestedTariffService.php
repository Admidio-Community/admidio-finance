<?php
/**
 ***********************************************************************************************
 * Creates the tariffs that are suggested for the change from Mitgliedsbeitrag
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\Calculation\Tariff;
use AdmidioPlugin\Finance\Migration\Suggestion;

/**
 * Turns suggestions into tariffs. Nothing is created twice, and existing tariffs are never changed.
 */
final class SuggestedTariffService
{
    /** The tariff can be created. */
    public const READY = 'ready';
    /** There is already a tariff like this. */
    public const EXISTS = 'exists';
    /** Every family has its own role, a person has to create a common one first. */
    public const COMMON_ROLE = 'common_role';
    /** The percentage must not apply to individual fees, so all other tariffs have to exist first. */
    public const WAITING = 'waiting';
    /** The role, the profile field or the amount is missing. */
    public const INCOMPLETE = 'incomplete';

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param TariffService $tariffs The tariff list.
     * @param array<int,Suggestion> $suggestions The suggestions of MigrationService::getSuggestions().
     */
    public function __construct(private readonly Database $db, private readonly TariffService $tariffs, private readonly array $suggestions)
    {
    }

    /**
     * @param Suggestion $suggestion A suggestion.
     * @return string Returns a value that changes with everything that matters for the tariff.
     */
    public static function getKey(Suggestion $suggestion): string
    {
        return hash('sha256', (string)json_encode(array($suggestion->source, $suggestion->name, $suggestion->type, $suggestion->amount, $suggestion->per, $suggestion->period, $suggestion->roleIds, $suggestion->fieldId)));
    }

    /**
     * Find out which suggestions can be created.
     * @return array<string,string> Returns one of the constants for each key.
     * @throws Exception
     */
    public function getStates(): array
    {
        $roles = $this->tariffs->getRoles();
        $fields = $this->tariffs->getNumberFields();
        $states = array();
        foreach ($this->suggestions as $suggestion) {
            $states[self::getKey($suggestion)] = match (true) {
                $suggestion->amount === null, $suggestion->name === '', $suggestion->roleIds === array(), $suggestion->type === Tariff::TYPE_FIELD && !isset($fields[$suggestion->fieldId]) => self::INCOMPLETE,
                count($suggestion->roleIds) > 1 => $this->findCommon($suggestion) !== null ? self::EXISTS : self::COMMON_ROLE,
                !isset($roles[$suggestion->roleIds[0]]) => self::INCOMPLETE,
                $this->find($suggestion) !== null => self::EXISTS,
                $this->isWaiting($suggestion) => self::WAITING,
                default => self::READY
            };
        }

        return $states;
    }

    /**
     * Create the tariffs of the selected suggestions, all of them or none.
     * @param array<mixed> $keys The values of getKey().
     * @return int Returns how many tariffs were created.
     * @throws Exception if a suggestion has changed in the meantime or can not be created
     */
    public function create(array $keys): int
    {
        if ($keys === array()) {
            throw new Exception('PLG_FINANCE_INVALID_SELECTION');
        }
        $selected = array_filter($this->suggestions, static fn (Suggestion $suggestion): bool => in_array(self::getKey($suggestion), $keys, true));
        if (count($selected) !== count(array_unique($keys, SORT_REGULAR))) {
            throw new Exception('PLG_FINANCE_MIGRATION_CHANGED');
        }
        $states = $this->getStates();
        foreach ($selected as $suggestion) {
            // a percentage may wait for tariffs that are selected as well
            if (!in_array($states[self::getKey($suggestion)], array(self::READY, self::WAITING), true)) {
                throw new Exception('PLG_FINANCE_MIGRATION_CHANGED');
            }
        }
        // a percentage has to know the other tariffs
        usort($selected, static fn (Suggestion $a, Suggestion $b): int => ($a->type === Tariff::TYPE_PERCENT) <=> ($b->type === Tariff::TYPE_PERCENT));

        $this->db->startTransaction();
        try {
            foreach ($selected as $suggestion) {
                if ($this->getStates()[self::getKey($suggestion)] !== self::READY) {
                    throw new Exception('PLG_FINANCE_MIGRATION_CHANGED');
                }
                $this->save($suggestion, $suggestion->roleIds[0]);
            }
        } catch (Exception $exception) {
            $this->db->rollback();
            throw $exception;
        }
        $this->db->endTransaction();

        return count($selected);
    }

    /**
     * Create the tariff for a suggestion with several roles.
     * @param Suggestion $suggestion A suggestion that is not limited to one role.
     * @param int $roleId ID of the common role.
     * @return void
     * @throws Exception if other tariffs are missing or a value is wrong
     */
    public function createForRole(Suggestion $suggestion, int $roleId): void
    {
        if ($this->isWaiting($suggestion)) {
            throw new Exception('PLG_FINANCE_MIGRATION_CHANGED');
        }
        $this->save($suggestion, $roleId);
    }

    /**
     * @param Suggestion $suggestion A suggestion.
     * @return bool Returns true if it is a percentage and a tariff that it applies to does not exist yet.
     * @throws Exception
     */
    public function isWaiting(Suggestion $suggestion): bool
    {
        return $suggestion->type === Tariff::TYPE_PERCENT && $this->getPercentTargets() === null;
    }

    /**
     * @param Suggestion $suggestion A suggestion.
     * @param int $roleId ID of the role of the tariff.
     * @return void
     * @throws Exception if a value is wrong
     */
    private function save(Suggestion $suggestion, int $roleId): void
    {
        $this->tariffs->save('', array(
            'ftr_name' => mb_substr($suggestion->name, 0, 100),
            'ftr_rol_id' => $roleId,
            'ftr_type' => $suggestion->type,
            'ftr_amount' => number_format((float)$suggestion->amount, $suggestion->type === Tariff::TYPE_FIXED ? 2 : 4, ',', ''),
            'ftr_per' => $suggestion->per,
            'ftr_period' => (string)$suggestion->period,
            'ftr_usf_id' => $suggestion->fieldId,
            'ftr_percent_of' => $suggestion->type === Tariff::TYPE_PERCENT ? $this->getPercentTargets() ?? array() : array(),
            // Mitgliedsbeitrag adds everything but the roles for ages, so all others need a group of their own
            'ftr_group' => $suggestion->source === Suggestion::FROM_AGE ? '' : mb_substr($suggestion->name, 0, TariffInput::GROUP_LENGTH)
        ));
    }

    /**
     * Two suggestions can have the same amount, so only a tariff with the name of the suggestion is certain.
     * @param Suggestion $suggestion A suggestion with several roles.
     * @return int|null Returns the ID of the tariff for its common role, null if there is none.
     * @throws Exception
     */
    private function findCommon(Suggestion $suggestion): ?int
    {
        foreach ($this->tariffs->getTariffs() as $id => $tariff) {
            if (mb_strtolower($tariff->name) === mb_strtolower(mb_substr($suggestion->name, 0, 100)) && self::hasSameAmount($suggestion, $tariff)) {
                return $id;
            }
        }

        return null;
    }

    /**
     * @param Suggestion $suggestion A suggestion.
     * @param Tariff $tariff A tariff.
     * @return bool Returns true if both lead to the same amount for the same people of a role.
     */
    private static function hasSameAmount(Suggestion $suggestion, Tariff $tariff): bool
    {
        return $tariff->type === $suggestion->type && $tariff->per === $suggestion->per && abs($tariff->amount - (float)$suggestion->amount) < 0.00005
            && ($suggestion->type !== Tariff::TYPE_FIXED || $tariff->period === $suggestion->period)
            && ($suggestion->type !== Tariff::TYPE_FIELD || $tariff->fieldId === $suggestion->fieldId);
    }

    /**
     * Find the tariff that belongs to a suggestion. If there is a common role for several families, the role is not compared.
     * @param Suggestion $suggestion A suggestion.
     * @return int|null Returns the ID of the tariff, null if there is none.
     * @throws Exception
     */
    private function find(Suggestion $suggestion): ?int
    {
        $isCommon = count($suggestion->roleIds) > 1;
        $certain = $isCommon ? $this->findCommon($suggestion) : null;
        if ($certain !== null) {
            return $certain;
        }
        // the tariff of another suggestion must not be mistaken for this one
        $others = $isCommon ? array_map(static fn (Suggestion $other): string => mb_strtolower(mb_substr($other->name, 0, 100)), array_filter($this->suggestions, static fn (Suggestion $other): bool => $other->name !== $suggestion->name)) : array();
        foreach ($this->tariffs->getTariffs() as $id => $tariff) {
            if (self::hasSameAmount($suggestion, $tariff) && ($isCommon ? !in_array(mb_strtolower($tariff->name), $others, true) : in_array($tariff->roleId, $suggestion->roleIds, true))) {
                return $id;
            }
        }

        return null;
    }

    /**
     * Find the tariffs that a percentage applies to.
     * @return array<int,int>|null Returns the IDs. Empty if it applies to everything, null if a tariff is still missing.
     * @throws Exception
     */
    private function getPercentTargets(): ?array
    {
        if (array_filter($this->suggestions, static fn (Suggestion $suggestion): bool => $suggestion->source === Suggestion::FROM_INDIVIDUAL) === array()) {
            return array();
        }
        $ids = array();
        foreach ($this->suggestions as $suggestion) {
            if ($suggestion->source !== Suggestion::FROM_INDIVIDUAL && $suggestion->type !== Tariff::TYPE_PERCENT) {
                $id = $this->find($suggestion);
                if ($id === null) {
                    return null;
                }
                $ids[] = $id;
            }
        }

        // without any other fee the percentage would apply to the individual fees
        return $ids === array() ? null : array_values(array_unique($ids));
    }
}
