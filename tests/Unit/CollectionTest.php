<?php
/**
 ***********************************************************************************************
 * Tests of collections by direct debit
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\Billing\StoredFee;
use AdmidioPlugin\Finance\DirectDebit\Account;
use AdmidioPlugin\Finance\DirectDebit\BankingDays;
use AdmidioPlugin\Finance\DirectDebit\Collection;
use AdmidioPlugin\Finance\DirectDebit\CollectionItem;
use AdmidioPlugin\Finance\DirectDebit\CollectionPlan;
use AdmidioPlugin\Finance\DirectDebit\Creditor;
use AdmidioPlugin\Finance\DirectDebit\Debtor;
use AdmidioPlugin\Finance\DirectDebit\PlanEntry;
use AdmidioPlugin\Finance\DirectDebit\SepaFile;
use AdmidioPlugin\Finance\DirectDebit\SepaText;
use AdmidioPlugin\Finance\Service\CollectionService;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * All numbers are published examples, all people are invented.
 */
final class CollectionTest extends TestCase
{
    private const IBAN = 'DE89370400440532013000';
    private const SWISS = 'CH9300762011623852957';
    private const CREDITOR_ID = 'DE98ZZZ09999999999';
    private const DUE = '2027-01-15';

    /**
     * @param array<string,string> $last
     * @param array<string,int> $references
     */
    private static function entry(Account $account, ?Debtor $debtor = null, array $last = array(), array $references = array(), string $due = self::DUE, ?StoredFee $fee = null): ?PlanEntry
    {
        $plan = CollectionPlan::create(array(7 => $fee ?? self::fee()), array(1 => $account), array(1 => $debtor ?? new Debtor('Erna Muster')), $references, $last, $due, '2026-12-28');

        return $plan->entries[7] ?? null;
    }

    private static function fee(float $paid = 0.0, bool $isReserved = false, ?int $payerId = 1): StoredFee
    {
        return new StoredFee(7, 'uuid-7', $payerId, 'Muster, Erna', 2026, 48.0, 48.0, 'Beitrag 2026', '[]', false, '', $paid, $paid > 0 ? 1 : 0, '', $isReserved);
    }

    private static function account(string $date = '2025-05-01', string $iban = self::IBAN, string $bic = ''): Account
    {
        return new Account($iban, $bic, '', '', 'M-1', $date);
    }

    /**
     * @return array<string,array{0:string,1:bool}>
     */
    public static function days(): array
    {
        return array(
            'Friday' => array('2027-01-15', true), 'Saturday' => array('2027-01-16', false), 'Sunday' => array('2027-01-17', false),
            'New Year' => array('2027-01-01', false), 'Good Friday 2027' => array('2027-03-26', false), 'Easter Monday 2027' => array('2027-03-29', false),
            'after Easter 2027' => array('2027-03-30', true), 'Good Friday 2024' => array('2024-03-29', false), 'Good Friday 2038' => array('2038-04-23', false),
            'Easter Monday 2000' => array('2000-04-24', false), 'Labour Day' => array('2028-05-01', false), 'Christmas' => array('2028-12-25', false),
            'second day of Christmas' => array('2028-12-26', false), 'Christmas Eve' => array('2027-12-24', true), 'German holiday only' => array('2028-10-03', true)
        );
    }

    /**
     * @dataProvider days
     */
    public function testBankingDays(string $day, bool $expected): void
    {
        $this->assertSame($expected, BankingDays::isBankingDay(new DateTimeImmutable($day)));
    }

    public function testDueDate(): void
    {
        $today = '2026-12-28';
        $this->assertSame('2027-01-11', CollectionService::getDueDate('', $today));
        $this->assertSame('2027-01-15', CollectionService::getDueDate('2027-01-15', $today));
        $this->assertSame('2027-01-18', CollectionService::getDueDate('2027-01-16', $today));
        $this->assertSame('2026-12-29', CollectionService::getDueDate('2026-12-28', $today));
        $this->assertSame('2026-12-29', CollectionService::getDueDate('2020-01-01', $today));
        $this->assertSame('2027-01-11', CollectionService::getDueDate('2027-02-30', $today));
        $this->assertSame('2027-01-11', CollectionService::getDueDate('2099-01-01', $today));
        $this->assertSame('2027-01-04', CollectionService::getDueDate('', '2026-12-18'));
    }

    public function testCreditor(): void
    {
        $this->assertSame(array(), (new Creditor('TSV Müster & Söhne', 'de89 3704 0044 0532 0130 00', '', 'de98 zzz0 9999 9999 99'))->getIssues());
        // the business code does not count
        $this->assertTrue(Creditor::isValidId('DE98ABC09999999999'));
        $this->assertFalse(Creditor::isValidId('DE97ZZZ09999999999'));
        $this->assertFalse(Creditor::isValidId('DE98ZZZ0999999999'));
        $this->assertSame(array('PLG_FINANCE_CREDITOR_NAME_MISSING', 'PLG_FINANCE_CREDITOR_IBAN_INVALID', 'PLG_FINANCE_CREDITOR_ID_INVALID'), (new Creditor('', '', '', ''))->getIssues());
        $this->assertSame(array('PLG_FINANCE_CREDITOR_BIC_INVALID'), (new Creditor('TSV', self::SWISS, '', self::CREDITOR_ID))->getIssues());
    }

    public function testTextsOnlyHaveAllowedCharacters(): void
    {
        $this->assertSame('Joerg Strasse + Co. (e.V.)', SepaText::clean("  Jörg\tStraße & Co. (e.V.) ", 70));
        $this->assertSame('Lukasz Dvorak', SepaText::clean('Łukasz Dvořák', 70));
        $this->assertSame('a b', SepaText::clean('a<"*;_€>b', 70));
        $this->assertSame('', SepaText::clean('Анна', 70));
        $this->assertSame('ab', SepaText::clean('ab cd', 3));
    }

    public function testReadyFeeIsCollected(): void
    {
        $entry = self::entry(self::account());
        $this->assertSame(PlanEntry::READY, $entry->status);
        $this->assertSame(array(), $entry->issues);
        $this->assertNull(self::entry(self::account(), fee: self::fee(48.0)));
        $this->assertNull(self::entry(self::account(), fee: self::fee(0.0, true)));
        $this->assertSame(PlanEntry::READY, self::entry(self::account(), fee: self::fee(10.0))->status);
    }

    public function testPeopleWithProblemsAreLeftOut(): void
    {
        $issues = static fn (?PlanEntry $entry): array => array($entry->status, $entry->issues);
        $this->assertSame(array(PlanEntry::NO_ACCOUNT, array()), $issues(self::entry(new Account())));
        $this->assertSame(array(PlanEntry::LEFT_OUT, array('PLG_FINANCE_COLLECTION_NO_PERSON')), $issues(self::entry(self::account(), fee: self::fee(payerId: null))));
        $this->assertSame(array(PlanEntry::LEFT_OUT, array('PLG_FINANCE_ACCOUNT_DATE_MISSING')), $issues(self::entry(self::account(''))));
        $this->assertSame(array(PlanEntry::LEFT_OUT, array('PLG_FINANCE_ACCOUNT_REFERENCE_USED')), $issues(self::entry(self::account(), references: array('M-1' => 2))));
        $this->assertSame(array(PlanEntry::LEFT_OUT, array('PLG_FINANCE_COLLECTION_NAME_MISSING')), $issues(self::entry(self::account(), new Debtor('Анна'))));
        $this->assertSame(array(PlanEntry::LEFT_OUT, array('PLG_FINANCE_COLLECTION_ORIGINAL_INVALID')), $issues(self::entry(new Account(self::IBAN, '', '', '', 'M-1', '2025-05-01', 'A&B'))));
        $swiss = self::account('2025-05-01', self::SWISS, 'POFICHBEXXX');
        $this->assertSame(array(PlanEntry::LEFT_OUT, array('PLG_FINANCE_COLLECTION_ADDRESS_MISSING')), $issues(self::entry($swiss)));
        $this->assertSame(PlanEntry::READY, self::entry($swiss, new Debtor('Urs Muster', '', '', 'Bern', 'CHE'))->status);
    }

    /**
     * @return array<string,array{0:string,1:string,2:string,3:string,4:array<int,string>}> Signature, last collection, due date, status, issues
     */
    public static function mandates(): array
    {
        $expired = array('PLG_FINANCE_COLLECTION_EXPIRED');
        $unknown = array('PLG_FINANCE_COLLECTION_LAST_UNKNOWN');

        return array(
            'exactly 36 months' => array('2015-01-01', '2024-01-15', '2027-01-15', PlanEntry::READY, array()),
            'one day more' => array('2015-01-01', '2024-01-14', '2027-01-15', PlanEntry::LEFT_OUT, $expired),
            'leap day' => array('2015-01-01', '2024-02-29', '2027-03-01', PlanEntry::READY, array()),
            'after the leap day' => array('2015-01-01', '2024-02-29', '2027-03-02', PlanEntry::LEFT_OUT, $expired),
            'never collected, young' => array('2024-01-15', '', '2027-01-15', PlanEntry::READY, array()),
            'never collected here, old' => array('2024-01-14', '', '2027-01-15', PlanEntry::READY, $unknown),
            'old but used' => array('2010-01-01', '2026-01-15', '2027-01-15', PlanEntry::READY, array())
        );
    }

    /**
     * @dataProvider mandates
     * @param array<int,string> $issues
     */
    public function testMandateExpiresAfter36Months(string $signed, string $last, string $due, string $status, array $issues): void
    {
        $entry = self::entry(self::account($signed), last: $last === '' ? array() : array('M-1' => $last), due: $due);
        $this->assertSame(array($status, $issues), array($entry->status, $entry->issues));
    }

    public function testNewReferenceKeepsTheLastCollection(): void
    {
        $account = new Account(self::IBAN, '', '', '', 'M-2', '2015-01-01', 'm-1');
        $this->assertSame(array(), self::entry($account, last: array('M-1' => '2026-01-15'))->issues);
    }

    public function testOnlyReportedChangesAreForgotten(): void
    {
        $account = new Account(self::IBAN, '', '', '', 'M-2', '2025-05-01', 'M-1', '', Account::NEW_BANK);
        $this->assertFalse($account->afterCollection(self::IBAN, 'M-2')->hasChange());
        // changed again after the file was created
        $later = $account->afterCollection('AT611904300234573201', 'M-3');
        $this->assertSame(array('M-3', Account::NEW_BANK), array($later->originalReference, $later->originalBank));
        // a new mandate has nothing to report
        $this->assertFalse((new Account(self::IBAN, '', '', '', 'M-9', '2026-05-01'))->afterCollection(self::IBAN, 'M-1')->hasChange());
    }

    public function testFile(): void
    {
        $collection = new Collection(1, '01234567-89ab-4def-8123-456789abcdef', 2026, self::DUE, new Creditor('TSV Müster e.V.', self::IBAN, '', self::CREDITOR_ID), '2026-12-28 10:11:12', '', 2, 48.3);
        $file = SepaFile::create($collection, array(
            new CollectionItem(11, 7, 1, 0.1, 'Erna Muster', self::IBAN, '', "M'1", '2025-05-01', 'ALT 1', true, 'Beitrag 2026'),
            new CollectionItem(12, 8, 2, 48.2, 'Urs Muster', self::SWISS, 'POFICHBEXXX', 'M-2', '2025-06-01', '', false, '', 'Weg 1', '3000', 'Bern', 'CH')
        ));

        $expected = '<?xml version="1.0" encoding="UTF-8"?><Document xmlns="urn:iso:std:iso:20022:tech:xsd:pain.008.001.08"><CstmrDrctDbtInitn>'
            . '<GrpHdr><MsgId>M0123456789ab4def8123456789abcdef</MsgId><CreDtTm>2026-12-28T10:11:12</CreDtTm><NbOfTxs>2</NbOfTxs><CtrlSum>48.30</CtrlSum><InitgPty><Nm>TSV Muester e.V.</Nm></InitgPty></GrpHdr>'
            . '<PmtInf><PmtInfId>P0123456789ab4def8123456789abcdef</PmtInfId><PmtMtd>DD</PmtMtd><NbOfTxs>2</NbOfTxs><CtrlSum>48.30</CtrlSum>'
            . '<PmtTpInf><SvcLvl><Cd>SEPA</Cd></SvcLvl><LclInstrm><Cd>CORE</Cd></LclInstrm><SeqTp>RCUR</SeqTp></PmtTpInf><ReqdColltnDt>2027-01-15</ReqdColltnDt>'
            . '<Cdtr><Nm>TSV Muester e.V.</Nm></Cdtr><CdtrAcct><Id><IBAN>' . self::IBAN . '</IBAN></Id></CdtrAcct><CdtrAgt><FinInstnId><Othr><Id>NOTPROVIDED</Id></Othr></FinInstnId></CdtrAgt>'
            . '<ChrgBr>SLEV</ChrgBr><CdtrSchmeId><Id><PrvtId><Othr><Id>' . self::CREDITOR_ID . '</Id><SchmeNm><Prtry>SEPA</Prtry></SchmeNm></Othr></PrvtId></Id></CdtrSchmeId>'
            . '<DrctDbtTxInf><PmtId><EndToEndId>0123456789ab4def8123-11</EndToEndId></PmtId><InstdAmt Ccy="EUR">0.10</InstdAmt>'
            . "<DrctDbtTx><MndtRltdInf><MndtId>M'1</MndtId><DtOfSgntr>2025-05-01</DtOfSgntr><AmdmntInd>true</AmdmntInd><AmdmntInfDtls><OrgnlMndtId>ALT 1</OrgnlMndtId>"
            . '<OrgnlDbtrAcct><Id><Othr><Id>SMNDA</Id></Othr></Id></OrgnlDbtrAcct></AmdmntInfDtls></MndtRltdInf></DrctDbtTx>'
            . '<DbtrAgt><FinInstnId><Othr><Id>NOTPROVIDED</Id></Othr></FinInstnId></DbtrAgt><Dbtr><Nm>Erna Muster</Nm></Dbtr><DbtrAcct><Id><IBAN>' . self::IBAN . '</IBAN></Id></DbtrAcct>'
            . '<RmtInf><Ustrd>Beitrag 2026</Ustrd></RmtInf></DrctDbtTxInf>'
            . '<DrctDbtTxInf><PmtId><EndToEndId>0123456789ab4def8123-12</EndToEndId></PmtId><InstdAmt Ccy="EUR">48.20</InstdAmt>'
            . '<DrctDbtTx><MndtRltdInf><MndtId>M-2</MndtId><DtOfSgntr>2025-06-01</DtOfSgntr></MndtRltdInf></DrctDbtTx>'
            . '<DbtrAgt><FinInstnId><BICFI>POFICHBEXXX</BICFI></FinInstnId></DbtrAgt><Dbtr><Nm>Urs Muster</Nm><PstlAdr><StrtNm>Weg 1</StrtNm><PstCd>3000</PstCd><TwnNm>Bern</TwnNm><Ctry>CH</Ctry></PstlAdr></Dbtr>'
            . '<DbtrAcct><Id><IBAN>' . self::SWISS . '</IBAN></Id></DbtrAcct></DrctDbtTxInf></PmtInf></CstmrDrctDbtInitn></Document>';
        $this->assertSame($expected, str_replace("\n", '', $file));
    }
}
