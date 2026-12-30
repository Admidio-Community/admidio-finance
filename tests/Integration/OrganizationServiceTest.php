<?php
/**
 ***********************************************************************************************
 * Tests of the sub-organizations with the database
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Integration;

use Admidio\Infrastructure\Exception;
use Admidio\Tests\Support\AdmidioTestFixture;
use Admidio\Tests\Support\AdministratorTestCase;
use AdmidioPlugin\Finance\OrganizationContext;
use AdmidioPlugin\Finance\OrganizationUse;
use AdmidioPlugin\Finance\Service\OrganizationService;

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/ChildOrganizations.php';
require_once __DIR__ . '/PluginTables.php';

/**
 * A club with two sub-organizations.
 */
final class OrganizationServiceTest extends AdministratorTestCase
{
    use ChildOrganizations;
    use PluginTables;

    private OrganizationService $organizations;
    private AdmidioTestFixture $fixture;
    private int $parentId;
    private int $youthId;
    private int $sailId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixture = new AdmidioTestFixture($this->getDatabase());
        $this->organizations = new OrganizationService($this->getDatabase());
        $this->parentId = (int)$GLOBALS['gCurrentOrgId'];
        $this->youthId = $this->createChildOrganization('Youth', 'YOUTH', $this->parentId);
        $this->sailId = $this->createChildOrganization('Sailing', 'SAIL', $this->parentId);
    }

    public function testUse(): void
    {
        // nothing changes for a club that already uses the plugin
        $this->assertSame(array(OrganizationUse::Separate, $this->parentId), $this->organizations->getUse($this->youthId));
        $this->assertSame(array(OrganizationUse::Separate, 0), $this->organizations->getUse($this->parentId));

        $this->organizations->save($this->parentId, array('use_' . $this->youthId => 'joint', 'use_' . $this->sailId => 'none', 'use_' . $this->parentId => 'none'));
        $this->assertSame(OrganizationUse::Joint, $this->organizations->getUse($this->youthId)[0]);
        $this->assertSame(OrganizationUse::None, $this->organizations->getUse($this->sailId)[0]);
        $this->assertSame(OrganizationUse::Separate, $this->organizations->getUse($this->parentId)[0]);
        $this->assertSame(array('Sailing', 'Youth'), array_column($this->organizations->getChildren($this->parentId), 'name'));

        // a wrong value changes nothing
        try {
            $this->organizations->save($this->parentId, array('use_' . $this->youthId => 'separate', 'use_' . $this->sailId => 'x'));
            $this->fail('Not refused');
        } catch (Exception $exception) {
            $this->assertSame('SYS_FIELD_INVALID_INPUT', $exception->getTranslationId());
        }
        $this->assertSame(OrganizationUse::Joint, $this->organizations->getUse($this->youthId)[0]);
    }

    public function testJointRoles(): void
    {
        $roleId = (int)$this->fixture->createAndSaveRole('Youth treasurer', $this->youthId)['rol_id'];
        $this->fixture->createAndSaveRole('Skipper', $this->sailId);
        $this->assertSame(array(), $this->organizations->getJointRoles($this->parentId));

        $this->organizations->save($this->parentId, array('use_' . $this->youthId => 'joint', 'use_' . $this->sailId => 'separate'));
        $this->assertSame(array($roleId, 'Youth treasurer', 'Youth'), $this->organizations->getJointRoles($this->parentId)[$roleId]);
        $this->assertNotContains('Sailing', array_column($this->organizations->getJointRoles($this->parentId), 2));
    }

    public function testContext(): void
    {
        $this->organizations->save($this->parentId, array('use_' . $this->youthId => 'joint', 'use_' . $this->sailId => 'none'));
        $user = $GLOBALS['gCurrentUser'];
        $inside = static fn (): array => array((int)$GLOBALS['gCurrentOrgId'], (int)$GLOBALS['gCurrentOrganization']->getValue('org_id'), (int)$GLOBALS['gCurrentUser']->getValue('usr_id'), OrganizationContext::getMember());

        try {
            $GLOBALS['gCurrentOrgId'] = $this->youthId;
            $this->assertSame(array($this->parentId, $this->parentId, (int)$user->getValue('usr_id'), $user), OrganizationContext::run($inside));
            // everything is as before
            $this->assertSame($this->youthId, $GLOBALS['gCurrentOrgId']);
            $this->assertSame($user, $GLOBALS['gCurrentUser']);
            $this->assertNull(OrganizationContext::getMember());

            $GLOBALS['gCurrentOrgId'] = $this->sailId;
            $this->assertSame($this->sailId, OrganizationContext::run($inside)[0]);
            $this->assertSame(OrganizationUse::None, OrganizationContext::getUse());
        } finally {
            $GLOBALS['gCurrentOrgId'] = $this->parentId;
        }
    }
}
