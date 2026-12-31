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
use Admidio\Preferences\ValueObject\SettingsManager;
use AdmidioPlugin\Finance\CashBook\CashLabel;
use AdmidioPlugin\Finance\Module;
use AdmidioPlugin\Finance\OrganizationContext;
use AdmidioPlugin\Finance\OrganizationUse;
use AdmidioPlugin\Finance\Service\CashLabelService;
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

    public function testCenter(): void
    {
        $labels = new CashLabelService($this->getDatabase(), $this->parentId);
        $labels->save('', CashLabel::CENTER, array('name' => 'Youth work', 'kind' => 'ideal'));
        $labels->save('', CashLabel::CATEGORY, array('name' => 'Gifts', 'kind' => 'income'));
        $uuids = array_column($labels->getAll(), 'uuid', 'name');
        $uses = array('use_' . $this->youthId => 'joint', 'use_' . $this->sailId => 'cash');
        $get = fn (): array => array_map(fn (int $id): string => $this->organizations->getCenter($id, new CashLabelService($this->getDatabase(), $this->parentId)), array($this->youthId, $this->sailId));

        // nothing is suggested without a choice
        $this->organizations->save($this->parentId, $uses);
        $this->assertSame(array('', ''), $get());
        $this->organizations->save($this->parentId, $uses + array('center_' . $this->youthId => $uuids['Youth work'], 'center_' . $this->sailId => $uuids['Youth work']));
        $this->assertSame(array($uuids['Youth work'], $uuids['Youth work']), $get());

        // a category is no cost center, and a form without the field changes nothing
        try {
            $this->organizations->save($this->parentId, $uses + array('center_' . $this->youthId => $uuids['Gifts']));
            $this->fail('Not refused');
        } catch (Exception $exception) {
            $this->assertSame('PLG_FINANCE_LABEL_GONE', $exception->getTranslationId());
        }
        $this->organizations->save($this->parentId, $uses + array('center_' . $this->sailId => ''));
        $this->assertSame(array($uuids['Youth work'], ''), $get());

        // hidden or deleted it is not suggested anymore
        $labels->save($uuids['Youth work'], CashLabel::CENTER, array('name' => 'Youth work', 'kind' => 'ideal', 'hidden' => '1'));
        $this->assertSame(array('', ''), $get());
        $labels->save($uuids['Youth work'], CashLabel::CENTER, array('name' => 'Youth work', 'kind' => 'ideal'));
        $this->assertSame($uuids['Youth work'], $get()[0]);
        $labels->delete($uuids['Youth work']);
        $this->assertSame(array('', ''), $get());
    }

    public function testUsesTax(): void
    {
        $settings = new SettingsManager($this->getDatabase(), $this->sailId);
        $this->assertFalse($this->organizations->usesTax($this->sailId));
        $settings->set(Module::CashTax->value, '1');
        // the module needs the cash book
        $settings->set(Module::CashBook->value, '0');
        $this->assertFalse($this->organizations->usesTax($this->sailId));
        $settings->set(Module::CashBook->value, '1');
        $this->assertTrue($this->organizations->usesTax($this->sailId));
        $this->assertFalse($this->organizations->usesTax($this->youthId));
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
        $inside = static fn (): array => array((int)$GLOBALS['gCurrentOrgId'], (int)$GLOBALS['gCurrentOrganization']->getValue('org_id'), (int)$GLOBALS['gCurrentUser']->getValue('usr_id'), OrganizationContext::getMember(), OrganizationContext::getChildId());

        try {
            $GLOBALS['gCurrentOrgId'] = $this->youthId;
            $this->assertSame(array($this->parentId, $this->parentId, (int)$user->getValue('usr_id'), $user, $this->youthId), OrganizationContext::run($inside));
            // everything is as before
            $this->assertSame($this->youthId, $GLOBALS['gCurrentOrgId']);
            $this->assertSame($user, $GLOBALS['gCurrentUser']);
            $this->assertNull(OrganizationContext::getMember());
            $this->assertSame(0, OrganizationContext::getChildId());

            $GLOBALS['gCurrentOrgId'] = $this->sailId;
            $this->assertSame($this->sailId, OrganizationContext::run($inside)[0]);
            $this->assertSame(OrganizationUse::None, OrganizationContext::getUse());
        } finally {
            $GLOBALS['gCurrentOrgId'] = $this->parentId;
        }
    }
}
