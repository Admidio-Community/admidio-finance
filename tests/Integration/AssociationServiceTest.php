<?php
/**
 ***********************************************************************************************
 * Associations with a database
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
use AdmidioPlugin\Finance\Association\Association;
use AdmidioPlugin\Finance\Service\AssociationMemberService;
use AdmidioPlugin\Finance\Service\AssociationReportService;
use AdmidioPlugin\Finance\Service\AssociationService;
use AdmidioPlugin\Finance\Service\FeeService;
use AdmidioPlugin\Finance\Service\MemberService;
use AdmidioPlugin\Finance\Service\TariffService;

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/PluginTables.php';

/**
 * Invented people belong to an invented association.
 */
final class AssociationServiceTest extends AdministratorTestCase
{
    use PluginTables;

    private AdmidioTestFixture $fixture;
    private AssociationService $associations;
    private int $orgId;
    private int $roleId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixture = new AdmidioTestFixture($this->getDatabase());
        $this->orgId = (int)$GLOBALS['gCurrentOrgId'];
        $this->roleId = (int)$this->fixture->createAndSaveRole('Members', $this->orgId)['rol_id'];
        $this->associations = new AssociationService($this->getDatabase(), $this->orgId);
    }

    private function members(bool $canEdit = true): AssociationMemberService
    {
        return new AssociationMemberService($this->getDatabase(), $this->associations, new MemberService($this->getDatabase(), $this->orgId), $canEdit);
    }

    /**
     * @param array<string,mixed> $values
     */
    private function association(array $values = array()): Association
    {
        $this->associations->save('', $values + array('name' => 'Invented League', 'short' => 'IL', 'collected' => '1', 'fields' => array('EMAIL', 'BEGIN', 'IBAN')));
        $association = array_values($this->associations->getAll())[0];
        $this->associations->saveLevel($association, '', array('name' => 'Member', 'amount' => '45,60', 'offered' => '1'));
        $this->associations->saveLevel($association, '', array('name' => 'Family', 'amount' => '22,80', 'main' => '1'));
        $this->associations->saveLevel($association, '', array('name' => 'Honorary', 'amount' => ''));

        return $this->associations->get($association->uuid);
    }

    private function person(string $name, string $begin = '2020-01-01'): int
    {
        $id = (int)$this->fixture->createAndSaveUser($name, $name . '@example.org', $this->orgId)['usr_id'];
        $this->fixture->assignUserToRolePeriod($id, $this->roleId, $begin, '9999-12-31');

        return $id;
    }

    private function assertRefused(string $id, callable $action): void
    {
        try {
            $action();
        } catch (Exception $exception) {
            $this->assertSame($id, $exception->getTranslationId());
            return;
        }
        $this->fail('Not refused: ' . $id);
    }

    public function testSetUp(): void
    {
        $association = $this->association();
        [$member, $family, $honorary] = array_values($association->levels);
        // an account can not be part of the list
        $this->assertSame(array('BEGIN', 'EMAIL'), $association->fields);
        $this->assertTrue($association->isCollected);
        $this->assertSame(array(45.6, 22.8, null), array($member->amount, $family->amount, $honorary->amount));
        $this->assertSame(array(true, false, false), array($member->isOffered, $family->isOffered, $honorary->isOffered));
        $this->assertTrue($family->isMainRequired);

        $this->assertRefused('PLG_FINANCE_ASSOCIATION_EXISTS', fn () => $this->associations->save('', array('name' => 'invented league')));
        $this->assertRefused('PLG_FINANCE_LEVEL_EXISTS', fn () => $this->associations->saveLevel($association, '', array('name' => 'family')));
        $this->assertRefused('PLG_FINANCE_INVALID_AMOUNT', fn () => $this->associations->saveLevel($association, '', array('name' => 'X', 'amount' => '-1')));
        $this->assertRefused('SYS_FIELD_INVALID_INPUT', fn () => $this->associations->saveLevel($association, '', array('name' => 'X', 'age_from' => '18', 'age_to' => '17')));
        $this->assertRefused('PLG_FINANCE_ASSOCIATION_GONE', fn () => (new AssociationService($this->getDatabase(), $this->orgId + 1))->get($association->uuid));

        // the switch can be turned off again
        $this->associations->save($association->uuid, array('name' => 'Renamed'));
        $renamed = $this->associations->get($association->uuid);
        $this->assertSame(array('Renamed', 'Renamed', false, 3), array($renamed->name, $renamed->getLabel(), $renamed->isCollected, count($renamed->levels)));
        $this->associations->deleteLevel($honorary->uuid);
        $this->assertCount(2, $this->associations->get($association->uuid)->levels);
        $this->associations->delete($association->uuid);
        $this->assertSame(array(), $this->associations->getAll());
    }

    public function testMembership(): void
    {
        $association = $this->association();
        [$member, $family] = array_values($association->levels);
        $id = $this->person('anna');
        $service = $this->members();
        $service->save($association, $id, array('level' => $family->uuid, 'begin' => '2026-03-01', 'main_last_name' => 'Example', 'main_first_name' => 'Max', 'main_number' => '76', 'consent' => '2026-02-01'));
        $stored = $service->getMemberships($association)[$id];
        $this->assertSame(array($family->id, '2026-03-01', '', '', 'Example, Max, 76', '2026-02-01', ''), array($stored->levelId, $stored->begin, $stored->end, $stored->number, $stored->getMain(), $stored->consentDate, $stored->reported));

        $reported = fn (): bool => $service->getMemberships($association)[$id]->reported !== '';
        $report = fn () => $this->getDatabase()->queryPrepared('UPDATE ' . AssociationService::TABLE_MEMBERS . ' SET fam_timestamp_reported = ? WHERE fam_usr_id = ?', array('2026-04-01 10:00:00', $id));
        $report();
        // the number is the answer of the association, so nothing has to be reported again
        $values = array('level' => $family->uuid, 'begin' => '2026-03-01', 'number' => '78', 'main_last_name' => 'Example', 'main_first_name' => 'Max', 'main_number' => '76');
        $service->save($association, $id, $values);
        $this->assertTrue($reported());
        $this->assertSame('', $service->getMemberships($association)[$id]->reportedData);
        // old reports have no checksums, so the change is noticed when it is entered
        $service->save($association, $id, array('level' => $member->uuid) + $values);
        $this->assertTrue($reported());
        $this->assertSame(array('level', 'main'), array_keys(json_decode($service->getMemberships($association)[$id]->reportedData, true)));
        $this->assertSame('', $service->getMemberships($association)[$id]->getMain());
        $this->assertCount(1, $service->getMemberships($association));

        // whoever left and comes back is new for the association
        $service->save($association, $id, array('level' => $member->uuid, 'begin' => '2026-03-01', 'end' => '2026-04-30'));
        $report();
        $service->save($association, $id, array('level' => $member->uuid, 'begin' => '2026-05-01'));
        $this->assertFalse($reported());

        $this->assertRefused('SYS_FIELD_INVALID_INPUT', fn () => $service->save($association, $id, array('level' => $member->uuid, 'begin' => '2026-05-01', 'end' => '2026-04-30')));
        $this->assertRefused('SYS_FIELD_EMPTY', fn () => $service->save($association, $id, array('level' => $member->uuid)));
        $this->assertRefused('PLG_FINANCE_INVALID_SELECTION', fn () => $service->save($association, $id, array('level' => 'other', 'begin' => '2026-05-01')));
        $stranger = (int)$this->fixture->createAndSaveUser('stranger', 'stranger@example.org', $this->orgId)['usr_id'];
        $this->assertRefused('PLG_FINANCE_INVALID_SELECTION', fn () => $service->save($association, $stranger, array('level' => $member->uuid, 'begin' => '2026-05-01')));
        $this->assertRefused('SYS_NO_RIGHTS', fn () => $this->members(false)->save($association, $id, $values));
        $this->assertRefused('SYS_NO_RIGHTS', fn () => $this->members(false)->delete($association, $id));
        $this->assertRefused('PLG_FINANCE_ASSOCIATION_IN_USE', fn () => $this->associations->deleteLevel($member->uuid));
        $this->assertRefused('PLG_FINANCE_ASSOCIATION_IN_USE', fn () => $this->associations->delete($association->uuid));

        $service->delete($association, $id);
        $this->assertSame(array(), $service->getMemberships($association));
    }

    public function testRoleIsAdoptedOnce(): void
    {
        $association = $this->association();
        [$member, $family] = array_values($association->levels);
        $anna = $this->person('anna');
        $ben = $this->person('ben', '2024-02-03');
        $service = $this->members();
        $service->save($association, $anna, array('level' => $family->uuid, 'begin' => '2021-01-01'));

        $this->assertSame(1, $service->adopt($association, $member->uuid, $this->roleId));
        $this->assertSame(0, $service->adopt($association, $member->uuid, $this->roleId));
        $memberships = $service->getMemberships($association);
        $this->assertSame($family->id, $memberships[$anna]->levelId);
        $this->assertSame(array($member->id, '2024-02-03'), array($memberships[$ben]->levelId, $memberships[$ben]->begin));
        $this->assertRefused('SYS_NO_RIGHTS', fn () => $this->members(false)->adopt($association, $member->uuid, $this->roleId));
    }

    public function testFees(): void
    {
        $association = $this->association();
        [$member, $family, $honorary] = array_values($association->levels);
        $people = array($this->person('anna'), $this->person('ben'), $this->person('cleo'), $this->person('dora'));
        $service = $this->members();
        $service->save($association, $people[0], array('level' => $member->uuid, 'begin' => '2025-11-01'));
        $service->save($association, $people[1], array('level' => $family->uuid, 'begin' => '2024-01-01', 'end' => '2025-02-01'));
        $service->save($association, $people[2], array('level' => $honorary->uuid, 'begin' => '2024-01-01'));
        $settings = array('finance_age_key_date' => 'year_end', 'finance_age_key_date_offset' => '0', 'finance_tariff_key_date' => 'year_start', 'finance_payer_relation_type' => '', 'finance_entry_field' => '', 'finance_minimum_amount' => '0', 'finance_maximum_amount' => '', 'finance_round_down' => false);
        $fees = fn (int $year): array => array_map(static fn ($fee): float => $fee->amount, (new FeeService(new TariffService($this->getDatabase(), $this->orgId), new MemberService($this->getDatabase(), $this->orgId), $settings, $service))->calculate($year)['result']->fees);

        // no tariff of the club is needed, the whole year counts and a level without an amount costs nothing
        $this->assertSame(array($people[0] => 45.6, $people[1] => 22.8), $fees(2025));
        $this->assertSame(array($people[0] => 45.6), $fees(2026));
        $this->assertSame(array($people[1] => 22.8), $fees(2024));
        // a share for the months from the entry and until the exit, no matter when the person joined the club
        $this->associations->save($association->uuid, array('name' => 'Invented League', 'collected' => '1', 'period' => '12'));
        $service->save($association, $people[0], array('level' => $member->uuid, 'begin' => '2025-10-21'));
        $this->assertSame(array($people[0] => 11.4, $people[1] => 3.8), $fees(2025));
        $this->assertSame(array($people[0] => 45.6), $fees(2026));
        // members are only reported, so there is no fee
        $this->associations->save($association->uuid, array('name' => 'Invented League'));
        $this->assertSame(array(), $fees(2025));
    }

    public function testReportLists(): void
    {
        $association = $this->association(array('fields' => array('EMAIL', 'BEGIN', 'BIRTHDAY')));
        [$member, $family] = array_values($association->levels);
        $old = $this->person('old');
        $new = $this->person('new');
        $left = $this->person('left');
        $service = $this->members();
        $service->save($association, $old, array('level' => $member->uuid, 'begin' => '2020-01-01', 'number' => '0077'));
        $service->save($association, $new, array('level' => $family->uuid, 'begin' => DATE_NOW, 'main_last_name' => 'Example', 'main_first_name' => 'Max', 'main_number' => '76'));
        $service->save($association, $left, array('level' => $member->uuid, 'begin' => '2020-01-01', 'end' => '2021-01-01'));
        $reports = new AssociationReportService($this->getDatabase(), $service, new MemberService($this->getDatabase(), $this->orgId));
        $ids = static function (string $kind, string $since = '', string $level = '') use ($reports, $association): array {
            $found = array_keys($reports->getEntries($association, $kind, $since, $level));
            sort($found);
            return $found;
        };

        $types = static fn (): array => array_map(static fn (array $type): string => $type['type'], $reports->getTypes($association, $service->getMemberships($association)));
        $this->assertSame(array($old, $new, $left), $ids(AssociationReportService::OPEN));
        $this->assertSame(array($old => AssociationReportService::JOIN, $new => AssociationReportService::JOIN, $left => AssociationReportService::LEAVE), $types());
        $this->assertSame(array($new), $ids(AssociationReportService::SINCE, DATE_NOW));
        $this->assertSame(array($old), $ids(AssociationReportService::ALL, '', $member->uuid));

        // nobody who is not in the list can be marked
        $this->assertSame(2, $reports->markReported($association, array($old, $left, 999999)));
        $this->assertSame(0, $reports->markReported($association, array($old, $left)));
        $this->assertSame(array($new), $ids(AssociationReportService::OPEN));
        $this->assertSame(array($old, $new), $ids(AssociationReportService::ALL));

        $table = $reports->createTable($association, $reports->getEntries($association, AssociationReportService::ALL));
        $this->assertCount(10, $table->columns);
        $rows = array_column($table->rows, null, 3);
        $this->assertSame(array('', '', ''), array_slice($rows['0077'], 4, 3));
        $this->assertSame(array('Family', '', 'Example', 'Max', '76'), array_slice($rows[''], 2, 5));
        $this->assertContains(DATE_NOW, $rows['']);

        // a last day in the future can be reported in advance, together with the start if that is new as well
        $values = array('level' => $family->uuid, 'begin' => DATE_NOW, 'main_last_name' => 'Example', 'main_first_name' => 'Max', 'main_number' => '76');
        $service->save($association, $new, $values + array('end' => '2099-12-31'));
        $this->assertSame(array($new => AssociationReportService::JOIN), $types());
        $this->assertSame(array($new), $ids(AssociationReportService::LEFT_SINCE, '2021-01-02'));
        $table = $reports->createTable($association, $reports->getEntries($association, AssociationReportService::OPEN), AssociationReportService::OPEN);
        $this->assertCount(13, $table->columns);
        $this->assertSame('2099-12-31', array_slice($table->rows[0], -1)[0]);
        // a report without checksums gets them with the next report
        $this->getDatabase()->queryPrepared('UPDATE ' . AssociationService::TABLE_MEMBERS . ' SET fam_reported_data = NULL WHERE fam_usr_id = ?', array($old));
        $this->assertSame(1, $reports->markReported($association, array($new)));
        $this->assertSame(array(), $types());
        $this->assertNotSame('', $service->getMemberships($association)[$old]->reportedData);
        $service->save($association, $new, $values + array('end' => '2099-06-30'));
        $this->assertSame(array($new => AssociationReportService::LEAVE), $types());
        $service->save($association, $new, $values);
        $this->assertSame(array(), $types());

        // changed values are named, the number of the association is none of them
        $service->save($association, $old, array('level' => $member->uuid, 'begin' => '2020-01-01', 'number' => '0099'));
        $this->assertSame(array(), $types());
        $this->getDatabase()->queryPrepared('INSERT INTO ' . TBL_USER_DATA . ' (usd_usr_id, usd_usf_id, usd_value) VALUES (?, ?, ?)', array($old, (int)$GLOBALS['gProfileFields']->getProperty('EMAIL', 'usf_id'), 'other@example.org'));
        $this->assertSame(array($old => AssociationReportService::CHANGE), $types());
        $this->assertCount(1, $reports->getTypes($association, $service->getMemberships($association))[$old]['changes']);
        $table = $reports->createTable($association, $reports->getEntries($association, AssociationReportService::OPEN), AssociationReportService::OPEN);
        $this->assertNotSame('', $table->rows[0][1]);
        $this->assertSame(1, $reports->markReported($association, array($old)));
        $this->assertSame(array(), $types());

        // whoever left the club without a last day in the association is named
        $this->assertSame(array(), $reports->getMissingEnds($association));
        $gone = $this->person('gone');
        $service->save($association, $gone, array('level' => $member->uuid, 'begin' => '2020-01-01'));
        $this->getDatabase()->queryPrepared('UPDATE ' . TBL_MEMBERS . ' SET mem_end = ? WHERE mem_usr_id = ?', array('2021-01-01', $gone));
        $this->assertSame(array($gone), array_keys($reports->getMissingEnds($association)));
        $service->delete($association, $gone);

        // another level has to be reported again
        $service->save($association, $old, array('level' => $family->uuid, 'begin' => '2020-01-01', 'number' => '0099', 'main_last_name' => 'Example', 'main_first_name' => 'Max', 'main_number' => '76'));
        $this->assertSame(array($old => AssociationReportService::CHANGE), $types());
        $this->assertCount(2, $reports->getTypes($association, $service->getMemberships($association))[$old]['changes']);

        $this->assertRefused('SYS_NO_RIGHTS', fn () => (new AssociationReportService($this->getDatabase(), $this->members(false), new MemberService($this->getDatabase(), $this->orgId)))->getEntries($association, AssociationReportService::ALL));
    }
}
