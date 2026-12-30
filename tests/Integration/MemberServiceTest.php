<?php
/**
 ***********************************************************************************************
 * Members, families and preferences with a database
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
use Admidio\Users\Entity\UserRelationType;
use AdmidioPlugin\Finance\Calculation\Calculator;
use AdmidioPlugin\Finance\Calculation\Notice;
use AdmidioPlugin\Finance\Calculation\Options;
use AdmidioPlugin\Finance\Calculation\Tariff;
use AdmidioPlugin\Finance\Service\MemberService;
use AdmidioPlugin\Finance\Service\SourceService;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * Reads invented members from the database that TEST_DATABASE_ENGINE names.
 */
final class MemberServiceTest extends DatabaseTestCase
{
    private const YEAR = 2026;
    private const NO_END = '9999-12-31';

    private AdmidioTestFixture $fixture;
    private int $orgId;
    private int $roleId;
    private int $users = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixture = new AdmidioTestFixture($this->getDatabase());
        $this->orgId = (int)$this->fixture->createAndSaveOrganization('Test club', 'FINC')['org_id'];
        $this->roleId = (int)$this->fixture->createAndSaveRole('Members', $this->orgId)['rol_id'];
    }

    /**
     * Create a person with periods in the role.
     * @param array<int,array{string,string}> $periods
     */
    private function user(array $periods, ?string $birthday = null, ?int $roleId = null): int
    {
        ++$this->users;
        $id = (int)$this->fixture->createAndSaveUser('finance' . $this->users, 'finance' . $this->users . '@example.org', $this->orgId)['usr_id'];
        foreach ($periods as $period) {
            $this->fixture->assignUserToRolePeriod($id, $roleId ?? $this->roleId, $period[0], $period[1]);
        }
        if ($birthday !== null) {
            $this->setField($id, $this->fieldId('BIRTHDAY'), $birthday);
        }

        return $id;
    }

    private function fieldId(string $name): int
    {
        return (int)$this->getDatabase()->queryPrepared('SELECT usf_id FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = ?', array($name))->fetchColumn();
    }

    private function setField(int $userId, int $fieldId, string $value): void
    {
        $db = $this->getDatabase();
        $db->queryPrepared('DELETE FROM ' . TBL_USER_DATA . ' WHERE usd_usr_id = ? AND usd_usf_id = ?', array($userId, $fieldId));
        $db->queryPrepared('INSERT INTO ' . TBL_USER_DATA . ' (usd_usr_id, usd_usf_id, usd_value) VALUES (?, ?, ?)', array($userId, $fieldId, $value));
    }

    private function dateField(): string
    {
        $db = $this->getDatabase();
        $category = $db->queryPrepared('SELECT MIN(cat_id) FROM ' . TBL_CATEGORIES . ' WHERE cat_type = ? AND cat_org_id IS NULL', array('USF'))->fetchColumn();
        $uuid = '22222222-2222-4222-8222-222222222222';
        $db->queryPrepared(
            'INSERT INTO ' . TBL_USER_FIELDS . ' (usf_cat_id, usf_uuid, usf_type, usf_name_intern, usf_name, usf_sequence) VALUES (?, ?, ?, ?, ?, ?)',
            array($category, $uuid, 'DATE', 'FINANCE_TEST_ENTRY', 'Accession', 99)
        );

        return $uuid;
    }

    private function createPayerType(): string
    {
        global $gSettingsManager;

        (new SourceService($this->getDatabase(), $this->orgId))->save(array('finance_payer_relation_type' => SourceService::CREATE, 'finance_entry_field' => ''));

        return $gSettingsManager->getString('finance_payer_relation_type');
    }

    /**
     * Store a relationship in both directions, as Admidio does.
     */
    private function relate(string $typeUuid, int $memberId, int $payerId): void
    {
        $type = new UserRelationType($this->getDatabase());
        $type->readDataByUuid($typeUuid);
        foreach (array(array($type->getValue('urt_id'), $memberId, $payerId), array($type->getValue('urt_id_inverse'), $payerId, $memberId)) as $index => $row) {
            $this->getDatabase()->queryPrepared(
                'INSERT INTO ' . TBL_USER_RELATIONS . ' (ure_uuid, ure_urt_id, ure_usr_id1, ure_usr_id2) VALUES (?, ?, ?, ?)',
                array(sprintf('33333333-3333-4333-8%03d-%06d%06d', $index, $memberId, $payerId), ...$row)
            );
        }
    }

    public function testRelationTypeIsCreatedWithItsCounterpart(): void
    {
        $this->assertTrue((new SourceService($this->getDatabase(), $this->orgId))->canCreateRelationType());
        $uuid = $this->createPayerType();
        $this->assertFalse((new SourceService($this->getDatabase(), $this->orgId))->canCreateRelationType());
        $type = new UserRelationType($this->getDatabase());
        $type->readDataByUuid($uuid);

        $this->assertTrue($type->isAsymmetrical());
        $this->assertSame((int)$type->getValue('urt_id'), (int)$type->getInverse()->getValue('urt_id_inverse'));
        $this->assertFalse((bool)$type->getValue('urt_edit_user'));
        $this->assertFalse((bool)$type->getInverse()->getValue('urt_edit_user'));

        $service = new SourceService($this->getDatabase(), $this->orgId);
        $this->assertArrayHasKey($uuid, $service->getRelationTypes());
        foreach (array(SourceService::CREATE, '44444444-4444-4444-8444-444444444444') as $choice) {
            try {
                $service->save(array('finance_payer_relation_type' => $choice, 'finance_entry_field' => ''));
                $this->fail($choice . ' was not refused');
            } catch (Exception) {
                $this->assertArrayHasKey($uuid, $service->getRelationTypes());
            }
        }
    }

    /**
     * Anna pays for Tom and Mia: 150 for the family instead of 3 x 48.
     */
    public function testFamilyIsReadFromTheRelationship(): void
    {
        $type = $this->createPayerType();
        $always = array(array('2020-01-01', self::NO_END));
        $anna = $this->user($always, '1980-05-05');
        $tom = $this->user($always, '2012-05-05');
        $mia = $this->user($always, '2015-05-05');
        $this->relate($type, $tom, $anna);
        $this->relate($type, $mia, $anna);
        $service = new MemberService($this->getDatabase(), $this->orgId);
        $people = $service->getPeople(self::YEAR, array(), array('finance_payer_relation_type' => $type));

        $this->assertSame(array($anna, $anna, $anna), array($people[$anna]->payer(), $people[$tom]->payer(), $people[$mia]->payer()));
        $this->assertSame('1980-05-05', $people[$anna]->birthday);
        $tariffs = array(
            new Tariff(1, 'Member', $this->roleId, amount: 48.0),
            new Tariff(2, 'Family', $this->roleId, amount: 150.0, per: Tariff::PER_FAMILY, replaces: array(1))
        );
        $this->assertSame(array($anna => 150.0), (new Calculator(new Options(self::YEAR)))->calculate($tariffs, $people)->charged());

        // a second payer makes the family unclear
        $other = $this->user($always);
        $this->relate($type, $mia, $other);
        $people = $service->getPeople(self::YEAR, array(), array('finance_payer_relation_type' => $type));
        $result = (new Calculator(new Options(self::YEAR)))->calculate($tariffs, $people);
        $this->assertSame(array(Notice::PAYER_AMBIGUOUS), array_column($result->notices, 'code'));
        $this->assertSame(array($anna, $other), $result->notices[0]->payers[$mia]);
        $this->assertSame(array(), $result->charged());

        // a type that was deleted is reported, otherwise everybody would silently pay alone
        $service->getPeople(self::YEAR, array(), array('finance_payer_relation_type' => '44444444-4444-4444-8444-444444444444'));
        $this->assertSame(array(Notice::RELATION_MISSING), array_column($service->getNotices(), 'code'));

        // without the preference everybody pays alone
        $this->assertSame($tom, $service->getPeople(self::YEAR, array(), array())[$tom]->payer());
    }

    public function testPeriodsOfTheRole(): void
    {
        $ended = $this->user(array(array('2020-01-01', '2026-06-30')));
        $former = $this->user(array(array('2020-01-01', '2025-12-31')));
        $split = $this->user(array(array('2019-03-01', '2025-12-31'), array('2026-01-01', self::NO_END)));
        $gap = $this->user(array(array('2020-01-01', '2026-02-28'), array('2026-10-01', self::NO_END)));
        $later = $this->user(array(array('2027-01-01', self::NO_END)));
        $service = new MemberService($this->getDatabase(), $this->orgId);
        $people = $service->getPeople(self::YEAR, array(), array());

        $this->assertSame('2026-06-30', $people[$ended]->exit);
        $this->assertSame('2026-06-30', $people[$ended]->roleEnds[$this->roleId]);
        $this->assertArrayNotHasKey($former, $people);
        $this->assertArrayNotHasKey($later, $people);
        // two periods without a gap are one, so that nobody seems to be new
        $this->assertSame('2019-03-01', $people[$split]->roles[$this->roleId]);
        $this->assertNull($people[$split]->exit);
        $this->assertSame(array(Notice::ROLE_GAP), array_column($service->getNotices(), 'code'));
        $this->assertSame(array($gap), $service->getNotices()[0]->personIds);

        $tariffs = array(new Tariff(1, 'Member', $this->roleId, amount: 120.0, period: 12));
        $charged = (new Calculator(new Options(self::YEAR)))->calculate($tariffs, $people)->charged();
        $this->assertSame(array(60.0, 120.0), array($charged[$ended], $charged[$split]));
    }

    public function testEntryFieldAndNames(): void
    {
        $uuid = $this->dateField();
        $this->assertArrayHasKey($uuid, (new SourceService($this->getDatabase(), $this->orgId))->getDateFields());
        $user = $this->user(array(array('2026-03-01', self::NO_END)));
        $empty = $this->user(array(array('2026-03-01', self::NO_END)));
        $this->setField($user, $this->fieldId('FINANCE_TEST_ENTRY'), '2018-04-01');
        $this->setField($empty, $this->fieldId('FINANCE_TEST_ENTRY'), 'unknown');
        $this->setField($user, $this->fieldId('LAST_NAME'), 'Muster');
        $this->setField($user, $this->fieldId('FIRST_NAME'), 'Anna');
        $service = new MemberService($this->getDatabase(), $this->orgId);
        $people = $service->getPeople(self::YEAR, array(), array('finance_entry_field' => $uuid));

        $this->assertSame('2018-04-01', $people[$user]->entry);
        $this->assertNull($people[$empty]->entry);
        $this->assertSame(array($user => 'Muster, Anna'), $service->getNames(array($user, $user)));
        $this->assertSame(array(), $service->getNames(array()));
    }

    public function testOtherOrganizationsAndInvalidUsersAreLeftOut(): void
    {
        $otherOrg = (int)$this->fixture->createAndSaveOrganization('Other club', 'FIND')['org_id'];
        $otherRole = (int)$this->fixture->createAndSaveRole('Members', $otherOrg)['rol_id'];
        $always = array(array('2020-01-01', self::NO_END));
        $member = $this->user($always);
        $stranger = $this->user($always, null, $otherRole);
        $invalid = $this->user($always);
        $this->fixture->setUserValidity($invalid, false);
        $people = (new MemberService($this->getDatabase(), $this->orgId))->getPeople(self::YEAR, array(), array());

        $this->assertArrayHasKey($member, $people);
        $this->assertArrayNotHasKey($stranger, $people);
        $this->assertArrayNotHasKey($invalid, $people);
    }
}
