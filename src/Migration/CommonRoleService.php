<?php
/**
 ***********************************************************************************************
 * Creates the common role of all families that Mitgliedsbeitrag kept in separate roles
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Migration;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use Admidio\Roles\Entity\Role;
use AdmidioPlugin\Finance\Service\FamilyService;
use AdmidioPlugin\Finance\Service\SuggestedTariffService;
use Throwable;

/**
 * A tariff has only one role. The new role gets the payers with the begin of their previous membership and no fee, so
 * that Mitgliedsbeitrag ignores it. The previous roles stay as they are.
 */
final class CommonRoleService
{
    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The current organization.
     * @param FamilyService $families Knows the payers.
     * @param SuggestedTariffService $tariffs Creates the tariff.
     */
    public function __construct(private readonly Database $db, private readonly int $organizationId, private readonly FamilyService $families, private readonly SuggestedTariffService $tariffs)
    {
    }

    /**
     * Find out who belongs to the new role. Nothing is stored.
     * @param MembershipFee $source The preferences of Mitgliedsbeitrag.
     * @param Suggestion $suggestion A suggestion with several roles.
     * @return array<int,array{begin:string,end:string}>|null Returns the period by ID of the payer, null if a family has no confirmed payer.
     * @throws Exception
     */
    public function plan(MembershipFee $source, Suggestion $suggestion): ?array
    {
        $payers = array();
        foreach ($this->families->getFamilies($source) as $family) {
            foreach (array_intersect($family->roleIds, $suggestion->roleIds) as $roleId) {
                if ($family->status !== Family::DONE || $family->payerId === null) {
                    return null;
                }
                $payers[$roleId] = $family->payerId;
            }
        }

        $members = array();
        foreach ($payers as $roleId => $payerId) {
            $row = $this->db->queryPrepared('SELECT mem_begin, mem_end FROM ' . TBL_MEMBERS . ' WHERE mem_rol_id = ? AND mem_usr_id = ? AND mem_begin <= ? AND mem_end >= ? ORDER BY mem_begin', array($roleId, $payerId, DATE_NOW, DATE_NOW))->fetch();
            if ($row === false) {
                return null;
            }
            $period = array('begin' => substr((string)$row['mem_begin'], 0, 10), 'end' => substr((string)$row['mem_end'], 0, 10));
            $known = $members[$payerId] ?? $period;
            $members[$payerId] = array('begin' => min($known['begin'], $period['begin']), 'end' => max($known['end'], $period['end']));
        }
        ksort($members);

        return $members;
    }

    /**
     * @param array<int,array{begin:string,end:string}> $members The result of plan().
     * @return string Returns a value that changes with every person and every date.
     */
    public static function getFingerprint(array $members): string
    {
        return hash('sha256', (string)json_encode($members));
    }

    /**
     * Create the role with its members and the tariff, everything or nothing.
     * @param MembershipFee $source The preferences of Mitgliedsbeitrag.
     * @param Suggestion $suggestion A suggestion with several roles.
     * @param string $fingerprint The value of getFingerprint() of the page.
     * @return int Returns the ID of the role.
     * @throws Exception if something has changed in the meantime
     */
    public function create(MembershipFee $source, Suggestion $suggestion, string $fingerprint): int
    {
        $members = $this->plan($source, $suggestion);
        if ($members === null || $members === array() || !hash_equals(self::getFingerprint($members), $fingerprint)
            || ($this->tariffs->getStates()[SuggestedTariffService::getKey($suggestion)] ?? '') !== SuggestedTariffService::COMMON_ROLE) {
            throw new Exception('PLG_FINANCE_WIZARD_CHANGED');
        }

        $this->db->startTransaction();
        try {
            $role = new Role($this->db);
            // the page is only for administrators, a role of the previous ones shows where it belongs
            $role->saveChangesWithoutRights();
            $role->setValue('rol_cat_id', (int)$this->db->queryPrepared('SELECT rol_cat_id FROM ' . TBL_ROLES . ' WHERE rol_id = ?', array($suggestion->roleIds[0]))->fetchColumn());
            $role->setValue('rol_name', $this->getFreeName(mb_substr($suggestion->name, 0, 90)));
            $role->save();
            $roleId = (int)$role->getValue('rol_id');
            foreach ($members as $userId => $period) {
                $role->setMembership($userId, $period['begin'], $period['end'], false);
            }
            $this->tariffs->createForRole($suggestion, $roleId);
        } catch (Throwable $exception) {
            $this->db->rollback();
            throw $exception;
        }
        $this->db->endTransaction();

        return $roleId;
    }

    /**
     * @param string $name The wanted name.
     * @return string Returns the name, with a number if there is already such a role in the organization.
     * @throws Exception
     */
    private function getFreeName(string $name): string
    {
        $used = array_map(mb_strtolower(...), $this->db->queryPrepared('SELECT rol_name FROM ' . TBL_ROLES . ' INNER JOIN ' . TBL_CATEGORIES . ' ON cat_id = rol_cat_id WHERE cat_org_id = ? OR cat_org_id IS NULL', array($this->organizationId))->fetchAll(\PDO::FETCH_COLUMN));
        $free = trim($name);
        for ($number = 2; in_array(mb_strtolower($free), $used, true); ++$number) {
            $free = trim($name) . ' ' . $number;
        }

        return $free;
    }
}
