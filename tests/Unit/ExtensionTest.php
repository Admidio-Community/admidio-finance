<?php
/**
 ***********************************************************************************************
 * Access to the plugin
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Plugins\Plugin;
use Admidio\Infrastructure\Plugins\PluginRegistry;
use Admidio\Tests\Unit\Plugins\Support\PluginSettingsDouble;
use Admidio\Tests\Unit\Plugins\Support\PluginTestCase;
use AdmidioPlugin\Finance\Extension;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * Only administrators and members of the chosen roles see the menu entry and may open the page.
 */
final class ExtensionTest extends PluginTestCase
{
    private mixed $user;
    private mixed $db;
    private mixed $organizationId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $GLOBALS['gCurrentUser'] ?? null;
        $this->db = $GLOBALS['gDb'] ?? null;
        $this->organizationId = $GLOBALS['gCurrentOrgId'] ?? null;
        $GLOBALS['gCurrentOrgId'] = 1;
        $this->setUse('');
        PluginRegistry::setPluginsPath(str_replace('\\', '/', dirname(__DIR__, 3)));
        PluginRegistry::setInstallations(array('finance' => array('comId' => 1, 'version' => '0.1.0')));
        $GLOBALS['gSettingsManager'] = new PluginSettingsDouble(array('plugin_finance_enabled' => '1', 'finance_roles_manage' => '7,8', 'finance_roles_accounts' => '9'));
    }

    protected function tearDown(): void
    {
        $GLOBALS['gCurrentUser'] = $this->user;
        $GLOBALS['gDb'] = $this->db;
        $GLOBALS['gCurrentOrgId'] = $this->organizationId;
        parent::tearDown();
    }

    /**
     * Pretend that the parent organization has chosen something for this organization.
     */
    private function setUse(string $use): void
    {
        defined('TBL_ORGANIZATIONS') || define('TBL_ORGANIZATIONS', 'adm_organizations');
        defined('TBL_PREFERENCES') || define('TBL_PREFERENCES', 'adm_preferences');
        $statement = $this->createStub(\PDOStatement::class);
        $statement->method('fetch')->willReturn(array('org_org_id_parent' => $use === '' ? null : 2, 'prf_value' => $use === '' ? null : $use));
        $GLOBALS['gDb'] = $this->createStub(Database::class);
        $GLOBALS['gDb']->method('queryPrepared')->willReturn($statement);
    }

    public function testMembersOfARoleOnlySubmitExpenses(): void
    {
        $this->login(true, false, array(4));
        $this->assertFalse(Extension::canSubmitExpenses());
        foreach (array('0' => false, '1' => true) as $isOn => $expected) {
            $GLOBALS['gSettingsManager'] = new PluginSettingsDouble(array('plugin_finance_enabled' => '1', 'finance_cash_book' => '1', 'finance_cash_items' => (string)$isOn, 'finance_roles_expenses' => '4'));
            $this->assertSame(array($expected, false), array(Extension::canSubmitExpenses(), Extension::hasAccess()));
        }
        $this->setUse('none');
        $this->assertFalse(Extension::canSubmitExpenses());
    }

    public function testNobodyHasAccessIfTheParentOrganizationTurnedItOff(): void
    {
        $this->login(true, true, array(7));
        $this->assertTrue(Extension::hasAccess());
        $this->setUse('none');
        $this->assertFalse(Extension::hasAccess());
        $this->assertFalse(Extension::canManageAccounts());
        $this->assertFalse(Extension::isMenuItemVisible(true, 1, 'finance'));
    }

    /**
     * @param array<int,int> $roles
     */
    private function login(bool $valid, bool $administrator, array $roles, bool $editsProfiles = false): void
    {
        $GLOBALS['gValidLogin'] = $valid;
        $GLOBALS['gCurrentUser'] = new class ($administrator, $roles, $editsProfiles || $administrator) {
            /**
             * @param array<int,int> $roles
             */
            public function __construct(private bool $administrator, private array $roles, private bool $editsProfiles)
            {
            }

            public function isAdministrator(): bool
            {
                return $this->administrator;
            }

            public function isAdministratorUsers(): bool
            {
                return $this->editsProfiles;
            }

            public function isMemberOfRole(int $roleId): bool
            {
                return in_array($roleId, $this->roles, true);
            }
        };
    }

    /**
     * @return array<string,array{bool,bool,array<int,int>,bool}>
     */
    public static function accessProvider(): array
    {
        return array(
            'visitor' => array(false, false, array(), false),
            'visitor with the data of an administrator' => array(false, true, array(7), false),
            'member' => array(true, false, array(1, 2), false),
            'member of a chosen role' => array(true, false, array(1, 8), true),
            'administrator' => array(true, true, array(), true)
        );
    }

    /**
     * @dataProvider accessProvider
     * @param array<int,int> $roles
     */
    public function testAccess(bool $valid, bool $administrator, array $roles, bool $expected): void
    {
        $this->login($valid, $administrator, $roles);

        $this->assertSame($expected, Extension::hasAccess());
        $this->assertSame($expected, Extension::isMenuItemVisible(true, 1, 'finance'));
        // neither a hidden entry nor the entry of somebody else is changed
        $this->assertFalse(Extension::isMenuItemVisible(false, 1, 'finance'));
        $this->assertTrue(Extension::isMenuItemVisible(true, 1, 'other'));
    }

    public function testAccountsNeedTheirOwnRole(): void
    {
        $cases = array(
            'administrator' => array(true, true, array(), false, true),
            'access only' => array(true, false, array(7), false, false),
            'access and accounts' => array(true, false, array(7, 9), false, true),
            'accounts without access' => array(true, false, array(9), false, false),
            'access and all profiles' => array(true, false, array(7), true, true),
            'all profiles without access' => array(true, false, array(), true, false),
            'visitor' => array(false, false, array(7, 9), true, false)
        );
        foreach ($cases as $name => $case) {
            $this->login($case[0], $case[1], $case[2], $case[3]);
            $this->assertSame($case[4], Extension::canManageAccounts(), $name);
        }
    }

    public function testRemovalWarning(): void
    {
        $this->assertSame(array('PLG_FINANCE_REMOVAL_WARNING'), Extension::addRemovalWarning(array(), Plugin::read(dirname(__DIR__, 2))));

        // only the ID matters, the plugin Mitgliedsbeitrag is not needed for the test
        $directory = sys_get_temp_dir() . '/finance_' . bin2hex(random_bytes(4)) . '/membershipfee';
        mkdir($directory, 0777, true);
        file_put_contents($directory . '/plugin.json', '{"id": "membershipfee", "name": "Invented", "version": "1.0.0"}');
        $plugin = Plugin::read($directory);
        unlink($directory . '/plugin.json');
        rmdir($directory);
        rmdir(dirname($directory));
        $this->assertSame(array('PLG_FINANCE_REMOVAL_WARNING_MEMBERSHIP_FEE'), Extension::addRemovalWarning(array(), $plugin));
    }
}
