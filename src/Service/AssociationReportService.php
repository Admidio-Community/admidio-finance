<?php
/**
 ***********************************************************************************************
 * Lists for the associations
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Language;
use AdmidioPlugin\Finance\Association\Association;
use AdmidioPlugin\Finance\Association\Membership;
use AdmidioPlugin\Finance\Export\Table;

/**
 * Creates the lists with which the club reports its members to an association, and remembers who was reported.
 */
final class AssociationReportService
{
    /** Everybody whose start, change or end was not reported yet. */
    public const OPEN = 'open';
    /** Everybody who has joined the association since a day, also if they were reported. */
    public const SINCE = 'since';
    /** Everybody whose last day in the association is not before a day, also if it was reported. */
    public const LEFT_SINCE = 'left_since';
    /** Everybody who belongs to the association today, for the comparison once a year. */
    public const ALL = 'all';
    public const KINDS = array(self::OPEN, self::SINCE, self::LEFT_SINCE, self::ALL);

    /** What has to be reported about a person, see getTypes(). */
    public const JOIN = 'join';
    public const CHANGE = 'change';
    public const LEAVE = 'leave';

    /** Names of reported values that are no profile fields. */
    public const LEVEL = 'level';
    public const MAIN = 'main';

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param AssociationMemberService $memberships Who belongs to the associations. Its right to edit is needed here as well,
     *        because the lists contain addresses and birthdays.
     * @param MemberService $members For names and profile fields.
     */
    public function __construct(private readonly Database $db, private readonly AssociationMemberService $memberships, private readonly MemberService $members)
    {
    }

    /**
     * Find out what has to be reported about people. An end counts more than a change, because the association gets the
     * current values with it anyway. An end in the future can be reported in advance.
     * @param Association $association The association.
     * @param array<int,Membership> $entries Memberships by ID of the person.
     * @return array<int,array{type:string,changes:array<int,string>}> Returns JOIN, CHANGE or LEAVE and the names of the
     *         changed values by ID of the person. Whoever has nothing to report is missing.
     * @throws Exception
     */
    public function getTypes(Association $association, array $entries): array
    {
        $current = $this->getChecksums($association, array_filter($entries, static fn (Membership $entry): bool => $entry->reportedData !== ''));
        $types = array();
        foreach ($entries as $userId => $entry) {
            $reported = json_decode($entry->reportedData, true) ?: array();
            // a value that was chosen for the list after the report is no change of the person
            $changes = array_keys(array_diff_assoc(array_intersect_key($current[$userId] ?? array(), $reported), $reported));
            $type = match (true) {
                $entry->reported === '' && $entry->isCurrent(DATE_NOW) => self::JOIN,
                $entry->end !== '' && $entry->endReported === '' => self::LEAVE,
                $changes !== array() && $entry->isCurrent(DATE_NOW) => self::CHANGE,
                default => ''
            };
            if ($type !== '') {
                $types[$userId] = array('type' => $type, 'changes' => $type === self::CHANGE ? array_map(self::getLabel(...), $changes) : array());
            }
        }

        return $types;
    }

    /**
     * Create checksums of everything that is reported. They show later which value has changed, without storing the
     * values a second time. The number of the association is missing, because the association knows it best.
     * @param Association $association The association.
     * @param array<int,Membership> $entries Memberships by ID of the person.
     * @return array<int,array<string,string>> Returns the checksums by ID of the person and name of the value.
     * @throws Exception
     */
    private function getChecksums(Association $association, array $entries): array
    {
        $ids = array_keys($entries);
        $fields = array_merge(array('LAST_NAME', 'FIRST_NAME'), self::getFields($association));
        $people = $ids === array() ? array() : $this->members->getProfileValues($ids, $fields);
        $numbers = $ids !== array() && in_array(Association::FIELD_MEMBERNUMBER, $fields, true) ? $this->members->getMemberNumbers($ids) : null;
        $checksums = array();
        foreach ($entries as $userId => $entry) {
            $values = array(self::LEVEL => (string)$entry->levelId, self::MAIN => $entry->getMain());
            foreach ($fields as $field) {
                $values[$field] = match ($field) {
                    Association::FIELD_BEGIN => $entry->begin,
                    Association::FIELD_MEMBERNUMBER => $numbers[$userId] ?? '',
                    default => $people[$userId][$field] ?? ''
                };
            }
            $checksums[$userId] = array_map(static fn (string $value): string => substr(hash('sha256', $userId . '|' . $value), 0, 16), $values);
        }

        return $checksums;
    }

    /**
     * @param Association $association The association.
     * @return array<int,string> Returns the values that were chosen for the list and still exist.
     */
    private static function getFields(Association $association): array
    {
        global $gProfileFields;

        return array_values(array_filter($association->fields, static fn (string $field): bool
            => in_array($field, array(Association::FIELD_BEGIN, Association::FIELD_MEMBERNUMBER), true) || (int)$gProfileFields->getProperty($field, 'usf_id') > 0));
    }

    /**
     * @param string $field Name of a reported value.
     * @return string Returns its name for people.
     * @throws Exception
     */
    private static function getLabel(string $field): string
    {
        global $gL10n, $gProfileFields;

        return match ($field) {
            self::LEVEL => $gL10n->get('PLG_FINANCE_LEVEL'),
            self::MAIN => $gL10n->get('PLG_FINANCE_MEMBER_MAIN'),
            Association::FIELD_BEGIN => $gL10n->get('PLG_FINANCE_MEMBER_BEGIN'),
            Association::FIELD_MEMBERNUMBER => $gL10n->get('PLG_FINANCE_FIELD_MEMBERNUMBER'),
            default => Language::translateIfTranslationStrId((string)$gProfileFields->getProperty($field, 'usf_name', 'database'))
        };
    }

    /**
     * @param string $type JOIN, CHANGE or LEAVE.
     * @return string Returns its name for people.
     */
    public static function describeType(string $type): string
    {
        return $GLOBALS['gL10n']->get(match ($type) {
            self::JOIN => 'PLG_FINANCE_REPORT_JOIN',
            self::CHANGE => 'PLG_FINANCE_REPORT_CHANGE',
            default => 'PLG_FINANCE_REPORT_LEAVE'
        });
    }

    /**
     * Find the people of a list.
     * @param Association $association The association.
     * @param string $kind One of KINDS.
     * @param string $since The first day for SINCE and LEFT_SINCE as YYYY-MM-DD.
     * @param string $levelUuid UUID of a level, empty for all levels.
     * @return array<int,Membership> Returns the memberships by ID of the person in the order of their names.
     * @throws Exception if the user has no right to see the list
     */
    public function getEntries(Association $association, string $kind, string $since = '', string $levelUuid = ''): array
    {
        if (!$this->memberships->canEdit) {
            throw new Exception('SYS_NO_RIGHTS');
        }
        $all = $this->memberships->getMemberships($association);
        $types = $kind === self::OPEN ? $this->getTypes($association, $all) : array();
        $entries = array_filter($all, static fn (Membership $membership): bool => ($levelUuid === '' || $association->levels[$membership->levelId]->uuid === $levelUuid)
            && match ($kind) {
                self::OPEN => isset($types[$membership->userId]),
                self::SINCE => $membership->isCurrent(DATE_NOW) && $membership->begin >= $since,
                self::LEFT_SINCE => $membership->end !== '' && $membership->end >= $since,
                default => $membership->isCurrent(DATE_NOW)
            });
        $names = $this->members->getNames(array_keys($entries));
        uksort($entries, static fn (int $a, int $b): int => strcoll(mb_strtolower($names[$a] ?? ''), mb_strtolower($names[$b] ?? '')));

        return $entries;
    }

    /**
     * Find everybody who left the club without a last day in the association. They would be missing in the lists.
     * @param Association $association The association.
     * @return array<int,string> Returns the names by ID of the person.
     * @throws Exception
     */
    public function getMissingEnds(Association $association): array
    {
        $open = array_filter($this->memberships->getMemberships($association), static fn (Membership $membership): bool => $membership->end === '');

        return $this->members->getNames(array_keys(array_diff_key($open, $this->memberships->getClubMembers())));
    }

    /**
     * Create the file for the association.
     * @param Association $association The association.
     * @param array<int,Membership> $entries The people of getEntries().
     * @param string $kind The list, one of KINDS.
     * @return Table Returns the list. Missing values stay empty.
     * @throws Exception
     */
    public function createTable(Association $association, array $entries, string $kind = self::ALL): Table
    {
        global $gL10n, $gProfileFields;

        $fields = self::getFields($association);
        $types = $kind === self::OPEN ? $this->getTypes($association, $entries) : array();
        $withEnd = in_array($kind, array(self::OPEN, self::LEFT_SINCE), true);
        $number = $gL10n->get('PLG_FINANCE_MEMBER_NUMBER', array($association->getLabel()));
        $main = $gL10n->get('PLG_FINANCE_MEMBER_MAIN');
        $columns = $kind === self::OPEN ? array($gL10n->get('PLG_FINANCE_REPORT_TYPE') => Table::TEXT, $gL10n->get('PLG_FINANCE_REPORT_CHANGED') => Table::TEXT) : array();
        $columns += array($gL10n->get('SYS_LASTNAME') => Table::TEXT, $gL10n->get('SYS_FIRSTNAME') => Table::TEXT, $gL10n->get('PLG_FINANCE_LEVEL') => Table::TEXT, $number => Table::TEXT);
        if ($association->hasMainMembers()) {
            $columns += array($main . ' ' . $gL10n->get('SYS_LASTNAME') => Table::TEXT, $main . ' ' . $gL10n->get('SYS_FIRSTNAME') => Table::TEXT, $main . ' ' . $number => Table::TEXT);
        }
        foreach ($fields as $field) {
            $columns[self::getLabel($field)] = in_array($field, array(Association::FIELD_BEGIN, 'BIRTHDAY'), true) ? Table::DATE : Table::TEXT;
        }

        if ($withEnd) {
            $columns[$gL10n->get('PLG_FINANCE_REPORT_LEFT_DAY')] = Table::DATE;
        }

        $ids = array_keys($entries);
        $people = $this->members->getProfileValues($ids, array_merge(array('LAST_NAME', 'FIRST_NAME'), $fields));
        $numbers = in_array(Association::FIELD_MEMBERNUMBER, $fields, true) ? $this->members->getMemberNumbers($ids) : null;
        $rows = array();
        foreach ($entries as $userId => $entry) {
            $person = $people[$userId] ?? array();
            $row = $kind === self::OPEN ? array(self::describeType($types[$userId]['type'] ?? self::JOIN), implode(', ', $types[$userId]['changes'] ?? array())) : array();
            array_push($row, $person['LAST_NAME'] ?? '', $person['FIRST_NAME'] ?? '', $association->levels[$entry->levelId]->name, $entry->number);
            if ($association->hasMainMembers()) {
                array_push($row, $entry->mainLastName, $entry->mainFirstName, $entry->mainNumber);
            }
            foreach ($fields as $field) {
                $value = $person[$field] ?? '';
                $row[] = match ($field) {
                    Association::FIELD_BEGIN => $entry->begin,
                    Association::FIELD_MEMBERNUMBER => $numbers[$userId] ?? '',
                    'BIRTHDAY' => $value,
                    default => $value === '' ? '' : (string)$gProfileFields->formatValue($field, $value, 'text')
                };
            }
            if ($withEnd) {
                $row[] = $entry->end;
            }
            $rows[] = $row;
        }

        // the name of a file must only contain simple characters
        $name = trim((string)preg_replace('/[^A-Za-z0-9]+/', '-', $association->getLabel()), '-');

        return new Table($gL10n->get($kind === self::LEFT_SINCE ? 'PLG_FINANCE_REPORT_LEFT_FILE' : 'PLG_FINANCE_REPORT_FILE') . ($name === '' ? '' : '-' . $name) . '-' . DATE_NOW, $columns, $rows);
    }

    /**
     * Remember that people were reported with their current values. Whoever has nothing to report is left out.
     * @param Association $association The association.
     * @param array<int,int> $userIds IDs of the people in the list that was sent.
     * @return int Returns the number of people.
     * @throws Exception if the user has no right to do it
     */
    public function markReported(Association $association, array $userIds): int
    {
        $open = array_intersect_key($this->getEntries($association, self::OPEN), array_flip($userIds));
        // reports before version 0.4.39 have no checksums, so changes count from now on
        $old = array_filter($this->memberships->getMemberships($association), static fn (Membership $entry): bool => $entry->reported !== '' && $entry->reportedData === '');
        $old = array_diff_key($old, $this->getTypes($association, $old));
        $checksums = $this->getChecksums($association, $open + $old);
        $this->db->startTransaction();
        foreach ($open as $userId => $entry) {
            // a last day that is already known is part of every report
            $this->db->queryPrepared(
                'UPDATE ' . AssociationService::TABLE_MEMBERS . ' SET fam_timestamp_reported = ?, fam_timestamp_end_reported = ?, fam_reported_data = ? WHERE fam_fas_id = ? AND fam_usr_id = ?',
                array(DATETIME_NOW, $entry->end === '' ? null : DATETIME_NOW, json_encode($checksums[$userId]), $association->id, $userId)
            );
        }
        foreach (array_keys($old) as $userId) {
            $this->db->queryPrepared('UPDATE ' . AssociationService::TABLE_MEMBERS . ' SET fam_reported_data = ? WHERE fam_fas_id = ? AND fam_usr_id = ?', array(json_encode($checksums[$userId]), $association->id, $userId));
        }
        $this->db->endTransaction();

        return count($open);
    }
}
