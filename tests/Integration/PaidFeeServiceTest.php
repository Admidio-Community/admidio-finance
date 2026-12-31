<?php
/**
 ***********************************************************************************************
 * Takeover of paid fees with a database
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
use AdmidioPlugin\Finance\Billing\StoredFee;
use AdmidioPlugin\Finance\Migration\PaidFee;
use AdmidioPlugin\Finance\Service\BillingService;
use AdmidioPlugin\Finance\Service\ComparisonService;
use AdmidioPlugin\Finance\Service\FeeService;
use AdmidioPlugin\Finance\Service\MemberService;
use AdmidioPlugin\Finance\Service\PaidFeeService;
use AdmidioPlugin\Finance\Service\PaymentService;
use AdmidioPlugin\Finance\Service\TariffService;
use AdmidioPlugin\Finance\Service\YearService;

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/PluginTables.php';

/**
 * An invented club whose fees are stored in both plugins.
 */
final class PaidFeeServiceTest extends DatabaseTestCase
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
        $this->orgId = (int)$this->fixture->createAndSaveOrganization('Test club', 'FINP')['org_id'];
        $this->roleId = (int)$this->fixture->createAndSaveRole('Member', $this->orgId)['rol_id'];
        $this->fixture->setRoleValidity($this->roleId, true);
        $this->tariffs()->save('', array('ftr_name' => 'Mitgliedsbeitrag', 'ftr_rol_id' => (string)$this->roleId, 'ftr_type' => 'fixed', 'ftr_amount' => '48', 'ftr_per' => 'member', 'ftr_period' => '1', 'ftr_group' => ''));
    }

    private function tariffs(): TariffService
    {
        return new TariffService($this->getDatabase(), $this->orgId);
    }

    private function billing(): BillingService
    {
        $settings = array('finance_age_key_date' => 'year_end', 'finance_age_key_date_offset' => '0', 'finance_tariff_key_date' => 'year_start', 'finance_payer_relation_type' => '', 'finance_entry_field' => '', 'finance_minimum_amount' => '0', 'finance_maximum_amount' => '', 'finance_round_down' => false);
        $members = new MemberService($this->getDatabase(), $this->orgId);

        return new BillingService($this->getDatabase(), $this->orgId, new FeeService($this->tariffs(), $members, $settings), $members, $this->years());
    }

    private function years(): YearService
    {
        return new YearService($this->getDatabase(), $this->orgId);
    }

    private function payments(): PaymentService
    {
        return new PaymentService($this->getDatabase(), $this->orgId, $this->billing(), $this->years());
    }

    private function service(): PaidFeeService
    {
        $db = $this->getDatabase();

        return new PaidFeeService($db, $this->orgId, new ComparisonService($db, $this->orgId), $this->billing(), $this->payments(), new MemberService($db, $this->orgId), '');
    }

    private function field(string $name): void
    {
        $db = $this->getDatabase();
        $category = $db->queryPrepared('SELECT MIN(cat_id) FROM ' . TBL_CATEGORIES . ' WHERE cat_type = ? AND cat_org_id IS NULL', array('USF'))->fetchColumn();
        $db->queryPrepared(
            'INSERT INTO ' . TBL_USER_FIELDS . ' (usf_cat_id, usf_uuid, usf_type, usf_name_intern, usf_name, usf_sequence) VALUES (?, ?, ?, ?, ?, ?)',
            array($category, sprintf('77777777-7777-4777-8777-%012d', strlen($name)), 'TEXT', $name . $this->orgId, $name, 99)
        );
    }

    private function user(string $amount = '', string $date = ''): int
    {
        ++$this->users;
        $id = (int)$this->fixture->createAndSaveUser('paid' . $this->users, 'paid' . $this->users . '@example.org', $this->orgId)['usr_id'];
        $this->fixture->assignUserToRolePeriod($id, $this->roleId, '2015-01-01', '9999-12-31');
        foreach (array('FEE' => $amount, 'PAID' => $date) as $field => $value) {
            if ($value !== '') {
                $this->getDatabase()->queryPrepared(
                    'INSERT INTO ' . TBL_USER_DATA . ' (usd_usr_id, usd_usf_id, usd_value) SELECT ?, usf_id, ? FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = ?',
                    array($id, $value, $field . $this->orgId)
                );
            }
        }

        return $id;
    }

    private function store(): void
    {
        $this->billing()->save(2026, $this->billing()->plan(2026)->getFingerprint());
    }

    private function feeOf(int $userId): StoredFee
    {
        foreach ($this->billing()->getFees(2026) as $fee) {
            if ($fee->payerId === $userId) {
                return $fee;
            }
        }
        $this->fail('No fee');
    }

    private function assertRefused(string $message, callable $action): void
    {
        try {
            $action();
        } catch (Exception $e) {
            $this->assertSame($message, $e->getTranslationId());
            return;
        }
        $this->fail('Not refused: ' . $message);
    }

    /**
     * @return array<int,string> Returns the fingerprints of a group by payer.
     */
    private function selection(string $status): array
    {
        return array_map(static fn (PaidFee $row): string => $row->getFingerprint(), array_filter($this->service()->plan(2026)['rows'], static fn (PaidFee $row): bool => $row->status === $status));
    }

    public function testFieldsAreRequired(): void
    {
        $this->assertNull($this->service()->plan(2026));
        $this->field('FEE');
        $this->assertNull($this->service()->plan(2026));
        $this->field('PAID');
        $this->user('48', '2026-03-01');
        $plan = $this->service()->plan(2026);
        $this->assertSame(array(0, 0, 1), array($plan['fees'], $plan['unpaid'], count($plan['rows'])));
    }

    public function testTransferAndUndo(): void
    {
        $this->field('FEE');
        $this->field('PAID');
        $exact = $this->user('48,00', '2026-03-01');
        $less = $this->user('40', '2026-04-01');
        $open = $this->user('48');
        $broken = $this->user('48', '01.03.2026');
        $this->store();

        $plan = $this->service()->plan(2026);
        $this->assertSame(array(4, 1), array($plan['fees'], $plan['unpaid']));
        $this->assertEquals(array($exact => PaidFee::READY, $less => PaidFee::CHECK, $broken => PaidFee::BLOCKED), array_map(static fn (PaidFee $row): string => $row->status, $plan['rows']));

        $selection = $this->selection(PaidFee::READY);
        $this->assertRefused('PLG_FINANCE_PAYMENT_NOTHING_SELECTED', fn () => $this->service()->transfer(2026, array()));
        $this->assertRefused('PLG_FINANCE_PAID_CHANGED', fn () => $this->service()->transfer(2026, $selection + array($less => 'old')));
        $this->assertRefused('PLG_FINANCE_PAID_CHANGED', fn () => $this->service()->transfer(2026, $this->selection(PaidFee::BLOCKED)));
        $this->assertSame(0, $this->feeOf($exact)->payments);

        $this->assertSame(1, $this->service()->transfer(2026, $selection));
        $fee = $this->feeOf($exact);
        $this->assertSame(array(48.0, '2026-03-01', false), array($fee->paid, $fee->lastPayment, $fee->isOpen()));
        // the same form is sent twice
        $this->assertRefused('PLG_FINANCE_PAID_CHANGED', fn () => $this->service()->transfer(2026, $selection));

        $this->assertSame(1, $this->service()->transfer(2026, $this->selection(PaidFee::CHECK)));
        $this->assertSame(8.0, $this->feeOf($less)->getOpen());
        $this->assertSame(48.0, $this->feeOf($open)->getOpen());

        $runs = $this->payments()->getRuns();
        $this->assertSame(array(array(1, 2026), array(1, 2026)), array_map(static fn (array $run): array => array($run['count'], $run['year']), $runs));
        // a payment that was recorded by hand stays
        $this->payments()->add($this->feeOf($less)->uuid, array('kind' => 'payment', 'amount' => '8', 'date' => '2026-05-01', 'note' => '', 'paid' => '4000'));
        $this->assertSame(1, $this->payments()->undo($runs[0]['run']));
        $this->assertSame(array(8.0, 48.0), array($this->feeOf($less)->paid, $this->feeOf($exact)->paid));
        $this->assertCount(1, $this->payments()->getRuns());

        // the profile fields stay as they are
        $this->assertCount(3, $this->service()->plan(2026)['rows']);
    }

    public function testUndoIsRefused(): void
    {
        $this->field('FEE');
        $this->field('PAID');
        $user = $this->user('48', '2026-03-01');
        $this->store();
        $this->service()->transfer(2026, $this->selection(PaidFee::READY));
        $run = $this->payments()->getRuns()[0]['run'];

        $this->years()->close(2026);
        $this->assertRefused('PLG_FINANCE_YEAR_IS_CLOSED', fn () => $this->payments()->undo($run));
        $this->years()->open(2026, 'Test');

        $this->payments()->add($this->feeOf($user)->uuid, array('kind' => 'return', 'amount' => '48', 'date' => '2026-04-01', 'note' => '', 'paid' => '4800'));
        $this->assertRefused('PLG_FINANCE_PAID_HAS_RETURN', fn () => $this->payments()->undo($run));
        $this->assertSame(2, $this->feeOf($user)->payments);
    }

    public function testClubWith700Members(): void
    {
        $this->field('FEE');
        $this->field('PAID');
        for ($i = 0; $i < 700; ++$i) {
            $this->user('48', '2026-03-01');
        }
        $this->store();

        $start = microtime(true);
        $selection = $this->selection(PaidFee::READY);
        $planning = microtime(true) - $start;
        $this->assertCount(700, $selection);
        $start = microtime(true);
        $this->assertSame(700, $this->service()->transfer(2026, $selection));
        $saving = microtime(true) - $start;
        $start = microtime(true);
        $this->assertSame(700, $this->payments()->undo($this->payments()->getRuns()[0]['run']));
        $undoing = microtime(true) - $start;

        fwrite(STDERR, sprintf("\n700 members: planning %.2f s, saving %.2f s, undoing %.2f s\n", $planning, $saving, $undoing));
        $this->assertLessThan(5, $planning);
        $this->assertLessThan(25, $saving);
        $this->assertLessThan(5, $undoing);
    }
}
