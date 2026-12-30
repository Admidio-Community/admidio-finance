<?php
/**
 ***********************************************************************************************
 * Enters the date of accession of everybody who has none yet
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\Calculation\Tariff;

/**
 * Suggests the begin of the membership as date of accession for the current members. Existing dates are never changed.
 */
final class EntryDateService
{
    /** How many people are entered in one step, so that the server does not cut off the form. */
    public const LIMIT = 200;

    private readonly ProfileFieldService $fields;

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The organization whose members are read.
     * @param MemberService $members The members.
     * @param array<int,Tariff> $tariffs The tariffs, whose roles define who is a member.
     * @param string|null $field Internal name of the profile field, null if none is selected.
     * @param bool $canEdit True if the current user may edit all profiles.
     */
    public function __construct(private readonly Database $db, int $organizationId, private readonly MemberService $members, private readonly array $tariffs, public readonly ?string $field, public readonly bool $canEdit)
    {
        $this->fields = new ProfileFieldService($db, $organizationId);
    }

    /**
     * Find everybody without a date of accession. The suggestion is since when somebody has been in a role with a
     * tariff without a gap.
     * @return array<int,array{id:int,uuid:string,name:string,date:string,later:string}> Returns the people in the order of
     *         their names. "later" is the begin of a role that began after the suggested date in this year or later,
     *         otherwise empty. With a date of accession its tariff counts from this date.
     * @throws Exception
     */
    public function getSuggestions(): array
    {
        if ($this->field === null) {
            return array();
        }
        $roleIds = array_values(array_unique(array_filter(array_map(static fn (Tariff $tariff): ?int => $tariff->roleId, $this->tariffs))));
        $begins = array_diff_key($this->members->getContinuousMembers($roleIds), $this->getDates());
        $latest = array();
        foreach ($roleIds as $roleId) {
            foreach (array_intersect_key($this->members->getContinuousMembers(array($roleId)), $begins) as $userId => $begin) {
                $latest[$userId] = max($latest[$userId] ?? '', $begin);
            }
        }
        $names = $this->members->getNames(array_keys($begins));
        $uuids = $this->members->getUuids(array_keys($begins));
        $people = array();
        foreach ($begins as $userId => $begin) {
            $isLater = $latest[$userId] > $begin && $latest[$userId] >= substr(DATE_NOW, 0, 4) . '-01-01';
            $people[] = array('id' => $userId, 'uuid' => $uuids[$userId] ?? '', 'name' => $names[$userId] ?? '', 'date' => $begin, 'later' => $isLater ? $latest[$userId] : '');
        }
        usort($people, static fn (array $a, array $b): int => array(mb_strtolower($a['name']), $a['id']) <=> array(mb_strtolower($b['name']), $b['id']));

        return $people;
    }

    /**
     * Enter the suggested dates for the selected people.
     * @param array<mixed> $selection The dates that the user has seen (Y-m-d) by UUID of the person.
     * @return int Returns how many dates were entered.
     * @throws Exception if the user has no right to do it or if something has changed in the meantime
     */
    public function enter(array $selection): int
    {
        if (!$this->canEdit) {
            throw new Exception('SYS_NO_RIGHTS');
        }
        if ($this->field === null || $selection === array() || count($selection) > self::LIMIT) {
            throw new Exception('PLG_FINANCE_INVALID_SELECTION');
        }

        $people = array_column($this->getSuggestions(), null, 'uuid');
        foreach ($selection as $uuid => $date) {
            if (!isset($people[$uuid]) || $people[$uuid]['date'] !== $date) {
                throw new Exception('PLG_FINANCE_ENTRIES_CHANGED');
            }
        }

        $this->db->startTransaction();
        foreach ($selection as $uuid => $date) {
            $user = $this->fields->loadUser($people[$uuid]['id']);
            // the notification of the core would send one e-mail for every person
            $user->disableChangeNotification();
            $user->setValue($this->field, $date);
            $user->save();
        }
        $this->db->endTransaction();

        return count($selection);
    }

    /**
     * @return array<int,string> Returns the existing dates by user ID.
     * @throws Exception
     */
    private function getDates(): array
    {
        $statement = $this->db->queryPrepared(
            'SELECT usd_usr_id, usd_value FROM ' . TBL_USER_DATA . ' INNER JOIN ' . TBL_USER_FIELDS . ' ON usf_id = usd_usf_id WHERE usf_name_intern = ? AND usd_value IS NOT NULL AND usd_value <> \'\'',
            array($this->field)
        );
        $dates = array();
        while ($row = $statement->fetch()) {
            $dates[(int)$row['usd_usr_id']] = (string)$row['usd_value'];
        }

        return $dates;
    }
}
