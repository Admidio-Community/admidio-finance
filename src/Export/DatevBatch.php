<?php
/**
 ***********************************************************************************************
 * Batch of entries for the software of a tax office
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Export;

/**
 * Writes the "Buchungsstapel" of the DATEV format as it is described on developer.datev.de, version 700 with format version 13.
 */
final class DatevBatch
{
    /** The columns, with # for the running number of a pair. */
    private const COLUMNS = array(
        'Umsatz (ohne Soll/Haben-Kz);Soll/Haben-Kennzeichen;WKZ Umsatz;Kurs;Basis-Umsatz;WKZ Basis-Umsatz;Konto;Gegenkonto (ohne BU-Schlüssel);BU-Schlüssel;Belegdatum;Belegfeld 1;Belegfeld 2;Skonto;Buchungstext;Postensperre;Diverse Adressnummer;Geschäftspartnerbank;Sachverhalt;Zinssperre;Beleglink',
        8 => 'Beleginfo - Art #;Beleginfo - Inhalt #',
        9 => 'KOST1 - Kostenstelle;KOST2 - Kostenstelle;Kost-Menge;EU-Land u. UStID (Bestimmung);EU-Steuersatz (Bestimmung);Abw. Versteuerungsart;Sachverhalt L+L;Funktionsergänzung L+L;BU 49 Hauptfunktionstyp;BU 49 Hauptfunktionsnummer;BU 49 Funktionsergänzung',
        20 => 'Zusatzinformation - Art #;Zusatzinformation- Inhalt #',
        21 => 'Stück;Gewicht;Zahlweise;Forderungsart;Veranlagungsjahr;Zugeordnete Fälligkeit;Skontotyp;Auftragsnummer;Buchungstyp;USt-Schlüssel (Anzahlungen);EU-Land (Anzahlungen);Sachverhalt L+L (Anzahlungen);EU-Steuersatz (Anzahlungen);Erlöskonto (Anzahlungen);Herkunft-Kz;Buchungs GUID;KOST-Datum;SEPA-Mandatsreferenz;Skontosperre;Gesellschaftername;Beteiligtennummer;Identifikationsnummer;Zeichnernummer;Postensperre bis;Bezeichnung SoBil-Sachverhalt;Kennzeichen SoBil-Buchung;Festschreibung;Leistungsdatum;Datum Zuord. Steuerperiode;Fälligkeit;Generalumkehr (GU);Steuersatz;Land;Abrechnungsreferenz;BVV-Position;EU-Land u. UStID (Ursprung);EU-Steuersatz (Ursprung);Abw. Skontokonto'
    );
    /** Numbers of the columns with text, which are quoted even if they are empty. */
    private const TEXTS = array(2, 3, 6, 9, 11, 12, 14, 16, 20, 40, 42, 91, 95, 96, 98, 102, 103, 105, 107, 109, 110, 112, 118, 120, 121, 123);

    /** @var array<int,string> The rows. */
    private array $rows = array();

    /**
     * @param int $consultant Number of the tax office.
     * @param int $client Number of the club at the tax office.
     * @param int $length Length of the account numbers.
     * @param string $chart The chart of accounts, e.g. "49", or an empty text.
     * @param string $yearBegin First day (Y-m-d) of the financial year.
     * @param string $begin First day (Y-m-d) of the batch.
     * @param string $end Last day (Y-m-d) of the batch.
     * @param bool $isLocked True if the entries shall not be changed after the import.
     */
    public function __construct(
        private readonly int $consultant,
        private readonly int $client,
        private readonly int $length,
        private readonly string $chart,
        private readonly string $yearBegin,
        private readonly string $begin,
        private readonly string $end,
        private readonly bool $isLocked
    ) {
    }

    /**
     * @param int $cents The amount in cents. It is added to the account, or taken from it if it is negative.
     * @param string $account Number of the account.
     * @param string $contra Number of the contra account.
     * @param string $key Tax key, or an empty text.
     * @param string $date Day of the payment (Y-m-d).
     * @param string $number Number of the entry.
     * @param string $text What it was for.
     * @param string $center Code of the cost center, or an empty text.
     * @return void
     */
    public function add(int $cents, string $account, string $contra, string $key, string $date, string $number, string $text, string $center): void
    {
        // the format has no entries about nothing
        if ($cents === 0) {
            return;
        }
        $values = array(
            1 => number_format(abs($cents) / 100, 2, ',', ''), 2 => $cents > 0 ? 'S' : 'H', 7 => $account, 8 => $contra, 9 => $key === '' ? '' : str_pad($key, 4, '0', STR_PAD_LEFT),
            10 => substr($date, 8, 2) . substr($date, 5, 2), 11 => mb_substr((string)preg_replace('~[^A-Za-z0-9_$&%*+/-]~', '', $number), 0, 36), 14 => mb_substr($text, 0, 60),
            37 => mb_substr((string)preg_replace('/[^A-Za-z0-9_ ]/', '', $center), 0, 36), 114 => $this->isLocked ? '1' : '0'
        );
        $row = array();
        for ($column = 1; $column <= 125; ++$column) {
            $isText = in_array($column, self::TEXTS, true) || ($column > 20 && $column < 39) || ($column > 47 && $column < 88);
            $row[] = $isText ? self::quote($values[$column] ?? '') : $values[$column] ?? '';
        }
        $this->rows[] = implode(';', $row);
    }

    /**
     * @param string $created When it was created (YmdHisv).
     * @param string $name Name of the batch with at most 30 letters, digits, points, "-", "/" or blanks.
     * @return string Returns the file in Windows-1252, which every version of the software can read.
     */
    public function create(string $created, string $name): string
    {
        $date = static fn (string $date): string => str_replace('-', '', $date);
        $header = array(
            '"EXTF"', 700, 21, '"Buchungsstapel"', 13, $created, '', '"RE"', '""', '""', $this->consultant, $this->client, $date($this->yearBegin), $this->length,
            $date($this->begin), $date($this->end), self::quote($name), '""', 1, 0, $this->isLocked ? 1 : 0, '"EUR"', '', '""', '', '', self::quote($this->chart), '', '', '""', '""'
        );

        return mb_convert_encoding(implode("\r\n", array(implode(';', $header), implode(';', self::getColumns()), ...$this->rows)) . "\r\n", 'Windows-1252', 'UTF-8');
    }

    /**
     * @return array<int,string> Returns the headlines of all columns.
     */
    public static function getColumns(): array
    {
        $columns = array();
        foreach (self::COLUMNS as $count => $names) {
            for ($number = 1; $number <= (str_contains($names, '#') ? $count : 1); ++$number) {
                array_push($columns, ...explode(';', str_replace('#', (string)$number, $names)));
            }
        }

        return $columns;
    }

    /**
     * @param string $text A text.
     * @return string Returns it with quotation marks and without line breaks.
     */
    private static function quote(string $text): string
    {
        return '"' . str_replace('"', '""', trim((string)preg_replace('/[\s\p{C}]+/u', ' ', $text))) . '"';
    }
}
