<?php
/**
 ***********************************************************************************************
 * Numbers of receipts
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\CashBook\CashLabel;

/**
 * Gives receipts a number in the notation of the club, for example 100-001. The number is written on the paper. The
 * notation of a financial year is fixed with its first number, and no number is given twice.
 */
final class CashNumberService
{
    public const TABLE = TABLE_PREFIX . '_finance_cash_counters';

    /** Stands instead of a cost center in the numbers of transfers. */
    public const TRANSFER = 'T';

    /** The selected notation is stored like the one of a year. */
    private const SELECTED = 0;

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The organization whose receipts are numbered.
     * @param CashLabelService $labels The cost centers.
     */
    public function __construct(private readonly Database $db, private readonly int $organizationId, private readonly CashLabelService $labels)
    {
    }

    /**
     * @param int $year A financial year, 0 for the selected notation.
     * @return string Returns the notation of the year, or the selected one if the year has no numbers yet. Empty if receipts get no number.
     * @throws Exception
     */
    public function getPattern(int $year = self::SELECTED): string
    {
        return (string)$this->db->queryPrepared('SELECT fcu_pattern FROM ' . self::TABLE . ' WHERE fcu_org_id = ? AND fcu_year IN (?, ?) ORDER BY fcu_year DESC LIMIT 1', array($this->organizationId, $year, self::SELECTED))->fetchColumn();
    }

    /**
     * Select the notation for all years that have no numbers yet.
     * @param array<string,mixed> $values The value pattern, empty for no numbers.
     * @return void
     * @throws Exception if the notation is wrong or needs codes that are missing
     */
    public function save(array $values): void
    {
        $pattern = AssociationService::text($values, 'pattern', 30, 'PLG_FINANCE_RECEIPT_PATTERN');
        if ($pattern !== '' && !self::isValid($pattern)) {
            throw new Exception('PLG_FINANCE_RECEIPT_PATTERN_INVALID');
        }
        $centers = $this->labels->getAll(CashLabel::CENTER, false);
        if (str_contains($pattern, '{KS}') && ($centers === array() || in_array('', array_column($centers, 'code'), true))) {
            throw new Exception('PLG_FINANCE_RECEIPT_CODE_MISSING');
        }
        $this->db->startTransaction();
        $this->db->queryPrepared('DELETE FROM ' . self::TABLE . ' WHERE fcu_org_id = ? AND fcu_year = ?', array($this->organizationId, self::SELECTED));
        $this->store(self::SELECTED, '', $pattern, 0);
        $this->db->endTransaction();
    }

    /**
     * Take the next number. The caller has to make sure that nobody else does the same at this moment.
     * @param int $year The financial year.
     * @param string $center UUID of the cost center, or TRANSFER.
     * @return string Returns the number, empty if receipts get none.
     * @throws Exception if the notation needs a cost center with a code
     */
    public function take(int $year, string $center): string
    {
        $pattern = $this->getPattern($year);
        if ($pattern === '') {
            return '';
        }
        $code = '';
        if (str_contains($pattern, '{KS}')) {
            $code = $center === '' || $center === self::TRANSFER ? $center : $this->labels->get($center)->code;
            if ($code === '') {
                throw new Exception('PLG_FINANCE_RECEIPT_CODE_MISSING');
            }
        }
        $key = array($this->organizationId, $year, $code);
        $number = 1 + (int)$this->db->queryPrepared('SELECT fcu_number FROM ' . self::TABLE . ' WHERE fcu_org_id = ? AND fcu_year = ? AND fcu_code = ?', $key)->fetchColumn();
        if ($number === 1) {
            $this->store($year, $code, $pattern, $number);
        } else {
            $this->db->queryPrepared('UPDATE ' . self::TABLE . ' SET fcu_number = ? WHERE fcu_org_id = ? AND fcu_year = ? AND fcu_code = ?', array($number, ...$key));
        }

        return self::format($pattern, $year, $code, $number);
    }

    /**
     * @param string $pattern A notation.
     * @return bool Returns true if it has exactly one counter and no unknown placeholder. The code of a cost center must not
     *         touch another placeholder, because 1 and 11 could lead to the same number then.
     */
    public static function isValid(string $pattern): bool
    {
        return preg_match('~^([A-Za-z0-9/._-]|\{(KS|JJJJ|JJ|N{1,9})\})+$~D', $pattern) === 1
            && preg_match_all('/\{N+\}/', $pattern) === 1
            && preg_match('/\{KS\}[^\/._-]|[^\/._-]\{KS\}/', $pattern) === 0;
    }

    /**
     * @param string $pattern A valid notation.
     * @param int $year The financial year.
     * @param string $code Code of the cost center.
     * @param int $number The counter.
     * @return string Returns the number of a receipt.
     */
    public static function format(string $pattern, int $year, string $code, int $number): string
    {
        return preg_replace_callback('/\{(\w+)\}/', static fn (array $match): string => match ($match[1]) {
            'KS' => $code,
            'JJJJ' => (string)$year,
            'JJ' => substr((string)$year, 2),
            default => str_pad((string)$number, strlen($match[1]), '0', STR_PAD_LEFT)
        }, $pattern);
    }

    /**
     * @param int $year The financial year.
     * @param string $code Code of the cost center.
     * @param string $pattern The notation.
     * @param int $number The last number.
     * @return void
     * @throws Exception
     */
    private function store(int $year, string $code, string $pattern, int $number): void
    {
        $this->db->queryPrepared('INSERT INTO ' . self::TABLE . ' (fcu_org_id, fcu_year, fcu_code, fcu_pattern, fcu_number) VALUES (?, ?, ?, ?, ?)', array($this->organizationId, $year, $code, $pattern, $number));
    }
}
