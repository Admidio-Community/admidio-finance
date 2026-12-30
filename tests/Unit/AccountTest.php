<?php
/**
 ***********************************************************************************************
 * Tests of accounts and mandates
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\DirectDebit\Account;
use AdmidioPlugin\Finance\DirectDebit\Iban;
use AdmidioPlugin\Finance\DirectDebit\MandateReference;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * All numbers are published examples or made of them.
 */
final class AccountTest extends TestCase
{
    private const TODAY = '2026-12-28';
    private const IBAN = 'DE89370400440532013000';
    private const SAME_BANK = 'DE62370400440532013001';
    private const OTHER_BANK = 'AT611904300234573201';

    /**
     * @return array<string,array{string,bool}>
     */
    public static function ibans(): array
    {
        return array(
            'Germany' => array(self::IBAN, true),
            'Austria' => array(self::OTHER_BANK, true),
            'United Kingdom' => array('GB82WEST12345698765432', true),
            'France with a letter at the end' => array('FR1420041010050500013M02606', true),
            'Norway, the shortest' => array('NO9386011117947', true),
            'spaces and small letters' => array('de89 3704 0044 0532 0130 00', true),
            'two digits exchanged' => array('DE89370400440532010300', false),
            'one digit missing' => array('DE8937040044053201300', false),
            'wrong check digits' => array('DE88370400440532013000', false),
            'no number' => array('unknown', false),
            'empty' => array('', false)
        );
    }

    /**
     * @dataProvider ibans
     */
    public function testIban(string $iban, bool $isValid): void
    {
        $this->assertSame($isValid, Iban::isValid(Iban::normalize($iban)));
    }

    public function testMaskHidesTheNumber(): void
    {
        $this->assertSame('DE •••• 3000', Iban::mask(self::IBAN));
        $this->assertSame('•••', Iban::mask('123'));
        $this->assertSame('', Iban::mask(''));
        $this->assertSame('DE89 3704 0044 0532 0130 00', Iban::format(self::IBAN));
    }

    public function testBic(): void
    {
        $this->assertTrue(Iban::isValidBic('COBADEFF'));
        $this->assertTrue(Iban::isValidBic('COBADEFFXXX'));
        $this->assertFalse(Iban::isValidBic('COBADEFFX'));
    }

    public function testCompleteAccountHasNoIssues(): void
    {
        $this->assertSame(array(), $this->account()->getIssues(self::TODAY));
    }

    public function testIssues(): void
    {
        $this->assertTrue((new Account())->isEmpty());
        $this->assertSame(array(Account::IBAN_MISSING, Account::REFERENCE_MISSING, Account::DATE_MISSING), (new Account())->getIssues(self::TODAY));
        $this->assertSame(array(Account::IBAN_INVALID, Account::BIC_INVALID, Account::REFERENCE_INVALID, Account::DATE_INVALID), (new Account('DE00', 'X', '', '', 'M_1', '2026-02-30'))->getIssues(self::TODAY));
        $this->assertSame(array(Account::DATE_INVALID), $this->account(date: '2026-12-29')->getIssues(self::TODAY));
        $this->assertSame(array(Account::BIC_MISSING), $this->account('CH9300762011623852957')->getIssues(self::TODAY));
        // Brazil has a correct number but no SEPA direct debit
        $this->assertSame(array(Account::IBAN_NOT_SEPA), $this->account('BR1800360305000010009795493C1')->getIssues(self::TODAY));
    }

    public function testCorrectionKeepsWhatTheBankKnows(): void
    {
        $old = $this->account()->change(Account::AMEND, $this->account(self::SAME_BANK), self::TODAY);
        $new = $old->change(Account::CORRECT, new Account(self::SAME_BANK, '', '', 'Muster', 'M-1', '2025-01-01'), self::TODAY);

        $this->assertSame('Muster', $new->holder);
        $this->assertSame(self::IBAN, $new->originalIban);
    }

    public function testCorrectionMayLeaveValuesOut(): void
    {
        $this->assertSame(self::IBAN, (new Account())->change(Account::CORRECT, new Account(self::IBAN), self::TODAY)->iban);
        $this->assertTrue($this->account()->change(Account::CORRECT, new Account(), self::TODAY)->isEmpty());
        $this->assertRefused('ACCOUNT_IBAN_INVALID', new Account(), Account::CORRECT, new Account('DE00'));
    }

    public function testNewAccountAtTheSameBank(): void
    {
        $new = $this->account()->change(Account::AMEND, $this->account(self::SAME_BANK), self::TODAY);

        $this->assertSame(array(self::SAME_BANK, self::IBAN, '', ''), array($new->iban, $new->originalIban, $new->originalBank, $new->originalReference));
        $this->assertTrue($new->hasChange());
        $this->assertFalse($new->change(Account::AMEND, $this->account(), self::TODAY)->hasChange());
    }

    public function testNewAccountAtAnotherBank(): void
    {
        $old = new Account(self::IBAN, 'COBADEFFXXX', 'Example Bank', '', 'M-1', '2025-01-01');
        // somebody forgets to change the BIC and the bank
        $new = $old->change(Account::AMEND, new Account(self::OTHER_BANK, 'COBADEFFXXX', 'Example Bank', '', 'M-1', '2025-01-01'), self::TODAY);

        $this->assertSame(array('', '', '', Account::NEW_BANK), array($new->bic, $new->bank, $new->originalIban, $new->originalBank));
    }

    public function testSecondChangeKeepsTheFirstOriginal(): void
    {
        $first = $this->account()->change(Account::AMEND, $this->account(self::SAME_BANK, 'M-2'), self::TODAY);
        $second = $first->change(Account::AMEND, $this->account(self::OTHER_BANK, 'M-3'), self::TODAY);

        $this->assertSame(array('M-1', '', Account::NEW_BANK), array($second->originalReference, $second->originalIban, $second->originalBank));
    }

    public function testNewMandateForgetsTheOldOne(): void
    {
        $old = $this->account()->change(Account::AMEND, $this->account(self::OTHER_BANK, 'M-2'), self::TODAY);
        $new = $old->change(Account::RENEW, $this->account(self::OTHER_BANK, 'M-3', '2026-12-01'), self::TODAY);

        $this->assertFalse($new->hasChange());
        $this->assertSame('2026-12-01', $new->date);
        $this->assertRefused('ACCOUNT_RENEW_REFERENCE', $old, Account::RENEW, $this->account(self::OTHER_BANK, 'm-1'));
        $this->assertRefused('ACCOUNT_DATE_MISSING', $old, Account::RENEW, $this->account(self::OTHER_BANK, 'M-3', ''));
    }

    public function testImpossibleChanges(): void
    {
        $this->assertRefused('ACCOUNT_AMEND_SAME', $this->account(), Account::AMEND, $this->account());
        $this->assertRefused('ACCOUNT_AMEND_DATE', $this->account(), Account::AMEND, $this->account(self::SAME_BANK, 'M-1', '2026-01-01'));
        $this->assertRefused('ACCOUNT_AMEND_INCOMPLETE', new Account(self::IBAN), Account::AMEND, $this->account());
        $this->assertRefused('INVALID_SELECTION', $this->account(), 'other', $this->account(self::SAME_BANK));
    }

    public function testReferences(): void
    {
        $this->assertSame('M-000012', MandateReference::next('M-', 12, array('', ''), array()));
        $this->assertSame('M-000012-2', MandateReference::next('M-', 12, array('M-000012'), array('M-000012' => 1)));
        // the first reference is free again, but it was used before
        $this->assertSame('M-000012-4', MandateReference::next('M-', 12, array('M-000012-3'), array('M-000012-3' => 1)));
        $this->assertSame('M-000012-2', MandateReference::next('M-', 12, array(), array('M-000012' => 1)));
        // the member number is used if the banks accept it
        $this->assertSame('M-A-17', MandateReference::next('M-', 12, array(), array(), 'A-17'));
        $this->assertSame('M-17-2', MandateReference::next('M-', 12, array('M-17'), array('M-17' => 1), '17'));
        $this->assertSame('M-17-2', MandateReference::next('M-', 12, array(), array('M-17' => 1), '17'));
        $this->assertSame('M-000012', MandateReference::next('M-', 12, array(), array(), 'Ä 17'));
        $this->assertSame('M-000012', MandateReference::next('M-', 12, array(), array(), str_repeat('1', 33)));
        $this->assertTrue(MandateReference::isValid(str_repeat('A', 35)));
        foreach (array('', str_repeat('A', 36), 'Ä1', ' M1', '/M1', 'M//1', "M1\n") as $reference) {
            $this->assertFalse(MandateReference::isValid($reference), $reference);
        }
        $this->expectException(InvalidArgumentException::class);
        MandateReference::next('Müller', 12, array(), array());
    }

    private function account(string $iban = self::IBAN, string $reference = 'M-1', string $date = '2025-01-01'): Account
    {
        return new Account($iban, '', '', '', $reference, $date);
    }

    private function assertRefused(string $message, Account $old, string $kind, Account $new): void
    {
        try {
            $old->change($kind, $new, self::TODAY);
        } catch (InvalidArgumentException $exception) {
            $this->assertSame($message, $exception->getMessage());
            return;
        }
        $this->fail($message . ' was expected');
    }
}
