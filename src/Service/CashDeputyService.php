<?php
/**
 ***********************************************************************************************
 * Deputies of the treasurer
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use DateTimeImmutable;

/**
 * Members of the role for deputies only read. If the treasurer is not available, they may book for a limited time after they gave
 * a reason. All of this is written to the log of the cash book, which is never changed.
 */
final class CashDeputyService
{
    /** Stands behind the name of a deputy in every entry ("in Vertretung"). It is part of the checksum and the same in every language. */
    public const MARK = ' (i. V.)';

    private const STARTED = 'deputy_started';
    private const ENDED = 'deputy_ended';

    /** @var array<int,array{until:string,reason:string,user:string}>|null */
    private ?array $active = null;

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId ID of the organization.
     */
    public function __construct(private readonly Database $db, private readonly int $organizationId)
    {
    }

    /**
     * @return array<int,array{until:string,reason:string,user:string}> Returns last day (Y-m-d), reason and name of everybody who books as a deputy, by user ID.
     * @throws Exception
     */
    public function getActive(): array
    {
        if ($this->active === null) {
            $this->active = array();
            $statement = $this->db->queryPrepared('SELECT * FROM ' . CashEntryService::TABLE_LOG . ' WHERE fcg_org_id = ? AND fcg_action IN (?, ?) ORDER BY fcg_id', array($this->organizationId, self::STARTED, self::ENDED));
            while ($row = $statement->fetch()) {
                $values = (array)json_decode((string)$row['fcg_text'], true);
                if ($row['fcg_action'] === self::ENDED) {
                    unset($this->active[(int)$values['user']]);
                } else {
                    $this->active[(int)$row['fcg_usr_id_create']] = array('until' => (string)$values['until'], 'reason' => (string)$values['reason'], 'user' => (string)$row['fcg_user_name']);
                }
            }
            $this->active = array_filter($this->active, static fn (array $deputy): bool => $deputy['until'] >= DATE_NOW);
        }

        return $this->active;
    }

    /**
     * Let the current user book, or extend this.
     * @param CashEntryService $entries Writes the log.
     * @param bool $isDeputy True if the user has the role for deputies.
     * @param int $days Number of days.
     * @param string $reason The reason. It can be missing if the time is only extended.
     * @return void
     * @throws Exception if the user has no right or the reason is missing
     */
    public function start(CashEntryService $entries, bool $isDeputy, int $days, string $reason): void
    {
        if (!$isDeputy) {
            throw new Exception('SYS_NO_RIGHTS');
        }
        $reason = AssociationService::text(array('reason' => strip_tags($reason)), 'reason', CashEntryService::REASON_LENGTH, 'PLG_FINANCE_BOOKING_REASON');
        if ($reason === '') {
            $reason = $this->getActive()[BillingService::userId()]['reason'] ?? '';
        }
        if ($reason === '') {
            global $gL10n;

            throw new Exception('SYS_FIELD_EMPTY', array($gL10n->get('PLG_FINANCE_BOOKING_REASON')));
        }
        $entries->log(self::STARTED, '', array('reason' => $reason, 'until' => (new DateTimeImmutable(DATE_NOW))->modify('+' . max(1, $days) . ' days')->format('Y-m-d')));
        $this->active = null;
    }

    /**
     * End the time of a deputy.
     * @param CashEntryService $entries Writes the log.
     * @param int $userId ID of the deputy.
     * @param bool $isManager True if the current user manages the finances. Everybody else can only end their own time.
     * @return void
     * @throws Exception if the user has no right or is no deputy
     */
    public function end(CashEntryService $entries, int $userId, bool $isManager): void
    {
        if (!$isManager && $userId !== BillingService::userId()) {
            throw new Exception('SYS_NO_RIGHTS');
        }
        if (!isset($this->getActive()[$userId])) {
            throw new Exception('PLG_FINANCE_BOOKING_CHANGED');
        }
        $entries->log(self::ENDED, '', array('user' => $userId));
        $this->active = null;
    }
}
