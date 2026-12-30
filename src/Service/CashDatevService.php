<?php
/**
 ***********************************************************************************************
 * Hands the entries over to a tax office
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
use Admidio\Infrastructure\Utils\SecurityUtils;
use AdmidioPlugin\Finance\Billing\FinancialYear;
use AdmidioPlugin\Finance\CashBook\CashEntry;
use AdmidioPlugin\Finance\CashBook\CashLabel;
use AdmidioPlugin\Finance\Export\DatevBatch;
use DateTimeImmutable;

/**
 * Knows which account number of the tax office belongs to which account and category of the club.
 */
final class CashDatevService
{
    public const TABLE = TABLE_PREFIX . '_finance_cash_datev';
    /** Stands instead of an UUID for the account on which money is between two accounts of the club. */
    public const TRANSIT = 'transit';
    /** The values that every tax office tells, with their notation and the ID of the text that names them. */
    public const VALUES = array(
        'consultant' => array('/^[1-9]\d{3,6}$/D', 'PLG_FINANCE_DATEV_CONSULTANT'),
        'client' => array('/^[1-9]\d{0,4}$/D', 'PLG_FINANCE_DATEV_CLIENT'),
        'length' => array('/^[4-8]$/D', 'PLG_FINANCE_DATEV_LENGTH'),
        'chart' => array('/^(\d{2})?$/D', 'PLG_FINANCE_DATEV_CHART')
    );

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param CashAccountService $accounts The accounts of the organization.
     * @param CashLabelService $labels Its cost centers and categories.
     * @param CashEntryService $entries Its entries.
     */
    public function __construct(private readonly Database $db, private readonly CashAccountService $accounts, private readonly CashLabelService $labels, private readonly CashEntryService $entries)
    {
    }

    /**
     * @return array<string,string> Returns the names of everything that needs a number, by UUID or TRANSIT.
     * @throws Exception
     */
    public function getTargets(): array
    {
        global $gL10n;

        return array_column($this->accounts->getAll(), 'name', 'uuid') + array(self::TRANSIT => $gL10n->get('PLG_FINANCE_DATEV_TRANSIT'))
            + array_map(static fn (CashLabel $label): string => $label->name, $this->labels->getAll(CashLabel::CATEGORY));
    }

    /**
     * @param string $id UUID or TRANSIT.
     * @return bool Returns true for a category. Only categories can have a tax key.
     * @throws Exception
     */
    public function isCategory(string $id): bool
    {
        return isset($this->labels->getAll(CashLabel::CATEGORY)[$id]);
    }

    /**
     * @return array{consultant:string,client:string,length:string,chart:string,numbers:array<string,string>,keys:array<string,string>}
     *         Returns the values, the numbers and the tax keys by UUID.
     * @throws Exception
     */
    public function getSettings(): array
    {
        $data = $this->db->queryPrepared('SELECT fct_data FROM ' . self::TABLE . ' WHERE fct_org_id = ?', array($this->accounts->organizationId))->fetchColumn();

        return ($data === false ? array() : json_decode((string)$data, true, 512, JSON_THROW_ON_ERROR)) + array('consultant' => '', 'client' => '', 'length' => '4', 'chart' => '', 'numbers' => array(), 'keys' => array());
    }

    /**
     * @param array<string,mixed> $values The values of VALUES and, with the UUID behind it, number_ and key_.
     * @return void
     * @throws Exception if a value has the wrong notation
     */
    public function save(array $values): void
    {
        $data = array('numbers' => array(), 'keys' => array());
        foreach (self::VALUES as $key => [$pattern, $label]) {
            $data[$key] = self::check($values, $key, $pattern, $label);
        }
        foreach ($this->getTargets() as $id => $name) {
            $number = self::check($values, 'number_' . $id, '/^(?!0+$)\d{0,' . $data['length'] . '}$/D', $name);
            $key = self::check($values, 'key_' . $id, '/^\d{0,4}$/D', $name);
            $data['numbers'] += $number === '' ? array() : array($id => $number);
            $data['keys'] += $key === '' ? array() : array($id => $key);
        }
        $record = new Entity($this->db, self::TABLE, 'fct');
        $record->readDataByColumns(array('fct_org_id' => $this->accounts->organizationId));
        $record->setValue('fct_org_id', $this->accounts->organizationId);
        $record->setValue('fct_data', json_encode($data, JSON_THROW_ON_ERROR), false);
        $record->save();
    }

    /**
     * Find out what is missing before a file can be created.
     * @param FinancialYear $year The financial year.
     * @param string $month A month (Y-m), empty for the whole year.
     * @return array<int,string> Returns the names of what has no number yet.
     * @throws Exception
     */
    public function getMissing(FinancialYear $year, string $month): array
    {
        global $gL10n;

        $settings = $this->getSettings();
        $targets = $this->getTargets();
        $missing = $settings['consultant'] === '' || $settings['client'] === '' ? array($gL10n->get('PLG_FINANCE_DATEV_CONSULTANT') . ', ' . $gL10n->get('PLG_FINANCE_DATEV_CLIENT')) : array();
        foreach ($this->read($year, $month) as $entry) {
            foreach ($entry->lines as $line) {
                $category = $entry->transfer !== '' ? self::TRANSIT : $line->category;
                foreach (array($entry->accountUuid, $category) as $id) {
                    if (!isset($settings['numbers'][$id])) {
                        $missing[$id] = $targets[$id] ?? $entry->number . '/' . $entry->year;
                    }
                }
            }
        }

        return array_values($missing);
    }

    /**
     * @param FinancialYear $year The financial year.
     * @param string $month A month (Y-m), empty for the whole year.
     * @param bool $isLocked True if the entries shall not be changed after the import.
     * @return array{string,string} Returns name and content of the file.
     * @throws Exception if a number is missing or there are no entries
     */
    public function createFile(FinancialYear $year, string $month, bool $isLocked): array
    {
        $entries = $this->read($year, $month);
        if ($entries === array()) {
            throw new Exception('SYS_NO_ENTRIES');
        }
        $missing = $this->getMissing($year, $month);
        if ($missing !== array()) {
            throw new Exception('PLG_FINANCE_DATEV_MISSING', array(SecurityUtils::encodeHTML(implode(', ', $missing))));
        }
        $settings = $this->getSettings();
        $labels = $this->labels->getAll();
        [$month, $begin, $end] = $year->getPeriod($month);
        $batch = new DatevBatch((int)$settings['consultant'], (int)$settings['client'], (int)$settings['length'], $settings['chart'], $year->getBegin(), $begin, $end, $isLocked);
        foreach ($entries as $entry) {
            foreach ($entry->lines as $line) {
                $category = $entry->transfer !== '' ? self::TRANSIT : $line->category;
                $batch->add(
                    $line->cents,
                    $settings['numbers'][$entry->accountUuid],
                    $settings['numbers'][$category],
                    $settings['keys'][$category] ?? '',
                    $entry->date,
                    $entry->number . '/' . $entry->year,
                    implode(', ', array_filter(array($entry->partner, $line->text !== '' ? $line->text : $entry->purpose), static fn (string $text): bool => $text !== '')),
                    ($labels[$line->center] ?? null)?->code ?? ''
                );
            }
        }
        $name = $month === '' ? $year->getName() : $month;

        return array('EXTF_Buchungsstapel_' . str_replace('-', '_', $name) . '.csv', $batch->create((new DateTimeImmutable())->format('YmdHisv'), 'Kassenbuch ' . $name));
    }

    /**
     * @param FinancialYear $year The financial year.
     * @param string $month A month (Y-m), empty for the whole year.
     * @return array<int,CashEntry> Returns the booked entries, the oldest first.
     * @throws Exception
     */
    private function read(FinancialYear $year, string $month): array
    {
        [, $begin, $end] = $year->getPeriod($month);

        return array_reverse(array_values(array_filter($this->entries->getEntries($begin, $end), static fn (CashEntry $entry): bool => $entry->status === CashEntry::BOOKED)));
    }

    /**
     * @param array<string,mixed> $values The values of a form.
     * @param string $key Name of the value.
     * @param string $pattern Its notation.
     * @param string $label Text or ID of the text that names it.
     * @return string Returns the value.
     * @throws Exception if the notation is wrong
     */
    private static function check(array $values, string $key, string $pattern, string $label): string
    {
        global $gL10n;

        $value = is_scalar($values[$key] ?? '') ? trim((string)($values[$key] ?? '')) : '-';
        if (preg_match($pattern, $value) !== 1) {
            throw new Exception('SYS_FIELD_INVALID_INPUT', array(str_starts_with($label, 'PLG_') ? $gL10n->get($label) : SecurityUtils::encodeHTML($label)));
        }

        return $value;
    }
}
