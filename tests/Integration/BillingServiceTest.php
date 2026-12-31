<?php
/**
 ***********************************************************************************************
 * Stored fees with a database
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
use AdmidioPlugin\Finance\Billing\Analysis;
use AdmidioPlugin\Finance\Billing\RunEntry;
use AdmidioPlugin\Finance\Billing\StoredFee;
use AdmidioPlugin\Finance\Service\BillingService;
use AdmidioPlugin\Finance\Service\FeeService;
use AdmidioPlugin\Finance\Service\MemberService;
use AdmidioPlugin\Finance\Service\PaymentService;
use AdmidioPlugin\Finance\Service\RetentionService;
use AdmidioPlugin\Finance\Service\TariffService;
use AdmidioPlugin\Finance\Service\YearService;

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/PluginTables.php';

/**
 * An invented club whose fees are stored.
 */
final class BillingServiceTest extends DatabaseTestCase
{
    use PluginTables;

    private AdmidioTestFixture $fixture;
    private int $orgId;
    private int $roleId;
    private int $users = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixture = new AdmidioTestFixture($this->getDatabase());
        $this->orgId = (int)$this->fixture->createAndSaveOrganization('Test club', 'FINB')['org_id'];
        $this->roleId = (int)$this->fixture->createAndSaveRole('Member', $this->orgId)['rol_id'];
        $this->fixture->setRoleValidity($this->roleId, true);
        $this->tariff('Mitgliedsbeitrag', '48');
    }

    private function tariff(string $name, string $amount, string $uuid = ''): string
    {
        return (string)$this->tariffs()->save($uuid, array('ftr_name' => $name, 'ftr_rol_id' => (string)$this->roleId, 'ftr_type' => 'fixed', 'ftr_amount' => $amount, 'ftr_per' => 'member', 'ftr_period' => '1', 'ftr_group' => ''))->getValue('ftr_uuid');
    }

    private function tariffs(): TariffService
    {
        return new TariffService($this->getDatabase(), $this->orgId);
    }

    private function service(int $orgId = 0, string $tariffKeyDate = 'year_start'): BillingService
    {
        $members = new MemberService($this->getDatabase(), $orgId ?: $this->orgId);
        $settings = array('finance_age_key_date' => 'year_end', 'finance_age_key_date_offset' => '0', 'finance_tariff_key_date' => $tariffKeyDate, 'finance_payer_relation_type' => '', 'finance_entry_field' => '', 'finance_minimum_amount' => '0', 'finance_maximum_amount' => '', 'finance_round_down' => false);

        return new BillingService($this->getDatabase(), $orgId ?: $this->orgId, new FeeService(new TariffService($this->getDatabase(), $orgId ?: $this->orgId), $members, $settings), $members, new YearService($this->getDatabase(), $orgId ?: $this->orgId));
    }

    private function years(): YearService
    {
        return new YearService($this->getDatabase(), $this->orgId);
    }

    private function payments(int $orgId = 0): PaymentService
    {
        return new PaymentService($this->getDatabase(), $orgId ?: $this->orgId, $this->service($orgId), new YearService($this->getDatabase(), $orgId ?: $this->orgId));
    }

    private function pay(StoredFee $fee, string $amount, string $kind = PaymentService::PAYMENT, string $date = '2026-02-01'): void
    {
        $this->payments()->add($fee->uuid, array('kind' => $kind, 'amount' => $amount, 'date' => $date, 'note' => 'Bar', 'paid' => (string)round($fee->paid * 100)));
    }

    private function user(): int
    {
        ++$this->users;
        $id = (int)$this->fixture->createAndSaveUser('bill' . $this->users, 'bill' . $this->users . '@example.org', $this->orgId)['usr_id'];
        $this->fixture->assignUserToRolePeriod($id, $this->roleId, '2015-01-01', '9999-12-31');

        return $id;
    }

    private function store(int $year = 2026): int
    {
        return $this->service()->save($year, $this->service()->plan($year)->getFingerprint());
    }

    private function feeOf(int $userId, int $year = 2026): ?StoredFee
    {
        foreach ($this->service()->getFees($year) as $fee) {
            if ($fee->payerId === $userId) {
                return $fee;
            }
        }

        return null;
    }

    private function assertRefused(string $message, callable $action): void
    {
        try {
            $action();
        } catch (Exception $e) {
            $this->assertTrue($message === '' || $e->getTranslationId() === $message, $e->getMessage());
            return;
        }
        $this->fail('Not refused: ' . $message);
    }

    /**
     * The fee run stores only the tariff that counts on the key date, and nothing has to be checked first.
     */
    public function testFeeAfterAChangeOfTheRole(): void
    {
        $passive = (int)$this->fixture->createAndSaveRole('Passive', $this->orgId)['rol_id'];
        $this->fixture->setRoleValidity($passive, true);
        $this->tariffs()->save('', array('ftr_name' => 'Passiv', 'ftr_rol_id' => (string)$passive, 'ftr_type' => 'fixed', 'ftr_amount' => '20', 'ftr_per' => 'member', 'ftr_period' => '1', 'ftr_group' => ''));
        $user = (int)$this->fixture->createAndSaveUser('change', 'change@example.org', $this->orgId)['usr_id'];
        $this->fixture->assignUserToRolePeriod($user, $this->roleId, '2015-01-01', '2026-06-30');
        $this->fixture->assignUserToRolePeriod($user, $passive, '2026-07-01', '9999-12-31');

        foreach (array('year_start' => array(48.0, 'Mitgliedsbeitrag'), 'year_end' => array(20.0, 'Passiv')) as $keyDate => [$amount, $tariff]) {
            $service = $this->service(0, $keyDate);
            $plan = $service->plan(2026);
            $this->assertSame(0, $plan->openNotices);
            $service->save(2026, $plan->getFingerprint());
            $fee = $this->feeOf($user);
            $this->assertSame($amount, $fee->amount);
            $this->assertStringContainsString($tariff, $fee->items);
            $this->assertStringNotContainsString($tariff === 'Passiv' ? 'Mitgliedsbeitrag' : 'Passiv', $fee->items);
        }

        // before and after the year of the change there is only one role
        $this->store(2025);
        $this->store(2027);
        $this->assertSame(array(48.0, 20.0), array($this->feeOf($user, 2025)->amount, $this->feeOf($user, 2027)->amount));
    }

    public function testAnalysisOfStoredFees(): void
    {
        [$a, $b] = array($this->user(), $this->user());
        $this->tariffs()->save('', array('ftr_name' => 'Rabatt', 'ftr_rol_id' => (string)$this->roleId, 'ftr_type' => 'percent', 'ftr_amount' => '75', 'ftr_group' => ''));
        $this->store();
        $this->pay($this->feeOf($a), '20');
        $this->service()->update($this->feeOf($b)->uuid, array('amount' => '30', 'text' => 'Beitrag', 'reason' => 'Beschluss'));

        $analysis = Analysis::fromFees($this->service()->getFees(2026), array($a));
        $this->assertEquals(array('payers' => 2, 'openPayers' => 2, 'amount' => 66, 'paid' => 20, 'open' => 46, 'overpaid' => 0), $analysis->total);
        $this->assertEquals(array(36, 30), array($analysis->debit['amount'], $analysis->transfer['amount']));
        $this->assertEquals(array(0, -6), array($analysis->rounding, $analysis->manual));
        $this->assertEquals(72, array_sum(array_column($analysis->tariffs, 'amount')));
        $this->assertSame(array('Mitgliedsbeitrag', 2), array($analysis->tariffs[0]['name'], $analysis->tariffs[0]['count']));
        // another year and another organization have their own sums
        $this->assertSame(0, Analysis::fromFees($this->service()->getFees(2025))->total['payers']);
        $other = (int)$this->fixture->createAndSaveOrganization('Other club', 'FINO')['org_id'];
        $this->assertSame(0, Analysis::fromFees($this->service($other)->getFees(2026))->total['payers']);
    }

    public function testPartialPaymentReturnAndDeletion(): void
    {
        $a = $this->user();
        $this->store();

        $this->pay($this->feeOf($a), '20,50');
        $fee = $this->feeOf($a);
        $this->assertSame(array(20.5, 1, 27.5, '2026-02-01'), array($fee->paid, $fee->payments, $fee->getOpen(), $fee->lastPayment));
        $this->assertSame(27.5, $this->service()->getYears()[2026]['open']);

        $this->pay($fee, '27.50');
        $this->assertFalse($this->feeOf($a)->isOpen());
        $this->pay($this->feeOf($a), '27.50', PaymentService::RETURN, '2026-03-01');
        $this->assertSame(27.5, $this->feeOf($a)->getOpen());

        $list = $this->payments()->getPayments($this->feeOf($a));
        $this->assertSame(array(20.5, 27.5, -27.5), array_column($list, 'amount'));
        $this->assertSame('Bar', $list[0]['note']);
        $this->assertRefused('PLG_FINANCE_FEE_HAS_PAYMENTS', fn () => $this->service()->delete($this->feeOf($a)->uuid));
        $this->assertRefused('PLG_FINANCE_PAYMENT_HAS_RETURN', fn () => $this->payments()->delete($list[1]['uuid']));
        $this->payments()->delete($list[2]['uuid']);
        $this->payments()->delete($list[1]['uuid']);
        $this->payments()->delete($list[0]['uuid']);
        $this->assertSame(0, $this->feeOf($a)->payments);
        $this->assertRefused('PLG_FINANCE_PAYMENT_NOT_FOUND', fn () => $this->payments()->delete($list[0]['uuid']));
        $this->service()->delete($this->feeOf($a)->uuid);
        $this->assertNull($this->feeOf($a));
    }

    public function testWrongPaymentsAreRefused(): void
    {
        $a = $this->user();
        $this->store();
        $fee = $this->feeOf($a);

        $this->assertRefused('PLG_FINANCE_PAYMENT_NOT_POSITIVE', fn () => $this->pay($fee, '0'));
        $this->assertRefused('PLG_FINANCE_PAYMENT_NOT_POSITIVE', fn () => $this->pay($fee, '-5'));
        $this->assertRefused('PLG_FINANCE_INVALID_AMOUNT', fn () => $this->pay($fee, 'abc'));
        $this->assertRefused('PLG_FINANCE_INVALID_SELECTION', fn () => $this->pay($fee, '5', 'gift'));
        $this->assertRefused('PLG_FINANCE_RETURN_TOO_HIGH', fn () => $this->pay($fee, '5', PaymentService::RETURN));
        foreach (array('', '2026-02-30', '9999-01-01', '01.02.2026') as $date) {
            $this->assertRefused('PLG_FINANCE_PAYMENT_DATE_INVALID', fn () => $this->pay($fee, '5', PaymentService::PAYMENT, $date));
        }
        $this->pay($fee, '48');
        // the same form sent twice
        $this->assertRefused('PLG_FINANCE_PAYMENT_OUTDATED', fn () => $this->pay($fee, '48'));
        $this->assertSame(48.0, $this->feeOf($a)->paid);
    }

    public function testSeveralFeesArePaidTogetherOrNotAtAll(): void
    {
        $a = $this->user();
        $b = $this->user();
        $this->store();
        $selection = array($this->feeOf($a)->uuid => '4800', $this->feeOf($b)->uuid => '4800');

        $this->assertRefused('PLG_FINANCE_PAYMENT_NOTHING_SELECTED', fn () => $this->payments()->addAll(array(), '2026-02-01'));
        $this->assertRefused('PLG_FINANCE_PAYMENT_OUTDATED', fn () => $this->payments()->addAll(array_merge($selection, array($this->feeOf($b)->uuid => '4700')), '2026-02-01'));
        $this->assertSame(0, $this->feeOf($a)->payments);
        $this->assertSame(2, $this->payments()->addAll($selection, '2026-02-01'));
        $this->assertFalse($this->feeOf($b)->isOpen());
        $this->assertRefused('PLG_FINANCE_PAYMENT_OUTDATED', fn () => $this->payments()->addAll($selection, '2026-02-01'));
    }

    public function testRunKeepsPaidFees(): void
    {
        $a = $this->user();
        $b = $this->user();
        $this->store();
        $this->pay($this->feeOf($a), '10');
        $this->getDatabase()->queryPrepared('UPDATE ' . TABLE_PREFIX . '_finance_tariffs SET ftr_amount = 60 WHERE ftr_org_id = ?', array($this->orgId));

        $this->assertSame(1, $this->store());
        $this->assertSame(48.0, $this->feeOf($a)->amount);
        $this->assertSame(60.0, $this->feeOf($b)->amount);
        // changing it by hand is still possible
        $this->service()->update($this->feeOf($a)->uuid, array('amount' => '5', 'text' => 'Beitrag', 'reason' => 'Beschluss'));
        $this->assertSame(-5.0, $this->feeOf($a)->getOpen());
    }

    public function testClosedYearIsProtected(): void
    {
        $a = $this->user();
        $this->store();
        $this->pay($this->feeOf($a), '10');
        $payment = $this->payments()->getPayments($this->feeOf($a))[0]['uuid'];
        $this->user();
        $this->years()->close(2026);
        $uuid = $this->feeOf($a)->uuid;

        foreach (array(
            fn () => $this->years()->close(2026),
            fn () => $this->store(),
            fn () => $this->service()->update($uuid, array('amount' => '5', 'text' => 'Beitrag', 'reason' => 'Beschluss')),
            fn () => $this->service()->reset($uuid),
            fn () => $this->service()->delete($uuid),
            fn () => $this->payments()->delete($payment)
        ) as $action) {
            $this->assertRefused('PLG_FINANCE_YEAR_IS_CLOSED', $action);
        }
        $this->pay($this->feeOf($a), '38');
        $this->assertFalse($this->feeOf($a)->isOpen());
        $this->assertSame(2, $this->store(2025));

        $this->assertRefused('SYS_FIELD_EMPTY', fn () => $this->years()->open(2026, '  '));
        $this->assertTrue($this->years()->isClosed(2026));
        $this->years()->open(2026, 'Fehler im Tarif');
        $this->assertFalse($this->years()->isClosed(2026));
        $this->assertSame(array(false, true), array_column($this->years()->getHistory(2026), 'closed'));
        $this->assertSame('Fehler im Tarif', $this->years()->getHistory(2026)[0]['reason']);
        $this->assertSame(1, $this->store());
    }

    public function testRetentionPeriod(): void
    {
        $a = $this->user();
        $b = $this->user();
        $this->store(2020);
        $this->store(2021);
        $this->pay($this->feeOf($a, 2020), '48', PaymentService::PAYMENT, '2020-05-01');
        $this->pay($this->feeOf($b, 2020), '48', PaymentService::PAYMENT, '2021-01-15');
        $this->years()->close(2020);
        $retention = new RetentionService($this->getDatabase(), $this->service(), 5);

        // the period of 2020 ends with 31.12.2025
        $this->assertSame(array(), $retention->getExpired(2025));
        $expired = $retention->getExpired(2026);
        $this->assertSame(array($a), array_values(array_map(static fn (StoredFee $fee): ?int => $fee->payerId, $expired)));
        $this->assertCount(4, $retention->getExpired(2027));
        $this->assertSame(array(), (new RetentionService($this->getDatabase(), $this->service(), 0))->getExpired(2099));

        $this->assertRefused('PLG_FINANCE_RETENTION_OUTDATED', fn () => $retention->delete('wrong', 2026));
        $this->assertRefused('PLG_FINANCE_RETENTION_OUTDATED', fn () => $retention->delete(RetentionService::getFingerprint(array()), 2025));
        $this->assertSame(1, $retention->delete(RetentionService::getFingerprint($expired), 2026));
        $this->assertNull($this->feeOf($a, 2020));
        $this->assertNotNull($this->feeOf($b, 2020));
        $this->assertSame(1, (int)$this->getDatabase()->queryPrepared('SELECT COUNT(*) FROM ' . PaymentService::table() . ' WHERE fpa_org_id = ?', array($this->orgId))->fetchColumn());
    }

    public function testPaymentsOfAnotherOrganizationAreHidden(): void
    {
        $a = $this->user();
        $this->store();
        $this->pay($this->feeOf($a), '10');
        $this->years()->close(2026);
        $payment = $this->payments()->getPayments($this->feeOf($a))[0]['uuid'];
        $other = (int)$this->fixture->createAndSaveOrganization('Other club', 'FINO')['org_id'];

        $this->assertRefused('PLG_FINANCE_PAYMENT_NOT_FOUND', fn () => $this->payments($other)->delete($payment));
        $this->assertRefused('PLG_FINANCE_FEE_NOT_FOUND', fn () => $this->payments($other)->addAll(array($this->feeOf($a)->uuid => '3800'), '2026-02-01'));
        $this->assertFalse((new YearService($this->getDatabase(), $other))->isClosed(2026));
    }

    public function testRunCanBeRepeated(): void
    {
        $a = $this->user();
        $this->user();

        $this->assertSame(2, $this->store());
        $this->assertSame(48.0, $this->feeOf($a)->amount);
        $this->assertSame('Mitgliedsbeitrag 2026', $this->feeOf($a)->text);
        $this->assertFalse($this->service()->plan(2026)->canBeSaved());
        $this->assertCount(2, $this->service()->plan(2026)->getEntries(RunEntry::SAME));

        $this->user();
        $this->assertSame(1, $this->store());
        $this->assertCount(3, $this->service()->getFees(2026));
        $this->assertSame(array(), $this->service()->getFees(2025));
        $this->assertSame(3, $this->store(2025));
        $this->assertSame(array(2026 => array('count' => 3, 'total' => 144.0, 'open' => 144.0), 2025 => array('count' => 3, 'total' => 144.0, 'open' => 144.0)), $this->service()->getYears());
    }

    public function testManualFeeSurvivesARunAndCanBeReset(): void
    {
        $a = $this->user();
        $b = $this->user();
        $this->store();
        $uuid = $this->feeOf($a)->uuid;
        $this->service()->update($uuid, array('amount' => '12,50', 'text' => 'Ermäßigt <b> "2026"', 'reason' => 'Beschluss'));
        $fee = $this->feeOf($a);
        $this->assertSame(array(12.5, 48.0, 'Ermäßigt <b> "2026"', true, 'Beschluss'), array($fee->amount, $fee->calculated, $fee->text, $fee->isManual, $fee->reason));

        $this->changeTariff('60');
        $this->assertSame(1, $this->store());
        $this->assertSame(array(12.5, 60.0), array($this->feeOf($a)->amount, $this->feeOf($a)->calculated));
        $this->assertSame(60.0, $this->feeOf($b)->amount);

        $this->service()->reset($uuid);
        $fee = $this->feeOf($a);
        $this->assertSame(array(60.0, 'Mitgliedsbeitrag 2026', false, ''), array($fee->amount, $fee->text, $fee->isManual, $fee->reason));
        $this->assertFalse($this->service()->plan(2026)->canBeSaved());
    }

    public function testNothingIsStoredIfSomethingChangedInTheMeantime(): void
    {
        $this->user();
        $shown = $this->service()->plan(2026)->getFingerprint();
        $this->user();
        $this->assertRefused('PLG_FINANCE_RUN_OUTDATED', fn () => $this->service()->save(2026, $shown));
        $this->assertSame(array(), $this->service()->getFees(2026));

        // the same form sent twice
        $shown = $this->service()->plan(2026)->getFingerprint();
        $this->assertSame(2, $this->service()->save(2026, $shown));
        $this->assertRefused('PLG_FINANCE_RUN_OUTDATED', fn () => $this->service()->save(2026, $shown));
        $this->assertCount(2, $this->service()->getFees(2026));
    }

    public function testFeeStaysWhenTheMemberIsNotChargedAnyMore(): void
    {
        $a = $this->user();
        $this->store();
        $this->getDatabase()->queryPrepared('UPDATE ' . TBL_MEMBERS . ' SET mem_end = ? WHERE mem_usr_id = ?', array('2025-12-31', $a));

        $this->assertCount(1, $this->service()->plan(2026)->getEntries(RunEntry::GONE));
        $this->assertNotNull($this->feeOf($a));
        $this->service()->delete($this->feeOf($a)->uuid);
        $this->assertNull($this->feeOf($a));
    }

    public function testFeeStaysWhenThePersonIsDeleted(): void
    {
        $a = $this->user();
        $this->store();
        $this->getDatabase()->queryPrepared('UPDATE ' . TABLE_PREFIX . '_finance_fees SET ffe_name = ? WHERE ffe_usr_id = ?', array('Muster, Mia', $a));
        $this->getDatabase()->queryPrepared('DELETE FROM ' . TBL_MEMBERS . ' WHERE mem_usr_id = ?', array($a));
        $this->getDatabase()->queryPrepared('DELETE FROM ' . TBL_USER_DATA . ' WHERE usd_usr_id = ?', array($a));
        $this->getDatabase()->queryPrepared('DELETE FROM ' . TBL_USERS . ' WHERE usr_id = ?', array($a));

        $fees = $this->service()->getFees(2026);
        $this->assertCount(1, $fees);
        $this->assertNull(reset($fees)->payerId);
        $this->assertSame('Muster, Mia', reset($fees)->name);
        $this->assertSame(array(), $this->service()->plan(2026)->entries);
    }

    public function testInvalidValuesAndOtherOrganizationsAreRefused(): void
    {
        $a = $this->user();
        $this->store();
        $uuid = $this->feeOf($a)->uuid;
        $valid = array('amount' => '10', 'text' => 'Text', 'reason' => 'Grund');
        foreach (array(array('amount' => '-1'), array('amount' => '1.234'), array('amount' => ''), array('text' => ' '), array('reason' => ''), array('text' => str_repeat('x', 141)), array('reason' => str_repeat('x', 251)), array('amount' => array('1'))) as $wrong) {
            $this->assertRefused('', fn () => $this->service()->update($uuid, $wrong + $valid));
        }
        $other = (int)$this->fixture->createAndSaveOrganization('Other club', 'FINO')['org_id'];
        foreach (array(fn () => $this->service($other)->update($uuid, $valid), fn () => $this->service($other)->reset($uuid), fn () => $this->service($other)->delete($uuid), fn () => $this->service()->getFee('')) as $action) {
            $this->assertRefused('PLG_FINANCE_FEE_NOT_FOUND', $action);
        }
        $this->assertSame(48.0, $this->feeOf($a)->amount);
        $this->assertFalse($this->feeOf($a)->isManual);
        $this->service()->update($uuid, array('amount' => '0') + $valid);
        $this->assertSame(0.0, $this->feeOf($a)->amount);
    }

    public function testLargeClub(): void
    {
        for ($i = 0; $i < 700; ++$i) {
            $this->user();
        }
        $begin = microtime(true);
        $this->assertSame(700, $this->store());
        $first = microtime(true) - $begin;
        $this->changeTariff('50');
        $begin = microtime(true);
        $this->assertSame(700, $this->store());
        fwrite(STDERR, sprintf("\n700 fees: create %.2f s, change %.2f s\n", $first, microtime(true) - $begin));
        $this->assertSame(35000.0, $this->service()->getYears()[2026]['total']);
    }

    private function changeTariff(string $amount): void
    {
        $rows = $this->tariffs()->getRows();
        $this->tariff('Mitgliedsbeitrag', $amount, (string)reset($rows)['ftr_uuid']);
    }
}
