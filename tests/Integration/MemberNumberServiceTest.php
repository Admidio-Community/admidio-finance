<?php
/**
 ***********************************************************************************************
 * Tests of the assignment of member numbers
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
use AdmidioPlugin\Finance\Service\MemberNumberService;
use AdmidioPlugin\Finance\Service\MemberService;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * Invented people get numbers.
 */
final class MemberNumberServiceTest extends AdministratorTestCase
{
    private AdmidioTestFixture $fixture;
    private MemberService $members;
    private int $orgId;
    private int $roleId;
    private int $users = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixture = new AdmidioTestFixture($this->getDatabase());
        $this->orgId = (int)$GLOBALS['gCurrentOrgId'];
        $this->members = new MemberService($this->getDatabase(), $this->orgId);
        $this->roleId = (int)$this->fixture->createAndSaveRole('Members', $this->orgId)['rol_id'];
        $GLOBALS['gSettingsManager']->set('finance_member_number_last', '');
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        // the field and the setting of the test are gone now
        $GLOBALS['gProfileFields']->readProfileFields((int)$GLOBALS['gCurrentOrgId']);
        $GLOBALS['gSettingsManager']->resetAll();
    }

    private function service(string $format = '#', bool $canAssign = true): MemberNumberService
    {
        return new MemberNumberService($this->getDatabase(), $this->orgId, $this->members, array($this->roleId), $format, $canAssign);
    }

    private function member(string $begin = '2020-01-01', string $end = '9999-12-31', string $number = '', ?int $roleId = null): int
    {
        ++$this->users;
        $id = (int)$this->fixture->createAndSaveUser('number' . $this->users, 'number' . $this->users . '@example.org', $this->orgId)['usr_id'];
        $this->fixture->assignUserToRolePeriod($id, $roleId ?? $this->roleId, $begin, $end);
        if ($number !== '') {
            $fieldId = $this->getDatabase()->queryPrepared('SELECT usf_id FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = ?', array($this->members->getMemberNumberField()))->fetchColumn();
            $this->getDatabase()->queryPrepared('INSERT INTO ' . TBL_USER_DATA . ' (usd_usr_id, usd_usf_id, usd_value) VALUES (?, ?, ?)', array($id, $fieldId, $number));
        }

        return $id;
    }

    private function assign(MemberNumberService $service): int
    {
        return $service->assign(MemberNumberService::getFingerprint($service->getSuggestions()));
    }

    private function assertRefused(string $id, callable $action): void
    {
        try {
            $action();
        } catch (Exception $exception) {
            $this->assertSame($id, $exception->getTranslationId());
            return;
        }
        $this->fail($id . ' was expected');
    }

    public function testFieldIsCreatedOnceWithTheNamesOfMitgliedsbeitrag(): void
    {
        $service = $this->service();
        $this->assertFalse($service->hasField());
        $this->assertRefused('PLG_FINANCE_NUMBERS_CHANGED', fn () => $service->assign(''));
        $service->createField();
        $service->createField();
        $this->assertTrue($service->hasField());
        $row = $this->getDatabase()->queryPrepared('SELECT * FROM ' . TBL_USER_FIELDS . ' INNER JOIN ' . TBL_CATEGORIES . ' ON cat_id = usf_cat_id WHERE usf_name_intern = ?', array('MEMBERNUMBER' . $this->orgId))->fetchAll();
        $this->assertCount(1, $row);
        $this->assertSame('MEMBERSHIP' . $this->orgId, $row[0]['cat_name_intern']);
        $this->assertSame(array('TEXT', true, true), array($row[0]['usf_type'], (bool)$row[0]['usf_hidden'], (bool)$row[0]['usf_disabled']));
        $this->assertSame($this->orgId, (int)$row[0]['cat_org_id']);
    }

    public function testOnlyCurrentMembersWithoutNumberGetOne(): void
    {
        $this->service()->createField();
        $other = (int)$this->fixture->createAndSaveRole('Guests', $this->orgId)['rol_id'];
        $new = $this->member('2024-05-01');
        $old = $this->member('2001-01-01');
        $numbered = $this->member('1999-01-01', '9999-12-31', '0007');
        $former = $this->member('1990-01-01', '2010-12-31', '12');
        $this->member('1990-01-01', '2010-12-31');
        $this->member('2090-01-01');
        $this->member('2001-01-01', '9999-12-31', '', $other);
        $invalid = $this->member();
        $this->fixture->setUserValidity($invalid, false);

        $service = $this->service();
        $this->assertSame(array($old => '13', $new => '14'), array_column($service->getSuggestions(), 'number', 'id'));
        $this->assertSame(2, $this->assign($service));
        $this->assertSame(array($old => '13', $new => '14', $numbered => '0007', $former => '12'), array_replace(array($old => '', $new => '', $numbered => '', $former => ''), $this->members->getMemberNumbers()));
        $this->assertSame(array(), $service->getSuggestions());
        $this->assertRefused('PLG_FINANCE_NUMBERS_CHANGED', fn () => $this->assign($service));

        // the highest number is not used again after its owner was deleted
        $this->getDatabase()->queryPrepared('DELETE FROM ' . TBL_USER_DATA . ' WHERE usd_usr_id = ?', array($new));
        $this->assertSame(array($new => '15'), array_column($service->getSuggestions(), 'number', 'id'));
        // another format starts again
        $this->assertSame(array($new => 'M-001'), array_column($this->service('M-###')->getSuggestions(), 'number', 'id'));
    }

    public function testMissingNumbersAreCounted(): void
    {
        $this->member();
        // without the profile field the club does not use numbers
        $this->assertSame(0, $this->service()->countMissing());
        $this->service()->createField();
        $this->member();
        $this->member('2020-01-01', '9999-12-31', '7');
        $this->member('1990-01-01', '2010-12-31');
        $this->assertSame(2, $this->service()->countMissing());
        $this->assertSame(0, $this->service('##-#')->countMissing());
        $this->assign($this->service());
        $this->assertSame(0, $this->service()->countMissing());
    }

    public function testRefusals(): void
    {
        $service = $this->service();
        $service->createField();
        $this->member();
        $fingerprint = MemberNumberService::getFingerprint($service->getSuggestions());
        $this->assertRefused('SYS_NO_RIGHTS', fn () => $this->service('#', false)->assign($fingerprint));
        $this->assertFalse($this->service('##-#')->hasValidFormat());
        $this->assertRefused('PLG_FINANCE_NUMBERS_CHANGED', fn () => $this->service('##-#')->assign($fingerprint));
        $this->member();
        $this->assertRefused('PLG_FINANCE_NUMBERS_CHANGED', fn () => $service->assign($fingerprint));
        $this->assertSame(array(), $this->members->getMemberNumbers());
    }

    public function testDuplicates(): void
    {
        $service = $this->service();
        $this->assertSame(array(), $service->getDuplicates());
        $service->createField();
        foreach (array('A1', 'a1', '5', '05', '6') as $number) {
            $this->member('2020-01-01', '9999-12-31', $number);
        }
        $duplicates = $service->getDuplicates();
        $this->assertCount(1, $duplicates);
        $this->assertSame('A1', $duplicates[0]['number']);
        $this->assertCount(2, $duplicates[0]['names']);
    }

    public function testManyMembers(): void
    {
        $this->service()->createField();
        for ($index = 0; $index < 60; ++$index) {
            $this->member();
        }
        $this->assertSame(60, $this->assign($this->service('M-####')));
        $numbers = array_values($this->members->getMemberNumbers());
        $this->assertCount(60, array_unique($numbers));
        $this->assertContains('M-0060', $numbers);
    }
}
