<?php
/**
 ***********************************************************************************************
 * Reads the members for the calculation
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\Calculation\Notice;
use AdmidioPlugin\Finance\Calculation\Person;
use AdmidioPlugin\Finance\Calculation\Tariff;
use DateTimeImmutable;

/**
 * Turns the members of one organization into the people of the calculation. It only reads.
 *
 * A member is everybody who had a role of the organization on at least one day of the year. Participants
 * of events do not count.
 */
final class MemberService
{
    private const NO_END = '9999-12-31';

    /** @var array<int,Notice> Problems that were found while reading. */
    private array $notices = array();

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The organization whose members are read.
     */
    public function __construct(private readonly Database $db, private readonly int $organizationId)
    {
    }

    /**
     * Read the members of a year.
     * @param int $year The calendar year.
     * @param array<int,Tariff> $tariffs The tariff list, for the profile fields it needs.
     * @param array<string,mixed> $settings The values of Plugin::getSettingValues().
     * @return array<int,Person> Returns the people by ID.
     * @throws Exception
     */
    public function getPeople(int $year, array $tariffs, array $settings): array
    {
        $this->notices = array();
        $birthdayId = $this->fieldId('usf_name_intern', 'BIRTHDAY');
        $entryId = $this->fieldId('usf_uuid', (string)($settings['finance_entry_field'] ?? ''));
        $fieldIds = array();
        foreach ($tariffs as $tariff) {
            if ($tariff->fieldId !== null) {
                $fieldIds[] = $tariff->fieldId;
            }
        }

        $roles = $this->roles($year);
        $birthdays = $this->fieldValues($birthdayId === null ? array() : array($birthdayId));
        $entries = $this->fieldValues($entryId === null ? array() : array($entryId));
        $numbers = $this->fieldValues(array_values(array_unique($fieldIds)));
        $payers = $this->getPayers((string)($settings['finance_payer_relation_type'] ?? ''));

        $people = array();
        foreach ($roles as $userId => $memberships) {
            $ends = array_column($memberships, 1);
            $payerIds = $payers[$userId] ?? array();
            $people[$userId] = new Person(
                $userId,
                self::date($birthdays[$userId][$birthdayId] ?? null),
                array_map(static fn (array $membership): string => $membership[0], $memberships),
                $payerIds[0] ?? null,
                self::date($entries[$userId][$entryId] ?? null),
                self::end(max($ends)),
                $numbers[$userId] ?? array(),
                array_map(static fn (array $membership): ?string => self::end($membership[1]), $memberships),
                array_slice($payerIds, 1)
            );
        }

        return $people;
    }

    /**
     * @return array<int,Notice> Returns the problems that getPeople() found.
     */
    public function getNotices(): array
    {
        return $this->notices;
    }

    /**
     * Read the names of people.
     * @param array<int,int> $userIds IDs of the people.
     * @return array<int,string> Returns "last name, first name" by ID.
     * @throws Exception
     */
    public function getNames(array $userIds): array
    {
        $names = array();
        // the list is split, because a query must not have too many parameters
        foreach (array_chunk(array_values(array_unique($userIds)), 500) as $ids) {
            $statement = $this->db->queryPrepared(
                'SELECT usr_id, last_name.usd_value AS last_name, first_name.usd_value AS first_name
                   FROM ' . TBL_USERS . '
              LEFT JOIN ' . TBL_USER_DATA . ' AS last_name
                     ON last_name.usd_usr_id = usr_id
                    AND last_name.usd_usf_id = (SELECT usf_id FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = \'LAST_NAME\')
              LEFT JOIN ' . TBL_USER_DATA . ' AS first_name
                     ON first_name.usd_usr_id = usr_id
                    AND first_name.usd_usf_id = (SELECT usf_id FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = \'FIRST_NAME\')
                  WHERE usr_id IN (' . Database::getQmForValues($ids) . ')',
                $ids
            );
            while ($row = $statement->fetch()) {
                $names[(int)$row['usr_id']] = implode(', ', array_filter(array((string)$row['last_name'], (string)$row['first_name']), static fn (string $name): bool => $name !== ''));
            }
        }

        return $names;
    }

    /**
     * Read names, addresses and e-mail addresses.
     * @param array<int,int> $userIds IDs of people.
     * @return array<int,array<string,string>> Returns the values by user ID and internal name of the profile field.
     * @throws Exception
     */
    public function getAddresses(array $userIds): array
    {
        return $this->getProfileValues($userIds, array('FIRST_NAME', 'LAST_NAME', 'STREET', 'POSTCODE', 'CITY', 'COUNTRY', 'EMAIL'));
    }

    /**
     * Read profile fields as they are stored.
     * @param array<int,int> $userIds IDs of people.
     * @param array<int,string> $fields Internal names of the profile fields.
     * @return array<int,array<string,string>> Returns the values by user ID and internal name of the profile field.
     * @throws Exception
     */
    public function getProfileValues(array $userIds, array $fields): array
    {
        $values = array();
        foreach (array_chunk(array_values(array_unique($userIds)), 500) as $ids) {
            $statement = $this->db->queryPrepared(
                'SELECT usd_usr_id, usf_name_intern, usd_value FROM ' . TBL_USER_DATA . ' INNER JOIN ' . TBL_USER_FIELDS . ' ON usf_id = usd_usf_id
                  WHERE usf_name_intern IN (' . Database::getQmForValues($fields) . ') AND usd_usr_id IN (' . Database::getQmForValues($ids) . ')',
                array_merge($fields, $ids)
            );
            while ($row = $statement->fetch()) {
                $values[(int)$row['usd_usr_id']][(string)$row['usf_name_intern']] = (string)$row['usd_value'];
            }
        }

        return $values;
    }

    /**
     * Read the member numbers from the profile field that Mitgliedsbeitrag uses as well.
     * @param array<int,int>|null $userIds IDs of people, null for everybody including former members.
     * @return array<int,string>|null Returns the numbers by user ID, null if the organization has no such field.
     * @throws Exception
     */
    public function getMemberNumbers(?array $userIds = null): ?array
    {
        $fieldId = (int)$this->db->queryPrepared('SELECT usf_id FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = ?', array($this->getMemberNumberField()))->fetchColumn();
        if ($fieldId === 0) {
            return null;
        }

        $numbers = array();
        foreach ($userIds === null ? array(array()) : array_chunk(array_values(array_unique($userIds)), 500) as $ids) {
            $statement = $this->db->queryPrepared('SELECT usd_usr_id, usd_value FROM ' . TBL_USER_DATA . ' WHERE usd_usf_id = ?' . ($userIds === null ? '' : ' AND usd_usr_id IN (' . Database::getQmForValues($ids) . ')'), array_merge(array($fieldId), $ids));
            while ($row = $statement->fetch()) {
                $numbers[(int)$row['usd_usr_id']] = trim((string)$row['usd_value']);
            }
        }

        return $numbers;
    }

    /**
     * @return string Returns the internal name of the profile field for the member number.
     */
    public function getMemberNumberField(): string
    {
        return 'MEMBERNUMBER' . $this->organizationId;
    }

    /**
     * Find the current members of roles.
     * @param array<int,int> $roleIds IDs of the roles.
     * @return array<int,string> Returns the first day of the oldest current membership by user ID.
     * @throws Exception
     */
    public function getCurrentMembers(array $roleIds): array
    {
        if ($roleIds === array()) {
            return array();
        }

        $statement = $this->db->queryPrepared(
            'SELECT mem_usr_id, MIN(mem_begin) AS begin_date
               FROM ' . TBL_MEMBERS . '
         INNER JOIN ' . TBL_ROLES . ' ON rol_id = mem_rol_id
         INNER JOIN ' . TBL_CATEGORIES . ' ON cat_id = rol_cat_id
         INNER JOIN ' . TBL_USERS . ' ON usr_id = mem_usr_id
              WHERE mem_rol_id IN (' . Database::getQmForValues($roleIds) . ')
                AND mem_begin <= ? AND mem_end >= ?
                AND rol_valid = true AND usr_valid = true
                AND (cat_org_id = ? OR cat_org_id IS NULL)
           GROUP BY mem_usr_id',
            array_merge(array_values($roleIds), array(DATE_NOW, DATE_NOW, $this->organizationId))
        );
        $members = array();
        while ($row = $statement->fetch()) {
            $members[(int)$row['mem_usr_id']] = (string)$row['begin_date'];
        }

        return $members;
    }

    /**
     * Find the current members of roles and since when they have been in at least one of them without a gap.
     * @param array<int,int> $roleIds IDs of the roles.
     * @return array<int,string> Returns the first day by user ID.
     * @throws Exception
     */
    public function getContinuousMembers(array $roleIds): array
    {
        $members = array_map(static fn (string $begin): string => substr($begin, 0, 10), $this->getCurrentMembers($roleIds));
        if ($members === array()) {
            return array();
        }

        $statement = $this->db->queryPrepared(
            'SELECT mem_usr_id, mem_begin, mem_end
               FROM ' . TBL_MEMBERS . '
              WHERE mem_rol_id IN (' . Database::getQmForValues($roleIds) . ')
                AND mem_begin <= mem_end
           ORDER BY mem_usr_id, mem_begin DESC',
            array_values($roleIds)
        );
        $periods = array();
        while ($row = $statement->fetch()) {
            $periods[(int)$row['mem_usr_id']][] = array(substr((string)$row['mem_begin'], 0, 10), substr((string)$row['mem_end'], 0, 10));
        }
        foreach ($members as $userId => $begin) {
            // a long period may begin before a short one, so the search is repeated until nothing changes
            do {
                $last = $begin;
                foreach ($periods[$userId] ?? array() as $period) {
                    if ($period[0] < $begin && self::nextDay($period[1]) >= $begin) {
                        $begin = $period[0];
                    }
                }
            } while ($begin !== $last);
            $members[$userId] = $begin;
        }

        return $members;
    }

    /**
     * @param array<int,int> $userIds IDs of people.
     * @return array<int,string> Returns their UUIDs by ID.
     * @throws Exception
     */
    public function getUuids(array $userIds): array
    {
        $uuids = array();
        foreach (array_chunk(array_values(array_unique($userIds)), 500) as $ids) {
            $statement = $this->db->queryPrepared('SELECT usr_id, usr_uuid FROM ' . TBL_USERS . ' WHERE usr_id IN (' . Database::getQmForValues($ids) . ')', $ids);
            while ($row = $statement->fetch()) {
                $uuids[(int)$row['usr_id']] = (string)$row['usr_uuid'];
            }
        }

        return $uuids;
    }

    /**
     * Read the roles of a year. Memberships that follow each other without a gap are one membership.
     * @param int $year The calendar year.
     * @return array<int,array<int,array{string,string}>> Returns user ID => role ID => first and last day.
     * @throws Exception
     */
    private function roles(int $year): array
    {
        $statement = $this->db->queryPrepared(
            'SELECT mem_usr_id, mem_rol_id, mem_begin, mem_end
               FROM ' . TBL_MEMBERS . '
         INNER JOIN ' . TBL_ROLES . ' ON rol_id = mem_rol_id
         INNER JOIN ' . TBL_CATEGORIES . ' ON cat_id = rol_cat_id
         INNER JOIN ' . TBL_USERS . ' ON usr_id = mem_usr_id
              WHERE mem_begin <= ?
                AND mem_begin <= mem_end
                AND cat_name_intern <> \'EVENTS\'
                AND (cat_org_id = ? OR cat_org_id IS NULL)
                AND usr_valid = true
           ORDER BY mem_usr_id, mem_rol_id, mem_begin, mem_end',
            array($year . '-12-31', $this->organizationId)
        );

        /** @var array<int,array<int,array<int,array{string,string}>>> $periods */
        $periods = array();
        while ($row = $statement->fetch()) {
            $userId = (int)$row['mem_usr_id'];
            $roleId = (int)$row['mem_rol_id'];
            $begin = substr((string)$row['mem_begin'], 0, 10);
            $end = substr((string)$row['mem_end'], 0, 10);
            $last = count($periods[$userId][$roleId] ?? array()) - 1;
            if ($last >= 0 && $begin <= self::nextDay($periods[$userId][$roleId][$last][1])) {
                $periods[$userId][$roleId][$last][1] = max($end, $periods[$userId][$roleId][$last][1]);
            } else {
                $periods[$userId][$roleId][] = array($begin, $end);
            }
        }

        $roles = array();
        foreach ($periods as $userId => $userPeriods) {
            foreach ($userPeriods as $roleId => $rolePeriods) {
                $inYear = array_values(array_filter($rolePeriods, static fn (array $period): bool => $period[1] >= $year . '-01-01'));
                if ($inYear === array()) {
                    continue;
                }
                if (count($inYear) > 1) {
                    $this->notices[] = new Notice(Notice::ROLE_GAP, array($userId));
                }
                $roles[$userId][$roleId] = array($inYear[0][0], $inYear[count($inYear) - 1][1]);
            }
        }

        return $roles;
    }

    /**
     * Read who pays for whom. The relationship is stored in both directions, only one of them is read.
     * @param string $typeUuid UUID of the relationship type, empty if families are not used.
     * @return array<int,array<int,int>> Returns user ID => IDs of the main members.
     * @throws Exception
     */
    public function getPayers(string $typeUuid): array
    {
        if ($typeUuid === '') {
            return array();
        }
        $exists = $this->db->queryPrepared('SELECT COUNT(*) FROM ' . TBL_USER_RELATION_TYPES . ' WHERE urt_uuid = ?', array($typeUuid))->fetchColumn();
        if ((int)$exists === 0) {
            $this->notices[] = new Notice(Notice::RELATION_MISSING);
            return array();
        }
        $statement = $this->db->queryPrepared(
            'SELECT ure_usr_id1, ure_usr_id2
               FROM ' . TBL_USER_RELATIONS . '
         INNER JOIN ' . TBL_USER_RELATION_TYPES . ' ON urt_id = ure_urt_id
              WHERE urt_uuid = ?
                AND ure_usr_id1 <> ure_usr_id2
           ORDER BY ure_usr_id1, ure_usr_id2',
            array($typeUuid)
        );

        $payers = array();
        while ($row = $statement->fetch()) {
            $payers[(int)$row['ure_usr_id1']][] = (int)$row['ure_usr_id2'];
        }

        return $payers;
    }

    /**
     * Find a profile field.
     * @param string $column The column to search, "usf_uuid" or "usf_name_intern".
     * @param string $value The value to find.
     * @return int|null Returns the ID, null if there is no such field.
     * @throws Exception
     */
    private function fieldId(string $column, string $value): ?int
    {
        if ($value === '') {
            return null;
        }
        $id = $this->db->queryPrepared('SELECT usf_id FROM ' . TBL_USER_FIELDS . ' WHERE ' . $column . ' = ?', array($value))->fetchColumn();

        return $id === false ? null : (int)$id;
    }

    /**
     * Read the values of profile fields.
     * @param array<int,int> $fieldIds IDs of the fields.
     * @return array<int,array<int,string>> Returns user ID => field ID => value.
     * @throws Exception
     */
    private function fieldValues(array $fieldIds): array
    {
        if ($fieldIds === array()) {
            return array();
        }
        $statement = $this->db->queryPrepared(
            'SELECT usd_usr_id, usd_usf_id, usd_value
               FROM ' . TBL_USER_DATA . '
              WHERE usd_usf_id IN (' . Database::getQmForValues($fieldIds) . ')',
            $fieldIds
        );

        $values = array();
        while ($row = $statement->fetch()) {
            $values[(int)$row['usd_usr_id']][(int)$row['usd_usf_id']] = (string)$row['usd_value'];
        }

        return $values;
    }

    /**
     * @param string|null $value Value of a profile field.
     * @return string|null Returns the date, null if the value is empty or no date.
     */
    private static function date(?string $value): ?string
    {
        $date = substr((string)$value, 0, 10);

        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts) === 1 && checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]) ? $date : null;
    }

    /**
     * @param string $end Last day of a membership.
     * @return string|null Returns the day, null if the membership has no end.
     */
    private static function end(string $end): ?string
    {
        return $end === self::NO_END ? null : $end;
    }

    /**
     * @param string $day A day.
     * @return string Returns the following day.
     */
    private static function nextDay(string $day): string
    {
        return $day === self::NO_END ? $day : (new DateTimeImmutable($day))->modify('+1 day')->format('Y-m-d');
    }
}
