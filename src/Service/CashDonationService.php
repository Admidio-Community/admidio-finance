<?php
/**
 ***********************************************************************************************
 * Donations and the certificates about them
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Entity\Entity;
use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\Calculation\Decimal;
use AdmidioPlugin\Finance\CashBook\CashEntry;
use AdmidioPlugin\Finance\CashBook\CashLabel;
use AdmidioPlugin\Finance\CashBook\CashLine;
use AdmidioPlugin\Finance\CashBook\DonationCertificate;
use AdmidioPlugin\Finance\CashBook\DonationNotice;

/**
 * Finds the donations among the entries and issues certificates with numbers that are never used twice.
 */
final class CashDonationService
{
    public const TABLE = TABLE_PREFIX . '_finance_cash_donations';
    /** Most donations of one certificate, so that a list still fits into a form. */
    public const MAXIMUM = 100;
    /** Year and number of the row with the notice, which no certificate can have. */
    private const NOTICE = 0;

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId ID of the organization.
     * @param CashLabelService $labels Its categories.
     * @param CashEntryService $entries Its entries.
     * @param MemberService $members Its members.
     */
    public function __construct(private readonly Database $db, private readonly int $organizationId, private readonly CashLabelService $labels, private readonly CashEntryService $entries, private readonly MemberService $members)
    {
    }

    /**
     * @return bool Returns true if at least one category contains donations.
     * @throws Exception
     */
    public function hasCategory(): bool
    {
        return in_array(true, array_column($this->labels->getAll(CashLabel::CATEGORY), 'isDonation'), true);
    }

    /**
     * @return DonationNotice Returns the notice for new certificates, without values if there is none.
     * @throws Exception
     */
    public function getNotice(): DonationNotice
    {
        $data = $this->db->queryPrepared('SELECT fdn_data FROM ' . self::TABLE . ' WHERE fdn_org_id = ? AND fdn_year = ? AND fdn_number = ?', array($this->organizationId, self::NOTICE, self::NOTICE))->fetchColumn();

        return $data === false ? new DonationNotice() : new DonationNotice(...json_decode((string)$data, true, 512, JSON_THROW_ON_ERROR));
    }

    /**
     * Change the notice for new certificates. The old ones keep theirs.
     * @param array<string,mixed> $values The values with the names of the properties of DonationNotice.
     * @return void
     * @throws Exception if a value is missing or wrong
     */
    public function saveNotice(array $values): void
    {
        global $gL10n;

        $texts = array();
        foreach (array('issuer' => array(500, 'PLG_FINANCE_DONATION_ISSUER'), 'place' => array(60, 'SYS_CITY'), 'office' => array(100, 'PLG_FINANCE_DONATION_OFFICE'), 'taxNumber' => array(40, 'PLG_FINANCE_DONATION_TAX_NUMBER'), 'purposes' => array(250, 'PLG_FINANCE_DONATION_PURPOSES'), 'period' => array(20, 'PLG_FINANCE_DONATION_PERIOD')) as $key => [$length, $label]) {
            $texts[$key] = str_replace("\r", '', AssociationService::text($values, $key, $length, $label));
            if ($texts[$key] === '' && ($key !== 'period' || ($values['kind'] ?? '') !== DonationNotice::STATUTES)) {
                throw new Exception('SYS_FIELD_EMPTY', array($gL10n->get($label)));
            }
        }
        $kind = (string)($values['kind'] ?? '');
        $date = AssociationMemberService::date($values, 'date', 'PLG_FINANCE_DONATION_NOTICE_DATE');
        if ($date === '' || $date > DATE_NOW || !isset(DonationNotice::YEARS[$kind])) {
            throw new Exception('SYS_FIELD_INVALID_INPUT', array($gL10n->get(isset(DonationNotice::YEARS[$kind]) ? 'PLG_FINANCE_DONATION_NOTICE_DATE' : 'PLG_FINANCE_DONATION_NOTICE_KIND')));
        }
        $data = json_encode($texts + array('kind' => $kind, 'date' => $date, 'hasDeductibleFees' => !empty($values['hasDeductibleFees'])), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        $this->entries->begin();
        $this->db->queryPrepared('DELETE FROM ' . self::TABLE . ' WHERE fdn_org_id = ? AND fdn_year = ? AND fdn_number = ?', array($this->organizationId, self::NOTICE, self::NOTICE));
        $this->write(self::NOTICE, self::NOTICE, $data);
        $this->db->endTransaction();
    }

    /**
     * @param int $year A calendar year, because taxes do not know the financial year of the club.
     *        Payments of fees are no donations, whatever their category is.
     * @return array<string,array{entry:CashEntry,cents:int,certificate:string}> Returns the donations by UUID of the entry, sorted
     *         by donor and day, with the UUID of the certificate or an empty text.
     * @throws Exception
     */
    public function getDonations(int $year): array
    {
        $categories = array_filter($this->labels->getAll(CashLabel::CATEGORY), static fn (CashLabel $label): bool => $label->isDonation);
        $certificates = array_column($this->db->queryPrepared('SELECT fce_uuid, fdn_uuid FROM ' . CashEntryService::TABLE . ' INNER JOIN ' . self::TABLE . ' ON fdn_id = fce_fdn_id WHERE fdn_org_id = ? AND fdn_year = ?', array($this->organizationId, $year))->fetchAll(), 'fdn_uuid', 'fce_uuid');
        $donations = array();
        foreach ($this->entries->getEntries($year . '-01-01', $year . '-12-31') as $entry) {
            $cents = array_sum(array_map(static fn (CashLine $line): int => isset($categories[$line->category]) ? $line->cents : 0, $entry->lines));
            if ($cents > 0 && $entry->status === CashEntry::BOOKED && $entry->cancels === '' && $entry->cancelledBy === '' && !$entry->isConnected()) {
                $donations[$entry->uuid] = array('entry' => $entry, 'cents' => $cents, 'certificate' => (string)($certificates[$entry->uuid] ?? ''));
            }
        }
        uasort($donations, static fn (array $a, array $b): int => array(mb_strtolower($a['entry']->partner), $a['entry']->date) <=> array(mb_strtolower($b['entry']->partner), $b['entry']->date));

        return $donations;
    }

    /**
     * Check which donations shall be on a certificate.
     * @param int $year The calendar year.
     * @param array<int,string> $uuids UUIDs of the entries.
     * @return array<string,array{entry:CashEntry,cents:int,certificate:string}> Returns them like getDonations(), sorted by day.
     * @throws Exception if there are none or too many, or one of them has a certificate already
     */
    public function select(int $year, array $uuids): array
    {
        $donations = array_filter(array_intersect_key($this->getDonations($year), array_flip($uuids)), static fn (array $donation): bool => $donation['certificate'] === '');
        if ($uuids === array() || count($uuids) > self::MAXIMUM || count($donations) !== count($uuids)) {
            throw new Exception('PLG_FINANCE_DONATION_SELECTION');
        }
        uasort($donations, static fn (array $a, array $b): int => $a['entry']->date <=> $b['entry']->date);

        return $donations;
    }

    /**
     * Find the address of a donor among the members.
     * @param string $name First and last name.
     * @return string Returns the address, one line each, or an empty text if not exactly one member has this name.
     * @throws Exception
     */
    public function findAddress(string $name): string
    {
        $statement = $this->db->queryPrepared(
            'SELECT DISTINCT mem_usr_id
               FROM ' . TBL_MEMBERS . '
         INNER JOIN ' . TBL_ROLES . ' ON rol_id = mem_rol_id
         INNER JOIN ' . TBL_CATEGORIES . ' ON cat_id = rol_cat_id
         INNER JOIN ' . TBL_USER_DATA . ' AS first_name ON first_name.usd_usr_id = mem_usr_id AND first_name.usd_usf_id = (SELECT usf_id FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = \'FIRST_NAME\')
         INNER JOIN ' . TBL_USER_DATA . ' AS last_name ON last_name.usd_usr_id = mem_usr_id AND last_name.usd_usf_id = (SELECT usf_id FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = \'LAST_NAME\')
              WHERE cat_org_id = ?
                AND mem_begin <= ?
                AND mem_end >= ?
                AND (CONCAT(first_name.usd_value, \' \', last_name.usd_value) = ? OR CONCAT(last_name.usd_value, \', \', first_name.usd_value) = ?)',
            array($this->organizationId, DATE_NOW, DATE_NOW, $name, $name)
        );
        $ids = array_map(intval(...), array_column($statement->fetchAll(), 'mem_usr_id'));
        if (count($ids) !== 1) {
            return '';
        }
        $address = $this->members->getAddresses($ids)[$ids[0]] ?? array();

        return implode("\n", array_filter(array($address['STREET'] ?? '', trim(($address['POSTCODE'] ?? '') . ' ' . ($address['CITY'] ?? '')))));
    }

    /**
     * Issue a certificate.
     * @param int $year The calendar year of the donations.
     * @param array<int,string> $uuids UUIDs of the entries.
     * @param array<string,mixed> $values The values name, address and, with the numbers of the donations from 1, waiver_.
     * @return string Returns the UUID.
     * @throws Exception if a value is missing, the notice is too old or a donation has a certificate already
     */
    public function issue(int $year, array $uuids, array $values): string
    {
        global $gL10n;

        $name = AssociationService::text($values, 'name', 200, 'SYS_NAME');
        $address = str_replace("\r", '', AssociationService::text($values, 'address', 500, 'SYS_ADDRESS'));
        if ($name === '' || $address === '') {
            throw new Exception('SYS_FIELD_EMPTY', array($gL10n->get($name === '' ? 'SYS_NAME' : 'SYS_ADDRESS')));
        }

        // whoever books or issues at the same time has to wait
        $this->entries->begin();
        $notice = $this->getNotice();
        if (!$notice->isValid(DATE_NOW)) {
            throw new Exception('PLG_FINANCE_DONATION_NOTICE_OLD');
        }
        $gifts = array();
        $donations = $this->select($year, $uuids);
        foreach (array_values($donations) as $index => $donation) {
            $gifts[] = array('date' => $donation['entry']->date, 'cents' => $donation['cents'], 'waiver' => !empty($values['waiver_' . ($index + 1)]));
        }
        $number = 1 + (int)$this->db->queryPrepared('SELECT MAX(fdn_number) FROM ' . self::TABLE . ' WHERE fdn_org_id = ? AND fdn_year = ?', array($this->organizationId, $year))->fetchColumn();
        $data = json_encode(array('address' => $address, 'date' => DATE_NOW, 'gifts' => $gifts, 'notice' => get_object_vars($notice)), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $record = $this->write($year, $number, $data, $name, array_sum(array_column($gifts, 'cents')));
        foreach ($donations as $donation) {
            $this->db->queryPrepared('UPDATE ' . CashEntryService::TABLE . ' SET fce_fdn_id = ? WHERE fce_id = ?', array((int)$record->getValue('fdn_id'), $donation['entry']->id));
        }
        $this->db->endTransaction();

        return (string)$record->getValue('fdn_uuid');
    }

    /**
     * Mark a certificate as not valid. It keeps its number, and its donations can be confirmed again.
     * @param DonationCertificate $certificate The certificate.
     * @param string $reason Why it is not valid.
     * @return void
     * @throws Exception if there is no reason or it was revoked before
     */
    public function revoke(DonationCertificate $certificate, string $reason): void
    {
        global $gL10n;

        $reason = AssociationService::text(array('reason' => strip_tags($reason)), 'reason', CashEntryService::REASON_LENGTH, 'PLG_FINANCE_BOOKING_REASON');
        if ($reason === '') {
            throw new Exception('SYS_FIELD_EMPTY', array($gL10n->get('PLG_FINANCE_BOOKING_REASON')));
        }
        $this->entries->begin();
        if ($this->get($certificate->uuid)->reason !== '') {
            throw new Exception('PLG_FINANCE_DONATION_GONE');
        }
        $this->db->queryPrepared('UPDATE ' . self::TABLE . ' SET fdn_reason = ?, fdn_revoked_by = ?, fdn_timestamp_revoked = ? WHERE fdn_id = ?', array($reason, $this->entries->userName, DATETIME_NOW, $certificate->id));
        $this->db->queryPrepared('UPDATE ' . CashEntryService::TABLE . ' SET fce_fdn_id = NULL WHERE fce_fdn_id = ?', array($certificate->id));
        $this->db->endTransaction();
    }

    /**
     * @param int $year The calendar year of the donations.
     * @return array<string,DonationCertificate> Returns the certificates by UUID, the latest first.
     * @throws Exception
     */
    public function getCertificates(int $year): array
    {
        return $year === self::NOTICE ? array() : $this->read('fdn_year = ?', array($year));
    }

    /**
     * @param string $uuid UUID of a certificate.
     * @return DonationCertificate Returns the certificate.
     * @throws Exception if it does not exist in this organization
     */
    public function get(string $uuid): DonationCertificate
    {
        return $this->read('fdn_uuid = ? AND fdn_number > 0', array($uuid))[$uuid] ?? throw new Exception('PLG_FINANCE_DONATION_GONE');
    }

    /**
     * @param string $condition Fixed condition of the query.
     * @param array<int,mixed> $parameters Its parameters.
     * @return array<string,DonationCertificate> Returns the certificates by UUID, the latest first.
     * @throws Exception
     */
    private function read(string $condition, array $parameters): array
    {
        $certificates = array();
        $statement = $this->db->queryPrepared('SELECT * FROM ' . self::TABLE . ' WHERE fdn_org_id = ? AND ' . $condition . ' ORDER BY fdn_number DESC', array($this->organizationId, ...$parameters));
        while ($row = $statement->fetch()) {
            $data = json_decode((string)$row['fdn_data'], true, 512, JSON_THROW_ON_ERROR);
            $certificates[(string)$row['fdn_uuid']] = new DonationCertificate((int)$row['fdn_id'], (string)$row['fdn_uuid'], (int)$row['fdn_year'], (int)$row['fdn_number'], (string)$row['fdn_name'], $data['address'], Decimal::cents((float)$row['fdn_amount']), $data['date'], $data['gifts'], new DonationNotice(...$data['notice']), (string)$row['fdn_reason'], (string)$row['fdn_revoked_by']);
        }

        return $certificates;
    }

    /**
     * @param int $year Calendar year of the donations.
     * @param int $number Number within the year.
     * @param string $data What is printed, as JSON.
     * @param string $name Name of the donor.
     * @param int $cents The sum in cents.
     * @return Entity Returns the new row.
     * @throws Exception
     */
    private function write(int $year, int $number, string $data, string $name = '', int $cents = 0): Entity
    {
        $record = new Entity($this->db, self::TABLE, 'fdn');
        $record->setValue('fdn_name', $name);
        // the core would replace 0 in a key and remove everything that looks like a tag from the JSON
        foreach (array('org_id' => $this->organizationId, 'year' => (string)$year, 'number' => (string)$number, 'amount' => (string)($cents / 100), 'data' => $data) as $key => $value) {
            $record->setValue('fdn_' . $key, $value, false);
        }
        $record->save();

        return $record;
    }
}
