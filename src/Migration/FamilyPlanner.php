<?php
/**
 ***********************************************************************************************
 * Proposes who pays for a family
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Migration;

/**
 * Finds the payer of every family role. It knows nothing about the database and never guesses: what is not
 * certain has to be confirmed or chosen by a person.
 *
 * Mitgliedsbeitrag takes the leader of the role, otherwise the first member with an IBAN. If nobody has an
 * IBAN it takes the last member, although its manual names the first one. Here nobody is proposed then.
 */
final class FamilyPlanner
{
    /** @var array<int,bool> People who already pay for somebody. */
    private array $paying = array();

    /**
     * @param array<int,array<int,int>> $payers The payers that are already entered: user ID => IDs of the payers.
     */
    public function __construct(private readonly array $payers)
    {
        foreach ($payers as $payerIds) {
            foreach ($payerIds as $id) {
                $this->paying[$id] = true;
            }
        }
    }

    /**
     * Plan all families.
     * @param array<int,array<int,array{leader:bool,iban:bool,minor:bool}>> $roles Role ID => user ID => what is known.
     * @return array<int,Family> Returns the families in the order of the roles. Roles without members are left out.
     */
    public function plan(array $roles): array
    {
        // a percentage has its own role with the same members, both roles are one family
        $groups = array();
        foreach ($roles as $roleId => $members) {
            if ($members === array()) {
                continue;
            }
            ksort($members);
            $key = implode('-', array_keys($members));
            $groups[$key]['roles'][] = $roleId;
            foreach ($members as $id => $member) {
                $known = $groups[$key]['members'][$id] ?? $member;
                $groups[$key]['members'][$id] = array('leader' => $known['leader'] || $member['leader'], 'iban' => $member['iban'], 'minor' => $member['minor']);
            }
        }

        $count = array();
        foreach ($groups as $group) {
            if (count($group['members']) > 1) {
                foreach (array_keys($group['members']) as $id) {
                    $count[$id] = ($count[$id] ?? 0) + 1;
                }
            }
        }
        $inSeveral = array_keys(array_filter($count, static fn (int $number): bool => $number > 1));

        return array_values(array_map(fn (array $group): Family => $this->family($group['roles'], $group['members'], $inSeveral), $groups));
    }

    /**
     * Plan one family.
     * @param array<int,int> $roleIds The roles of the family.
     * @param array<int,array{leader:bool,iban:bool,minor:bool}> $members What is known by user ID.
     * @param array<int,int> $inSeveral People who belong to more than one family.
     * @return Family Returns the family.
     */
    private function family(array $roleIds, array $members, array $inSeveral): Family
    {
        $ids = array_keys($members);
        if (count($ids) === 1) {
            return new Family($roleIds, $ids, Family::DONE, $ids[0], array(Family::REASON_SINGLE));
        }

        $twice = array_values(array_intersect($ids, $inSeveral));
        if ($twice !== array()) {
            return new Family($roleIds, $ids, Family::CONFLICT, null, array(Family::REASON_TWO_FAMILIES), array(), $twice);
        }

        $candidates = array_values(array_filter($ids, fn (int $id): bool => $this->canPay($id, $ids)));
        if ($candidates === array()) {
            $concerned = array_values(array_filter($ids, fn (int $id): bool => $this->payersOf($id) !== array() || isset($this->paying[$id])));
            return new Family($roleIds, $ids, Family::CONFLICT, null, array(Family::REASON_OTHER_PAYER), array(), $concerned);
        }

        $linked = array_filter($ids, fn (int $id): bool => $this->payersOf($id) !== array());
        if ($linked !== array()) {
            // everybody who is connected has the same payer, otherwise there would be no candidate
            $isDone = count($linked) === count($ids) - 1;
            return new Family($roleIds, $ids, $isDone ? Family::DONE : Family::CONFIRM, $candidates[0], $isDone ? array() : array(Family::REASON_PARTLY), $candidates);
        }

        $leaders = array_values(array_filter($ids, static fn (int $id): bool => $members[$id]['leader']));
        if (count($leaders) > 1) {
            return new Family($roleIds, $ids, Family::CHOOSE, null, array(Family::REASON_SEVERAL_LEADERS), $candidates);
        }

        $reasons = $leaders === array() ? array(Family::REASON_NO_LEADER) : array();
        $payer = $leaders[0] ?? current(array_filter($ids, static fn (int $id): bool => $members[$id]['iban']));
        if ($payer === false) {
            return new Family($roleIds, $ids, Family::CHOOSE, null, array(Family::REASON_NO_LEADER, Family::REASON_NO_IBAN), $candidates);
        }
        if (!in_array($payer, $candidates, true)) {
            return new Family($roleIds, $ids, Family::CHOOSE, null, array(...$reasons, Family::REASON_OTHER_PAYER), $candidates);
        }
        if ($members[$payer]['minor']) {
            $reasons[] = Family::REASON_MINOR;
        }

        return new Family($roleIds, $ids, $reasons === array() ? Family::CLEAR : Family::CONFIRM, $payer, $reasons, $candidates);
    }

    /**
     * A payer must not have a payer, and nobody else in the family may have a different one or pay for others.
     * @param int $payerId The possible payer.
     * @param array<int,int> $ids All members of the family.
     * @return bool Returns true if the person can pay for the others.
     */
    private function canPay(int $payerId, array $ids): bool
    {
        if ($this->payersOf($payerId) !== array()) {
            return false;
        }
        foreach ($ids as $id) {
            if ($id !== $payerId && (isset($this->paying[$id]) || array_diff($this->payersOf($id), array($payerId)) !== array())) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param int $id ID of a person.
     * @return array<int,int> Returns the payers that are entered for this person.
     */
    private function payersOf(int $id): array
    {
        return $this->payers[$id] ?? array();
    }
}
