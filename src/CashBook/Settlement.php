<?php
/**
 ***********************************************************************************************
 * What a sub-organization reports about its cash boxes
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\CashBook;

/**
 * The sums of one period. The parent organization books them or sends them back.
 */
final class Settlement
{
    public const OPEN = 'open';
    public const CONFIRMED = 'confirmed';
    public const RETURNED = 'returned';

    /**
     * @param string $uuid UUID of the settlement.
     * @param int $organizationId ID of the sub-organization.
     * @param string $begin First day (Y-m-d).
     * @param string $end Last day (Y-m-d).
     * @param string $data The sums as text, see CashSettlementService::calculate().
     * @param string $hash Checksum of the text.
     * @param string $status One of the constants.
     * @param string $reason Why it was returned.
     * @param int $accountId ID of the account of the parent organization in which it was booked, 0 for none.
     * @param string $user Who reported it.
     * @param string $time When it was reported.
     * @param string $decidedBy Who confirmed or returned it.
     * @param string $decidedAt When it was confirmed or returned.
     */
    public function __construct(
        public readonly string $uuid,
        public readonly int $organizationId,
        public readonly string $begin,
        public readonly string $end,
        public readonly string $data,
        public readonly string $hash,
        public readonly string $status,
        public readonly string $reason,
        public readonly int $accountId,
        public readonly string $user,
        public readonly string $time,
        public readonly string $decidedBy,
        public readonly string $decidedAt
    ) {
    }

    /**
     * @return array{opening:int,closing:int,count:int,hash:string,categories:array<int,array{name:string,kind:string,in:int,out:int}>} Returns the sums in cents.
     */
    public function getSums(): array
    {
        return json_decode($this->data, true, 512, JSON_THROW_ON_ERROR);
    }
}
