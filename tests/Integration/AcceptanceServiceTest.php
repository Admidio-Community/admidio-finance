<?php
/**
 ***********************************************************************************************
 * Accepted applications with a database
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
use Admidio\Users\Entity\User;
use AdmidioPlugin\Finance\Calculation\Options;
use AdmidioPlugin\Finance\Service\AcceptanceService;
use AdmidioPlugin\Finance\Service\ApplicationOfferService;
use AdmidioPlugin\Finance\Service\AssociationMemberService;
use AdmidioPlugin\Finance\Service\AssociationService;
use AdmidioPlugin\Finance\Service\MemberNumberService;
use AdmidioPlugin\Finance\Service\MemberService;
use AdmidioPlugin\Finance\Service\ProfileFieldService;
use AdmidioPlugin\Finance\Service\SourceService;
use AdmidioPlugin\Finance\Service\TariffService;
use DateTimeImmutable;

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/PluginTables.php';

/**
 * An invented club accepts invented people.
 */
final class AcceptanceServiceTest extends AdministratorTestCase
{
    use PluginTables;

    private AdmidioTestFixture $fixture;
    private int $orgId;
    private int $roleId;
    /** @var array<string,mixed> */
    private array $settings;

    protected function setUp(): void
    {
        global $gProfileFields, $gSettingsManager;

        parent::setUp();
        $this->fixture = new AdmidioTestFixture($this->getDatabase());
        $this->orgId = (int)$GLOBALS['gCurrentOrgId'];
        $this->roleId = (int)$this->fixture->createAndSaveRole('Members', $this->orgId)['rol_id'];
        $gSettingsManager->set('finance_member_number_last', '');
        (new MemberNumberService($this->getDatabase(), $this->orgId, new MemberService($this->getDatabase(), $this->orgId), array($this->roleId), '#', true))->createField();
        $fields = new ProfileFieldService($this->getDatabase(), $this->orgId);
        $fields->create($fields->getCategory('FINTEST', 'Test', true), 'FINTESTENTRY', 'Eintritt', 'DATE', true);
        $gProfileFields->readProfileFields($this->orgId);
        $entry = (string)$this->getDatabase()->queryPrepared('SELECT usf_uuid FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = ?', array('FINTESTENTRY'))->fetchColumn();
        (new SourceService($this->getDatabase(), $this->orgId))->save(array('finance_payer_relation_type' => SourceService::CREATE, 'finance_entry_field' => $entry));
        $this->settings = array('finance_payer_relation_type' => $gSettingsManager->getString('finance_payer_relation_type'), 'finance_entry_field' => $entry, 'finance_member_number_format' => '#', 'finance_roles_numbers' => array());
        $this->getDatabase()->queryPrepared(
            'INSERT INTO ' . TABLE_PREFIX . '_finance_tariffs (ftr_uuid, ftr_org_id, ftr_name, ftr_rol_id, ftr_type, ftr_amount, ftr_per) VALUES (?, ?, ?, ?, ?, ?, ?)',
            array('0a0a0a0a-1111-4222-8333-444455556666', $this->orgId, 'Members', $this->roleId, 'fixed', 48, 'member')
        );
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $GLOBALS['gProfileFields']->readProfileFields((int)$GLOBALS['gCurrentOrgId']);
        $GLOBALS['gSettingsManager']->resetAll();
    }

    private function service(array $settings = array(), bool $withNumbers = true): AcceptanceService
    {
        return new AcceptanceService($this->getDatabase(), $this->orgId, $settings + $this->settings, $withNumbers);
    }

    /**
     * @return array{0:int,1:string} Returns ID and UUID of a new member.
     */
    private function member(string $name, string $begin, string $birthday, ?int $roleId = null): array
    {
        $user = $this->fixture->createAndSaveUser($name, $name . '@example.org', $this->orgId);
        $this->fixture->assignUserToRolePeriod((int)$user['usr_id'], $roleId ?? $this->roleId, $begin, '9999-12-31');
        $this->getDatabase()->queryPrepared('INSERT INTO ' . TBL_USER_DATA . ' (usd_usr_id, usd_usf_id, usd_value) SELECT ?, usf_id, ? FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = ?', array((int)$user['usr_id'], $birthday, 'BIRTHDAY'));

        return array((int)$user['usr_id'], (string)$this->getDatabase()->queryPrepared('SELECT usr_uuid FROM ' . TBL_USERS . ' WHERE usr_id = ?', array((int)$user['usr_id']))->fetchColumn());
    }

    /**
     * @return array{0:string,1:string,2:array<int,int>} Returns member number, date of accession and payers.
     */
    private function read(int $userId): array
    {
        $user = new User($this->getDatabase(), $GLOBALS['gProfileFields'], $userId);
        $members = new MemberService($this->getDatabase(), $this->orgId);
        $payers = $this->getDatabase()->queryPrepared('SELECT ure_usr_id2 FROM ' . TBL_USER_RELATIONS . ' INNER JOIN ' . TBL_USER_RELATION_TYPES . ' ON urt_id = ure_urt_id WHERE ure_usr_id1 = ? AND urt_uuid = ?', array($userId, $this->settings['finance_payer_relation_type']))->fetchAll(\PDO::FETCH_COLUMN);

        return array((string)$user->getValue((string)$members->getMemberNumberField(), 'database'), (string)$user->getValue('FINTESTENTRY', 'database'), array_map('intval', $payers));
    }

    private static function ago(string $time): string
    {
        return (new DateTimeImmutable(DATE_NOW))->modify('-' . $time)->format('Y-m-d');
    }

    public function testPayersAreOnlyOfferedForARoleWithTariff(): void
    {
        [, $parent] = $this->member('parent', '2010-01-01', '1980-01-01');
        [, $child] = $this->member('child', '2020-01-01', self::ago('10 years'));

        $payers = $this->service()->getPayers($this->roleId);
        $this->assertArrayHasKey($parent, $payers);
        $this->assertArrayNotHasKey($child, $payers);
        $this->assertNull($this->service()->getPayers($this->roleId + 1000));
        $this->assertNull($this->service(array('finance_payer_relation_type' => ''))->getPayers($this->roleId));
    }

    public function testAcceptedPersonIsCompletedOnce(): void
    {
        [$parentId, $parent] = $this->member('parent', '2010-01-01', '1980-01-01');
        [, $other] = $this->member('other', '2010-01-01', '1981-01-01');
        [$childId] = $this->member('child', DATE_NOW, self::ago('10 years'));
        // the person who accepts may have no right to edit profiles
        $administrator = $GLOBALS['gCurrentUser'];
        $GLOBALS['gCurrentUser'] = new User($this->getDatabase(), $GLOBALS['gProfileFields'], $parentId);
        try {
            $this->assertFalse($GLOBALS['gCurrentUser']->isAdministratorUsers());
            $this->service()->complete($childId, $this->roleId, DATE_NOW, self::ago('3 days'), $parent);
        } finally {
            $GLOBALS['gCurrentUser'] = $administrator;
        }
        $this->assertSame(array('1', DATE_NOW, array($parentId)), $this->read($childId));

        $this->assertSame('1', $this->service()->getMemberNumber($childId));
        $this->assertSame('', $this->service()->getMemberNumber($parentId));
        $this->service()->complete($childId, $this->roleId, self::ago('1 day'), '', $other);
        $this->assertSame(array('1', DATE_NOW, array($parentId)), $this->read($childId));
    }

    public function testDateOfTheResolutionIsASetting(): void
    {
        $settings = array('finance_entry_date' => AcceptanceService::ENTRY_RESOLUTION);
        [$first] = $this->member('first', DATE_NOW, '1980-01-01');
        [$second] = $this->member('second', DATE_NOW, '1980-01-01');

        $this->service($settings)->complete($first, $this->roleId, DATE_NOW, self::ago('3 days'));
        $this->assertSame(array('1', self::ago('3 days'), array()), $this->read($first));
        // without a resolution the day of the acceptance counts, and another plugin assigns the number
        $this->service($settings, false)->complete($second, $this->roleId, DATE_NOW);
        $this->assertSame(array('', DATE_NOW, array()), $this->read($second));
    }

    public function testWrongPayerStoresNothing(): void
    {
        [$userId, $uuid] = $this->member('first', DATE_NOW, '1980-01-01');
        [, $child] = $this->member('child', '2020-01-01', self::ago('10 years'));

        foreach (array($uuid, $child, '0a0a0a0a-1111-4222-8333-000000000000') as $payer) {
            try {
                $this->service()->complete($userId, $this->roleId, DATE_NOW, '', $payer);
                $this->fail('An exception was expected');
            } catch (Exception $exception) {
                $this->assertSame('PLG_FINANCE_INVALID_SELECTION', $exception->getTranslationId());
            }
        }
        $this->assertSame(array('', '', array()), $this->read($userId));

        // whoever does not have the role gets no number either
        $this->service()->complete($userId, $this->roleId + 1000, DATE_NOW, '', $child);
        $this->assertSame(array('', '', array()), $this->read($userId));
    }

    public function testNumberIsAssignedWithoutTariff(): void
    {
        $free = (int)$this->fixture->createAndSaveRole('Free of charge', $this->orgId)['rol_id'];
        [$parentId, $parent] = $this->member('parent', '2010-01-01', '1980-01-01');
        [$first] = $this->member('first', DATE_NOW, '1980-01-01', $free);
        [$second] = $this->member('second', DATE_NOW, '1980-01-01', $free);
        [$third] = $this->member('third', DATE_NOW, '1980-01-01', $free);
        $settings = array('finance_member_number_format' => 'M-###');

        // the person who accepts may have no right to edit profiles
        $administrator = $GLOBALS['gCurrentUser'];
        $GLOBALS['gCurrentUser'] = new User($this->getDatabase(), $GLOBALS['gProfileFields'], $parentId);
        try {
            $this->assertFalse($GLOBALS['gCurrentUser']->isAdministratorUsers());
            $this->service($settings)->complete($first, $free, DATE_NOW);
        } finally {
            $GLOBALS['gCurrentUser'] = $administrator;
        }
        // payer and date of accession belong to the fee
        $this->assertSame(array('M-001', '', array()), $this->read($first));
        $this->service($settings)->complete($second, $free, DATE_NOW, '', $parent);
        $this->assertSame(array('M-002', '', array()), $this->read($second));

        // an existing number stays and none is used up
        $this->service($settings)->complete($first, $free, DATE_NOW);
        $this->assertSame('M-001', $this->read($first)[0]);
        $this->service($settings)->complete($third, $free, DATE_NOW);
        $this->assertSame('M-003', $this->read($third)[0]);
    }

    public function testNumberWithoutTariffFollowsTheSettings(): void
    {
        $free = (int)$this->fixture->createAndSaveRole('Free of charge', $this->orgId)['rol_id'];
        [$userId] = $this->member('first', DATE_NOW, '1980-01-01', $free);

        // another plugin assigns the numbers, the club has selected other roles, or the format is wrong
        $this->service(array(), false)->complete($userId, $free, DATE_NOW);
        $this->service(array('finance_roles_numbers' => array($this->roleId)))->complete($userId, $free, DATE_NOW);
        $this->service(array('finance_member_number_format' => 'M'))->complete($userId, $free, DATE_NOW);
        $this->assertSame('', $this->read($userId)[0]);

        $this->service(array('finance_roles_numbers' => array($free)))->complete($userId, $free, DATE_NOW);
        $this->assertSame('1', $this->read($userId)[0]);
    }

    public function testAcceptedRegistrationOnlyGetsANumberIfTheClubWantsIt(): void
    {
        $guests = (int)$this->fixture->createAndSaveRole('Guests', $this->orgId)['rol_id'];
        [$member] = $this->member('member', DATE_NOW, '1980-01-01');
        [$guest] = $this->member('guest', DATE_NOW, '1980-01-01', $guests);
        $on = array('finance_number_registration' => true);

        // the preference is off, or another plugin assigns the numbers
        $this->service()->completeRegistration($member);
        $this->service($on, false)->completeRegistration($member);
        $this->assertSame('', $this->read($member)[0]);

        // nobody is logged in if Admidio accepts the registration without a check
        $administrator = $GLOBALS['gCurrentUser'];
        $GLOBALS['gCurrentUser'] = new User($this->getDatabase(), $GLOBALS['gProfileFields']);
        try {
            $this->service($on)->completeRegistration($guest);
            $this->service($on)->completeRegistration($member);
            $this->service($on)->completeRegistration($member);
        } finally {
            $GLOBALS['gCurrentUser'] = $administrator;
        }
        $this->assertSame(array('', '', array()), $this->read($guest));
        $this->assertSame(array('1', '', array()), $this->read($member));

        // only the chosen roles count
        [$second] = $this->member('second', DATE_NOW, '1980-01-01');
        $this->service($on + array('finance_roles_numbers' => array($guests)))->completeRegistration($second);
        $this->service($on + array('finance_roles_numbers' => array($guests)))->completeRegistration($guest);
        $this->assertSame(array('', '2'), array($this->read($second)[0], $this->read($guest)[0]));
    }

    public function testAssociationWithoutTariffIsStoredWithANumber(): void
    {
        $free = (int)$this->fixture->createAndSaveRole('Free of charge', $this->orgId)['rol_id'];
        $associations = new AssociationService($this->getDatabase(), $this->orgId);
        $associations->save('', array('name' => 'Invented League'));
        $associations->saveLevel(array_values($associations->getAll())[0], '', array('name' => 'Single', 'main' => '', 'offered' => '1'));
        [$first] = $this->member('first', DATE_NOW, '1980-01-01', $free);
        [$second] = $this->member('second', DATE_NOW, '1980-01-01', $free);
        $league = $this->options();
        $choices = array($league['id'] => array('option' => $league['Single'], 'consent_date' => DATE_NOW, 'consent_text' => 'I agree'));
        $memberships = function (): array {
            $associations = new AssociationService($this->getDatabase(), $this->orgId);
            $members = new AssociationMemberService($this->getDatabase(), $associations, new MemberService($this->getDatabase(), $this->orgId), false);

            return $members->getMemberships(array_values($associations->getAll())[0]);
        };

        $this->service()->complete($first, $free, DATE_NOW, '', '', $choices);
        $this->assertSame('1', $this->read($first)[0]);
        $this->assertSame(DATE_NOW, $memberships()[$first]->begin);

        // if the association can not be stored, there is no number either
        try {
            $this->service()->complete($second, $free, DATE_NOW, '', '', array($league['id'] => array('option' => 'unknown')));
            $this->fail('An exception was expected');
        } catch (Exception) {
            $this->assertSame('', $this->read($second)[0]);
        }
        $this->assertArrayNotHasKey($second, $memberships());
    }

    /**
     * @return array<string,string> Returns the UUIDs of the options by name.
     */
    private function options(string $group = ''): array
    {
        foreach ((new ApplicationOfferService($this->getDatabase(), $this->orgId))->getGroups() as $entry) {
            if ($entry['id'] === $group || ($group === '' && $entry['id'] !== ApplicationOfferService::CLUB)) {
                return array('id' => $entry['id']) + array_flip(array_map(static fn (array $option): string => $option['name'], $entry['options']));
            }
        }

        return array();
    }

    public function testApplicationOffersTariffsAndLevels(): void
    {
        $offers = new ApplicationOfferService($this->getDatabase(), $this->orgId);
        $this->assertSame(array(), $offers->getGroups());

        $tariffs = new TariffService($this->getDatabase(), $this->orgId);
        $values = array('ftr_rol_id' => (string)$this->roleId, 'ftr_type' => 'fixed', 'ftr_amount' => '48', 'ftr_per' => 'member', 'ftr_period' => '1');
        $tariffs->save('', $values + array('ftr_name' => 'Single', 'ftr_offer' => 'self'));
        $tariffs->save('', $values + array('ftr_name' => 'Family', 'ftr_offer' => 'payer', 'ftr_age_to' => '17'));
        $tariffs->save('', $values + array('ftr_name' => 'Honorary'));
        $associations = new AssociationService($this->getDatabase(), $this->orgId);
        $associations->save('', array('name' => 'Invented League', 'fields' => array('EMAIL')));
        $associations->saveLevel(array_values($associations->getAll())[0], '', array('name' => 'Family', 'main' => '1', 'offered' => '1'));
        $associations->saveLevel(array_values($associations->getAll())[0], '', array('name' => 'Hidden'));

        [$club, $league] = (new ApplicationOfferService($this->getDatabase(), $this->orgId))->getGroups();
        $this->assertSame(array('Single', 'Family'), array_column($club['options'], 'name'));
        $this->assertSame(array(false, true), array_column($club['options'], 'related'));
        $this->assertStringContainsString('48', array_values($club['options'])[0]['price']);
        $this->assertSame(array(true, false), array($club['required'], $league['required']));
        $this->assertTrue($league['consent']);
        // the age counts on the day of the calculation, for an association it is today
        $this->assertSame(array(DATE_NOW, DATE_NOW), array_column($club['options'], 'age_date'));
        [$club, $league] = (new ApplicationOfferService($this->getDatabase(), $this->orgId))->getGroups(new Options(2026));
        $this->assertSame(array('2026-12-31', '2026-12-31'), array_column($club['options'], 'age_date'));
        $this->assertSame(array(DATE_NOW), array_column($league['options'], 'age_date'));
        $this->assertSame(array('Family'), array_column($league['options'], 'name'));
        $this->assertStringContainsString('Invented League', $league['text']);

        // one tariff for the family is enough for whoever pays and for everybody else in the family
        $tariffs->save('', array('ftr_name' => 'Tiers', 'ftr_type' => 'tiers', 'ftr_per' => 'family', 'ftr_tiers' => "48\n24", 'ftr_offer' => 'both') + $values);
        [$club] = (new ApplicationOfferService($this->getDatabase(), $this->orgId))->getGroups();
        $this->assertSame(array(false, false, true, true), array_column($club['options'], 'related'));
        $tiers = array_values(array_filter($club['options'], static fn (array $option): bool => str_starts_with($option['name'], 'Tiers')));
        $this->assertCount(2, array_unique(array_column($tiers, 'name')));
        $this->assertStringStartsWith('48', $tiers[0]['price']);
        $this->assertStringStartsWith('24', $tiers[1]['price']);
        $this->assertSame(array(false, true), array_column($tiers, 'related'));

        // with the same amount for everybody the names tell whether the family is in the club
        $tariffs->save('', array('ftr_name' => 'Youth', 'ftr_amount' => '12', 'ftr_offer' => 'both') + $values);
        [$club] = (new ApplicationOfferService($this->getDatabase(), $this->orgId))->getGroups();
        $youth = array_values(array_filter($club['options'], static fn (array $option): bool => str_starts_with($option['name'], 'Youth')));
        $this->assertCount(2, array_unique(array_column($youth, 'name')));
        $this->assertSame(array(false, true), array_column($youth, 'related'));
        $this->assertSame($youth[0]['price'], $youth[1]['price']);
        $this->assertSame(array(), array_intersect(array_map(static fn (array $option): string => substr($option['name'], 5), $youth), array_map(static fn (array $option): string => substr($option['name'], 5), $tiers)));

        // a role with rights must not be handed out by an application
        $this->getDatabase()->queryPrepared('UPDATE ' . TBL_ROLES . ' SET rol_edit_user = true WHERE rol_id = ?', array($this->roleId));
        $this->assertFalse((new ApplicationOfferService($this->getDatabase(), $this->orgId))->hasTariffs());
        $this->expectException(Exception::class);
        $tariffs->save('', $values + array('ftr_name' => 'Rights', 'ftr_offer' => 'self'));
    }

    public function testConfirmedChoicesAreEntered(): void
    {
        $other = (int)$this->fixture->createAndSaveRole('Family role', $this->orgId)['rol_id'];
        (new TariffService($this->getDatabase(), $this->orgId))->save('', array('ftr_name' => 'Family', 'ftr_rol_id' => (string)$other, 'ftr_type' => 'fixed', 'ftr_amount' => '24', 'ftr_per' => 'member', 'ftr_period' => '1', 'ftr_offer' => 'payer'));
        $associations = new AssociationService($this->getDatabase(), $this->orgId);
        $associations->save('', array('name' => 'Invented League'));
        $associations->saveLevel(array_values($associations->getAll())[0], '', array('name' => 'Family', 'main' => '1', 'offered' => '1'));
        [$parent, $parentUuid] = $this->member('parent', '2010-01-01', '1980-01-01');
        [$child] = $this->member('child', self::ago('2 days'), self::ago('10 years'));
        $club = $this->options(ApplicationOfferService::CLUB);
        $league = $this->options();
        $choices = array(
            ApplicationOfferService::CLUB => array('option' => $club['Family']),
            $league['id'] => array('option' => $league['Family'], 'last_name' => 'Example', 'first_name' => 'Max', 'number' => '76', 'consent_date' => self::ago('5 days'), 'consent_text' => 'I agree')
        );
        $roles = fn (): int => (int)$this->getDatabase()->queryPrepared('SELECT COUNT(*) FROM ' . TBL_MEMBERS . ' WHERE mem_usr_id = ? AND mem_rol_id = ?', array($child, $other))->fetchColumn();

        // without a payer nothing at all is stored
        try {
            $this->service()->complete($child, $this->roleId, DATE_NOW, '', '', $choices);
            $this->fail('A payer is needed');
        } catch (Exception $exception) {
            $this->assertSame('PLG_FINANCE_OFFER_PAYER_MISSING', $exception->getTranslationId());
        }
        $this->assertSame(0, $roles());

        $this->service()->complete($child, $this->roleId, DATE_NOW, '', $parentUuid, $choices);
        $this->assertSame(1, $roles());
        $this->assertSame(array($parent), $this->read($child)[2]);
        $associations = new AssociationService($this->getDatabase(), $this->orgId);
        $members = new AssociationMemberService($this->getDatabase(), $associations, new MemberService($this->getDatabase(), $this->orgId), false);
        $membership = $members->getMemberships(array_values($associations->getAll())[0])[$child];
        $this->assertSame(array(DATE_NOW, 'Example, Max, 76', self::ago('5 days'), ''), array($membership->begin, $membership->getMain(), $membership->consentDate, $membership->number));
    }

    public function testPayerIsOnlyAHint(): void
    {
        [$parent] = $this->member('parent', '2010-01-01', '1980-01-01');
        [$last, $first] = array('Example', 'Paula');
        $this->getDatabase()->queryPrepared('DELETE FROM ' . TBL_USER_DATA . ' WHERE usd_usr_id = ? AND usd_usf_id IN (SELECT usf_id FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern IN (\'LAST_NAME\', \'FIRST_NAME\'))', array($parent));
        foreach (array('LAST_NAME' => $last, 'FIRST_NAME' => $first) as $field => $value) {
            $this->getDatabase()->queryPrepared('INSERT INTO ' . TBL_USER_DATA . ' (usd_usr_id, usd_usf_id, usd_value) SELECT ?, usf_id, ? FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = ?', array($parent, $value, $field));
        }
        $found = $GLOBALS['gL10n']->get('PLG_FINANCE_OFFER_FOUND', array(''));

        $this->assertStringStartsWith($found, $this->service()->describePayer('', mb_strtoupper($last), $first));
        $this->assertStringStartsNotWith($found, $this->service()->describePayer('999', $last, $first));
        $this->assertSame($GLOBALS['gL10n']->get('PLG_FINANCE_OFFER_NOT_FOUND'), $this->service()->describePayer('', 'Nobody', $first));
    }
}
