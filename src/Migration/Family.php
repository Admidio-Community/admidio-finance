<?php
/**
 ***********************************************************************************************
 * One family role of Mitgliedsbeitrag and who should pay for it
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Migration;

/**
 * The result of FamilyPlanner for one family. It only describes, nothing is stored.
 */
final class Family
{
    /** The payer is certain. Many of these families can be confirmed together. */
    public const CLEAR = 'clear';
    /** There is a proposal for the payer, but a person has to confirm it. */
    public const CONFIRM = 'confirm';
    /** A person has to choose the payer. */
    public const CHOOSE = 'choose';
    /** The data contradict each other and have to be corrected first. */
    public const CONFLICT = 'conflict';
    /** Everybody is connected with the payer. */
    public const DONE = 'done';

    public const STATUSES = array(self::CLEAR, self::CONFIRM, self::CHOOSE, self::CONFLICT, self::DONE);

    public const REASON_SINGLE = 'single';
    public const REASON_NO_LEADER = 'no_leader';
    public const REASON_NO_IBAN = 'no_iban';
    public const REASON_SEVERAL_LEADERS = 'several_leaders';
    public const REASON_MINOR = 'minor';
    public const REASON_PARTLY = 'partly';
    public const REASON_TWO_FAMILIES = 'two_families';
    public const REASON_OTHER_PAYER = 'other_payer';

    /**
     * @param array<int,int> $roleIds The roles with exactly these members. The first one identifies the family.
     * @param array<int,int> $memberIds The members, ordered by ID.
     * @param string $status One of the constants STATUSES.
     * @param int|null $payerId The proposed payer, null if there is no proposal.
     * @param array<int,string> $reasons The constants REASON_*.
     * @param array<int,int> $candidates The members that can pay without a contradiction.
     * @param array<int,int> $concerned The people a contradiction is about.
     */
    public function __construct(
        public readonly array $roleIds,
        public readonly array $memberIds,
        public readonly string $status,
        public readonly ?int $payerId = null,
        public readonly array $reasons = array(),
        public readonly array $candidates = array(),
        public readonly array $concerned = array()
    ) {
    }

    /**
     * @return int Returns the ID of the first role, which identifies the family.
     */
    public function key(): int
    {
        return $this->roleIds[0];
    }

    /**
     * @return bool Returns true if the members can be connected with a payer.
     */
    public function canBeLinked(): bool
    {
        return in_array($this->status, array(self::CLEAR, self::CONFIRM, self::CHOOSE), true);
    }
}
