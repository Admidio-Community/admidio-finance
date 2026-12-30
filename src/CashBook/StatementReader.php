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

namespace AdmidioPlugin\Finance\CashBook;

use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\Calculation\Decimal;
use DOMDocument;
use DOMElement;
use InvalidArgumentException;
use ZipArchive;

/**
 * Reads the files that a bank offers: camt.053 as XML or in a ZIP file, and CSV. What it does not understand it reports
 * instead of guessing.
 */
final class StatementReader
{
    /** Highest size of all files of a ZIP file in bytes. */
    private const MAXIMUM_SIZE = 31457280;
    /** Most files in a ZIP file. */
    private const MAXIMUM_FILES = 400;
    /** Most movements of a file. */
    private const MAXIMUM_MOVEMENTS = 10000;

    /** Names of the columns in the files of the banks, the best ones first. */
    private const COLUMNS = array(
        'own' => array('/^iban auftragskonto/iu', '/^auftragskonto/iu'),
        'date' => array('/^buchungstag/iu', '/^buchungsdatum/iu', '/^buchung$/iu', '/^datum/iu', '/^date$/iu', '/^valuta/iu'),
        'amount' => array('/^betrag/iu', '/^umsatz$/iu', '/^umsatz /iu', '/^amount/iu'),
        'sign' => array('/soll.?\/?.?haben/iu', '/^s\/?h$/iu'),
        'debit' => array('/^soll($|[ (])/iu', '/^ausgang/iu', '/^lastschrift/iu'),
        'credit' => array('/^haben($|[ (])/iu', '/^eingang/iu', '/^gutschrift/iu'),
        'partner' => array('/name zahlungsbeteiligter/iu'),
        'payee' => array('/empf(ä|ae)nger/iu', '/beg(ü|ue)nstigt/iu'),
        'payer' => array('/auftraggeber/iu', '/zahlungspflichtig/iu', '/^name/iu'),
        'iban' => array('/iban zahlungsbeteiligter/iu', '/^iban/iu', '/kontonummer/iu'),
        'purpose' => array('/verwendungszweck/iu', '/^vorgang/iu', '/zweck/iu'),
        'text' => array('/buchungstext/iu', '/^umsatz(art|typ)/iu'),
        'balance' => array('/saldo nach buchung/iu', '/^saldo/iu'),
        'reference' => array('/^kundenreferenz/iu', '/end.?to.?end/iu'),
        'mandate' => array('/mandatsreferenz/iu', '/^mref/iu')
    );

    /**
     * @param string $path Path of the file.
     * @return array<int,Statement> Returns its statements.
     * @throws Exception if it contains none or is not allowed
     */
    public static function read(string $path): array
    {
        $contents = array((string)file_get_contents($path));
        if (str_starts_with($contents[0], "PK\x03\x04")) {
            $contents = self::unpack($path);
        }
        $statements = array();
        foreach ($contents as $content) {
            array_push($statements, ...(preg_match('/^(\xEF\xBB\xBF)?\s*</', $content) === 1 ? self::readCamt($content) : self::readCsv($content)));
        }
        if ($statements === array()) {
            throw new Exception('PLG_FINANCE_STATEMENT_FORMAT');
        }
        if (array_sum(array_map(static fn (Statement $statement): int => count($statement->movements), $statements)) > self::MAXIMUM_MOVEMENTS) {
            throw new Exception('PLG_FINANCE_STATEMENT_TOO_MANY', array((string)self::MAXIMUM_MOVEMENTS));
        }

        return $statements;
    }

    /**
     * @param string $path Path of a ZIP file.
     * @return array<int,string> Returns the XML files in it. Nothing is written to the disk.
     * @throws Exception if it is too large or can not be read
     */
    private static function unpack(string $path): array
    {
        $zip = class_exists(ZipArchive::class) ? new ZipArchive() : null;
        if ($zip === null || $zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new Exception('PLG_FINANCE_STATEMENT_FORMAT');
        }
        $contents = array();
        $size = 0;
        for ($index = 0; $index < $zip->numFiles; ++$index) {
            if (!str_ends_with(strtolower((string)$zip->getNameIndex($index)), '.xml')) {
                continue;
            }
            // the size in the directory of the file can be wrong, so one byte more than allowed is asked for
            $content = $zip->getFromIndex($index, self::MAXIMUM_SIZE - $size + 1);
            $size += strlen((string)$content);
            if ($size > self::MAXIMUM_SIZE || count($contents) >= self::MAXIMUM_FILES) {
                throw new Exception('PLG_FINANCE_STATEMENT_ZIP');
            }
            $contents[] = (string)$content;
        }
        $zip->close();

        return $contents;
    }

    /**
     * Read a file in the format camt.053. The versions only differ in details, so the namespace does not matter.
     * @param string $content The XML.
     * @return array<int,Statement> Returns the statements.
     * @throws Exception if it is something else
     */
    private static function readCamt(string $content): array
    {
        $document = new DOMDocument();
        // a definition of entities has no place in a file of a bank
        if (stripos($content, '<!DOCTYPE') !== false || stripos($content, '<!ENTITY') !== false || !$document->loadXML($content, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING) || $document->doctype !== null) {
            throw new Exception('PLG_FINANCE_STATEMENT_FORMAT');
        }

        $statements = array();
        foreach (self::children(self::children($document->documentElement, 'BkToCstmrStmt')[0] ?? null, 'Stmt') as $node) {
            $balances = $currencies = $movements = array();
            foreach (self::children($node, 'Bal') as $balance) {
                $kind = self::text($balance, 'Tp/CdOrPrtry/Cd');
                $balances[$kind] = array(self::readAmount($balance), self::readDate($balance, 'Dt'));
                $currencies[(self::children($balance, 'Amt')[0] ?? null)?->getAttribute('Ccy')] = true;
            }
            $skipped = 0;
            foreach (self::children($node, 'Ntry') as $entry) {
                $status = self::text($entry, 'Sts/Cd') ?: self::text($entry, 'Sts');
                if ($status !== '' && $status !== 'BOOK') {
                    // only announced, the bank will list it again
                    continue;
                }
                $date = self::readDate($entry, 'BookgDt') ?: self::readDate($entry, 'ValDt');
                $cents = self::readAmount($entry);
                if ($date === '' || $cents === null) {
                    ++$skipped;
                    continue;
                }
                $currencies[(self::children($entry, 'Amt')[0] ?? null)?->getAttribute('Ccy')] = true;
                $details = array_merge(...array_map(static fn (DOMElement $part): array => self::children($part, 'TxDtls'), self::children($entry, 'NtryDtls')));
                $text = self::text($entry, 'AddtlNtryInf') ?: self::text($entry, 'BkTxCd/Prtry/Cd');
                // a sum of several payments has no single partner
                $detail = count($details) === 1 ? $details[0] : null;
                // a return names the same people as the payment before
                $party = ($cents < 0) !== (in_array(self::text($entry, 'RvslInd'), array('true', '1'), true)) ? 'Cdtr' : 'Dbtr';
                $movements[] = new Movement(
                    $date,
                    $cents,
                    self::text($detail, 'RltdPties/' . $party . '/Nm') ?: self::text($detail, 'RltdPties/' . $party . '/Pty/Nm'),
                    self::text($detail, 'RltdPties/' . $party . 'Acct/Id/IBAN'),
                    implode(' ', array_map(static fn (DOMElement $part): string => trim($part->textContent), self::children(self::find($detail, 'RmtInf'), 'Ustrd'))) ?: self::text($detail, 'RmtInf/Strd/CdtrRefInf/Ref'),
                    $text,
                    self::text($detail, 'Refs/EndToEndId'),
                    self::text($detail, 'Refs/MndtId')
                );
            }
            if (count($currencies) > 1) {
                throw new Exception('PLG_FINANCE_STATEMENT_CURRENCY');
            }
            $opening = $balances['OPBD'] ?? $balances['PRCD'] ?? null;
            $closing = $balances['CLBD'] ?? null;
            $dates = array_column($movements, 'date');
            $begin = self::readDate($node, 'FrToDt', 'FrDtTm') ?: ($dates === array() ? $opening[1] ?? '' : min($dates));
            $end = $closing[1] ?? '' ?: self::readDate($node, 'FrToDt', 'ToDtTm') ?: ($dates === array() ? '' : max($dates));
            if ($end === '') {
                throw new Exception('PLG_FINANCE_STATEMENT_FORMAT');
            }
            $statements[] = new Statement(
                strtoupper(str_replace(' ', '', self::text($node, 'Acct/Id/IBAN'))),
                mb_substr(self::text($node, 'ElctrncSeqNb') ?: self::text($node, 'LglSeqNb') ?: self::text($node, 'Id'), 0, 35),
                min($begin ?: $end, $end),
                $end,
                $opening[0] ?? null,
                $closing[0] ?? null,
                $movements,
                $skipped
            );
        }

        return $statements;
    }

    /**
     * @param DOMElement|null $node An element.
     * @param string $name Name of its children without namespace.
     * @return array<int,DOMElement> Returns the children.
     */
    private static function children(?DOMElement $node, string $name): array
    {
        return $node === null ? array() : array_values(array_filter(iterator_to_array($node->childNodes), static fn (mixed $child): bool => $child instanceof DOMElement && $child->localName === $name));
    }

    /**
     * @param DOMElement|null $node An element.
     * @param string $path Names of the elements below it, separated by a slash.
     * @return DOMElement|null Returns the first element at this place.
     */
    private static function find(?DOMElement $node, string $path): ?DOMElement
    {
        foreach (explode('/', $path) as $name) {
            $node = self::children($node, $name)[0] ?? null;
        }

        return $node;
    }

    /**
     * @param DOMElement|null $node An element.
     * @param string $path Names of the elements below it, separated by a slash.
     * @return string Returns the text at this place, empty if there is none.
     */
    private static function text(?DOMElement $node, string $path): string
    {
        return trim((string)self::find($node, $path)?->textContent);
    }

    /**
     * @param DOMElement $node An element with the children Amt and CdtDbtInd.
     * @return int|null Returns the amount in cents, negative for a debit. A return has the direction in which the money
     *         really moves, so its mark does not turn the sign.
     */
    private static function readAmount(DOMElement $node): ?int
    {
        try {
            $cents = Decimal::cents(Decimal::parse(self::text($node, 'Amt'), 5));
        } catch (InvalidArgumentException) {
            return null;
        }

        return self::text($node, 'CdtDbtInd') === 'DBIT' ? -$cents : $cents;
    }

    /**
     * @param DOMElement $node An element.
     * @param string $path Place of a date, with or without time.
     * @param string $name Name of the element with the time.
     * @return string Returns the day (Y-m-d), empty if there is none.
     */
    private static function readDate(DOMElement $node, string $path, string $name = 'DtTm'): string
    {
        return self::parseDate(substr(self::text($node, $path . '/Dt') ?: self::text($node, $path . '/' . $name), 0, 10));
    }

    /**
     * Read a CSV file. The names of its columns tell what they contain.
     * @param string $content The file.
     * @return array<int,Statement> Returns one statement for each account.
     * @throws Exception if there are no columns for date and amount
     */
    private static function readCsv(string $content): array
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $content = mb_check_encoding($content, 'UTF-8') ? $content : mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        $head = implode("\n", array_slice(explode("\n", $content), 0, 20));
        $counts = array(';' => substr_count($head, ';'), "\t" => substr_count($head, "\t"), ',' => substr_count($head, ','));
        $stream = fopen('php://temp', 'r+b');
        fwrite($stream, $content);
        rewind($stream);

        $columns = array();
        $accounts = array();
        $skipped = 0;
        while (($row = fgetcsv($stream, null, (string)array_search(max($counts), $counts, true), '"', '')) !== false) {
            $row = array_map(static fn (?string $cell): string => trim((string)$cell), $row);
            if ($columns === array()) {
                // many banks write something about the account before the names of the columns
                $columns = self::findColumns($row);
                continue;
            }
            if (implode('', $row) === '' || preg_grep('/^(umsatz )?vorgemerkt/iu', $row) !== array()) {
                continue;
            }
            $get = static fn (string $name): string => $row[$columns[$name] ?? -1] ?? '';
            $date = self::parseDate($get('date'));
            $cents = self::parseAmount($get('amount'));
            if (!isset($columns['amount'])) {
                [$debit, $credit] = array(self::parseAmount($get('debit')), self::parseAmount($get('credit')));
                $cents = $debit === null && $credit === null ? null : abs($credit ?? 0) - abs($debit ?? 0);
            } elseif ($cents > 0 && preg_match('/^s/i', $get('sign')) === 1) {
                $cents = -$cents;
            }
            if ($date === '' || $cents === null) {
                ++$skipped;
                continue;
            }
            [$payer, $payee] = array($get('payer'), $get('payee'));
            $accounts[strtoupper(str_replace(' ', '', $get('own')))][] = new Movement(
                $date,
                $cents,
                $get('partner') ?: ($cents < 0 ? ($payee ?: $payer) : ($payer ?: $payee)),
                $get('iban'),
                $get('purpose'),
                $get('text'),
                $get('reference'),
                $get('mandate'),
                self::parseAmount($get('balance'))
            );
        }
        fclose($stream);

        $statements = array();
        foreach ($accounts as $iban => $movements) {
            $statements[] = self::createStatement((string)$iban, $movements, $statements === array() ? $skipped : 0);
        }

        return $statements;
    }

    /**
     * @param array<int,string> $row A row of the file.
     * @return array<string,int> Returns the number of each column if these are their names, otherwise nothing.
     */
    private static function findColumns(array $row): array
    {
        $columns = array();
        foreach (self::COLUMNS as $name => $patterns) {
            foreach ($patterns as $pattern) {
                foreach (preg_grep($pattern, $row) as $index => $title) {
                    if (!in_array($index, $columns, true) && ($name === 'own' || !str_contains(mb_strtolower($title), 'auftragskonto'))) {
                        $columns[$name] = $index;
                        continue 3;
                    }
                }
            }
        }

        return isset($columns['date']) && (isset($columns['amount']) || isset($columns['debit'], $columns['credit'])) ? $columns : array();
    }

    /**
     * @param string $iban The IBAN of the account, empty if the file does not contain it.
     * @param array<int,Movement> $movements Movements in the order of a CSV file, which can begin with the first or the last one.
     * @param int $skipped Number of rows that could not be read.
     * @return Statement Returns the statement. The balances are only known if those in the file fit together.
     */
    private static function createStatement(string $iban, array $movements, int $skipped): Statement
    {
        $dates = array_column($movements, 'date');
        $opening = $closing = null;
        foreach (array($movements, array_reverse($movements)) as $ordered) {
            $balance = $ordered[0]->balance === null ? null : $ordered[0]->balance - $ordered[0]->cents;
            $first = $balance;
            foreach ($ordered as $movement) {
                $balance = $balance !== null && $movement->balance === $balance + $movement->cents ? $movement->balance : null;
            }
            if ($balance !== null) {
                [$opening, $closing] = array($first, $balance);
                break;
            }
        }

        return new Statement($iban, '', min($dates), max($dates), $opening, $closing, $movements, $skipped);
    }

    /**
     * @param string $text A date like 31.12.2026, 31.12.26 or 2026-12-31.
     * @return string Returns the day (Y-m-d), empty if it is none.
     */
    private static function parseDate(string $text): string
    {
        if (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4}|\d{2})$/D', $text, $match) === 1) {
            [$year, $month, $day] = array((int)$match[3] + (strlen($match[3]) === 2 ? 2000 : 0), (int)$match[2], (int)$match[1]);
        } elseif (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $text, $match) === 1) {
            [$year, $month, $day] = array((int)$match[1], (int)$match[2], (int)$match[3]);
        } else {
            return '';
        }

        return checkdate($month, $day, $year) ? sprintf('%04d-%02d-%02d', $year, $month, $day) : '';
    }

    /**
     * @param string $text An amount like -1.234,56 or 12,00 EUR. An S or a minus at its end means a debit.
     * @return int|null Returns the amount in cents, null if it is none or could be read in two ways.
     */
    private static function parseAmount(string $text): ?int
    {
        $text = (string)preg_replace('/[\s\x{00A0}€+]|EUR/iu', '', $text);
        if (preg_match('/^(.*\d)([SH-])$/iD', $text, $match) === 1) {
            $text = (strtoupper($match[2]) === 'H' ? '' : '-') . $match[1];
        }
        try {
            return $text === '' ? null : Decimal::cents(Decimal::parse($text));
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
