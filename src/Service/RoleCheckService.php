<?php
/**
 ***********************************************************************************************
 * Checks whether the members are in the right roles
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\Calculation\Tariff;

/**
 * Finds members without a role that has a tariff, and members of roles that exclude each other. Nothing is changed.
 */
final class RoleCheckService
{
    /**
     * @param MemberService $members The members.
     * @param array<int,Tariff> $tariffs The tariffs.
     * @param array<int,int> $dutyRoles IDs of the roles whose members need a role with a tariff.
     * @param array<int,int> $exclusiveRoles IDs of the roles of which everybody may have only one.
     */
    public function __construct(private readonly MemberService $members, private readonly array $tariffs, public readonly array $dutyRoles, public readonly array $exclusiveRoles)
    {
    }

    /**
     * Find the members of the chosen roles who are in no role with a tariff of this year.
     * @return array<int,array{name:string,uuid:string,roles:array<int,int>}> Returns the people with the chosen roles they have.
     * @throws Exception
     */
    public function getWithoutTariff(): array
    {
        $year = (int)substr(DATE_NOW, 0, 4);
        $roleIds = array();
        foreach ($this->tariffs as $tariff) {
            if ($tariff->roleId !== null && $tariff->isValidIn($year)) {
                $roleIds[$tariff->roleId] = $tariff->roleId;
            }
        }

        return $this->describe(array_diff_key($this->getRolesOfMembers($this->dutyRoles), $this->members->getCurrentMembers(array_values($roleIds))));
    }

    /**
     * Find everybody who is in more than one of the roles that exclude each other.
     * @return array<int,array{name:string,uuid:string,roles:array<int,int>}> Returns the people with these roles.
     * @throws Exception
     */
    public function getConflicts(): array
    {
        return $this->describe(array_filter($this->getRolesOfMembers($this->exclusiveRoles), static fn (array $roleIds): bool => count($roleIds) > 1));
    }

    /**
     * @param array<int,int> $roleIds IDs of roles.
     * @return array<int,array<int,int>> Returns user ID => those of the roles the person is in today.
     * @throws Exception
     */
    private function getRolesOfMembers(array $roleIds): array
    {
        $people = array();
        foreach (array_unique($roleIds) as $roleId) {
            foreach (array_keys($this->members->getCurrentMembers(array($roleId))) as $userId) {
                $people[$userId][] = $roleId;
            }
        }

        return $people;
    }

    /**
     * @param array<int,array<int,int>> $people User ID => role IDs.
     * @return array<int,array{name:string,uuid:string,roles:array<int,int>}> Returns the people in the order of their names.
     * @throws Exception
     */
    private function describe(array $people): array
    {
        $names = $this->members->getNames(array_keys($people));
        $uuids = $this->members->getUuids(array_keys($people));
        $list = array();
        foreach ($people as $userId => $roleIds) {
            $list[] = array('name' => $names[$userId] ?? '', 'uuid' => $uuids[$userId] ?? '', 'roles' => $roleIds);
        }
        usort($list, static fn (array $a, array $b): int => array(mb_strtolower($a['name']), $a['uuid']) <=> array(mb_strtolower($b['name']), $b['uuid']));

        return $list;
    }
}
