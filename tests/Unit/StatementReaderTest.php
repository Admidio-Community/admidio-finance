<?php
/**
 ***********************************************************************************************
 * Files with statements
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\CashBook\Movement;
use AdmidioPlugin\Finance\CashBook\Statement;
use AdmidioPlugin\Finance\CashBook\StatementReader;
use PHPUnit\Framework\TestCase;
use ZipArchive;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * The formats of the banks, with invented data.
 */
final class StatementReaderTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        $this->path = (string)tempnam(sys_get_temp_dir(), 'fin');
        // exceptions of Admidio translate their message
        $GLOBALS['gL10n'] = new class () {
            public function get(string $id): string
            {
                return $id;
            }
        };
        $GLOBALS['gLogger'] = new class () {
            public function notice(): void
            {
            }
        };
    }

    protected function tearDown(): void
    {
        unlink($this->path);
        unset($GLOBALS['gL10n'], $GLOBALS['gLogger']);
    }

    /**
     * @return array<int,Statement>
     */
    private function read(string $content): array
    {
        file_put_contents($this->path, $content);

        return StatementReader::read($this->path);
    }

    private static function camt(string $version, string $entries, string $closing = '185.00'): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?><Document xmlns="urn:iso:std:iso:20022:tech:xsd:camt.053.001.' . $version . '"><BkToCstmrStmt><Stmt><Id>X1</Id><ElctrncSeqNb>7</ElctrncSeqNb>'
            . '<FrToDt><FrDtTm>2026-03-01T00:00:00</FrDtTm><ToDtTm>2026-03-31T23:59:59</ToDtTm></FrToDt><Acct><Id><IBAN>DE02120300000000202051</IBAN></Id></Acct>'
            . '<Bal><Tp><CdOrPrtry><Cd>PRCD</Cd></CdOrPrtry></Tp><Amt Ccy="EUR">100.00</Amt><CdtDbtInd>CRDT</CdtDbtInd><Dt><Dt>2026-02-28</Dt></Dt></Bal>'
            . '<Bal><Tp><CdOrPrtry><Cd>CLBD</Cd></CdOrPrtry></Tp><Amt Ccy="EUR">' . $closing . '</Amt><CdtDbtInd>CRDT</CdtDbtInd><Dt><Dt>2026-03-31</Dt></Dt></Bal>' . $entries . '</Stmt></BkToCstmrStmt></Document>';
    }

    private static function entry(string $amount, string $sign, string $status, string $details, string $more = ''): string
    {
        return '<Ntry><Amt Ccy="EUR">' . $amount . '</Amt><CdtDbtInd>' . $sign . '</CdtDbtInd>' . $more . '<Sts>' . $status . '</Sts><BookgDt><Dt>2026-03-10</Dt></BookgDt><NtryDtls>' . $details . '</NtryDtls><AddtlNtryInf>SEPA</AddtlNtryInf></Ntry>';
    }

    public function testCamtVersions(): void
    {
        $old = self::entry('90.00', 'CRDT', 'BOOK', '<TxDtls><Refs><EndToEndId>E-1</EndToEndId><MndtId>M-1</MndtId></Refs><RltdPties><Dbtr><Nm>Erika Muster</Nm></Dbtr><DbtrAcct><Id><IBAN>DE89370400440532013000</IBAN></Id></DbtrAcct><Cdtr><Nm>Club</Nm></Cdtr></RltdPties><RmtInf><Ustrd>Fee</Ustrd><Ustrd>2026</Ustrd></RmtInf></TxDtls>')
            . self::entry('5.00', 'DBIT', 'BOOK', '<TxDtls><Refs><EndToEndId>NOTPROVIDED</EndToEndId></Refs><RltdPties><Cdtr><Nm>Shop</Nm></Cdtr></RltdPties></TxDtls>')
            . self::entry('77.00', 'CRDT', 'PDNG', '');
        $new = str_replace(array('<Nm>', '</Nm>', '<Sts>', '</Sts>'), array('<Pty><Nm>', '</Nm></Pty>', '<Sts><Cd>', '</Cd></Sts>'), $old);
        $results = array_map(fn (array $file): array => $this->read(self::camt(...$file)), array(array('02', $old), array('08', $new)));

        $this->assertEquals($results[0], $results[1]);
        [$statement] = $results[0];
        $this->assertSame(array('DE02120300000000202051', '7', '2026-03-01', '2026-03-31', 10000, 18500, true), array($statement->iban, $statement->number, $statement->begin, $statement->end, $statement->opening, $statement->closing, $statement->fits()));
        $this->assertCount(2, $statement->movements);
        $this->assertEquals(new Movement('2026-03-10', 9000, 'Erika Muster', 'DE89370400440532013000', 'Fee 2026', 'SEPA', 'E-1', 'M-1'), $statement->movements[0]);
        $this->assertEquals(new Movement('2026-03-10', -500, 'Shop', '', '', 'SEPA'), $statement->movements[1]);
    }

    public function testCamtDetails(): void
    {
        // a return: the money comes back, the partner is still the one that had received it
        $return = self::entry('20.00', 'CRDT', 'BOOK', '<TxDtls><RltdPties><Dbtr><Nm>Club</Nm></Dbtr><Cdtr><Nm>Shop</Nm></Cdtr></RltdPties></TxDtls>', '<RvslInd>true</RvslInd>');
        $sum = self::entry('60.00', 'CRDT', 'BOOK', str_repeat('<TxDtls><RltdPties><Dbtr><Nm>One</Nm></Dbtr></RltdPties></TxDtls>', 2));
        [$statement] = $this->read(self::camt('02', $return . $sum));
        $this->assertSame(array(array(2000, 'Shop'), array(6000, '')), array_map(static fn (Movement $movement): array => array($movement->cents, $movement->partner), $statement->movements));
        $this->assertFalse($statement->fits());
        $this->assertSame(1, $this->read(self::camt('02', '<Ntry><Amt Ccy="EUR">x</Amt><Sts>BOOK</Sts></Ntry>'))[0]->skipped);
    }

    public function testCsv(): void
    {
        $rows = "\xEF\xBB\xBFKonto;Verein\n\n\"Buchungstag\";\"Name Zahlungsbeteiligter\";\"IBAN Auftragskonto\";\"IBAN Zahlungsbeteiligter\";\"Buchungstext\";\"Verwendungszweck\";\"Betrag\";\"Waehrung\";\"Saldo nach Buchung\"\n"
            . "12.03.2026;Miete GmbH;DE02120300000000202051;;Lastschrift;\"Halle; März\";-1.050,00;EUR;1.040,00\n10.03.26;Erika Muster;DE02120300000000202051;DE89 3704 0044 0532 0130 00;Gutschrift;Beitrag;90,00;EUR;2.090,00\nSumme;;;;;;;;\n";
        [$statement] = $this->read($rows);
        $this->assertSame(array('DE02120300000000202051', '2026-03-10', '2026-03-12', 200000, 104000, 1), array($statement->iban, $statement->begin, $statement->end, $statement->opening, $statement->closing, $statement->skipped));
        $this->assertSame(array('Halle; März', -105000, 'DE89370400440532013000'), array($statement->movements[0]->purpose, $statement->movements[0]->cents, $statement->movements[1]->iban));

        // another bank: Latin characters, a sign of its own, two names
        [$statement] = $this->read(mb_convert_encoding("Datum\tEmpfänger\tAuftraggeber\tVerwendungszweck\tUmsatz\tSoll/Haben\n2026-03-10\tBäcker\tVerein\tBrot\t12,50\tS\n2026-03-11\tVerein\tErika\tFee\t1.234,00\tH\n", 'Windows-1252', 'UTF-8'));
        $this->assertSame(array(array('Bäcker', -1250), array('Erika', 123400)), array_map(static fn (Movement $movement): array => array($movement->partner, $movement->cents), $statement->movements));
        $this->assertNull($statement->closing);
        [$statement] = $this->read("Date,Amount,Purpose\n2026-03-10,\"1,234.50\",A\n2026-03-10,1.234,B\n");
        $this->assertSame(array(123450), array_column($statement->movements, 'cents'));
        $this->assertSame(1, $statement->skipped);
        [$statement] = $this->read("Buchung;Soll;Haben\n10.03.2026;5,00;\n10.03.2026;;7,00\n");
        $this->assertSame(array(-500, 700), array_column($statement->movements, 'cents'));
    }

    public function testZip(): void
    {
        $zip = new ZipArchive();
        $zip->open($this->path, ZipArchive::OVERWRITE);
        $zip->addFromString('../a.xml', self::camt('02', ''));
        $zip->addFromString('b.XML', self::camt('08', ''));
        $zip->addFromString('readme.txt', 'nothing');
        $zip->close();
        $this->assertCount(2, StatementReader::read($this->path));

        $zip->open($this->path, ZipArchive::OVERWRITE);
        $zip->addFromString('bomb.xml', str_repeat(' ', 40000000));
        $zip->close();
        $this->expectExceptionMessage('PLG_FINANCE_STATEMENT_ZIP');
        StatementReader::read($this->path);
    }

    /**
     * @dataProvider getRefused
     */
    public function testRefused(string $content): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('PLG_FINANCE_STATEMENT_');
        $this->read($content);
    }

    /**
     * @return array<string,array{string}>
     */
    public static function getRefused(): array
    {
        $camt = self::camt('02', '');

        return array(
            'empty' => array(''),
            'text' => array("Hello;World\n1;2\n"),
            'no movements' => array("Datum;Betrag\n"),
            'other XML' => array('<html><body/></html>'),
            'broken XML' => array(substr($camt, 0, 300)),
            'document type' => array(str_replace('<Document', '<!DOCTYPE x [<!ENTITY e SYSTEM "file:///etc/passwd">]><Document', $camt)),
            'hidden document type' => array(mb_convert_encoding(str_replace(array('UTF-8', '<Document'), array('UTF-16', '<!DOCTYPE x [<!ENTITY e "x">]><Document'), $camt), 'UTF-16', 'UTF-8')),
            'broken ZIP' => array("PK\x03\x04broken"),
            'two currencies' => array(self::camt('02', '<Ntry><Amt Ccy="USD">1.00</Amt><CdtDbtInd>CRDT</CdtDbtInd><Sts>BOOK</Sts><BookgDt><Dt>2026-03-10</Dt></BookgDt></Ntry>'))
        );
    }

    public function testGaps(): void
    {
        $create = static fn (string $begin, string $end, int $opening, int $closing): Statement => new Statement('', '', $begin, $end, $opening, $closing);
        $january = $create('2026-01-01', '2026-01-31', 0, 100);
        $march = $create('2026-03-01', '2026-03-31', 250, 300);
        $this->assertSame(array(), Statement::findGaps(array($create('2026-02-03', '2026-02-28', 100, 250), $march, $january)));
        $this->assertSame(array(array('2026-01-31', '2026-03-01')), Statement::findGaps(array($march, $january, $create('2026-01-10', '2026-01-12', 5, 7))));
    }
}
