<?php
/**
 ***********************************************************************************************
 * Tests of accounts and mandates in the profile fields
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
use AdmidioPlugin\Finance\DirectDebit\Account;
use AdmidioPlugin\Finance\Service\AccountService;
use AdmidioPlugin\Finance\Service\MemberNumberService;
use AdmidioPlugin\Finance\Service\MemberService;

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/PluginTables.php';

/**
 * Invented people with published example accounts.
 */
final class AccountServiceTest extends AdministratorTestCase
{
    use PluginTables;

    private const IBAN = 'DE89370400440532013000';
    private const OTHER_BANK = 'AT611904300234573201';

    private AdmidioTestFixture $fixture;
    private AccountService $service;
    private int $orgId;
    private int $users = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixture = new AdmidioTestFixture($this->getDatabase());
        $this->orgId = (int)$GLOBALS['gCurrentOrgId'];
        $this->service = $this->service($this->orgId);
        $this->service->createFields();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        // the fields of the test are gone now
        $GLOBALS['gProfileFields']->readProfileFields((int)$GLOBALS['gCurrentOrgId']);
    }

    private function service(int $orgId, string $prefix = 'M-', bool $canEdit = true): AccountService
    {
        return new AccountService($this->getDatabase(), $orgId, $prefix, $canEdit);
    }

    private function user(): int
    {
        ++$this->users;

        return (int)$this->fixture->createAndSaveUser('account' . $this->users, 'account' . $this->users . '@example.org', $this->orgId)['usr_id'];
    }

    /**
     * @param array<string,string> $values
     */
    private function save(int $userId, array $values, string $kind = Account::CORRECT, ?AccountService $service = null): void
    {
        $service ??= $this->service;
        $account = $service->getAccount($userId);
        $uuid = (string)$this->getDatabase()->queryPrepared('SELECT usr_uuid FROM ' . TBL_USERS . ' WHERE usr_id = ?', array($userId))->fetchColumn();
        $service->save($uuid, $values + array(
            'kind' => $kind, 'fingerprint' => AccountService::getFingerprint($account), 'iban' => $account->iban, 'bic' => $account->bic,
            'bank' => $account->bank, 'holder' => $account->holder, 'reference' => $account->reference, 'date' => $account->date
        ));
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

    public function testFieldsAreCreatedOnce(): void
    {
        $count = fn (): int => (int)$this->getDatabase()->query('SELECT COUNT(*) FROM ' . TBL_USER_FIELDS)->fetchColumn();
        $before = $count();
        $this->assertTrue($this->service->hasFields());
        $this->service->createFields();
        $this->assertSame($before, $count());

        // another organization shares the account but has its own mandate
        $other = (int)$this->fixture->createAndSaveOrganization('Other club', 'FINA')['org_id'];
        $this->assertFalse($this->service($other)->hasFields());
        $this->service($other)->createFields();
        $this->assertSame($before + 3, $count());

        $hidden = $this->getDatabase()->queryPrepared('SELECT COUNT(*) FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern IN (?, ?) AND usf_hidden = true', array('IBAN', 'MANDATEID' . $this->orgId))->fetchColumn();
        $this->assertSame(2, (int)$hidden);
    }

    public function testAccountIsStoredInTheProfile(): void
    {
        $id = $this->user();
        $this->save($id, array('iban' => 'de89 3704 0044 0532 0130 00', 'holder' => 'Erna Muster', 'reference' => 'ALT 1', 'date' => '2024-05-01'));

        $value = $this->getDatabase()->queryPrepared('SELECT usd_value FROM ' . TBL_USER_DATA . ' INNER JOIN ' . TBL_USER_FIELDS . ' ON usf_id = usd_usf_id WHERE usd_usr_id = ? AND usf_name_intern = ?', array($id, 'IBAN'))->fetchColumn();
        $this->assertSame(self::IBAN, $value);
        $account = $this->service($this->orgId)->getAccount($id);
        $this->assertSame(array('Erna Muster', 'ALT 1', '2024-05-01'), array($account->holder, $account->reference, $account->date));
        $this->assertSame(array(), $account->getIssues('2026-12-28'));
    }

    public function testChangeOfTheBankIsRemembered(): void
    {
        $id = $this->user();
        $this->save($id, array('iban' => self::IBAN, 'reference' => 'A1', 'date' => '2024-05-01'));
        $this->save($id, array('iban' => self::OTHER_BANK), Account::AMEND);
        $this->assertSame(Account::NEW_BANK, $this->service($this->orgId)->getAccount($id)->originalBank);

        $this->save($id, array('reference' => 'A2', 'date' => '2026-05-01'), Account::RENEW);
        $this->assertFalse($this->service($this->orgId)->getAccount($id)->hasChange());
    }

    public function testMandateBelongsToOneOrganization(): void
    {
        $id = $this->user();
        $this->save($id, array('iban' => self::IBAN, 'reference' => 'A1', 'date' => '2024-05-01'));
        $other = (int)$this->fixture->createAndSaveOrganization('Other club', 'FINA')['org_id'];
        $service = $this->service($other);
        $service->createFields();

        $this->assertSame(self::IBAN, $service->getAccount($id)->iban);
        $this->assertSame('', $service->getAccount($id)->reference);
    }

    public function testReferenceBelongsToOnePerson(): void
    {
        $first = $this->user();
        $second = $this->user();
        $this->save($first, array('iban' => self::IBAN, 'reference' => 'A1', 'date' => '2024-05-01'));

        $this->assertRefused('PLG_FINANCE_ACCOUNT_REFERENCE_USED', fn () => $this->save($second, array('reference' => 'a1')));
        $this->assertTrue($this->service->getAccount($second)->isEmpty());
    }

    public function testOldFormIsRefused(): void
    {
        $id = $this->user();
        $this->assertRefused('PLG_FINANCE_ACCOUNT_OUTDATED', fn () => $this->save($id, array('iban' => self::IBAN, 'fingerprint' => 'old')));
        $this->assertRefused('PLG_FINANCE_ACCOUNT_IBAN_INVALID', fn () => $this->save($id, array('iban' => 'DE00')));
    }

    public function testReferencesAreOnlyGivenWhereTheyAreMissing(): void
    {
        $missing = $this->user();
        $existing = $this->user();
        $wrong = $this->user();
        $this->save($missing, array('iban' => self::IBAN));
        $this->save($existing, array('iban' => self::IBAN, 'reference' => 'ALT-1'));

        $this->assertSame(1, $this->service->assignReferences(array($missing, $existing, $wrong)));
        $this->assertSame(sprintf('M-%06d', $missing), $this->service->getAccount($missing)->reference);
        $this->assertSame('ALT-1', $this->service->getAccount($existing)->reference);
        $this->assertSame(0, $this->service->assignReferences(array($missing, $existing, $wrong)));
        $this->assertRefused('PLG_FINANCE_MANDATE_PREFIX_INVALID', fn () => $this->service($this->orgId, 'Ä')->suggestReference($wrong));
    }

    public function testReferencesMayContainTheMemberNumber(): void
    {
        $members = new MemberService($this->getDatabase(), $this->orgId);
        (new MemberNumberService($this->getDatabase(), $this->orgId, $members, array(), '#', true))->createField();
        $fieldId = $GLOBALS['gProfileFields']->getProperty($members->getMemberNumberField(), 'usf_id');
        $users = array();
        foreach (array('17', '17', '', 'Ä 5') as $number) {
            $users[] = $id = $this->user();
            $this->save($id, array('iban' => self::IBAN));
            if ($number !== '') {
                $this->getDatabase()->queryPrepared('INSERT INTO ' . TBL_USER_DATA . ' (usd_usr_id, usd_usf_id, usd_value) VALUES (?, ?, ?)', array($id, $fieldId, $number));
            }
        }
        $service = new AccountService($this->getDatabase(), $this->orgId, 'M-', true, $members);
        $this->assertSame(4, $service->assignReferences($users));
        $this->assertSame(array('M-17', 'M-17-2', sprintf('M-%06d', $users[2]), sprintf('M-%06d', $users[3])), array_map(static fn (int $id): string => $service->getAccount($id)->reference, $users));
    }

    public function testRightIsNeeded(): void
    {
        $id = $this->user();
        $service = $this->service($this->orgId, 'M-', false);

        $this->assertRefused('SYS_NO_RIGHTS', static fn () => $service->assignReferences(array($id)));
        $this->assertRefused('SYS_NO_RIGHTS', fn () => $this->save($id, array('iban' => self::IBAN), Account::CORRECT, $service));
        $this->assertTrue($this->service($this->orgId)->getAccount($id)->isEmpty());
    }

    /**
     * The treasurer is a normal member who may not edit profiles.
     */
    public function testChosenRoleCanChangeAccountsButNoProfile(): void
    {
        $id = $this->user();
        $treasurer = $this->user();
        $administrator = $GLOBALS['gCurrentUser'];
        $GLOBALS['gCurrentUser'] = new \Admidio\Users\Entity\User($this->getDatabase(), $GLOBALS['gProfileFields'], $treasurer);
        try {
            $this->save($id, array('iban' => self::IBAN));
            $this->assertSame(1, $this->service->assignReferences(array($id)));
            $this->assertSame(self::IBAN, $this->service($this->orgId)->getAccount($id)->iban);

            $user = new \Admidio\Users\Entity\User($this->getDatabase(), $GLOBALS['gProfileFields'], $id);
            $this->assertFalse($GLOBALS['gCurrentUser']->hasRightEditProfile($user));
        } finally {
            $GLOBALS['gCurrentUser'] = $administrator;
        }
    }

    public function testLargeClub(): void
    {
        $db = $this->getDatabase();
        $fieldId = (int)$db->query("SELECT usf_id FROM " . TBL_USER_FIELDS . " WHERE usf_name_intern = 'IBAN'")->fetchColumn();
        $ids = array();
        for ($i = 0; $i < 700; ++$i) {
            $db->queryPrepared('INSERT INTO ' . TBL_USERS . ' (usr_uuid, usr_valid) VALUES (?, true)', array(\Ramsey\Uuid\Uuid::uuid4()->toString()));
        }
        $statement = $db->query('SELECT usr_id FROM ' . TBL_USERS . ' ORDER BY usr_id DESC LIMIT 700');
        while ($id = $statement->fetchColumn()) {
            $ids[] = (int)$id;
        }
        foreach ($ids as $id) {
            $db->queryPrepared('INSERT INTO ' . TBL_USER_DATA . ' (usd_usr_id, usd_usf_id, usd_value) VALUES (?, ?, ?)', array($id, $fieldId, self::IBAN));
        }

        $start = microtime(true);
        $this->assertSame(700, $this->service->assignReferences($ids));
        $seconds = microtime(true) - $start;
        fwrite(STDERR, sprintf("\n700 references: %.1f s\n", $seconds));
        $this->assertLessThan(60, $seconds);
        $this->assertCount(700, array_unique(array_map(static fn (Account $account): string => $account->reference, array_filter($this->service->getAccounts(), static fn (Account $account): bool => $account->reference !== ''))));
    }
}
