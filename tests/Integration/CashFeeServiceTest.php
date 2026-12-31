<?php
/**
 ***********************************************************************************************
 * Payments of fees in the cash book with a database
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Integration;

use Admidio\Infrastructure\Exception;
use Admidio\Tests\Support\AdministratorTestCase;
use AdmidioPlugin\Finance\Billing\StoredFee;
use AdmidioPlugin\Finance\CashBook\CashAccount;
use AdmidioPlugin\Finance\CashBook\CashEntry;
use AdmidioPlugin\Finance\CashBook\CashLabel;
use AdmidioPlugin\Finance\CashBook\Movement;
use AdmidioPlugin\Finance\DirectDebit\Account;
use AdmidioPlugin\Finance\Service\AccountService;
use AdmidioPlugin\Finance\Service\AssociationService;
use AdmidioPlugin\Finance\Service\BillingService;
use AdmidioPlugin\Finance\Service\CashAccountService;
use AdmidioPlugin\Finance\Service\CashEntryService;
use AdmidioPlugin\Finance\Service\CashFeeService;
use AdmidioPlugin\Finance\Service\CashLabelService;
use AdmidioPlugin\Finance\Service\CashMatchService;
use AdmidioPlugin\Finance\Service\CashReceiptService;
use AdmidioPlugin\Finance\Service\CashRuleService;
use AdmidioPlugin\Finance\Service\CashStatementService;
use AdmidioPlugin\Finance\Service\CollectionService;
use AdmidioPlugin\Finance\Service\FeeService;
use AdmidioPlugin\Finance\Service\MemberService;
use AdmidioPlugin\Finance\Service\PaymentService;
use AdmidioPlugin\Finance\Service\TariffService;
use AdmidioPlugin\Finance\Service\YearService;

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/PluginTables.php';

/**
 * Money that was paid for a fee is counted exactly once.
 */
final class CashFeeServiceTest extends AdministratorTestCase
{
    use PluginTables;

    private int $orgId;
    private int $year;
    private int $number = 0;
    private int $day = 0;
    private CashAccountService $accounts;
    private CashLabelService $labels;
    private AssociationService $associations;
    private BillingService $billing;
    private PaymentService $payments;
    private CashEntryService $entries;
    private CashFeeService $fees;

    protected function setUp(): void
    {
        parent::setUp();
        $db = $this->getDatabase();
        $this->orgId = (int)$GLOBALS['gCurrentOrgId'];
        $this->year = (int)substr(DATE_NOW, 0, 4) - 1;
        $this->accounts = new CashAccountService($db, $this->orgId);
        $this->labels = new CashLabelService($db, $this->orgId);
        $this->associations = new AssociationService($db, $this->orgId);
        $members = new MemberService($db, $this->orgId);
        $years = new YearService($db, $this->orgId);
        $settings = array('finance_age_key_date' => 'year_end', 'finance_age_key_date_offset' => '0', 'finance_tariff_key_date' => 'year_start', 'finance_payer_relation_type' => '', 'finance_entry_field' => '', 'finance_minimum_amount' => '0', 'finance_maximum_amount' => '', 'finance_round_down' => false);
        $this->billing = new BillingService($db, $this->orgId, new FeeService(new TariffService($db, $this->orgId), $members, $settings), $members, $years);
        $this->payments = new PaymentService($db, $this->orgId, $this->billing, $years);
        $this->accounts->save('', array('name' => 'Bank', 'kind' => CashAccount::BANK, 'opening' => '0', 'opening_date' => $this->year . '-01-01', 'default' => '1'), array());
        $this->labels->save('', CashLabel::CATEGORY, array('name' => 'Fees', 'kind' => 'income'));
        $this->labels->save('', CashLabel::CATEGORY, array('name' => 'Passed on', 'kind' => CashLabel::TRANSIT));
        $this->associations->save('', array('name' => 'League', 'collected' => '1'));
        $this->createServices(true);
    }

    private function createServices(bool $canBook, bool $isFinalAtOnce = true): void
    {
        $db = $this->getDatabase();
        $rights = array_fill_keys(array_keys($this->accounts->getAll()), $canBook);
        $this->entries = new CashEntryService($db, $this->accounts, $this->labels, new CashReceiptService($db, ADMIDIO_PATH . FOLDER_DATA . '/finance_test_unused'), $rights, 1, $isFinalAtOnce, 'Tina Test');
        $this->fees = new CashFeeService($db, $this->billing, $this->payments, $this->entries, $this->accounts, $this->labels, $this->associations);
    }

    private function setUpCategories(): void
    {
        $values = array('category' => $this->label('Fees'));
        foreach ($this->associations->getAll() as $association) {
            $values['association_' . $association->id] = $this->label('Passed on');
        }
        $this->fees->saveSetup($values);
    }

    private function label(string $name): string
    {
        return array_column($this->labels->getAll(), 'uuid', 'name')[$name];
    }

    private function bank(): CashAccount
    {
        return array_values($this->accounts->getAll())[0];
    }

    /**
     * Store a fee with a share for the association.
     */
    private function fee(string $amount = '100', string $share = '40'): StoredFee
    {
        $uuid = sprintf('0a0a0a0a-1111-4222-8333-%012d', ++$this->number);
        $items = array(array('tariff' => 'Member', 'person' => 1, 'amount' => (string)((float)$amount - (float)$share)));
        if ((float)$share > 0) {
            $items[] = array('association' => 'League', 'tariff' => 'League Member', 'person' => 1, 'amount' => $share);
        }
        $this->getDatabase()->queryPrepared('INSERT INTO ' . TABLE_PREFIX . '_finance_fees (ffe_uuid, ffe_org_id, ffe_name, ffe_year, ffe_amount, ffe_calculated, ffe_text, ffe_items) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', array($uuid, $this->orgId, 'Payer ' . $this->number, $this->year, $amount, $amount, 'Fee', json_encode($items)));

        return $this->billing->getFee($uuid);
    }

    private function pay(StoredFee $fee, string $amount, string $kind = PaymentService::PAYMENT, bool $isBooked = true, string $day = '02-01'): void
    {
        $fee = $this->billing->getFee($fee->uuid);
        $this->fees->add($fee->uuid, array('kind' => $kind, 'amount' => $amount, 'date' => $this->year . '-' . $day, 'note' => '', 'paid' => (string)round($fee->paid * 100), 'account' => $isBooked ? $this->bank()->uuid : ''));
    }

    /**
     * @return array<int,CashEntry>
     */
    private function getEntries(): array
    {
        $entries = array_values($this->entries->getEntries($this->year . '-01-01', DATE_NOW));
        usort($entries, static fn (CashEntry $a, CashEntry $b): int => $a->id <=> $b->id);

        return $entries;
    }

    /**
     * @return array<string,int> Cents by category.
     */
    private function getSums(): array
    {
        $names = array_map(static fn (CashLabel $label): string => $label->name, $this->labels->getAll());
        $sums = array();
        foreach ($this->getEntries() as $entry) {
            foreach ($entry->lines as $line) {
                $sums[$names[$line->category]] = ($sums[$names[$line->category]] ?? 0) + $line->cents;
            }
        }
        ksort($sums);

        return array_filter($sums);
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

    public function testCategoriesHaveToBeSelectedFirst(): void
    {
        $this->assertFalse($this->fees->isReady());
        $this->assertRefused('SYS_FIELD_EMPTY', fn () => $this->fees->saveSetup(array('category' => $this->label('Fees'))));
        $this->setUpCategories();
        $this->assertTrue($this->fees->isReady());

        $this->labels->save('', CashLabel::CENTER, array('name' => 'Club', 'kind' => 'ideal'));
        $this->assertFalse($this->fees->isReady());
        $this->createServices(false);
        $this->assertSame(array(), $this->fees->getAccounts());
    }

    public function testPartialPaymentsGoToTheAssociationFirst(): void
    {
        $this->setUpCategories();
        $fee = $this->fee();
        $this->pay($fee, '30');
        $this->assertSame(array('Passed on' => 3000), $this->getSums());
        $this->pay($fee, '50');
        $this->assertSame(array('Fees' => 4000, 'Passed on' => 4000), $this->getSums());
        // the club gives back its own part first
        $this->pay($fee, '60', PaymentService::RETURN);
        $this->assertSame(array('Passed on' => 2000), $this->getSums());
        $this->pay($fee, '90');
        $this->assertSame(array('Fees' => 7000, 'Passed on' => 4000), $this->getSums());

        $this->assertSame(11000, $this->entries->getBalance($this->bank()));
        $this->assertSame(array(), $this->fees->getUnbooked());
        $this->assertSame(array(), $this->entries->check($this->year)['problems']);
    }

    public function testCollectionIsBookedOnceAndAReturnTakesItBack(): void
    {
        $this->setUpCategories();
        [$a, $b] = array($this->fee(), $this->fee('60', '0'));
        $this->getDatabase()->startTransaction();
        $this->payments->addCollected(array($a->id => 100.0, $b->id => 60.0), $this->year . '-03-01', 'Direct debit');
        $this->getDatabase()->endTransaction();
        $waiting = array_keys($this->fees->getUnbooked());
        $this->assertCount(2, $waiting);

        $this->assertCount(1, $this->fees->book($waiting, $this->bank()->uuid, $this->year . '-03-03', true));
        [$entry] = $this->getEntries();
        $this->assertSame(array(2, $this->year . '-03-03', 16000), array($entry->payments, $entry->date, $this->entries->getBalance($this->bank())));
        $this->assertSame(array('Fees' => 12000, 'Passed on' => 4000), $this->getSums());
        $this->assertRefused('PLG_FINANCE_CASH_FEES_OUTDATED', fn () => $this->fees->book($waiting, $this->bank()->uuid, '', true));

        $this->pay($a, '100', PaymentService::RETURN, true, '03-10');
        $this->assertSame(array('Fees' => 6000), $this->getSums());
        $this->assertSame(6000, $this->entries->getBalance($this->bank()));
    }

    public function testBookedPaymentIsOnlyTakenBackWithTheEntry(): void
    {
        $this->setUpCategories();
        $fee = $this->fee();
        $this->pay($fee, '100');
        [$entry] = $this->getEntries();
        [$payment] = $this->payments->getPayments($fee);
        $this->assertSame($entry->uuid, $payment['entry']);
        $this->assertRefused('PLG_FINANCE_PAYMENT_BOOKED', fn () => $this->payments->delete($payment['uuid']));

        $this->entries->cancel($entry->uuid, 'Wrong account', true);
        $this->assertSame(0, $this->entries->getBalance($this->bank()));
        $this->assertCount(2, $this->getEntries(), 'no draft');
        $this->assertSame(array($payment['uuid']), array_keys($this->fees->getUnbooked()));
        $this->payments->delete($payment['uuid']);
        $this->assertSame(array(), $this->fees->getUnbooked());
        $this->assertSame(array(), $this->entries->check($this->year)['problems']);
    }

    public function testOldAndSkippedPaymentsAreNotBooked(): void
    {
        $this->setUpCategories();
        $fee = $this->fee();
        $this->payments->add($fee->uuid, array('kind' => PaymentService::PAYMENT, 'amount' => '30', 'date' => ($this->year - 1) . '-12-31', 'note' => '', 'paid' => '0'));
        $this->assertSame(array(), $this->fees->getUnbooked());
        $this->pay($fee, '20', PaymentService::PAYMENT, false);
        $this->fees->skip(array_keys($this->fees->getUnbooked()));
        $this->assertSame(array(), $this->fees->getUnbooked());
        $this->assertSame(array(), $this->getEntries());

        // both have already paid the share of the association
        $this->pay($fee, '50');
        $this->assertSame(array('Fees' => 5000), $this->getSums());
    }

    public function testSeveralPaymentsAreBookedOneByOne(): void
    {
        // entries can be changed until the month is closed, but not these
        $this->createServices(true, false);
        $this->setUpCategories();
        [$a, $b] = array($this->fee(), $this->fee('60', '0'));
        $this->assertSame(2, $this->fees->addAll(array($a->uuid => '10000', $b->uuid => '6000'), $this->year . '-04-01', $this->bank()->uuid));
        $entries = $this->getEntries();
        $this->assertSame(array('Payer 1', 'Payer 2'), array_column($entries, 'partner'));
        $this->assertSame(array(false, false), array_map(static fn (CashEntry $entry): bool => $entry->lacksReceipt(), $entries));
        $this->assertRefused('PLG_FINANCE_BOOKING_CONNECTED', fn () => $this->entries->save($entries[0]->uuid, array('account' => $this->bank()->uuid, 'date' => $this->year . '-04-01', 'direction' => 'in', 'amount' => '5', 'purpose' => 'x', 'line_category_1' => $this->label('Fees'))));
    }

    public function testBookingNeedsTheRight(): void
    {
        $this->setUpCategories();
        $this->pay($this->fee(), '10', PaymentService::PAYMENT, false);
        $this->createServices(false);
        $this->assertRefused('SYS_NO_RIGHTS', fn () => $this->fees->book(array_keys($this->fees->getUnbooked()), $this->bank()->uuid, '', false));
    }

    /**
     * Put a movement on a statement of the bank.
     */
    private function movement(int $cents, string $partner = '', string $purpose = '', string $iban = '', string $reference = '', string $mandate = ''): Movement
    {
        $path = (string)tempnam(sys_get_temp_dir(), 'fin');
        file_put_contents($path, "Datum;Name;IBAN;Zweck;Kundenreferenz;Mandatsreferenz;Betrag\n" . implode(';', array($this->year . '-05-0' . ++$this->day, $partner, $iban, $purpose, $reference, $mandate, number_format($cents / 100, 2, ',', ''))));
        try {
            $this->statements()->import($path, $this->bank()->uuid);
        } finally {
            unlink($path);
        }
        $open = $this->statements()->getOpen();

        return end($open);
    }

    private function statements(): CashStatementService
    {
        return new CashStatementService($this->getDatabase(), $this->accounts, $this->entries, new CashRuleService($this->getDatabase(), $this->orgId, $this->labels));
    }

    private function matching(): CashMatchService
    {
        return new CashMatchService($this->getDatabase(), $this->orgId, $this->statements(), $this->fees, $this->billing, new AccountService($this->getDatabase(), $this->orgId, 'M-', true));
    }

    public function testMovementIsAssignedToAFee(): void
    {
        $this->setUpCategories();
        [$first, $second] = array($this->fee(), $this->fee('60', '0'));
        $movement = $this->movement(6000, 'Bank', 'Fee of payer 2 and more');
        $this->assertSame(array($second->uuid), array_column($this->matching()->suggest($movement), 'uuid'));
        $this->assertSame(array(), $this->matching()->suggest($this->movement(100, 'Payer 21')));
        $this->assertSame(6000, $this->matching()->getAmount($movement, $first));

        $this->assertRefused('PLG_FINANCE_MATCH_TOO_HIGH', fn () => $this->matching()->book($movement->uuid, array('fee' => $first->uuid, 'amount' => '60,01')));
        $this->assertRefused('PLG_FINANCE_MATCH_TOO_HIGH', fn () => $this->matching()->book($movement->uuid, array('fee' => $first->uuid, 'amount' => '0')));
        $this->assertRefused('PLG_FINANCE_MATCH_REST', fn () => $this->matching()->book($movement->uuid, array('fee' => $first->uuid, 'amount' => '50')));
        $this->matching()->book($movement->uuid, array('fee' => $first->uuid, 'amount' => '60'));
        $this->assertSame(array('Fees' => 2000, 'Passed on' => 4000), $this->getSums());
        $this->assertSame(array(60.0, 1), array($this->billing->getFee($first->uuid)->paid, $this->billing->getFee($first->uuid)->payments));
        $this->assertRefused('PLG_FINANCE_BOOKING_CHANGED', fn () => $this->matching()->book($movement->uuid, array('fee' => $first->uuid, 'amount' => '60')));

        // too much money: the rest is a donation, and a fee that is paid is not offered again
        $this->labels->save('', CashLabel::CATEGORY, array('name' => 'Donations', 'kind' => 'income'));
        $movement = $this->movement(5000, 'Payer 1');
        $this->assertSame(4000, $this->matching()->getAmount($movement, $this->matching()->suggest($movement)[0]));
        $this->matching()->book($movement->uuid, array('fee' => $first->uuid, 'amount' => '40', 'category' => $this->label('Donations')));
        $this->assertSame(array('Donations' => 1000, 'Fees' => 6000, 'Passed on' => 4000), $this->getSums());
        $this->assertSame(array($second->uuid), array_column($this->matching()->getChoices($movement), 'uuid'));
        $this->assertSame(array(), $this->entries->check($this->year)['problems']);
    }

    public function testAccountAndMandateAreRecognized(): void
    {
        $this->setUpCategories();
        $accounts = new AccountService($this->getDatabase(), $this->orgId, 'M-', true);
        $accounts->createFields();
        $userId = (int)$GLOBALS['gCurrentUserId'];
        $uuid = (string)$this->getDatabase()->queryPrepared('SELECT usr_uuid FROM ' . TBL_USERS . ' WHERE usr_id = ?', array($userId))->fetchColumn();
        $accounts->save($uuid, array('kind' => Account::CORRECT, 'fingerprint' => AccountService::getFingerprint($accounts->getAccount($userId)), 'iban' => 'DE89370400440532013000', 'bic' => '', 'bank' => '', 'holder' => '', 'reference' => 'M-77', 'date' => '2020-01-01'));
        [$other, $fee] = array($this->fee(), $this->fee());
        $this->getDatabase()->queryPrepared('UPDATE ' . BillingService::table() . ' SET ffe_usr_id = ? WHERE ffe_id = ?', array($userId, $fee->id));
        // the account counts more than a name in the text
        $this->assertSame(array($fee->uuid, $other->uuid), array_column($this->matching()->suggest($this->movement(10000, 'Payer 1', '', 'DE89 3704 0044 0532 0130 00')), 'uuid'));
        $this->pay($fee, '100', PaymentService::PAYMENT, true, '04-01');
        $this->assertSame(array($fee->uuid), array_column($this->matching()->suggest($this->movement(-10500, '', '', '', '', 'm-77')), 'uuid'));
        $GLOBALS['gProfileFields']->readProfileFields($this->orgId);
    }

    public function testCollectionAndReturnOnTheStatement(): void
    {
        $this->setUpCategories();
        $db = $this->getDatabase();
        [$a, $b] = array($this->fee(), $this->fee('60', '0'));
        $db->queryPrepared('INSERT INTO ' . CollectionService::table() . ' (fco_uuid, fco_org_id, fco_year, fco_due_date, fco_creditor_name, fco_creditor_iban, fco_creditor_id) VALUES (?, ?, ?, ?, ?, ?, ?)', array('abcdef01-2345-4678-8abc-def012345678', $this->orgId, $this->year, $this->year . '-05-01', 'Club', 'x', 'x'));
        $db->queryPrepared('INSERT INTO ' . CollectionService::itemTable() . ' (fci_fco_id, fci_ffe_id, fci_amount, fci_name, fci_iban, fci_reference, fci_mandate_date) SELECT fco_id, ?, 60, ?, ?, ?, fco_due_date FROM ' . CollectionService::table(), array($b->id, 'x', 'x', 'x'));
        $item = (int)$db->query('SELECT MAX(fci_id) FROM ' . CollectionService::itemTable())->fetchColumn();
        $this->payments->addCollected(array($a->id => 100.0, $b->id => 60.0), $this->year . '-05-01', 'Direct debit');

        $movement = $this->movement(16000, 'Bank');
        [$group] = $this->matching()->getPayments($movement);
        $this->assertSame(array(2, 'Direct debit'), array(count($group['uuids']), $group['name']));
        $this->matching()->bookPayments($movement->uuid, $group['uuids']);
        $this->assertSame(array(), $this->fees->getUnbooked());
        $this->assertSame(array(1, 16000), array(count($this->getEntries()), $this->entries->getBalance($this->bank())));

        // the bank takes back one direct debit and adds its charge
        $this->labels->save('', CashLabel::CATEGORY, array('name' => 'Charges', 'kind' => 'expense'));
        $this->assertSame(array(), $this->matching()->suggest($this->movement(-6100, '', '', '', 'ffffff0123454678 8abc-' . $item)));
        $movement = $this->movement(-6350, 'Bank', 'Return', '', 'ABCDEF01234546788ABC-' . $item);
        [$fee] = $this->matching()->suggest($movement);
        $this->assertSame(array($b->uuid, 6000), array($fee->uuid, $this->matching()->getAmount($movement, $fee)));
        $this->matching()->book($movement->uuid, array('fee' => $fee->uuid, 'amount' => '60', 'category' => $this->label('Charges')));
        $this->assertSame(array('Charges' => -350, 'Fees' => 6000, 'Passed on' => 4000), $this->getSums());
        $this->assertSame(0.0, $this->billing->getFee($b->uuid)->paid);
        $this->assertSame(array(), $this->entries->check($this->year)['problems']);
    }
}
