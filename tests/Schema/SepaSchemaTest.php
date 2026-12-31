<?php
/**
 ***********************************************************************************************
 * Checks the file for the bank against the official schema of the German banks
 *
 * The schema is not part of this repository because its publisher reserves all rights. Get it with
 * "python tools/fetch-sepa-schema.py <file>" and set the environment variable FINANCE_SEPA_XSD to that file.
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Schema;

use AdmidioPlugin\Finance\Billing\StoredFee;
use AdmidioPlugin\Finance\DirectDebit\Account;
use AdmidioPlugin\Finance\DirectDebit\Collection;
use AdmidioPlugin\Finance\DirectDebit\CollectionItem;
use AdmidioPlugin\Finance\DirectDebit\CollectionPlan;
use AdmidioPlugin\Finance\DirectDebit\Creditor;
use AdmidioPlugin\Finance\DirectDebit\Debtor;
use AdmidioPlugin\Finance\DirectDebit\PlanEntry;
use AdmidioPlugin\Finance\DirectDebit\Purpose;
use AdmidioPlugin\Finance\DirectDebit\SepaFile;
use DOMDocument;
use LibXMLError;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * All numbers are published examples, all people are invented.
 */
final class SepaSchemaTest extends TestCase
{
    private const IBAN = 'DE89370400440532013000';
    private const SWISS = 'CH9300762011623852957';
    private const CREDITOR_ID = 'DE98ZZZ09999999999';
    private const DUE = '2027-01-15';

    /**
     * Create a file in the same way as CollectionService: only what the plan accepts gets into it.
     * @param array<int,array{0:Account,1:Debtor,2?:float,3?:string}> $payers Account, debtor, amount and text by ID.
     */
    private static function file(array $payers, ?Creditor $creditor = null): string
    {
        $fees = array();
        foreach ($payers as $id => $payer) {
            $amount = $payer[2] ?? 48.0;
            $fees[$id] = new StoredFee($id, 'uuid-' . $id, $id, 'Muster', 2026, $amount, $amount, $payer[3] ?? 'Beitrag 2026', '[]', false, '', 0.0, 0, '', false);
        }
        $plan = CollectionPlan::create($fees, array_map(static fn (array $payer): Account => $payer[0], $payers), array_map(static fn (array $payer): Debtor => $payer[1], $payers), array(), array(), self::DUE, '2026-12-28');

        $items = array();
        $total = 0.0;
        foreach ($plan->entries as $id => $entry) {
            self::assertSame(PlanEntry::READY, $entry->status, implode(', ', $entry->issues));
            $account = $entry->account;
            $debtor = $entry->debtor;
            $total += $entry->fee->getOpen();
            $items[] = new CollectionItem(
                $id,
                $id,
                $id,
                $entry->fee->getOpen(),
                $debtor->name,
                $account->iban,
                $account->bic,
                $account->reference,
                $account->date,
                $account->originalReference,
                $account->originalBank !== '' || $account->originalIban !== '',
                Purpose::create($entry->fee->text),
                ...($entry->needsAddress() ? array($debtor->street, $debtor->postcode, $debtor->city, $debtor->country) : array())
            );
        }
        $creditor ??= new Creditor('TSV Müster e.V.', self::IBAN, '', self::CREDITOR_ID);
        self::assertSame(array(), $creditor->getIssues());

        return SepaFile::create(new Collection(1, '01234567-89ab-4def-8123-456789abcdef', 2026, self::DUE, $creditor, '2026-12-28 10:11:12', '', count($items), $total), $items);
    }

    /**
     * @return array<int,string> Returns every deviation from the schema.
     */
    private static function validate(string $file): array
    {
        $schema = (string)getenv('FINANCE_SEPA_XSD');
        self::assertFileExists($schema, 'Set FINANCE_SEPA_XSD to the schema, see tools/fetch-sepa-schema.py');

        $previous = libxml_use_internal_errors(true);
        try {
            $document = new DOMDocument();
            self::assertTrue($document->loadXML($file));
            $isValid = $document->schemaValidate($schema);
            $errors = array_map(static fn (LibXMLError $error): string => trim($error->message), libxml_get_errors());
            // an unreadable schema must never look like a valid file
            self::assertSame($isValid, $errors === array(), implode("\n", $errors));

            return $errors;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    /**
     * @return array<string,array{0:array<int,array<int,mixed>>,1?:Creditor}>
     */
    public static function files(): array
    {
        $erna = new Debtor('Erna Muster');
        $urs = new Debtor('Urs Muster', 'Weg 1', '3000', 'Bern', 'CHE');
        $simple = new Account(self::IBAN, '', '', '', 'M-1', '2025-05-01');
        $swiss = new Account(self::SWISS, 'POFICHBEXXX', '', '', 'M-2', '2025-06-01');

        return array(
            'single' => array(array(7 => array($simple, $erna))),
            'several, one with a debtor address' => array(array(7 => array($simple, $erna, 0.1), 8 => array($swiss, $urs, 48.2))),
            'BIC of a German account' => array(array(7 => array(new Account(self::IBAN, 'COBADEFFXXX', '', '', 'M-1', '2025-05-01'), $erna))),
            'new reference' => array(array(7 => array(new Account(self::IBAN, '', '', '', 'M-2', '2025-05-01', 'M-1'), $erna))),
            'account at a new bank' => array(array(7 => array(new Account(self::IBAN, '', '', '', 'M-1', '2025-05-01', '', '', Account::NEW_BANK), $erna))),
            'new account at the same bank' => array(array(7 => array(new Account(self::IBAN, '', '', '', 'M-1', '2025-05-01', '', 'DE02370400440000000000'), $erna))),
            'new reference and new account' => array(array(7 => array(new Account(self::IBAN, '', '', '', "M'1", '2025-05-01', 'ALT 1', '', Account::NEW_BANK), $erna))),
            'outside of the EEA, all parts of the address' => array(array(7 => array($swiss, $urs))),
            'outside of the EEA, only city and country' => array(array(7 => array($swiss, new Debtor('Urs Muster', '', '', 'Bern', 'CHE')))),
            'no purpose' => array(array(7 => array($simple, $erna, 48.0, ''))),
            'other letters' => array(array(7 => array($simple, new Debtor('Łukasz Dvořák & Söhne <GmbH>'), 48.0, 'Beitrag „2026“ & Größe; 5 €'))),
            'longest texts' => array(
                array(2147483647 => array(
                    new Account(self::SWISS, 'POFICHBEXXX', '', '', str_repeat('M', 35), '2025-05-01', str_repeat('A', 35)),
                    new Debtor(str_repeat('ß', 90), str_repeat('s', 90), str_repeat('1', 30), str_repeat('c', 60), 'CHE'),
                    9999999.99,
                    str_repeat('t', 200)
                )),
                new Creditor(str_repeat('Verein ', 20), self::SWISS, 'POFICHBEXXX', self::CREDITOR_ID)
            )
        );
    }

    /**
     * @dataProvider files
     * @param array<int,array{0:Account,1:Debtor,2?:float,3?:string}> $payers
     */
    public function testFileFollowsTheSchema(array $payers, ?Creditor $creditor = null): void
    {
        $this->assertSame(array(), self::validate(self::file($payers, $creditor)));
    }

    /**
     * @return array<string,array{0:string,1:string,2:string}> Text of a correct file, wrong text, element of the error
     */
    public static function mistakes(): array
    {
        return array(
            'unknown local instrument' => array('<Cd>CORE</Cd>', '<Cd>COR9</Cd>', 'Cd'),
            'other currency' => array('Ccy="EUR"', 'Ccy="CHF"', 'InstdAmt'),
            'impossible date' => array('<DtOfSgntr>2025-06-01', '<DtOfSgntr>2025-02-30', 'DtOfSgntr'),
            'address without city' => array('<TwnNm>Bern</TwnNm>', '', 'Ctry'),
            'name of version 02' => array('<BICFI>POFICHBEXXX</BICFI>', '<BIC>POFICHBEXXX</BIC>', 'BIC')
        );
    }

    /**
     * The schema has to find mistakes, otherwise the other test would say nothing.
     * @dataProvider mistakes
     */
    public function testSchemaFindsMistakes(string $correct, string $wrong, string $element): void
    {
        $file = self::file(self::files()['outside of the EEA, all parts of the address'][0]);
        $this->assertSame(1, substr_count($file, $correct));
        $errors = self::validate(str_replace($correct, $wrong, $file));
        $this->assertNotSame(array(), $errors);
        $this->assertStringContainsString('}' . $element . "'", $errors[0]);
    }
}
