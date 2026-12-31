<?php
/**
 ***********************************************************************************************
 * Tests of collections with a database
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
use AdmidioPlugin\Finance\Billing\FinancialYear;
use AdmidioPlugin\Finance\Billing\RunEntry;
use AdmidioPlugin\Finance\Billing\StoredFee;
use AdmidioPlugin\Finance\DirectDebit\Account;
use AdmidioPlugin\Finance\DirectDebit\Creditor;
use AdmidioPlugin\Finance\DirectDebit\PlanEntry;
use AdmidioPlugin\Finance\Service\AccountService;
use AdmidioPlugin\Finance\Service\BillingService;
use AdmidioPlugin\Finance\Service\CollectionService;
use AdmidioPlugin\Finance\Service\FeeService;
use AdmidioPlugin\Finance\Mail\MailKind;
use AdmidioPlugin\Finance\Service\MailService;
use AdmidioPlugin\Finance\Service\MemberService;
use AdmidioPlugin\Finance\Service\PaymentRequestService;
use AdmidioPlugin\Finance\Service\PaymentService;
use AdmidioPlugin\Finance\Presenter\ExportPresenter;
use AdmidioPlugin\Finance\Export\Table;
use AdmidioPlugin\Finance\Service\PrenotificationService;
use AdmidioPlugin\Finance\Service\RetentionService;
use AdmidioPlugin\Finance\Service\TariffService;
use AdmidioPlugin\Finance\Service\YearService;
use DateTimeImmutable;
use RuntimeException;

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/PluginTables.php';

/**
 * An invented club that collects its fees. All accounts are published examples.
 */
final class CollectionServiceTest extends AdministratorTestCase
{
    use PluginTables;

    private const IBAN = 'DE89370400440532013000';
    private const OTHER_BANK = 'AT611904300234573201';

    private AdmidioTestFixture $fixture;
    private int $orgId;
    private int $roleId;
    private int $users = 0;
    private int $year;
    /** @var array<int,array<int,string>> The e-mails that would have been sent. */
    private array $mails = array();
    /** @var array<int,string> Addresses that the mail server refuses. */
    private array $refused = array();

    protected function setUp(): void
    {
        parent::setUp();
        $this->year = (int)date('Y');
        $this->fixture = new AdmidioTestFixture($this->getDatabase());
        $this->orgId = (int)$GLOBALS['gCurrentOrgId'];
        $this->roleId = (int)$this->fixture->createAndSaveRole('Member', $this->orgId)['rol_id'];
        $this->fixture->setRoleValidity($this->roleId, true);
        (new TariffService($this->getDatabase(), $this->orgId))->save('', array('ftr_name' => 'Beitrag', 'ftr_rol_id' => (string)$this->roleId, 'ftr_type' => 'fixed', 'ftr_amount' => '48', 'ftr_per' => 'member', 'ftr_period' => '1', 'ftr_group' => ''));
        $this->accounts()->createFields();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $GLOBALS['gProfileFields']->readProfileFields((int)$GLOBALS['gCurrentOrgId']);
    }

    private function accounts(bool $canEdit = true): AccountService
    {
        return new AccountService($this->getDatabase(), $this->orgId, 'M-', $canEdit);
    }

    private function members(): MemberService
    {
        return new MemberService($this->getDatabase(), $this->orgId);
    }

    private function billing(int $orgId = 0): BillingService
    {
        $orgId = $orgId ?: $this->orgId;
        $settings = array('finance_age_key_date' => 'year_end', 'finance_age_key_date_offset' => '0', 'finance_tariff_key_date' => 'year_start', 'finance_payer_relation_type' => '', 'finance_entry_field' => '', 'finance_minimum_amount' => '0', 'finance_maximum_amount' => '', 'finance_round_down' => false);
        $members = new MemberService($this->getDatabase(), $orgId);

        return new BillingService($this->getDatabase(), $orgId, new FeeService(new TariffService($this->getDatabase(), $orgId), $members, $settings), $members, new YearService($this->getDatabase(), $orgId));
    }

    private function payments(int $orgId = 0): PaymentService
    {
        return new PaymentService($this->getDatabase(), $orgId ?: $this->orgId, $this->billing($orgId), new YearService($this->getDatabase(), $orgId ?: $this->orgId));
    }

    private function service(bool $canEdit = true, int $orgId = 0, string $currency = '€'): CollectionService
    {
        return new CollectionService($this->getDatabase(), $orgId ?: $this->orgId, $this->billing($orgId), $this->payments($orgId), $this->accounts($canEdit), $this->members(), new Creditor('TSV Muster', self::IBAN, '', 'DE98ZZZ09999999999'), $currency);
    }

    private function prenotifications(bool $canEdit = true): PrenotificationService
    {
        return new PrenotificationService($this->getDatabase(), $this->service($canEdit), $this->members(), $this->mails());
    }

    private function mails(): MailService
    {
        return new MailService($this->getDatabase(), $this->orgId, $this->members(), 'TSV Muster', function (string ...$mail): void {
            if (in_array($mail[0], $this->refused, true)) {
                throw new RuntimeException('refused');
            }
            $this->mails[] = $mail;
        });
    }

    private function setEmail(int $userId, string $email): void
    {
        $this->getDatabase()->queryPrepared('INSERT INTO ' . TBL_USER_DATA . ' (usd_usr_id, usd_usf_id, usd_value) VALUES (?, ?, ?)', array($userId, $GLOBALS['gProfileFields']->getProperty('EMAIL', 'usf_id'), $email));
    }

    private function member(string $reference = '', string $iban = self::IBAN): int
    {
        ++$this->users;
        $id = (int)$this->fixture->createAndSaveUser('col' . $this->users, 'col' . $this->users . '@example.org', $this->orgId)['usr_id'];
        $this->fixture->assignUserToRolePeriod($id, $this->roleId, '2015-01-01', '9999-12-31');
        foreach (array('FIRST_NAME' => 'Erna', 'LAST_NAME' => 'Muster' . $this->users) as $name => $value) {
            $this->getDatabase()->queryPrepared('INSERT INTO ' . TBL_USER_DATA . ' (usd_usr_id, usd_usf_id, usd_value) VALUES (?, ?, ?)', array($id, $GLOBALS['gProfileFields']->getProperty($name, 'usf_id'), $value));
        }
        if ($reference !== '') {
            $this->change($id, Account::CORRECT, array('iban' => $iban, 'reference' => $reference, 'date' => date('Y-m-d', strtotime('-1 year'))));
        }

        return $id;
    }

    /**
     * @param array<string,string> $values
     */
    private function change(int $userId, string $kind, array $values): void
    {
        $accounts = $this->accounts();
        $account = $accounts->getAccount($userId);
        $accounts->save($this->members()->getUuids(array($userId))[$userId], $values + array(
            'kind' => $kind, 'fingerprint' => AccountService::getFingerprint($account), 'iban' => $account->iban, 'bic' => $account->bic,
            'bank' => $account->bank, 'holder' => $account->holder, 'reference' => $account->reference, 'date' => $account->date
        ));
    }

    private function store(): void
    {
        $this->billing()->save($this->year, $this->billing()->plan($this->year)->getFingerprint());
    }

    private function feeOf(int $userId): StoredFee
    {
        foreach ($this->billing()->getFees($this->year) as $fee) {
            if ($fee->payerId === $userId) {
                return $fee;
            }
        }
        $this->fail('No fee');
    }

    /**
     * @param array<int,string> $skipped
     */
    private function prepare(array $skipped = array()): string
    {
        $due = CollectionService::getDueDate('', DATE_NOW);

        return $this->service()->prepare($this->year, $due, $this->service()->plan($this->year, $due)->getFingerprint(), $skipped);
    }

    private function makeDue(string $uuid, string $date = DATE_NOW): void
    {
        $this->getDatabase()->queryPrepared('UPDATE ' . TABLE_PREFIX . '_finance_collections SET fco_due_date = ? WHERE fco_uuid = ?', array($date, $uuid));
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

    public function testCollectionFromPreparationToPayment(): void
    {
        $ready = $this->member('A1');
        $skipped = $this->member('A2');
        $without = $this->member();
        $wrong = $this->member('A4');
        $this->change($wrong, Account::CORRECT, array('date' => ''));
        $this->store();

        $uuid = $this->prepare(array($this->feeOf($skipped)->uuid));
        $collection = $this->service()->getCollection($uuid);
        $this->assertSame(array(1, 48.0, false), array($collection->count, $collection->total, $collection->isCompleted()));
        $this->assertTrue($this->feeOf($ready)->isReserved);
        foreach (array($skipped, $without, $wrong) as $userId) {
            $this->assertFalse($this->feeOf($userId)->isReserved);
        }
        $file = $this->service()->getFile($collection);
        $this->assertStringContainsString('<MndtId>A1</MndtId>', $file);
        $this->assertStringNotContainsString('<MndtId>A2</MndtId>', $file);
        $this->assertSame($file, $this->service()->getFile($this->service()->getCollection($uuid)));

        $this->assertRefused('PLG_FINANCE_COLLECTION_NOT_DUE', fn () => $this->service()->complete($uuid));
        $this->makeDue($uuid);
        $this->service()->complete($uuid);
        $fee = $this->feeOf($ready);
        $this->assertSame(array(48.0, false, false, DATE_NOW), array($fee->paid, $fee->isOpen(), $fee->isReserved, substr($fee->lastPayment, 0, 10)));

        // nothing happens twice, and the complete accounts are gone
        $this->assertRefused('PLG_FINANCE_COLLECTION_OUTDATED', fn () => $this->service()->complete($uuid));
        $this->assertRefused('PLG_FINANCE_COLLECTION_OUTDATED', fn () => $this->service()->getFile($this->service()->getCollection($uuid)));
        $this->assertSame('3000', $this->service()->getItems($this->service()->getCollection($uuid))[0]->iban);
        $this->assertSame(48.0, $this->feeOf($ready)->paid);
    }

    public function testFeeCannotBeCollectedTwiceOrChanged(): void
    {
        $id = $this->member('A1');
        $this->store();
        $due = CollectionService::getDueDate('', DATE_NOW);
        $old = $this->service()->plan($this->year, $due)->getFingerprint();
        $this->prepare();
        $fee = $this->feeOf($id);

        $this->assertSame(array(), $this->service()->plan($this->year, $due)->entries);
        $this->assertRefused('PLG_FINANCE_COLLECTION_OUTDATED', fn () => $this->service()->prepare($this->year, $due, $old));
        $this->assertRefused('PLG_FINANCE_COLLECTION_EMPTY', fn () => $this->prepare());
        $this->assertRefused('PLG_FINANCE_FEE_RESERVED', fn () => $this->billing()->delete($fee->uuid));
        $this->assertRefused('PLG_FINANCE_FEE_RESERVED', fn () => $this->billing()->reset($fee->uuid));
        $this->assertRefused('PLG_FINANCE_FEE_RESERVED', fn () => $this->billing()->update($fee->uuid, array('amount' => '1', 'text' => 'x', 'reason' => 'x')));
        $this->assertRefused('PLG_FINANCE_PAYMENT_OUTDATED', fn () => $this->payments()->addAll(array($fee->uuid => '4800'), DATE_NOW));

        // a new tariff does not change it either
        $tariff = $this->getDatabase()->queryPrepared('SELECT ftr_uuid FROM ' . TABLE_PREFIX . '_finance_tariffs WHERE ftr_org_id = ?', array($this->orgId))->fetchColumn();
        (new TariffService($this->getDatabase(), $this->orgId))->save((string)$tariff, array('ftr_name' => 'Beitrag', 'ftr_rol_id' => (string)$this->roleId, 'ftr_type' => 'fixed', 'ftr_amount' => '60', 'ftr_per' => 'member', 'ftr_period' => '1', 'ftr_group' => ''));
        $this->assertSame(RunEntry::PAID, $this->billing()->plan($this->year)->entries[$id]->status);
    }

    public function testPurposeMayContainTheNames(): void
    {
        $this->member('N1');
        $this->store();
        $items = function (bool $withNames): array {
            $service = new CollectionService($this->getDatabase(), $this->orgId, $this->billing(), $this->payments(), $this->accounts(), $this->members(), new Creditor('TSV Muster', self::IBAN, '', 'DE98ZZZ09999999999'), '€', $withNames);
            $due = CollectionService::getDueDate('', DATE_NOW);
            $uuid = $service->prepare($this->year, $due, $service->plan($this->year, $due)->getFingerprint());
            $texts = array_map(static fn ($item): string => $item->text, array_values($service->getItems($service->getCollection($uuid))));
            $service->discard($uuid);

            return $texts;
        };

        $this->assertSame(array('Beitrag ' . $this->year), $items(false));
        $this->assertSame(array('Beitrag ' . $this->year . ' Erna Muster1'), $items(true));
    }

    public function testCollectedReferenceIsNotUsedAgain(): void
    {
        $other = $this->member();
        $reference = sprintf('M-%06d', $other);
        $id = $this->member($reference);
        $this->store();
        $this->prepare();
        $this->getDatabase()->queryPrepared('UPDATE ' . TBL_USER_DATA . " SET usd_value = 'X-1' WHERE usd_usr_id = ? AND usd_value = ?", array($id, $reference));

        $this->assertSame($reference . '-2', $this->accounts()->suggestReference($other));
    }

    public function testDiscardedCollectionLeavesNoTrace(): void
    {
        $id = $this->member('A1');
        $this->store();
        $uuid = $this->prepare();
        $this->service()->discard($uuid);
        $this->assertFalse($this->feeOf($id)->isReserved);
        $this->assertSame(array(), $this->service()->getCollections());
        $this->assertSame(0, (int)$this->getDatabase()->query('SELECT COUNT(*) FROM ' . TABLE_PREFIX . '_finance_collection_items')->fetchColumn());

        $next = $this->prepare();
        $this->assertNotSame($uuid, $next);
        $this->makeDue($next);
        $this->service()->complete($next);
        $this->assertRefused('PLG_FINANCE_COLLECTION_OUTDATED', fn () => $this->service()->discard($next));
        $this->assertSame(48.0, $this->feeOf($id)->paid);
    }

    public function testPaymentInTheMeantimeIsVisible(): void
    {
        $id = $this->member('A1');
        $this->store();
        $uuid = $this->prepare();
        $this->payments()->add($this->feeOf($id)->uuid, array('kind' => PaymentService::PAYMENT, 'amount' => '48', 'date' => DATE_NOW, 'note' => '', 'paid' => '0'));
        $this->makeDue($uuid);
        $this->service()->complete($uuid);
        $this->assertSame(-48.0, $this->feeOf($id)->getOpen());
    }

    public function testChangeOfTheAccountIsReportedOnce(): void
    {
        $first = $this->member('A1');
        $second = $this->member('A2');
        $this->change($first, Account::AMEND, array('iban' => self::OTHER_BANK));
        $this->change($second, Account::AMEND, array('iban' => self::OTHER_BANK));
        $this->store();
        $uuid = $this->prepare();
        $this->assertSame(2, substr_count($this->service()->getFile($this->service()->getCollection($uuid)), 'SMNDA'));

        // the second account changes again after the file was created
        $this->change($second, Account::AMEND, array('iban' => self::IBAN));
        $this->makeDue($uuid);
        $this->service()->complete($uuid);
        $this->assertFalse($this->accounts()->getAccount($first)->hasChange());
        $this->assertTrue($this->accounts()->getAccount($second)->hasChange());
        $this->assertSame(self::IBAN, $this->accounts()->getAccount($second)->iban);
    }

    public function testExpiredMandateOnlyStopsThisPerson(): void
    {
        $old = $this->member('A1');
        $this->store();
        $uuid = $this->prepare();
        $this->makeDue($uuid, (new DateTimeImmutable(DATE_NOW))->modify('-4 years')->format('Y-m-d'));
        $this->service()->complete($uuid);
        // the money was given back, so the fee is open again
        $this->payments()->add($this->feeOf($old)->uuid, array('kind' => PaymentService::RETURN, 'amount' => '48', 'date' => DATE_NOW, 'note' => '', 'paid' => '4800'));
        $new = $this->member('A2');
        $this->store();

        $plan = $this->service()->plan($this->year, CollectionService::getDueDate('', DATE_NOW));
        $this->assertSame(array(PlanEntry::LEFT_OUT, array('PLG_FINANCE_COLLECTION_EXPIRED')), array($plan->entries[$this->feeOf($old)->id]->status, $plan->entries[$this->feeOf($old)->id]->issues));
        $this->assertSame(PlanEntry::READY, $plan->entries[$this->feeOf($new)->id]->status);
        $this->assertSame(1, $this->service()->getCollection($this->prepare())->count);
    }

    public function testRightsAndOrganizations(): void
    {
        $this->member('A1');
        $this->store();
        $uuid = $this->prepare();
        $this->assertRefused('SYS_NO_RIGHTS', fn () => $this->service(false)->getCollections());
        foreach (array('getCollection', 'complete', 'discard') as $method) {
            $this->assertRefused('SYS_NO_RIGHTS', fn () => $this->service(false)->$method($uuid));
        }
        $this->assertRefused('SYS_NO_RIGHTS', fn () => $this->service(false)->getFile($this->service()->getCollection($uuid)));
        $this->assertRefused('SYS_NO_RIGHTS', fn () => $this->service(false)->plan($this->year, '2030-01-15'));

        $other = (int)$this->fixture->createAndSaveOrganization('Other club', 'FINC')['org_id'];
        $this->assertSame(array(), $this->service(true, $other)->getCollections());
        $this->assertRefused('PLG_FINANCE_COLLECTION_NOT_FOUND', fn () => $this->service(true, $other)->discard($uuid));
        $this->assertSame(array('PLG_FINANCE_CREDITOR_CURRENCY'), $this->service(currency: 'CHF')->getObstacles());
        $this->assertSame(array(), $this->service()->getObstacles());
    }

    public function testRunningCollectionIsNotDeletedByTheRetentionPeriod(): void
    {
        $this->member('A1');
        $this->store();
        $uuid = $this->prepare();
        $retention = new RetentionService($this->getDatabase(), $this->billing(), 1);
        $this->assertSame(array(), $retention->getExpired($this->year + 5));

        $this->makeDue($uuid);
        $this->service()->complete($uuid);
        $expired = $retention->getExpired($this->year + 5);
        $this->assertCount(1, $expired);
        $retention->delete(RetentionService::getFingerprint($expired), $this->year + 5);
        $this->assertSame(array(), $this->service()->getCollections());
    }

    public function testEverybodyIsInformedOnce(): void
    {
        foreach (array('A1' => 'a1@example.org', 'A2' => 'a2@example.org', 'A3' => '', 'A4' => 'not an address') as $reference => $email) {
            $id = $this->member($reference);
            if ($email !== '') {
                $this->setEmail($id, $email);
            }
        }
        $this->store();
        $uuid = $this->prepare();
        $this->refused = array('a2@example.org');
        $service = $this->prenotifications();

        $this->assertSame(array('sent' => 1, 'failed' => 1), $service->send($uuid));
        $this->assertSame(array('sent' => 0, 'failed' => 0), $service->send($uuid));
        $collection = $this->service()->getCollection($uuid);
        $this->assertSame(array('a1@example.org', 'a2@example.org'), array_values($service->getEmails($this->service()->getItems($collection))));
        $this->assertSame(array('a1@example.org', 'Erna'), array_slice($this->mails[0], 0, 2));
        foreach (array('A1', 'DE98ZZZ09999999999', date_create($collection->dueDate)->format($GLOBALS['gSettingsManager']->getString('system_date')), '48', 'TSV Muster') as $value) {
            $this->assertStringContainsString($value, $this->mails[0][4]);
        }
        $this->assertStringNotContainsString(self::IBAN, $this->mails[0][4]);
        $this->assertDoesNotMatchRegularExpression('/#[a-z_]+#|<br/', $this->mails[0][3] . $this->mails[0][4]);

        $this->refused = array();
        $this->assertSame(array('sent' => 1, 'failed' => 0), $service->send($uuid, true));
        $this->assertSame(array('sent' => 0, 'failed' => 0), $service->send($uuid, true));
        $this->assertCount(2, $this->mails);
        $this->assertSame(array(true, true, false, false), array_map(static fn ($item): bool => $item->notified !== '', $this->service()->getItems($collection)));

        $this->makeDue($uuid);
        $this->assertRefused('PLG_FINANCE_NOTIFY_TOO_LATE', fn () => $service->send($uuid));
        $this->assertRefused('SYS_NO_RIGHTS', fn () => $this->prenotifications(false)->send($uuid));
    }

    public function testSendingStopsIfTheMailServerDoesNotWork(): void
    {
        for ($i = 1; $i <= 5; ++$i) {
            $this->setEmail($this->member('A' . $i), 'a' . $i . '@example.org');
            $this->refused[] = 'a' . $i . '@example.org';
        }
        $this->store();
        $uuid = $this->prepare();
        $this->assertSame(array('sent' => 0, 'failed' => 3), $this->prenotifications()->send($uuid));
        $this->refused = array();
        // no time is left, so nothing is started
        $this->assertSame(array('sent' => 0, 'failed' => 0), $this->prenotifications()->send($uuid, true, -1.0));
        $this->assertSame(array('sent' => 5, 'failed' => 0), $this->prenotifications()->send($uuid, true));
    }

    private function requests(bool $withDirectDebit = true, string $iban = self::IBAN): PaymentRequestService
    {
        return new PaymentRequestService($this->getDatabase(), $this->billing(), $this->members(), $this->mails(), $withDirectDebit ? $this->accounts() : null, new Creditor('TSV Muster', $iban, '', ''));
    }

    /**
     * @return array<int,string> Returns the status by ID of the payer.
     */
    private function statuses(bool $withDirectDebit = true): array
    {
        $statuses = array();
        foreach ($this->requests($withDirectDebit)->getRequests($this->year) as $request) {
            $statuses[$request['fee']->payerId] = $request['status'] . ($request['isFailed'] ? ' failed' : '');
        }

        return $statuses;
    }

    public function testPayersAreAskedByEmail(): void
    {
        $transfer = $this->member();
        $debit = $this->member('A1');
        $noEmail = $this->member();
        $this->getDatabase()->queryPrepared('DELETE FROM ' . TBL_USER_DATA . ' WHERE usd_usr_id = ? AND usd_usf_id = ?', array($noEmail, $GLOBALS['gProfileFields']->getProperty('EMAIL', 'usf_id')));
        $partly = $this->member();
        $paid = $this->member();
        foreach (array($transfer, $debit, $partly, $paid) as $id) {
            $this->getDatabase()->queryPrepared('DELETE FROM ' . TBL_USER_DATA . ' WHERE usd_usr_id = ? AND usd_usf_id = ?', array($id, $GLOBALS['gProfileFields']->getProperty('EMAIL', 'usf_id')));
            $this->setEmail($id, 'pay' . $id . '@example.org');
        }
        $this->store();
        $this->payments()->addAll(array($this->feeOf($paid)->uuid => '4800'), DATE_NOW);
        $this->getDatabase()->queryPrepared('UPDATE ' . BillingService::table() . ' SET ffe_amount = 60 WHERE ffe_id = ?', array($this->feeOf($paid)->id));
        $this->getDatabase()->queryPrepared('UPDATE ' . BillingService::table() . ' SET ffe_is_reserved = true WHERE ffe_id = ?', array($this->feeOf($partly)->id));

        // a fee that is being collected is left out
        $this->assertSame(array($transfer => 'open', $debit => 'debit', $noEmail => 'missing', $paid => 'open'), $this->statuses());
        $this->assertSame('open', $this->statuses(false)[$debit]);

        $since = date('Y-m-d H:i:s');
        $all = array_map(fn (int $id): string => $this->feeOf($id)->uuid, array($transfer, $noEmail, $partly, $paid));
        $this->refused = array('pay' . $transfer . '@example.org');
        $this->assertSame(array('sent' => 1, 'failed' => 1, 'left' => 0), $this->requests()->send($this->year, $all, DATE_NOW, $since));
        $this->assertSame(array($transfer => 'open failed', $debit => 'debit', $noEmail => 'missing', $paid => 'done'), $this->statuses());
        $this->assertSame('pay' . $paid . '@example.org', $this->mails[0][0]);
        $this->assertStringContainsString('12,00', str_replace('.', ',', $this->mails[0][4]));
        $this->assertStringContainsString('DE89 3704 0044 0532 0130 00', $this->mails[0][4]);
        $this->assertStringNotContainsString('#', $this->mails[0][3] . $this->mails[0][4]);

        // neither a second click nor the next part of the same run sends anything again
        $this->refused = array();
        $this->assertSame(array('sent' => 0, 'failed' => 0, 'left' => 0), $this->requests()->send($this->year, $all, DATE_NOW, $since));
        $letters = $this->exports()->createRequestLetters($this->requests(), $this->year);
        $this->assertCount(2, $letters->rows);
        $this->assertContains(self::IBAN, $letters->rows[0]);

        // a page that is opened later can ask again
        $this->getDatabase()->queryPrepared('UPDATE ' . BillingService::table() . " SET ffe_timestamp_requested = '2026-01-02 03:04:05' WHERE ffe_id = ?", array($this->feeOf($paid)->id));
        $this->getDatabase()->queryPrepared('UPDATE ' . BillingService::table() . " SET ffe_timestamp_request_failed = '2026-01-02 03:04:05' WHERE ffe_id = ?", array($this->feeOf($transfer)->id));
        $this->refused = array('pay' . $paid . '@example.org');
        $this->assertSame(array('sent' => 1, 'failed' => 1, 'left' => 0), $this->requests()->send($this->year, $all, DATE_NOW, date('Y-m-d H:i:s')));
        // the earlier date is still known
        $this->assertSame('2026-01-02 03:04:05', $this->feeOf($paid)->requested);
        $this->assertSame(array('done', 'done failed'), array($this->statuses()[$transfer], $this->statuses()[$paid]));
        // no time is left, so nothing is started
        $this->getDatabase()->queryPrepared('UPDATE ' . BillingService::table() . ' SET ffe_timestamp_requested = NULL, ffe_timestamp_request_failed = NULL');
        $this->assertSame(array('sent' => 0, 'failed' => 0, 'left' => 2), $this->requests()->send($this->year, $all, DATE_NOW, date('Y-m-d H:i:s'), -1.0));
    }

    public function testRequestsAreChecked(): void
    {
        $id = $this->member();
        $this->store();
        $uuids = array($this->feeOf($id)->uuid);
        $now = date('Y-m-d H:i:s');
        $this->assertRefused('PLG_FINANCE_CREDITOR_IBAN_INVALID', fn () => $this->requests(true, '')->send($this->year, $uuids, DATE_NOW, $now));
        foreach (array('', 'x', '2026-02-30', '2020-01-01') as $day) {
            $this->assertRefused('PLG_FINANCE_REQUEST_DAY_INVALID', fn () => $this->requests()->send($this->year, $uuids, $day, $now));
        }
        foreach (array('', '9998-01-01 00:00:00') as $since) {
            $this->assertRefused('SYS_INVALID_PAGE_VIEW', fn () => $this->requests()->send($this->year, $uuids, DATE_NOW, $since));
        }
        $this->assertSame(array(), $this->mails);

        $standard = $this->mails()->getText(MailKind::PaymentRequest);
        $this->assertSame(array(array(), array()), array($standard->getMissing(MailKind::PaymentRequest), $standard->getUnknown(MailKind::PaymentRequest)));
        $this->assertRefused('PLG_FINANCE_NOTIFY_TEXT_MISSING', fn () => $this->mails()->saveText(MailKind::PaymentRequest, 'A', '#fee#'));
        $this->mails()->saveText(MailKind::PaymentRequest, 'A', '#fee# #pay_day# #creditor_iban#');
        $this->assertSame('A', $this->mails()->getText(MailKind::PaymentRequest)->subject);
        // the other text is not touched
        $this->assertNotSame('A', $this->mails()->getText(MailKind::Prenotification)->subject);
    }

    private function exports(bool $canEdit = true, int $orgId = 0): ExportPresenter
    {
        return new ExportPresenter($this->billing($orgId), $this->payments($orgId), $this->members(), $this->service($canEdit, $orgId), $this->prenotifications($canEdit));
    }

    public function testLists(): void
    {
        $this->setEmail($this->member('A1'), 'a1@example.org');
        $this->setEmail($this->member('A2'), 'a2@example.org');
        $this->member('A3');
        $this->store();
        $uuid = $this->prepare();
        $this->refused = array('a2@example.org');
        $this->prenotifications()->send($uuid);

        $control = $this->exports()->createCollection($uuid);
        $this->assertSame(array('A1', 'A2', 'A3'), array_column($control->rows, 5));
        $this->assertSame(144.0, array_sum(array_column($control->rows, 1)));
        $this->assertSame(array(date('Y-m-d'), '', ''), array_column($control->rows, 8));
        // who was refused and who has no address needs a letter, without the complete account number
        $letters = $this->exports()->createLetters($uuid);
        $this->assertSame(array('A2', 'A3'), array_column($letters->rows, 10));
        $this->assertSame('Erna', $letters->rows[0][0]);
        $this->assertStringContainsString('••••', $letters->rows[0][9]);
        $this->assertRefused('SYS_NO_RIGHTS', fn () => $this->exports(false)->createCollection($uuid));
        $this->assertRefused('SYS_NO_RIGHTS', fn () => $this->exports(false)->createLetters($uuid));

        $this->makeDue($uuid);
        $this->service()->complete($uuid);
        $fees = $this->exports(false)->createFees($this->year);
        $payments = $this->exports(false)->createPayments($this->year);
        $this->assertSame(array(3, 3), array(count($fees->rows), count($payments->rows)));
        $this->assertSame(array(48.0, 48.0, 0.0), array_slice($fees->rows[0], 3, 3));
        $this->assertSame(array(144.0, $fees->rows[0][6]), array(array_sum(array_column($payments->rows, 5)), $payments->rows[0][0]));
        $this->assertSame(array(), $this->exports(true, 99)->createFees($this->year)->rows);
        $this->assertSame(array(), $this->exports(true, 99)->createPayments($this->year)->rows);
        $this->assertSame(array(), $this->exports()->createPayments($this->year + 1)->rows);
        foreach (array($control, $letters, $fees, $payments) as $table) {
            $this->assertCount(count($table->columns), $table->rows[0]);
            $this->assertStringStartsWith('PK', $table->create(Table::XLSX, 'de', 'd.m.Y'));
        }
    }

    public function testPaymentsOfFeeYearAndFinancialYear(): void
    {
        $id = $this->member('A1');
        $this->store();
        $fee = array_values($this->billing()->getFees($this->year))[0];
        $insert = 'INSERT INTO ' . PaymentService::table() . ' (fpa_uuid, fpa_org_id, fpa_ffe_id, fpa_date, fpa_amount, fpa_note) VALUES (?, ?, ?, ?, ?, ?)';
        foreach (array(array($this->year . '-12-31', 20.0), array($this->year + 1 . '-01-01', 28.0), array($this->year + 1 . '-02-01', -5.0)) as $index => $payment) {
            $this->getDatabase()->queryPrepared($insert, array('00000000-0000-4000-8000-00000000000' . $index, $this->orgId, $fee->id, $payment[0], $payment[1], ''));
        }
        $amounts = fn (int|FinancialYear $year): array => array_column($this->exports()->createPayments($year)->rows, 5);
        $this->assertSame(array(20.0, 28.0, -5.0), $amounts($this->year));
        $this->assertSame(array(), $amounts($this->year + 1));
        $this->assertSame(array(20.0), $amounts(new FinancialYear($this->year)));
        $this->assertSame(array(28.0, -5.0), $amounts(new FinancialYear($this->year + 1)));
        // from February to January
        $this->assertSame(array(20.0, 28.0), $amounts(new FinancialYear($this->year, 2)));
        $this->assertSame(array(-5.0), $amounts(new FinancialYear($this->year + 1, 2)));
        $this->assertStringContainsString($this->year . '-' . ($this->year + 1), $this->exports()->createPayments(new FinancialYear($this->year, 2))->name);
        $this->assertSame($this->year, $this->exports()->createPayments(new FinancialYear($this->year + 1))->rows[0][2]);
        $this->assertSame(array(), $this->exports(true, 99)->createPayments(new FinancialYear($this->year))->rows);

        // with the profile field of Mitgliedsbeitrag the number stands behind the name
        $this->assertNull($this->members()->getMemberNumbers(array($id)));
        $category = $this->getDatabase()->queryPrepared('SELECT usf_cat_id FROM ' . TBL_USER_FIELDS . " WHERE usf_name_intern = 'LAST_NAME'")->fetchColumn();
        $this->getDatabase()->queryPrepared('INSERT INTO ' . TBL_USER_FIELDS . " (usf_uuid, usf_cat_id, usf_type, usf_name_intern, usf_name, usf_sequence) VALUES ('00000000-0000-4000-8000-000000000099', ?, 'TEXT', ?, 'Nr', 99)", array($category, 'MEMBERNUMBER' . $this->orgId));
        $fieldId = $this->getDatabase()->queryPrepared('SELECT usf_id FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = ?', array('MEMBERNUMBER' . $this->orgId))->fetchColumn();
        $this->getDatabase()->queryPrepared('INSERT INTO ' . TBL_USER_DATA . " (usd_usr_id, usd_usf_id, usd_value) VALUES (?, ?, '0042')", array($id, $fieldId));
        $fees = $this->exports()->createFees($this->year);
        $this->assertSame(array('0042', $this->year), array_slice($fees->rows[0], 1, 2));
        $payments = $this->exports()->createPayments(new FinancialYear($this->year));
        $this->assertSame(array('0042', $this->year), array_slice($payments->rows[0], 2, 2));
        $uuid = $this->prepare();
        $this->assertSame('0042', $this->exports()->createCollection($uuid)->rows[0][1]);
        $letters = $this->exports()->createLetters($uuid);
        $this->assertSame('0042', $letters->rows[0][2]);
        foreach (array($fees, $payments, $letters) as $table) {
            $this->assertSame(array_search('0042', $table->rows[0], true), array_search($GLOBALS['gL10n']->get('PLG_FINANCE_FIELD_MEMBERNUMBER'), array_keys($table->columns), true));
            $this->assertCount(count($table->columns), $table->rows[0]);
        }
    }

    public function testTextOfTheOrganization(): void
    {
        $service = $this->prenotifications();
        $standard = $service->getText();
        $this->assertSame(array(array(), array()), array($standard->getMissing(MailKind::Prenotification), $standard->getUnknown(MailKind::Prenotification)));
        $this->assertStringContainsString("\n", $standard->text);

        $text = "Hallo & guten Tag,\r\n#fee# #due_day# #mandate_id# #creditor_id#";
        $service->saveText(' Einzug ', $text);
        $service->saveText('Einzug 2', $text);
        $this->assertSame(array('Einzug 2', str_replace("\r", '', $text)), array($service->getText()->subject, $service->getText()->text));
        $this->assertSame(1, (int)$this->getDatabase()->queryPrepared('SELECT COUNT(*) FROM ' . TBL_TEXTS . ' WHERE txt_name = ?', array(MailKind::Prenotification->value))->fetchColumn());

        $this->assertRefused('PLG_FINANCE_NOTIFY_TEXT_EMPTY', fn () => $service->saveText('', $text));
        $this->assertRefused('PLG_FINANCE_NOTIFY_TEXT_HTML', fn () => $service->saveText('A', 'unter <50 Euro ' . $text));
        $this->assertRefused('PLG_FINANCE_NOTIFY_TEXT_MISSING', fn () => $service->saveText('A', '#fee#'));
        $this->assertRefused('PLG_FINANCE_NOTIFY_TEXT_UNKNOWN', fn () => $service->saveText('A', $text . '#phone#'));
        $this->assertRefused('SYS_NO_RIGHTS', fn () => $this->prenotifications(false)->saveText('A', $text));
        $service->saveText('', '');
        $this->assertSame($standard->text, $service->getText()->text);
    }

    public function testLargeClub(): void
    {
        $fieldId = fn (string $name): int => (int)$this->getDatabase()->queryPrepared('SELECT usf_id FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = ?', array($name))->fetchColumn();
        $fields = array('IBAN' => $fieldId('IBAN'), 'MANDATEID' => $fieldId('MANDATEID' . $this->orgId), 'MANDATEDATE' => $fieldId('MANDATEDATE' . $this->orgId));
        for ($i = 0; $i < 700; ++$i) {
            $id = $this->member();
            foreach (array('IBAN' => self::IBAN, 'MANDATEID' => 'G' . $i, 'MANDATEDATE' => '2025-01-01') as $name => $value) {
                $this->getDatabase()->queryPrepared('INSERT INTO ' . TBL_USER_DATA . ' (usd_usr_id, usd_usf_id, usd_value) VALUES (?, ?, ?)', array($id, $fields[$name], $value));
            }
        }
        $this->store();
        $start = microtime(true);
        $uuid = $this->prepare();
        $collection = $this->service()->getCollection($uuid);
        $file = $this->service()->getFile($collection);
        $prepared = microtime(true) - $start;
        $this->assertSame(array(700, 33600.0), array($collection->count, $collection->total));
        $this->assertStringContainsString('<CtrlSum>33600.00</CtrlSum>', $file);
        $this->assertSame(700, count(array_unique(preg_match_all('~<EndToEndId>([^<]+)~', $file, $match) ? $match[1] : array())));
        $this->getDatabase()->queryPrepared('INSERT INTO ' . TBL_USER_DATA . " (usd_usr_id, usd_usf_id, usd_value) SELECT fci_usr_id, ?, 'club@example.org' FROM " . TABLE_PREFIX . '_finance_collection_items', array($GLOBALS['gProfileFields']->getProperty('EMAIL', 'usf_id')));
        $start = microtime(true);
        $this->assertSame(array('sent' => 700, 'failed' => 0), $this->prenotifications()->send($uuid, false, 60.0));
        fwrite(STDERR, sprintf("700: inform without mail server %.1f s\n", microtime(true) - $start));
        $this->makeDue($uuid);
        $start = microtime(true);
        $this->service()->complete($uuid);
        fwrite(STDERR, sprintf("700: prepare %.1f s, complete %.1f s\n", $prepared, microtime(true) - $start));
        $this->assertSame(0.0, $this->billing()->getYears()[$this->year]['open']);
    }
}
