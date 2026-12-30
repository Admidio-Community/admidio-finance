<?php
/**
 ***********************************************************************************************
 * Reads the stored fees of Mitgliedsbeitrag and the explanations of differences
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\Calculation\Decimal;
use AdmidioPlugin\Finance\Migration\ComparisonRow;
use InvalidArgumentException;

/**
 * Data of the comparison. It never changes a fee, it only stores why a difference is right.
 */
final class ComparisonService
{
    /** Longest explanation. */
    public const MAX_LENGTH = 250;

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The organization whose fees are compared.
     */
    public function __construct(private readonly Database $db, private readonly int $organizationId)
    {
    }

    /**
     * Read the fees that Mitgliedsbeitrag has stored in the profiles.
     * @return array<int,float|null>|null Returns the fees by user ID, null for a value that is no number.
     *         Returns null instead of the list if the profile field does not exist.
     * @throws Exception
     */
    public function getOldFees(): ?array
    {
        $fieldId = $this->db->queryPrepared('SELECT usf_id FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = ?', array('FEE' . $this->organizationId))->fetchColumn();
        if ($fieldId === false) {
            return null;
        }

        $statement = $this->db->queryPrepared('SELECT usd_usr_id, usd_value FROM ' . TBL_USER_DATA . ' WHERE usd_usf_id = ?', array((int)$fieldId));
        $fees = array();
        while ($row = $statement->fetch()) {
            $value = trim((string)$row['usd_value']);
            if ($value === '') {
                continue;
            }
            try {
                $fees[(int)$row['usd_usr_id']] = Decimal::parse($value);
            } catch (InvalidArgumentException) {
                $fees[(int)$row['usd_usr_id']] = null;
            }
        }

        return $fees;
    }

    /**
     * Read the explanations that still fit. If one of the amounts has changed, the difference is open again.
     * @param int $year The calendar year.
     * @param array<int,ComparisonRow> $rows The rows by payer.
     * @return array<int,string> Returns the explanations by payer.
     * @throws Exception
     */
    public function getExplanations(int $year, array $rows): array
    {
        $statement = $this->db->queryPrepared(
            'SELECT fcn_usr_id, fcn_old, fcn_new, fcn_text FROM ' . self::table() . ' WHERE fcn_org_id = ? AND fcn_year = ?',
            array($this->organizationId, $year)
        );

        $texts = array();
        while ($row = $statement->fetch()) {
            $current = $rows[(int)$row['fcn_usr_id']] ?? null;
            if ($current !== null && self::key($current->old) === self::key($row['fcn_old']) && self::key($current->new) === self::key($row['fcn_new'])) {
                $texts[$current->payerId] = (string)$row['fcn_text'];
            }
        }

        return $texts;
    }

    /**
     * Store why a difference is right.
     * @param int $year The calendar year.
     * @param ComparisonRow $row The row with both amounts.
     * @param string $text The explanation. An empty one removes the stored one.
     * @return void
     * @throws Exception if the text is too long
     */
    public function explain(int $year, ComparisonRow $row, string $text): void
    {
        $text = trim($text);
        if (mb_strlen($text) > self::MAX_LENGTH) {
            throw new Exception('PLG_FINANCE_COMPARE_TOO_LONG', array((string)self::MAX_LENGTH));
        }

        $this->db->startTransaction();
        $this->db->queryPrepared('DELETE FROM ' . self::table() . ' WHERE fcn_org_id = ? AND fcn_year = ? AND fcn_usr_id = ?', array($this->organizationId, $year, $row->payerId));
        if ($text !== '') {
            $this->db->queryPrepared(
                'INSERT INTO ' . self::table() . ' (fcn_org_id, fcn_usr_id, fcn_year, fcn_old, fcn_new, fcn_text, fcn_usr_id_create, fcn_timestamp_create) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                array($this->organizationId, $row->payerId, $year, $row->old, $row->new, $text, $GLOBALS['gCurrentUserId'] ?: null, DATETIME_NOW)
            );
        }
        $this->db->endTransaction();
    }

    /**
     * @param float|string|null $amount An amount of the database or of the calculation.
     * @return string Returns a text that is the same for the same amount.
     */
    private static function key(float|string|null $amount): string
    {
        return $amount === null ? '' : number_format((float)$amount, 2, '.', '');
    }

    /**
     * @return string Returns the name of the table with the explanations.
     */
    private static function table(): string
    {
        return TABLE_PREFIX . '_finance_comparison_notes';
    }
}
