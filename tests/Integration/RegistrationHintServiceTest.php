<?php
/**
 ***********************************************************************************************
 * The explanation for accepted registrations with a database
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Integration;

use Admidio\Tests\Support\AdmidioTestFixture;
use Admidio\Tests\Support\AdministratorTestCase;
use AdmidioPlugin\Finance\Service\MemberNumberService;
use AdmidioPlugin\Finance\Service\MemberService;
use AdmidioPlugin\Finance\Service\RegistrationHintService;

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/PluginTables.php';

/**
 * Whether a new registration gets a number depends on roles of Admidio and on the preferences.
 */
final class RegistrationHintServiceTest extends AdministratorTestCase
{
    use PluginTables;

    protected function tearDown(): void
    {
        parent::tearDown();
        $GLOBALS['gProfileFields']->readProfileFields((int)$GLOBALS['gCurrentOrgId']);
    }

    public function testRolesOfNewRegistrationsAreCompared(): void
    {
        $db = $this->getDatabase();
        $orgId = (int)$GLOBALS['gCurrentOrgId'];
        $fixture = new AdmidioTestFixture($db);
        [$guests, $members, $parents] = array_map(static fn (string $name): int => (int)$fixture->createAndSaveRole($name, $orgId)['rol_id'], array('Hint guests', 'Hint members', 'Hint parents'));
        $db->queryPrepared('UPDATE ' . TBL_ROLES . ' SET rol_default_registration = false WHERE rol_id <> ?', array($guests));
        $db->queryPrepared('UPDATE ' . TBL_ROLES . ' SET rol_default_registration = true WHERE rol_id = ?', array($guests));
        $describe = static fn (int $roleId): array => (new RegistrationHintService($db, $orgId, array('finance_roles_numbers' => array($roleId), 'finance_member_number_format' => '#')))->describe();

        // the profile field is missing
        $this->assertFalse($describe($guests)[0]);
        (new MemberNumberService($db, $orgId, new MemberService($db, $orgId), array(), '#', true))->createField();

        [$isEffective, $text] = $describe($members);
        $this->assertFalse($isEffective);
        $this->assertStringContainsString('Hint guests', $text);
        $this->assertStringContainsString('Hint members', $text);
        $this->assertTrue($describe($guests)[0]);

        // Admidio adds the roles that depend on the default role
        $this->assertFalse($describe($parents)[0]);
        $db->queryPrepared('INSERT INTO ' . TBL_ROLE_DEPENDENCIES . ' (rld_rol_id_parent, rld_rol_id_child) VALUES (?, ?)', array($parents, $guests));
        $this->assertTrue($describe($parents)[0]);
    }
}
