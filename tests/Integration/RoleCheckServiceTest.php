<?php
/**
 ***********************************************************************************************
 * Tests of the check of the roles
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Integration;

use Admidio\Tests\Support\AdmidioTestFixture;
use Admidio\Tests\Support\AdministratorTestCase;
use AdmidioPlugin\Finance\Calculation\Tariff;
use AdmidioPlugin\Finance\Service\MemberService;
use AdmidioPlugin\Finance\Service\RoleCheckService;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * Invented people are in invented roles.
 */
final class RoleCheckServiceTest extends AdministratorTestCase
{
    public function testFindsMissingAndExclusiveRoles(): void
    {
        $orgId = (int)$GLOBALS['gCurrentOrgId'];
        $fixture = new AdmidioTestFixture($this->getDatabase());
        $roles = array();
        foreach (array('Members', 'Active', 'Passive', 'Old') as $name) {
            $roles[$name] = (int)$fixture->createAndSaveRole($name, $orgId)['rol_id'];
        }
        $uuids = array();
        foreach (array('fine' => array('Members', 'Active'), 'none' => array('Members'), 'old' => array('Members', 'Old'), 'both' => array('Active', 'Passive')) as $login => $names) {
            $user = $fixture->createAndSaveUser('rolecheck_' . $login, 'rolecheck_' . $login . '@example.org');
            $uuids[$login] = (string)$user['usr_uuid'];
            foreach ($names as $name) {
                $fixture->assignUserToRolePeriod((int)$user['usr_id'], $roles[$name], '2020-01-01', '9999-12-31');
            }
        }
        $year = (int)date('Y');
        $tariffs = array(new Tariff(1, 'Active', $roles['Active']), new Tariff(2, 'Passive', $roles['Passive']), new Tariff(3, 'Old', $roles['Old'], yearTo: $year - 1));
        $members = new MemberService($this->getDatabase(), $orgId);

        $check = new RoleCheckService($members, $tariffs, array($roles['Members']), array($roles['Active'], $roles['Passive']));
        $this->assertEqualsCanonicalizing(array($uuids['none'], $uuids['old']), array_column($check->getWithoutTariff(), 'uuid'));
        $this->assertSame(array($uuids['both']), array_column($check->getConflicts(), 'uuid'));
        $this->assertSame(array($roles['Active'], $roles['Passive']), $check->getConflicts()[0]['roles']);

        $off = new RoleCheckService($members, $tariffs, array(), array());
        $this->assertSame(array(array(), array()), array($off->getWithoutTariff(), $off->getConflicts()));
    }
}
