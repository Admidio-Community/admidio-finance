<?php
/**
 ***********************************************************************************************
 * Tests of the accounts of the club with the database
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
use AdmidioPlugin\Finance\CashBook\CashAccount;
use AdmidioPlugin\Finance\Service\CashAccountService;

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/PluginTables.php';

/**
 * Invented accounts. The IBAN is a published example.
 */
final class CashAccountServiceTest extends AdministratorTestCase
{
    use PluginTables;

    private const IBAN = 'DE89370400440532013000';

    private CashAccountService $accounts;
    /** @var array<int,int> */
    private array $roles;

    protected function setUp(): void
    {
        parent::setUp();
        $fixture = new AdmidioTestFixture($this->getDatabase());
        $orgId = (int)$GLOBALS['gCurrentOrgId'];
        $this->accounts = new CashAccountService($this->getDatabase(), $orgId);
        $this->roles = array((int)$fixture->createAndSaveRole('Youth', $orgId)['rol_id'], (int)$fixture->createAndSaveRole('Board', $orgId)['rol_id']);
    }

    /**
     * @param array<string,mixed> $values
     */
    private function save(array $values, string $uuid = ''): CashAccount
    {
        $values += array('name' => 'Bank', 'kind' => CashAccount::BANK, 'opening' => '0', 'opening_date' => '2027-01-01');
        $this->accounts->save($uuid, $values, $this->roles);
        foreach ($this->accounts->getAll() as $account) {
            if ($account->name === $values['name']) {
                return $account;
            }
        }
        $this->fail('Not saved');
    }

    /**
     * @param array<string,mixed> $values
     */
    private function assertRefused(string $id, array $values, string $uuid = ''): void
    {
        try {
            $this->save($values, $uuid);
        } catch (Exception $exception) {
            $this->assertSame($id, $exception->getTranslationId());
            return;
        }
        $this->fail('Not refused: ' . $id);
    }

    public function testBankAccount(): void
    {
        $account = $this->save(array('iban' => 'de89 3704 0044 0532 0130 00', 'opening' => '1.234,50', 'limit' => '10', 'purpose' => 'Roof', 'default' => '1'));

        $this->assertSame(array(self::IBAN, 1234.5, '2027-01-01', 'Roof', true, false), array($account->iban, $account->opening, $account->openingDate, $account->purpose, $account->isDefault, $account->isHidden));
        // only cash has a limit
        $this->assertNull($account->limit);
        // an overdraft is possible
        $this->assertSame(-20.0, $this->save(array('opening' => '-20'), $account->uuid)->opening);
        $this->assertCount(1, $this->accounts->getAll());
    }

    public function testCashBox(): void
    {
        $account = $this->save(array('name' => 'Box', 'kind' => CashAccount::CASH, 'iban' => self::IBAN, 'opening' => '', 'limit' => '500'));

        $this->assertSame(array('', 0.0, 500.0), array($account->iban, $account->opening, $account->limit));
        $this->assertRefused('PLG_FINANCE_CASH_NEGATIVE', array('name' => 'Box 2', 'kind' => CashAccount::CASH, 'opening' => '-0,01'));
        $this->assertRefused('PLG_FINANCE_INVALID_AMOUNT', array('name' => 'Box 2', 'kind' => CashAccount::CASH, 'limit' => '0'));
    }

    public function testWrongValues(): void
    {
        $this->save(array());
        $this->assertRefused('PLG_FINANCE_CASH_ACCOUNT_EXISTS', array('name' => 'bank'));
        foreach (array(
            'SYS_FIELD_EMPTY' => array('opening_date' => ''),
            'SYS_FIELD_INVALID_INPUT' => array('kind' => 'gold'),
            'PLG_FINANCE_ACCOUNT_IBAN_INVALID' => array('iban' => 'DE89370400440532013001'),
            'PLG_FINANCE_INVALID_AMOUNT' => array('opening' => '10000000000'),
            'PLG_FINANCE_CASH_DEFAULT_HIDDEN' => array('default' => '1', 'hidden' => '1')
        ) as $id => $values) {
            $this->assertRefused($id, $values + array('name' => 'Other'));
        }
        $this->assertRefused('SYS_FIELD_INVALID_INPUT', array('name' => 'Other', 'opening_date' => '2027-02-30'));
        $this->assertRefused('SYS_FIELD_EMPTY', array('name' => ' '));
        $this->assertCount(1, $this->accounts->getAll());
    }

    public function testOnlyOneAccountGetsTheFees(): void
    {
        $this->save(array('default' => '1'));
        $this->save(array('name' => 'Second', 'default' => '1'));

        $this->assertSame(array('Second' => true, 'Bank' => false), array_column($this->accounts->getAll(), 'isDefault', 'name'));
    }

    public function testRights(): void
    {
        [$youth, $board] = $this->roles;
        // a role that is not offered is ignored, and whoever may book needs no second right
        $account = $this->save(array('bookers' => array((string)$youth, '999999'), 'viewers' => array((string)$youth, (string)$board)));
        $this->assertSame(array($youth => true, $board => false), $account->roles);

        $this->assertSame(array($board => true), $this->save(array('bookers' => array((string)$board)), $account->uuid)->roles);
    }

    public function testOtherOrganizationsAreOutOfReach(): void
    {
        $account = $this->save(array('bookers' => array((string)$this->roles[0])));
        $other = new CashAccountService($this->getDatabase(), 99);

        $this->assertSame(array(), $other->getAll());
        foreach (array(fn () => $other->delete($account->uuid), fn () => $other->save($account->uuid, array('name' => 'X'), $this->roles)) as $action) {
            try {
                $action();
                $this->fail('Not refused');
            } catch (Exception $exception) {
                $this->assertSame('PLG_FINANCE_CASH_ACCOUNT_GONE', $exception->getTranslationId());
            }
        }

        $this->accounts->delete($account->uuid);
        $this->assertSame(array(), $this->accounts->getAll());
        $this->assertSame(0, (int)$this->getDatabase()->queryPrepared('SELECT COUNT(*) FROM ' . CashAccountService::TABLE_ROLES)->fetchColumn());
    }
}
