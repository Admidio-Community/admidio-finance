<?php
/**
 ***********************************************************************************************
 * Family roles, relationships and comparison with a database
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Integration;

use Admidio\Infrastructure\Exception;
use Admidio\Tests\Support\AdmidioTestFixture;
use Admidio\Tests\Support\DatabaseTestCase;
use AdmidioPlugin\Finance\Calculation\Tariff;
use AdmidioPlugin\Finance\Migration\Comparison;
use AdmidioPlugin\Finance\Migration\ComparisonRow;
use AdmidioPlugin\Finance\Migration\Family;
use AdmidioPlugin\Finance\Migration\MembershipFee;
use AdmidioPlugin\Finance\Service\ComparisonService;
use AdmidioPlugin\Finance\Service\FamilyService;
use AdmidioPlugin\Finance\Service\MemberService;
use AdmidioPlugin\Finance\Service\SourceService;

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/PluginTables.php';

/**
 * An invented club with family roles as Mitgliedsbeitrag uses them.
 */
final class FamilyServiceTest extends DatabaseTestCase
{
    use PluginTables;

    private AdmidioTestFixture $fixture;
    private int $orgId;
    private string $type;
    private int $users = 0;

    protected function setUp(): void
    {
        global $gSettingsManager;

        parent::setUp();
        $this->fixture = new AdmidioTestFixture($this->getDatabase());
        $this->orgId = (int)$this->fixture->createAndSaveOrganization('Test club', 'FINF')['org_id'];
        (new SourceService($this->getDatabase(), $this->orgId))->save(array('finance_payer_relation_type' => SourceService::CREATE, 'finance_entry_field' => ''));
        $this->type = $gSettingsManager->getString('finance_payer_relation_type');
        if ($this->fieldId('IBAN') === 0) {
            $this->field('IBAN');
        }
    }

    private function source(): MembershipFee
    {
        return new MembershipFee(array('Familienrollen__familienrollen_prefix' => '((Familie))'));
    }

    private function service(): FamilyService
    {
        return new FamilyService($this->getDatabase(), $this->orgId, $this->type);
    }

    private function fieldId(string $name): int
    {
        return (int)$this->getDatabase()->queryPrepared('SELECT usf_id FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = ?', array($name))->fetchColumn();
    }

    private function field(string $name): void
    {
        $db = $this->getDatabase();
        $category = $db->queryPrepared('SELECT MIN(cat_id) FROM ' . TBL_CATEGORIES . ' WHERE cat_type = ? AND cat_org_id IS NULL', array('USF'))->fetchColumn();
        $db->queryPrepared(
            'INSERT INTO ' . TBL_USER_FIELDS . ' (usf_cat_id, usf_uuid, usf_type, usf_name_intern, usf_name, usf_sequence) VALUES (?, ?, ?, ?, ?, ?)',
            array($category, sprintf('66666666-6666-4666-8666-%012d', strlen($name)), 'TEXT', $name, $name, 99)
        );
    }

    private function value(int $userId, string $field, string $value): void
    {
        $this->getDatabase()->queryPrepared('INSERT INTO ' . TBL_USER_DATA . ' (usd_usr_id, usd_usf_id, usd_value) VALUES (?, ?, ?)', array($userId, $this->fieldId($field), $value));
    }

    private function role(string $name, ?string $cost = '96'): int
    {
        $id = (int)$this->fixture->createAndSaveRole($name, $this->orgId)['rol_id'];
        $this->getDatabase()->queryPrepared('UPDATE ' . TBL_ROLES . ' SET rol_cost = ?, rol_cost_period = 1 WHERE rol_id = ?', array($cost, $id));
        $this->fixture->setRoleValidity($id, true);

        return $id;
    }

    private function user(int $roleId, bool $leader = false, string $begin = '2015-01-01', string $end = '9999-12-31'): int
    {
        ++$this->users;
        $id = (int)$this->fixture->createAndSaveUser('family' . $this->users, 'family' . $this->users . '@example.org', $this->orgId)['usr_id'];
        $this->fixture->assignUserToRolePeriod($id, $roleId, $begin, $end);
        if ($leader) {
            $this->getDatabase()->queryPrepared('UPDATE ' . TBL_MEMBERS . ' SET mem_leader = true WHERE mem_usr_id = ? AND mem_rol_id = ?', array($id, $roleId));
        }

        return $id;
    }

    private function relations(): int
    {
        return (int)$this->getDatabase()->queryPrepared('SELECT COUNT(*) FROM ' . TBL_USER_RELATIONS)->fetchColumn();
    }

    public function testFamiliesAreReadFromTheRoles(): void
    {
        $clear = $this->role('Familie Muster');
        $leader = $this->user($clear, true);
        $member = $this->user($clear);
        $this->user($clear, false, '2015-01-01', '2020-12-31');
        $iban = $this->role('Familie Beispiel');
        $first = $this->user($iban);
        $second = $this->user($iban);
        $this->value($second, 'IBAN', 'invented');
        $this->value($second, 'BIRTHDAY', (new \DateTimeImmutable(DATE_NOW))->modify('-10 years')->format('Y-m-d'));
        $this->user($this->role('Mitglied'), true);
        $this->user($this->role('Familie ohne Beitrag', null), true);

        $families = $this->service()->getFamilies($this->source());

        $this->assertSame(array($iban, $clear), array_keys($families));
        $this->assertSame(array(Family::CLEAR, $leader, array($leader, $member)), array($families[$clear]->status, $families[$clear]->payerId, $families[$clear]->memberIds));
        $this->assertSame(array(Family::CONFIRM, $second, array(Family::REASON_NO_LEADER, Family::REASON_MINOR)), array($families[$iban]->status, $families[$iban]->payerId, $families[$iban]->reasons));
        $this->assertSame(array($first, $second), $families[$iban]->candidates);
        $this->assertSame(array(), $this->service()->getFamilies(new MembershipFee(array('Familienrollen__familienrollen_prefix' => '(())'))));
    }

    public function testLinkAndUndo(): void
    {
        $role = $this->role('Familie Muster');
        $leader = $this->user($role, true);
        $partner = $this->user($role);
        $child = $this->user($role);
        $other = $this->role('Familie Beispiel');
        $payer = $this->user($other, true);
        $this->user($other);
        $before = $this->relations();

        $this->assertSame(1, $this->service()->link($this->source(), array($role => (string)$leader, $other => '')));

        // two rows for each connection
        $this->assertSame($before + 4, $this->relations());
        $payers = (new MemberService($this->getDatabase(), $this->orgId))->getPayers($this->type);
        $this->assertSame(array($leader), $payers[$partner]);
        $this->assertSame(array($leader), $payers[$child]);
        $this->assertArrayNotHasKey($leader, $payers);
        $this->assertSame(Family::DONE, $this->service()->getFamilies($this->source())[$role]->status);

        $this->service()->link($this->source(), array($other => $payer));
        $runs = $this->service()->getRuns();
        $this->assertSame(array(1, 2), array_column($runs, 'count'));

        // only the older run is removed
        $this->assertSame(2, $this->service()->undo($runs[1]['run']));
        $this->assertSame($before + 2, $this->relations());
        $this->assertSame(array(1), array_column($this->service()->getRuns(), 'count'));
        $this->assertSame(Family::CLEAR, $this->service()->getFamilies($this->source())[$role]->status);
    }

    public function testUndoOfAnotherOrganizationIsIgnored(): void
    {
        $role = $this->role('Familie Muster');
        $leader = $this->user($role, true);
        $this->user($role);
        $this->service()->link($this->source(), array($role => $leader));
        $otherOrgId = (int)$this->fixture->createAndSaveOrganization('Other club', 'FING')['org_id'];
        $other = new FamilyService($this->getDatabase(), $otherOrgId, $this->type);

        $this->assertSame(array(), $other->getRuns());
        $this->assertSame(0, $other->undo($this->service()->getRuns()[0]['run']));
        $this->assertCount(1, $this->service()->getRuns());
    }

    /**
     * @return array<string,array{string}>
     */
    public function wrongSelections(): array
    {
        return array('nothing' => array('nothing'), 'stranger' => array('stranger'), 'other role' => array('role'), 'array' => array('array'));
    }

    /**
     * @dataProvider wrongSelections
     */
    public function testWrongSelectionChangesNothing(string $case): void
    {
        $role = $this->role('Familie Muster');
        $leader = $this->user($role, true);
        $this->user($role);
        $stranger = $this->user($this->role('Mitglied'));
        $second = $this->role('Familie Beispiel');
        $payer = $this->user($second, true);
        $this->user($second);
        $before = $this->relations();

        try {
            $this->service()->link($this->source(), match ($case) {
                'nothing' => array($role => ''),
                'stranger' => array($second => $payer, $role => $stranger),
                'role' => array($second => $payer, 999999 => $leader),
                default => array($second => $payer, $role => array($leader))
            });
            $this->fail('An exception was expected.');
        } catch (Exception) {
            $this->assertSame($before, $this->relations());
        }
    }

    public function testClubWith700Members(): void
    {
        for ($family = 1; $family <= 200; ++$family) {
            $role = $this->role('Familie ' . $family);
            for ($member = 1; $member <= ($family <= 100 ? 4 : 3); ++$member) {
                // every tenth family has no leader and no IBAN
                $this->user($role, $member === 1 && $family % 10 !== 0);
            }
        }
        $this->assertSame(700, $this->users);

        $start = microtime(true);
        $families = $this->service()->getFamilies($this->source());
        $reading = microtime(true) - $start;
        $groups = array_count_values(array_map(static fn (Family $family): string => $family->status, $families));
        $this->assertSame(180, $groups[Family::CLEAR]);
        $this->assertSame(20, $groups[Family::CHOOSE]);

        $selection = array_map(static fn (Family $family): ?int => $family->payerId, array_filter($families, static fn (Family $family): bool => $family->status === Family::CLEAR));
        $start = microtime(true);
        $this->assertSame(180, $this->service()->link($this->source(), $selection));
        $linking = microtime(true) - $start;
        $count = $this->service()->getRuns()[0]['count'];
        $this->assertSame(450, $count);

        $start = microtime(true);
        $this->assertSame(450, $this->service()->undo($this->service()->getRuns()[0]['run']));
        $undoing = microtime(true) - $start;
        fwrite(STDERR, sprintf("\n700 members: reading %.2f s, connecting %.1f s, undoing %.1f s\n", $reading, $linking, $undoing));
        $this->assertLessThan(5, $reading);
        $this->assertLessThan(25, $linking);
        $this->assertLessThan(25, $undoing);
    }

    public function testStoredFeesAndExplanations(): void
    {
        $service = new ComparisonService($this->getDatabase(), $this->orgId);
        $this->assertNull($service->getOldFees());

        $this->field('FEE' . $this->orgId);
        $role = $this->role('Mitglied');
        $users = array($this->user($role), $this->user($role), $this->user($role), $this->user($role));
        foreach (array('48', '99,50', 'viel', '') as $index => $value) {
            $this->value($users[$index], 'FEE' . $this->orgId, $value);
        }
        $old = $service->getOldFees();
        $this->assertSame(array($users[0] => 48.0, $users[1] => 99.5, $users[2] => null), $old);

        $people = (new MemberService($this->getDatabase(), $this->orgId))->getPeople(2026, array(new Tariff(1, 'Member', $role, Tariff::TYPE_FIXED, 48.0)), array());
        $rows = Comparison::compare(2026, $people, array(), $old);
        $this->assertCount(3, $rows);

        $service->explain(2026, $rows[$users[0]], ' Honorary member ');
        $service->explain(2026, $rows[$users[1]], 'First');
        $service->explain(2026, $rows[$users[1]], 'Second');
        $this->assertEquals(array($users[0] => 'Honorary member', $users[1] => 'Second'), $service->getExplanations(2026, $rows));
        $this->assertSame(array(), $service->getExplanations(2027, $rows));

        // a changed amount opens the difference again
        $rows[$users[1]] = new ComparisonRow($users[1], 99.5, 10.0);
        $service->explain(2026, $rows[$users[0]], '');
        $this->assertSame(array(), $service->getExplanations(2026, $rows));

        $this->expectException(Exception::class);
        $service->explain(2026, $rows[$users[0]], str_repeat('x', ComparisonService::MAX_LENGTH + 1));
    }
}
