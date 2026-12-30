<?php
/**
 ***********************************************************************************************
 * Closed years
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;

/**
 * Closes the years of one organization. The fees of a closed year cannot be changed, payments can still be
 * added. Every closing and opening is kept.
 */
final class YearService
{
    /** Longest reason for opening a year again. */
    public const REASON_LENGTH = 250;

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The organization whose years are managed.
     */
    public function __construct(private readonly Database $db, private readonly int $organizationId)
    {
    }

    /**
     * Read when a year was closed and opened.
     * @param int $year The calendar year.
     * @return array<int,array{closed:bool,reason:string,userId:int,time:string}> Returns the entries, the latest one first.
     * @throws Exception
     */
    public function getHistory(int $year): array
    {
        $statement = $this->db->queryPrepared(
            'SELECT fyl_is_closed, fyl_reason, fyl_usr_id_create, fyl_timestamp_create FROM ' . self::table() . ' WHERE fyl_org_id = ? AND fyl_year = ? ORDER BY fyl_id DESC',
            array($this->organizationId, $year)
        );

        $entries = array();
        while ($row = $statement->fetch()) {
            $entries[] = array('closed' => (bool)$row['fyl_is_closed'], 'reason' => (string)$row['fyl_reason'], 'userId' => (int)$row['fyl_usr_id_create'], 'time' => (string)$row['fyl_timestamp_create']);
        }

        return $entries;
    }

    /**
     * @param int $year The calendar year.
     * @return bool Returns true if the fees of this year must not be changed.
     * @throws Exception
     */
    public function isClosed(int $year): bool
    {
        return $this->getHistory($year)[0]['closed'] ?? false;
    }

    /**
     * @param int $year The calendar year.
     * @return void
     * @throws Exception if the year is closed
     */
    public function requireOpen(int $year): void
    {
        if ($this->isClosed($year)) {
            throw new Exception('PLG_FINANCE_YEAR_IS_CLOSED', array((string)$year));
        }
    }

    /**
     * Close a year.
     * @param int $year The calendar year.
     * @return void
     * @throws Exception if the year is closed already
     */
    public function close(int $year): void
    {
        $this->requireOpen($year);
        $this->add($year, true, null);
    }

    /**
     * Open a year again.
     * @param int $year The calendar year.
     * @param string $reason Why the year is opened.
     * @return void
     * @throws Exception if the reason is missing or the year is not closed
     */
    public function open(int $year, string $reason): void
    {
        global $gL10n;

        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > self::REASON_LENGTH) {
            throw new Exception($reason === '' ? 'SYS_FIELD_EMPTY' : 'SYS_FIELD_INVALID_INPUT', array($gL10n->get('PLG_FINANCE_YEAR_REASON')));
        }
        if ($this->isClosed($year)) {
            $this->add($year, false, $reason);
        }
    }

    /**
     * @param int $year The calendar year.
     * @param bool $isClosed Whether the year is closed from now on.
     * @param string|null $reason The reason.
     * @return void
     * @throws Exception
     */
    private function add(int $year, bool $isClosed, ?string $reason): void
    {
        $this->db->queryPrepared(
            'INSERT INTO ' . self::table() . ' (fyl_org_id, fyl_year, fyl_is_closed, fyl_reason, fyl_usr_id_create, fyl_timestamp_create) VALUES (?, ?, ' . ($isClosed ? 'true' : 'false') . ', ?, ?, ?)',
            array($this->organizationId, $year, $reason, BillingService::userId(), DATETIME_NOW)
        );
    }

    /**
     * @return string Returns the name of the table.
     */
    private static function table(): string
    {
        return TABLE_PREFIX . '_finance_year_log';
    }
}
