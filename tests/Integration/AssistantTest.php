<?php
/**
 ***********************************************************************************************
 * The guided change from Mitgliedsbeitrag with a database
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Integration;

use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Plugins\Plugin;
use Admidio\Infrastructure\Plugins\PluginRegistry;
use Admidio\Preferences\ValueObject\SettingsManager;
use Admidio\Session\Entity\Session;
use Admidio\Tests\Support\AdmidioTestFixture;
use Admidio\Tests\Support\AdministratorTestCase;
use AdmidioPlugin\Finance\Extension;
use AdmidioPlugin\Finance\Migration\Assistant;
use AdmidioPlugin\Finance\Migration\AssistantPresenter;
use AdmidioPlugin\Finance\Migration\CleanupService;
use AdmidioPlugin\Finance\Migration\CommonRoleService;
use AdmidioPlugin\Finance\Migration\Family;
use AdmidioPlugin\Finance\Migration\MembershipFee;
use AdmidioPlugin\Finance\Migration\Progress;
use AdmidioPlugin\Finance\Migration\ProgressService;
use AdmidioPlugin\Finance\Migration\SettingsTransfer;
use AdmidioPlugin\Finance\Module;
use AdmidioPlugin\Finance\Presenter\ComparisonPresenter;
use AdmidioPlugin\Finance\Service\BillingService;
use AdmidioPlugin\Finance\Service\ComparisonService;
use AdmidioPlugin\Finance\Service\FamilyService;
use AdmidioPlugin\Finance\Service\FeeService;
use AdmidioPlugin\Finance\Service\MemberService;
use AdmidioPlugin\Finance\Service\MigrationService;
use AdmidioPlugin\Finance\Service\PaidFeeService;
use AdmidioPlugin\Finance\Service\PaymentService;
use AdmidioPlugin\Finance\Service\SourceService;
use AdmidioPlugin\Finance\Service\SuggestedTariffService;
use AdmidioPlugin\Finance\Service\TariffService;
use AdmidioPlugin\Finance\Service\YearService;

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/PluginTables.php';

/**
 * Two invented clubs in one installation. Nothing of the real plugin Mitgliedsbeitrag is needed.
 */
final class AssistantTest extends AdministratorTestCase
{
    use PluginTables {
        setUpBeforeClass as private createTables;
    }

    private const YEAR = 2026;

    private AdmidioTestFixture $fixture;
    private int $orgId;
    private int $otherOrgId;
    private int $fields = 0;
    private int $users = 0;
    /** @var array<string,mixed> */
    private array $settings = array('finance_age_key_date' => 'year_start', 'finance_age_key_date_offset' => '0', 'finance_tariff_key_date' => 'year_start', 'finance_payer_relation_type' => '', 'finance_entry_field' => '', 'finance_minimum_amount' => '0', 'finance_maximum_amount' => '', 'finance_round_down' => false, 'finance_member_number_format' => '#', 'finance_roles_manage' => array());

    public static function setUpBeforeClass(): void
    {
        self::createTables();
        // outside of the transaction of a test, because MariaDB would end it
        self::$gDb->queryPrepared('CREATE TABLE IF NOT EXISTS ' . TABLE_PREFIX . '_plugin_preferences (plp_id integer NOT NULL, plp_org_id integer NOT NULL, plp_name varchar(255) NOT NULL, plp_value text)');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixture = new AdmidioTestFixture($this->getDatabase());
        $this->orgId = (int)$GLOBALS['gCurrentOrgId'];
        $this->otherOrgId = (int)$this->fixture->createAndSaveOrganization('Other club', 'FINW')['org_id'];
        $this->install(false);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        PluginRegistry::reset();
        $GLOBALS['gSettingsManager']->resetAll();
        $GLOBALS['gProfileFields']->readProfileFields((int)$GLOBALS['gCurrentOrgId']);
    }

    private function install(bool $withMembershipFee): void
    {
        PluginRegistry::setInstallations(array('finance' => array('comId' => 1, 'version' => '1.0.0')) + ($withMembershipFee ? array('membershipfee' => array('comId' => 2, 'version' => '7.0.0')) : array()));
    }

    private function enable(string $plugin, int $orgId, bool $isEnabled = true): void
    {
        (new SettingsManager($this->getDatabase(), $orgId))->set('plugin_' . $plugin . '_enabled', $isEnabled ? '1' : '0');
    }

    private function preference(int $orgId, string $name, string $value): void
    {
        $this->getDatabase()->queryPrepared('INSERT INTO ' . TABLE_PREFIX . '_plugin_preferences (plp_id, plp_org_id, plp_name, plp_value) VALUES (0, ?, ?, ?)', array($orgId, $name, $value));
    }

    private function progress(int $orgId = 0): ProgressService
    {
        return new ProgressService($this->getDatabase(), $orgId ?: $this->orgId);
    }

    private function assistant(): Assistant
    {
        $db = $this->getDatabase();
        $members = new MemberService($db, $this->orgId);
        $tariffs = new TariffService($db, $this->orgId);
        $fees = new FeeService($tariffs, $members, $this->settings);
        $years = new YearService($db, $this->orgId);
        $billing = new BillingService($db, $this->orgId, $fees, $members, $years);
        $comparison = new ComparisonService($db, $this->orgId);

        return new Assistant(
            $db,
            $this->orgId,
            $this->settings,
            new MigrationService($db, $this->orgId),
            $tariffs,
            new FamilyService($db, $this->orgId, (string)$this->settings['finance_payer_relation_type']),
            new ComparisonPresenter(Plugin::read(dirname(__DIR__, 2)), $comparison, $fees, $members),
            $billing,
            new PaidFeeService($db, $this->orgId, $comparison, $billing, new PaymentService($db, $this->orgId, $billing, $years), $members, (string)$this->settings['finance_payer_relation_type'])
        );
    }

    private function field(string $name, string $type = 'TEXT'): int
    {
        ++$this->fields;
        $db = $this->getDatabase();
        $category = $db->queryPrepared('SELECT MIN(cat_id) FROM ' . TBL_CATEGORIES . ' WHERE cat_type = ? AND cat_org_id IS NULL', array('USF'))->fetchColumn();
        $db->queryPrepared(
            'INSERT INTO ' . TBL_USER_FIELDS . ' (usf_cat_id, usf_uuid, usf_type, usf_name_intern, usf_name, usf_sequence) VALUES (?, ?, ?, ?, ?, ?)',
            array($category, sprintf('88888888-8888-4888-8888-%012d', $this->fields), $type, $name, $name, 90 + $this->fields)
        );

        return (int)$db->queryPrepared('SELECT usf_id FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = ?', array($name))->fetchColumn();
    }

    private function hasField(string $name): bool
    {
        return (int)$this->getDatabase()->queryPrepared('SELECT COUNT(*) FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = ?', array($name))->fetchColumn() === 1;
    }

    private function role(string $name, ?string $cost = null): int
    {
        $id = (int)$this->fixture->createAndSaveRole($name, $this->orgId)['rol_id'];
        $this->getDatabase()->queryPrepared('UPDATE ' . TBL_ROLES . ' SET rol_cost = ?, rol_cost_period = ? WHERE rol_id = ?', array($cost, $cost === null ? null : 1, $id));
        $this->fixture->setRoleValidity($id, true);

        return $id;
    }

    private function user(int $roleId, string $begin = '2015-01-01'): int
    {
        ++$this->users;
        $id = (int)$this->fixture->createAndSaveUser('wizard' . $this->users, 'wizard' . $this->users . '@example.org', $this->orgId)['usr_id'];
        $this->fixture->markUserAsValid($id);
        $this->fixture->assignUserToRolePeriod($id, $roleId, $begin, '9999-12-31');

        return $id;
    }

    private function assertRefused(string $message, callable $action): void
    {
        try {
            $action();
        } catch (Exception $exception) {
            $this->assertSame($message, $exception->getTranslationId());

            return;
        }
        $this->fail('Not refused: ' . $message);
    }

    public function testNothingIsLockedWithoutOldData(): void
    {
        $this->assertFalse($this->progress()->isActive());
        $this->assertFalse($this->progress()->isLocked());
        $this->preference($this->otherOrgId, 'PMB__Beitrag__beitrag_abrunden', '1');
        $this->assertFalse($this->progress()->isLocked());
        $this->assertTrue($this->progress($this->otherOrgId)->isLocked());
    }

    public function testLockEndsWithTheSwitchAndNotWithTheRemoval(): void
    {
        $this->preference($this->orgId, 'PMB__Beitrag__beitrag_abrunden', '1');
        $this->install(true);
        $this->enable('membershipfee', $this->orgId);
        $this->assertTrue($this->progress()->isLocked());

        $this->progress()->store(Progress::PREPARE, DATE_NOW);
        $this->getDatabase()->queryPrepared('DELETE FROM ' . TABLE_PREFIX . '_plugin_preferences WHERE plp_org_id = ?', array($this->orgId));
        // the old plugin may delete its data, the change is still not completed
        $this->assertTrue($this->progress()->isActive());
        $this->assertTrue($this->progress()->isLocked());

        $this->progress()->store(Progress::SWITCH, DATE_NOW);
        $this->assertTrue($this->progress()->isLocked());
        $this->enable('membershipfee', $this->orgId, false);
        $this->assertFalse($this->progress()->isLocked());
        $this->assertTrue($this->progress()->isActive());

        $this->progress()->store(Progress::FINISH, DATE_NOW);
        $this->assertFalse($this->progress()->isActive());
    }

    public function testOtherOrganizationsThatStillNeedTheOldPlugin(): void
    {
        $this->preference($this->orgId, 'PMB__Beitrag__beitrag_abrunden', '1');
        $this->preference($this->otherOrgId, 'PMB__Beitrag__beitrag_abrunden', '1');
        $this->assertSame(array($this->orgId, $this->otherOrgId), array_values(array_intersect(array($this->orgId, $this->otherOrgId), array_keys($this->progress()->getUnfinished()))));
        // nobody works with the old data there any more
        $this->assertSame(array(), $this->progress()->getWaitingFor());

        $this->enable('finance', $this->otherOrgId);
        $this->assertSame(array($this->otherOrgId => 'Other club'), $this->progress()->getWaitingFor());
        $this->progress($this->otherOrgId)->store(Progress::SWITCH, DATE_NOW);
        $this->assertSame(array(), $this->progress()->getWaitingFor());
        $this->assertArrayNotHasKey($this->otherOrgId, $this->progress()->getUnswitched());

        $this->install(true);
        $this->enable('membershipfee', $this->otherOrgId);
        $this->assertSame(array($this->otherOrgId => 'Other club'), $this->progress()->getWaitingFor());
    }

    /**
     * @return array<int,string> Returns the notes of the current step as the page shows them.
     */
    private function currentNotes(): array
    {
        $page = (new AssistantPresenter(Plugin::read(dirname(__DIR__, 2)), $this->assistant(), Module::apply($this->settings)))->create(self::YEAR, null);

        return array_merge(...array_map(static fn (array $step): array => array_column($step['notes'], 'text'), $page->getSmartyTemplate()->getTemplateVars('steps')));
    }

    public function testVersionsThatDeleteTheDataWarnAboutTheirUninstallPage(): void
    {
        global $gL10n;

        $warning = $gL10n->get('PLG_FINANCE_WIZARD_UNINSTALL_PAGE');
        $path = sys_get_temp_dir() . '/finance-test-' . bin2hex(random_bytes(6));
        mkdir($path);
        $session = $GLOBALS['gCurrentSession'] ?? null;
        $GLOBALS['gCurrentSession'] = $this->createStub(Session::class);
        $GLOBALS['gCurrentSession']->method('getCsrfToken')->willReturn('token');
        try {
            $this->progress()->store(Progress::SWITCH, DATE_NOW);

            // version 7 is only disabled
            PluginRegistry::setPluginsPath($path);
            $this->install(true);
            $notes = $this->currentNotes();
            $this->assertContains($warning, $notes);
            $this->assertContains($gL10n->get('PLG_FINANCE_WIZARD_KEEP'), $notes);

            // somebody has enabled it again, then its pages can be opened
            $this->enable('membershipfee', $this->orgId);
            $notes = $this->currentNotes();
            $this->assertContains($warning, $notes);
            $this->assertContains($gL10n->get('PLG_FINANCE_WIZARD_DISABLE'), $notes);
            $this->enable('membershipfee', $this->orgId, false);

            // of version 6 there is only the folder
            mkdir($path . '/mitgliedsbeitrag');
            PluginRegistry::setPluginsPath($path);
            $this->install(false);
            $notes = $this->currentNotes();
            $this->assertContains($warning, $notes);
            $this->assertContains($gL10n->get('PLG_FINANCE_WIZARD_REMOVE_LEGACY'), $notes);

            rmdir($path . '/mitgliedsbeitrag');
            PluginRegistry::setPluginsPath($path);
            $this->assertNotContains($warning, $this->currentNotes());
        } finally {
            $GLOBALS['gCurrentSession'] = $session;
            PluginRegistry::setPluginsPath(null);
            if (is_dir($path . '/mitgliedsbeitrag')) {
                rmdir($path . '/mitgliedsbeitrag');
            }
            rmdir($path);
        }
    }

    /**
     * @return array<string,array{string,bool}>
     */
    public static function versionProvider(): array
    {
        return array('deletes the data' => array('other', false), 'keeps the data for Finance' => array('finance', true));
    }

    /**
     * @dataProvider versionProvider
     */
    public function testRemovalDependsOnTheInstalledVersion(string $dependent, bool $keepsData): void
    {
        global $gL10n;

        $path = sys_get_temp_dir() . '/finance-test-' . bin2hex(random_bytes(6));
        $files = array(
            $path . '/membershipfee/plugin.json' => '{"id": "membershipfee", "name": "Invented", "version": "7.0.0"}',
            $path . '/membershipfee/src/Service/Installation.php' => "<?php\nclass Installation\n{\n    public const DEPENDENT_PLUGINS = array('" . $dependent . "');\n}\n"
        );
        mkdir($path . '/membershipfee/src/Service', 0777, true);
        foreach ($files as $file => $content) {
            file_put_contents($file, $content);
        }
        $session = $GLOBALS['gCurrentSession'] ?? null;
        $GLOBALS['gCurrentSession'] = $this->createStub(Session::class);
        $GLOBALS['gCurrentSession']->method('getCsrfToken')->willReturn('token');
        try {
            PluginRegistry::setPluginsPath($path);
            $this->install(true);
            $this->preference($this->orgId, 'PMB__Beitrag__beitrag_abrunden', '1');
            $old = Plugin::read($path . '/membershipfee');

            $warnings = Extension::addRemovalWarning(array(), $old);
            $names = array(implode(', ', $this->progress()->getUnswitched()));
            $this->assertSame($keepsData ? array($gL10n->get('PLG_FINANCE_WIZARD_REMOVAL_KEPT', $names)) : array($gL10n->get('PLG_FINANCE_REMOVAL_WARNING_MEMBERSHIP_FEE'), $gL10n->get('PLG_FINANCE_WIZARD_REMOVAL_OLD', $names)), $warnings);

            // after the switch only a version that deletes the data needs a warning
            foreach (array_keys($this->progress()->getUnswitched()) as $id) {
                $this->progress($id)->store(Progress::SWITCH, DATE_NOW);
            }
            $this->assertSame($keepsData ? array() : array($gL10n->get('PLG_FINANCE_REMOVAL_WARNING_MEMBERSHIP_FEE')), Extension::addRemovalWarning(array(), $old));

            $notes = $this->currentNotes();
            $this->assertSame($keepsData, in_array($gL10n->get('PLG_FINANCE_WIZARD_REMOVE'), $notes, true));
            $this->assertSame(!$keepsData, in_array($gL10n->get('PLG_FINANCE_WIZARD_KEEP'), $notes, true));
            $this->assertSame(!$keepsData, in_array($gL10n->get('PLG_FINANCE_WIZARD_UNINSTALL_PAGE'), $notes, true));

            $this->enable('membershipfee', $this->orgId);
            $notes = $this->currentNotes();
            $this->assertContains($gL10n->get('PLG_FINANCE_WIZARD_DISABLE'), $notes);
            $this->assertSame(!$keepsData, in_array($gL10n->get('PLG_FINANCE_WIZARD_UNINSTALL_PAGE'), $notes, true));
        } finally {
            $GLOBALS['gCurrentSession'] = $session;
            PluginRegistry::setPluginsPath(null);
            array_map(unlink(...), array_keys($files));
            foreach (array('/membershipfee/src/Service', '/membershipfee/src', '/membershipfee', '') as $directory) {
                rmdir($path . $directory);
            }
        }
    }

    public function testSettingsAreTakenOverOnlyIfTheyAreClear(): void
    {
        global $gSettingsManager;

        $source = new MembershipFee(array('Altersrollen__altersrollen_offset' => '3', 'Beitrag__beitrag_abrunden' => '1', 'Beitrag__beitrag_mindestbetrag' => '5', 'membernumber__format' => '##-##'));
        $transfer = new SettingsTransfer($this->getDatabase(), $this->orgId, $this->settings);
        $this->assertSame(SettingsTransfer::UNCLEAR, $transfer->plan($source)['finance_member_number_format']['problem']);
        $this->assertFalse($transfer->apply($source));
        $this->assertSame(array('year_end', '-9', '5,00', '1'), array_map($gSettingsManager->getString(...), array('finance_age_key_date', 'finance_age_key_date_offset', 'finance_minimum_amount', 'finance_round_down')));

        $uuid = (string)$this->getDatabase()->queryPrepared('SELECT usf_uuid FROM ' . TBL_USER_FIELDS . ' WHERE usf_id = ?', array($this->field('ACCESSION' . $this->orgId, 'DATE')))->fetchColumn();
        $clear = new MembershipFee(array('membernumber__format' => 'M-###'));
        $this->assertSame($uuid, $transfer->plan($clear)['finance_entry_field']['new']);
        $this->assertSame('', $transfer->plan(new MembershipFee(array('Beitrag__beitrag_anteilig' => '1')))['finance_entry_field']['new']);
        $this->assertTrue($transfer->apply($clear));
        $this->assertSame(array('M-###', $uuid), array_map($gSettingsManager->getString(...), array('finance_member_number_format', 'finance_entry_field')));
    }

    public function testCommonRoleOfTheFamilies(): void
    {
        global $gSettingsManager;

        $db = $this->getDatabase();
        (new SourceService($db, $this->orgId))->save(array('finance_payer_relation_type' => SourceService::CREATE, 'finance_entry_field' => ''));
        $this->settings['finance_payer_relation_type'] = $gSettingsManager->getString('finance_payer_relation_type');
        $first = $this->role('Fam100 Muster', '100');
        $second = $this->role('Fam100 Beispiel', '100');
        $single = $this->user($first, '2018-03-01');
        $leader = $this->user($second, '2012-05-01');
        $child = $this->user($second, '2020-01-01');
        $db->queryPrepared('UPDATE ' . TBL_MEMBERS . ' SET mem_leader = true WHERE mem_usr_id = ? AND mem_rol_id = ?', array($leader, $second));
        $this->preference($this->orgId, 'PMB__Familienrollen__familienrollen_prefix', '((Fam100))');

        $migration = new MigrationService($db, $this->orgId);
        $source = $migration->getMembershipFee();
        $this->assertNotNull($source);
        $suggestions = array_values(array_filter($migration->getSuggestions($source), static fn ($suggestion): bool => count($suggestion->roleIds) > 1));
        $this->assertCount(1, $suggestions);
        $families = new FamilyService($db, $this->orgId, $this->settings['finance_payer_relation_type']);
        $tariffs = new TariffService($db, $this->orgId);
        $suggested = new SuggestedTariffService($db, $tariffs, $suggestions);
        $service = new CommonRoleService($db, $this->orgId, $families, $suggested);
        // nobody has confirmed who pays for the second family
        $this->assertNull($service->plan($source, $suggestions[0]));

        $family = array_values(array_filter($families->getFamilies($source), static fn (Family $family): bool => $family->canBeLinked()))[0];
        $families->link($source, array($family->key() => $leader));
        $plan = $service->plan($source, $suggestions[0]);
        $this->assertSame(array($single => array('begin' => '2018-03-01', 'end' => '9999-12-31'), $leader => array('begin' => '2012-05-01', 'end' => '9999-12-31')), $plan);

        $this->assertRefused('PLG_FINANCE_WIZARD_CHANGED', fn () => $service->create($source, $suggestions[0], 'other'));
        $roleId = $service->create($source, $suggestions[0], CommonRoleService::getFingerprint($plan));
        $this->assertSame(array(array('2012-05-01', $leader), array('2018-03-01', $single)), array_map(static fn (array $row): array => array(substr((string)$row['mem_begin'], 0, 10), (int)$row['mem_usr_id']), $db->queryPrepared('SELECT mem_begin, mem_usr_id FROM ' . TBL_MEMBERS . ' WHERE mem_rol_id = ? ORDER BY mem_begin', array($roleId))->fetchAll()));
        $this->assertNotContains($child, array_keys($plan));
        $role = $db->queryPrepared('SELECT rol_name, rol_cost FROM ' . TBL_ROLES . ' WHERE rol_id = ?', array($roleId))->fetch();
        $this->assertSame(array('Fam100', null), array($role['rol_name'], $role['rol_cost']));
        $tariff = array_values($tariffs->getTariffs())[0];
        $this->assertSame(array('Fam100', 100.0, 'family', $roleId), array($tariff->name, $tariff->amount, $tariff->per, $tariff->roleId));
        $this->assertSame(array('exists'), array_values($suggested->getStates()));
        $this->assertRefused('PLG_FINANCE_WIZARD_CHANGED', fn () => $service->create($source, $suggestions[0], CommonRoleService::getFingerprint($plan)));
    }

    public function testStepsAreConfirmedInTheirOrder(): void
    {
        $this->preference($this->orgId, 'PMB__Beitrag__beitrag_abrunden', '1');
        $this->install(true);
        $this->enable('membershipfee', $this->orgId);
        $assistant = $this->assistant();
        $this->assertRefused('PLG_FINANCE_WIZARD_CHANGED', fn () => $assistant->confirm(Progress::SWITCH, self::YEAR));
        $assistant->confirm(Progress::PREPARE, self::YEAR);
        $this->assertSame(Progress::SETTINGS, $assistant->getProgress(self::YEAR)->getCurrent());
        $assistant->confirm(Progress::SETTINGS, self::YEAR);

        // no roles with a fee and no stored fees, so only the switch is left
        $this->assertSame(Progress::SWITCH, $assistant->getProgress(self::YEAR)->getCurrent());
        $this->assertRefused('PLG_FINANCE_WIZARD_CHANGED', fn () => $assistant->confirm(Progress::SWITCH, self::YEAR));
        $this->enable('membershipfee', $this->orgId, false);
        $assistant->confirm(Progress::SWITCH, self::YEAR);
        $this->assertSame(self::YEAR, $assistant->getYear(2030));
        $this->assertFalse($this->progress()->isLocked());

        // the data can only be deleted without the old plugin
        $this->assertSame(Progress::FINISH, $assistant->getProgress(self::YEAR)->getCurrent());
        $this->assertFalse($assistant->getProgress(self::YEAR)->canConfirm(Progress::FINISH));
        $this->install(false);
        $this->assertTrue($assistant->getProgress(self::YEAR)->canConfirm(Progress::FINISH));
        $this->assertRefused('PLG_FINANCE_WIZARD_CHANGED', fn () => $assistant->confirm(Progress::FINISH, self::YEAR));
    }

    public function testCleanupKeepsEverythingThatFinanceNeeds(): void
    {
        $db = $this->getDatabase();
        $deleted = array('FEE', 'CONTRIBUTORY_TEXT', 'PAID', 'DUEDATE');
        $kept = array('MANDATEID', 'MANDATEDATE', 'ORIG_MANDATEID', 'SEQUENCETYPE', 'MEMBERNUMBER', 'ACCESSION');
        foreach (array_merge($deleted, $kept) as $name) {
            $this->field($name . $this->orgId);
        }
        $this->field('FEE' . $this->otherOrgId);
        $global = array('IBAN', 'BIC', 'BANK', 'DEBTOR', 'DEBTOR_STREET', 'DEBTOR_EMAIL', 'ORIG_IBAN', 'ORIG_DEBTOR_AGENT');
        foreach ($global as $name) {
            if (!$this->hasField($name)) {
                $this->field($name);
            }
        }
        $role = $this->role('Access');
        $user = $this->user($role);
        $db->queryPrepared('INSERT INTO ' . TBL_USER_DATA . ' (usd_usr_id, usd_usf_id, usd_value) SELECT ?, usf_id, ? FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern IN (?, ?)', array($user, '48', 'FEE' . $this->orgId, 'MANDATEID' . $this->orgId));
        foreach (array('11111111-aaaa-4aaa-8aaa-111111111111' => '/adm_plugins/MembershipFee/index.php', '22222222-aaaa-4aaa-8aaa-222222222222' => '/modules/other.php') as $uuid => $address) {
            $db->queryPrepared('INSERT INTO ' . TBL_MENU . ' (men_uuid, men_name_intern, men_name, men_url, men_order) VALUES (?, ?, ?, ?, 1)', array($uuid, 'wizard' . $uuid, 'Beitrag', $address));
        }
        $menu = static fn (string $uuid): int => (int)$db->queryPrepared('SELECT men_id FROM ' . TBL_MENU . ' WHERE men_uuid = ?', array($uuid))->fetchColumn();
        foreach (array($this->orgId, $this->otherOrgId) as $orgId) {
            $this->preference($orgId, 'PMB__Beitrag__beitrag_abrunden', '1');
            $db->queryPrepared('INSERT INTO ' . TBL_TEXTS . ' (txt_org_id, txt_name, txt_text) VALUES (?, ?, ?)', array($orgId, 'PMBMAIL_BILL', 'x'));
        }
        $this->preference($this->orgId, 'PXX__Other__value', '1');
        $this->preference($this->orgId, 'PMBX_Other__value', '1');
        $this->preference($this->orgId, 'PMB__install__access_role_id', (string)$role);
        $this->preference($this->orgId, 'PMB__install__menu_item_id', (string)$menu('22222222-aaaa-4aaa-8aaa-222222222222'));

        // neither a foreign menu entry nor a role that Finance uses
        $plan = (new CleanupService($db, $this->orgId, array('finance_roles_manage' => array($role)) + $this->settings))->plan();
        $this->assertSame(array(null, 'Access', null), array($plan['role'], $plan['keptRole'], $plan['menu']));

        $db->queryPrepared('UPDATE ' . TABLE_PREFIX . '_plugin_preferences SET plp_value = ? WHERE plp_org_id = ? AND plp_name = ?', array((string)$menu('11111111-aaaa-4aaa-8aaa-111111111111'), $this->orgId, 'PMB__install__menu_item_id'));
        $service = new CleanupService($db, $this->orgId, $this->settings);
        $plan = $service->plan();
        $this->assertSame(array('PMB__Beitrag__beitrag_abrunden', 'PMB__install__access_role_id', 'PMB__install__menu_item_id'), $plan['preferences']);
        $this->assertSame(array('id' => $role, 'name' => 'Access', 'count' => 1), $plan['role']);
        $this->assertSame(array('FEE' . $this->orgId, 'CONTRIBUTORY_TEXT' . $this->orgId, 'PAID' . $this->orgId, 'DUEDATE' . $this->orgId), array_column($plan['fields'], 'name'));
        $this->assertSame(array(1, 0, 0, 0), array_column($plan['fields'], 'count'));

        $this->assertRefused('PLG_FINANCE_WIZARD_CHANGED', fn () => $service->delete('other'));
        $this->assertTrue($this->hasField('FEE' . $this->orgId));
        $service->delete(CleanupService::getFingerprint($plan));

        foreach ($deleted as $name) {
            $this->assertFalse($this->hasField($name . $this->orgId), $name);
        }
        foreach (array_merge(array_map(fn (string $name): string => $name . $this->orgId, $kept), $global, array('FEE' . $this->otherOrgId)) as $name) {
            $this->assertTrue($this->hasField($name), $name);
        }
        $this->assertSame(1, (int)$db->queryPrepared('SELECT COUNT(*) FROM ' . TBL_USER_DATA . ' INNER JOIN ' . TBL_USER_FIELDS . ' ON usf_id = usd_usf_id WHERE usf_name_intern = ?', array('MANDATEID' . $this->orgId))->fetchColumn());
        $this->assertFalse($this->fixture->roleExists($role));
        $this->assertSame(0, $menu('11111111-aaaa-4aaa-8aaa-111111111111'));
        $this->assertGreaterThan(0, $menu('22222222-aaaa-4aaa-8aaa-222222222222'));
        $this->assertSame(array('PMBX_Other__value', 'PXX__Other__value'), $db->queryPrepared('SELECT plp_name FROM ' . TABLE_PREFIX . '_plugin_preferences WHERE plp_org_id = ? ORDER BY plp_name', array($this->orgId))->fetchAll(\PDO::FETCH_COLUMN));
        $this->assertNotNull((new MigrationService($db, $this->otherOrgId))->getMembershipFee());
        $this->assertSame(array($this->otherOrgId), array_map(intval(...), $db->queryPrepared('SELECT txt_org_id FROM ' . TBL_TEXTS . ' WHERE txt_name = ?', array('PMBMAIL_BILL'))->fetchAll(\PDO::FETCH_COLUMN)));
        $this->assertFalse($this->progress()->isActive());
        $this->assertFalse($this->progress()->isLocked());
    }

    public function testAFieldThatIsUsedInFinanceStays(): void
    {
        $db = $this->getDatabase();
        $uuid = (string)$db->queryPrepared('SELECT usf_uuid FROM ' . TBL_USER_FIELDS . ' WHERE usf_id = ?', array($this->field('PAID' . $this->orgId, 'DATE')))->fetchColumn();
        $fee = $this->field('FEE' . $this->orgId, 'DECIMAL');
        (new TariffService($db, $this->orgId))->save('', array('ftr_name' => 'Water', 'ftr_rol_id' => (string)$this->role('Water'), 'ftr_type' => 'field', 'ftr_amount' => '0,5', 'ftr_usf_id' => (string)$fee, 'ftr_per' => 'member', 'ftr_period' => '1', 'ftr_group' => ''));
        $this->assertSame(array(), (new CleanupService($db, $this->orgId, array('finance_entry_field' => $uuid) + $this->settings))->plan()['fields']);
    }
}
