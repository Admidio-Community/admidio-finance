<?php
/**
 ***********************************************************************************************
 * New members with a database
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
use AdmidioPlugin\Finance\Calculation\Tariff;
use AdmidioPlugin\Finance\Service\AccountService;
use AdmidioPlugin\Finance\Service\AdmissionService;
use AdmidioPlugin\Finance\Service\EntryDateService;
use AdmidioPlugin\Finance\Service\MemberNumberService;
use AdmidioPlugin\Finance\Service\MemberService;
use AdmidioPlugin\Finance\Service\ProfileFieldService;
use AdmidioPlugin\Finance\Service\SourceService;
use DateTimeImmutable;

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/PluginTables.php';

/**
 * Invented people join an invented club.
 */
final class AdmissionServiceTest extends AdministratorTestCase
{
    use PluginTables;

    private AdmidioTestFixture $fixture;
    private MemberService $members;
    private int $orgId;
    private int $roleId;
    /** @var array<string,string> */
    private array $settings;
    private int $users = 0;

    protected function setUp(): void
    {
        global $gProfileFields, $gSettingsManager;

        parent::setUp();
        $this->fixture = new AdmidioTestFixture($this->getDatabase());
        $this->orgId = (int)$GLOBALS['gCurrentOrgId'];
        $this->members = new MemberService($this->getDatabase(), $this->orgId);
        $this->roleId = (int)$this->fixture->createAndSaveRole('Members', $this->orgId)['rol_id'];
        $gSettingsManager->set('finance_member_number_last', '');
        $this->numbers()->createField();
        $fields = new ProfileFieldService($this->getDatabase(), $this->orgId);
        $fields->create($fields->getCategory('FINTEST', 'Test', true), 'FINTESTENTRY', 'Eintritt', 'DATE', true);
        $gProfileFields->readProfileFields($this->orgId);
        $entry = (string)$this->getDatabase()->queryPrepared('SELECT usf_uuid FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = ?', array('FINTESTENTRY'))->fetchColumn();
        (new SourceService($this->getDatabase(), $this->orgId))->save(array('finance_payer_relation_type' => SourceService::CREATE, 'finance_entry_field' => $entry));
        $this->settings = array('finance_payer_relation_type' => $gSettingsManager->getString('finance_payer_relation_type'), 'finance_entry_field' => $entry);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $GLOBALS['gProfileFields']->readProfileFields((int)$GLOBALS['gCurrentOrgId']);
        $GLOBALS['gSettingsManager']->resetAll();
    }

    private function numbers(): MemberNumberService
    {
        return new MemberNumberService($this->getDatabase(), $this->orgId, $this->members, array($this->roleId), '#', true);
    }

    private function service(bool $canEdit = true, ?array $settings = null): AdmissionService
    {
        return new AdmissionService($this->getDatabase(), $this->orgId, $this->members, $this->numbers(), array(new Tariff(1, 'Members', $this->roleId)), $settings ?? $this->settings, $canEdit);
    }

    private static function ago(string $time): string
    {
        return (new DateTimeImmutable(DATE_NOW))->modify('-' . $time)->format('Y-m-d');
    }

    private function member(string $begin, string $birthday = '1980-05-01', string $end = '9999-12-31'): int
    {
        ++$this->users;
        $id = (int)$this->fixture->createAndSaveUser('new' . $this->users, 'new' . $this->users . '@example.org', $this->orgId)['usr_id'];
        $this->fixture->assignUserToRolePeriod($id, $this->roleId, $begin, $end);
        foreach (array('STREET' => 'Way 1', 'POSTCODE' => '12345', 'CITY' => 'Town') as $name => $value) {
            $this->value($id, $name, $value);
        }
        $this->getDatabase()->queryPrepared('INSERT INTO ' . TBL_USER_DATA . ' (usd_usr_id, usd_usf_id, usd_value) SELECT ?, usf_id, ? FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = ?', array($id, $birthday, 'BIRTHDAY'));

        return $id;
    }

    private function value(int $userId, string $name, string $value): void
    {
        $this->getDatabase()->queryPrepared('DELETE FROM ' . TBL_USER_DATA . ' WHERE usd_usr_id = ? AND usd_usf_id = (SELECT usf_id FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = ?)', array($userId, $name));
        $this->getDatabase()->queryPrepared('INSERT INTO ' . TBL_USER_DATA . ' (usd_usr_id, usd_usf_id, usd_value) SELECT ?, usf_id, ? FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = ?', array($userId, $value, $name));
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

    public function testEverythingIsEnteredInOneStep(): void
    {
        $parent = $this->member('2010-01-01');
        $child = $this->member(self::ago('5 days'), self::ago('10 years'));
        $this->member(self::ago('10 days'), '1980-01-01', self::ago('1 day'));
        $this->assertSame(array($child), array_keys($this->service()->getNewcomers(self::ago('3 months'))));
        $this->assertSame(array('payer', 'number', 'entry'), $this->service()->getNewcomers(self::ago('3 months'))[$child]->getMissing(DATE_NOW));
        $this->assertArrayHasKey($parent, $this->service()->getCandidates($child));
        $this->assertArrayNotHasKey($child, $this->service()->getCandidates($child));
        $sibling = $this->member('2015-01-01', self::ago('12 years'));
        $this->assertArrayNotHasKey($sibling, $this->service()->getCandidates($child));
        $this->assertRefused('PLG_FINANCE_INVALID_SELECTION', fn () => $this->service()->complete($child, $sibling, '', false));

        $this->service()->complete($child, $parent, self::ago('6 days'), true);
        $done = $this->service()->getNewcomers('')[$child];
        $this->assertSame(array('1', self::ago('6 days'), array($parent), array()), array($done->number, $done->entry, $done->payerIds, $done->getMissing(DATE_NOW)));
        $this->assertTrue($this->service()->getNewcomers('')[$parent]->isPayer);
        $this->assertArrayNotHasKey($child, $this->service()->getCandidates($parent));
        $this->assertSame('', $this->service()->getNewcomers('')[$parent]->number);

        // a second call, also with other values, changes nothing
        $other = $this->member('2010-01-01');
        $this->service()->complete($child, $other, self::ago('1 day'), true);
        $this->assertEquals($done, $this->service()->getNewcomers('')[$child]);
        $this->assertSame(2, (int)$this->getDatabase()->queryPrepared('SELECT COUNT(*) FROM ' . TBL_USER_RELATIONS . ' WHERE ? IN (ure_usr_id1, ure_usr_id2)', array($child))->fetchColumn());

        // the next one gets the next number, a payer for somebody who pays for others is ignored
        $this->service()->complete($parent, $other, '', true);
        $this->assertSame('2', $this->service()->getNewcomers('')[$parent]->number);
        $this->assertSame(array(), $this->service()->getNewcomers('')[$parent]->payerIds);
    }

    public function testOnlyWhatIsWantedIsEntered(): void
    {
        $user = $this->member(self::ago('5 days'));
        $this->service()->complete($user, null, '', false);
        $newcomer = $this->service()->getNewcomers('')[$user];
        $this->assertSame(array('', '', array()), array($newcomer->number, $newcomer->entry, $newcomer->payerIds));

        // without families and a field the club needs only the number
        $newcomer = $this->service(true, array())->getNewcomers('')[$user];
        $this->assertSame(array(null, null, array('number')), array($newcomer->entry, $newcomer->payerIds, $newcomer->getMissing(DATE_NOW)));
        $this->service(true, array())->complete($user, null, DATE_NOW, true);
        $this->assertSame(array('1', ''), array($this->service()->getNewcomers('')[$user]->number, $this->service()->getNewcomers('')[$user]->entry));
    }

    public function testMissingBirthdayIsEntered(): void
    {
        $user = $this->member(self::ago('5 days'), '');
        $this->assertSame(array('number', 'entry', 'birthday'), $this->service()->getNewcomers('')[$user]->getMissing(DATE_NOW));
        foreach (array('2015-02-30', '1.2.2015', (new DateTimeImmutable(DATE_NOW))->modify('+1 day')->format('Y-m-d')) as $date) {
            $this->assertRefused('PLG_FINANCE_NEW_BIRTHDAY_INVALID', fn () => $this->service()->complete($user, null, '', true, $date));
        }
        $this->service()->complete($user, null, self::ago('5 days'), true, self::ago('10 years'));
        $this->assertSame(array(self::ago('10 years'), array('payer')), array($this->service()->getNewcomers('')[$user]->birthday, $this->service()->getNewcomers('')[$user]->getMissing(DATE_NOW)));
        $this->service()->complete($user, null, '', false, '1980-01-01');
        $this->assertSame(self::ago('10 years'), $this->service()->getNewcomers('')[$user]->birthday);
    }

    public function testContactNumbersAndAccount(): void
    {
        global $gProfileFields;

        $fields = new ProfileFieldService($this->getDatabase(), $this->orgId);
        $fields->create($fields->getCategory('FINTEST', 'Test', true), 'FINTESTHOURS', 'Hours', 'NUMBER', true);
        $gProfileFields->readProfileFields($this->orgId);
        $fieldId = (int)$gProfileFields->getProperty('FINTESTHOURS', 'usf_id');
        $accounts = new AccountService($this->getDatabase(), $this->orgId, 'M-', true);
        $tariffs = array(
            new Tariff(1, 'Members', $this->roleId),
            new Tariff(2, 'Hours', $this->roleId, Tariff::TYPE_FIELD, 5.0, ageFrom: 16, fieldId: $fieldId)
        );
        $service = fn (): AdmissionService => new AdmissionService($this->getDatabase(), $this->orgId, $this->members, $this->numbers(), $tariffs, $this->settings, true, new AccountService($this->getDatabase(), $this->orgId, 'M-', true));
        $payer = $this->member(self::ago('5 days'));
        $child = $this->member(self::ago('5 days'), self::ago('10 years'));
        foreach (array($payer, $child) as $id) {
            $this->value($id, 'EMAIL', '');
            $this->value($id, 'CITY', ' ');
        }
        // the profile fields for accounts may already exist in the test installation
        $this->assertSame(!$accounts->hasFields(), $service()->isMissingAccountFields());
        $accounts->createFields();
        $this->assertFalse($service()->isMissingAccountFields());

        $this->assertSame(array('payer', 'number', 'entry'), $service()->getNewcomers('')[$child]->getMissing(DATE_NOW));
        $newcomer = $service()->getNewcomers('')[$payer];
        $this->assertSame(array('number', 'entry', 'field', 'email', 'address'), $newcomer->getMissing(DATE_NOW));
        $this->assertSame(array('FINTESTHOURS', 'EMAIL', 'CITY'), $newcomer->getEmptyFields(DATE_NOW));
        $this->assertTrue($newcomer->isWithoutAccount(DATE_NOW));

        // a wrong value stores nothing at all
        $this->assertRefused('SYS_EMAIL_INVALID', fn () => $service()->complete($payer, null, self::ago('5 days'), true, '', array('EMAIL' => 'wrong', 'CITY' => 'Village')));
        $this->assertRefused('SYS_FIELD_NUMERIC', fn () => $service()->complete($payer, null, self::ago('5 days'), true, '', array('FINTESTHOURS' => 'many')));
        $this->assertEquals($newcomer, $service()->getNewcomers('')[$payer]);

        // existing and other fields are ignored
        $service()->complete($payer, null, self::ago('5 days'), true, '', array('FINTESTHOURS' => '0', 'EMAIL' => 'payer@example.org', 'CITY' => 'Village', 'STREET' => 'Other 2', 'LAST_NAME' => 'Other'));
        $address = $this->members->getAddresses(array($payer))[$payer];
        $this->assertSame(array('payer@example.org', 'Village', 'Way 1'), array($address['EMAIL'], $address['CITY'], $address['STREET']));
        $this->assertNotSame('Other', $address['LAST_NAME'] ?? '');
        $this->assertSame(array(), $service()->getNewcomers('')[$payer]->getMissing(DATE_NOW));

        $this->value($payer, 'IBAN', 'DE89370400440532013000');
        $this->assertSame(array('account'), $service()->getNewcomers('')[$payer]->getMissing(DATE_NOW));
        $this->value($payer, 'MANDATEID' . $this->orgId, 'M-1');
        $this->value($payer, 'MANDATEDATE' . $this->orgId, self::ago('5 days'));
        $this->assertSame(array(), $service()->getNewcomers('')[$payer]->getMissing(DATE_NOW));
    }

    public function testRefusals(): void
    {
        $user = $this->member(self::ago('5 days'));
        $former = $this->member('2010-01-01', '1980-01-01', self::ago('1 day'));
        $this->assertRefused('SYS_NO_RIGHTS', fn () => $this->service(false)->complete($user, null, '', true));
        $this->assertRefused('PLG_FINANCE_NEW_GONE', fn () => $this->service()->complete($former, null, '', true));
        $this->assertRefused('PLG_FINANCE_NEW_GONE', fn () => $this->service()->getByUuid('00000000-0000-4000-8000-000000000000'));
        $this->assertRefused('PLG_FINANCE_INVALID_SELECTION', fn () => $this->service()->complete($user, $former, '', true));
        $this->assertRefused('PLG_FINANCE_INVALID_SELECTION', fn () => $this->service()->complete($user, $user, '', true));
        foreach (array('2026-02-30', '31.12.2025', '1900-12-31', (new DateTimeImmutable(DATE_NOW))->modify('+1 day')->format('Y-m-d')) as $date) {
            $this->assertRefused('PLG_FINANCE_NEW_ENTRY_INVALID', fn () => $this->service()->complete($user, null, $date, true));
        }
        $this->assertSame('', $this->service()->getNewcomers('')[$user]->number);
    }

    public function testChangeOfTheTariffIsNoAdmission(): void
    {
        $adults = (int)$this->fixture->createAndSaveRole('Adults', $this->orgId)['rol_id'];
        $changed = $this->member('2010-01-01', '2000-01-01', self::ago('11 days'));
        $returned = $this->member('2010-01-01', '2000-01-01', self::ago('20 days'));
        foreach (array($changed, $returned) as $id) {
            $this->fixture->assignUserToRolePeriod($id, $adults, self::ago('10 days'), '9999-12-31');
        }
        $service = new AdmissionService($this->getDatabase(), $this->orgId, $this->members, $this->numbers(), array(new Tariff(1, 'Members', $this->roleId), new Tariff(2, 'Adults', $adults)), $this->settings, true);
        $this->assertSame(array($returned), array_keys($service->getNewcomers(self::ago('3 months'))));
        $this->assertSame('2010-01-01', $service->getNewcomers('')[$changed]->begin);
        $this->assertSame(self::ago('10 days'), $service->getNewcomers('')[$returned]->begin);
    }

    public function testEqualNamesCanBeDistinguished(): void
    {
        $user = $this->member(self::ago('5 days'));
        $names = array();
        foreach (array('1970-01-01', '1971-02-02') as $birthday) {
            $id = $this->member('2010-01-01', $birthday);
            $this->getDatabase()->queryPrepared('UPDATE ' . TBL_USER_DATA . ' SET usd_value = ? WHERE usd_usr_id = ? AND usd_usf_id IN (SELECT usf_id FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern IN (?, ?))', array('Same', $id, 'LAST_NAME', 'FIRST_NAME'));
            $names[] = $id;
        }
        $candidates = $this->service()->getCandidates($user);
        $this->assertStringContainsString('(1970-01-01)', $candidates[$names[0]]);
        $this->assertStringContainsString('(1971-02-02)', $candidates[$names[1]]);
    }

    public function testMissingDatesOfAccessionAreEnteredForSeveralPeople(): void
    {
        $sectionId = (int)$this->fixture->createAndSaveRole('Section', $this->orgId)['rol_id'];
        $tariffs = array(new Tariff(1, 'Members', $this->roleId), new Tariff(2, 'Section', $sectionId));
        $service = fn (bool $canEdit = true, ?string $field = 'FINTESTENTRY'): EntryDateService => new EntryDateService($this->getDatabase(), $this->orgId, $this->members, $tariffs, $field, $canEdit);
        $first = $this->member('2010-02-03');
        $second = $this->member('2012-01-01');
        $this->fixture->assignUserToRolePeriod($second, $sectionId, DATE_NOW, '9999-12-31');
        $known = $this->member('2015-01-01');
        $this->value($known, 'FINTESTENTRY', '2001-01-01');
        $this->member('2010-01-01', '1980-01-01', self::ago('1 day'));

        $people = array_column($service()->getSuggestions(), null, 'id');
        $this->assertEqualsCanonicalizing(array($first, $second), array_keys($people));
        $this->assertSame(array('2010-02-03', ''), array($people[$first]['date'], $people[$first]['later']));
        $this->assertSame(array('2012-01-01', DATE_NOW), array($people[$second]['date'], $people[$second]['later']));

        $selection = array($people[$first]['uuid'] => '2010-02-03');
        $this->assertRefused('SYS_NO_RIGHTS', fn () => $service(false)->enter($selection));
        $this->assertRefused('PLG_FINANCE_INVALID_SELECTION', fn () => $service(true, null)->enter($selection));
        $this->assertRefused('PLG_FINANCE_INVALID_SELECTION', fn () => $service()->enter(array()));
        $this->assertRefused('PLG_FINANCE_ENTRIES_CHANGED', fn () => $service()->enter($selection + array($people[$second]['uuid'] => '2011-01-01')));
        $this->assertCount(2, $service()->getSuggestions());

        $this->assertSame(1, $service()->enter($selection));
        $this->assertSame(array($second), array_column($service()->getSuggestions(), 'id'));
        // a second click finds nothing to enter
        $this->assertRefused('PLG_FINANCE_ENTRIES_CHANGED', fn () => $service()->enter($selection));
        $this->assertSame('2010-02-03', $this->service()->getNewcomers('')[$first]->entry);
        $this->assertSame('2001-01-01', $this->service()->getNewcomers('')[$known]->entry);
    }
}
