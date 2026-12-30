<?php
/**
 ***********************************************************************************************
 * Who belongs to an association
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
use AdmidioPlugin\Finance\Association\Association;
use AdmidioPlugin\Finance\Association\Level;
use AdmidioPlugin\Finance\Association\Membership;
use AdmidioPlugin\Finance\Calculation\Person;
use AdmidioPlugin\Finance\Calculation\Tariff;
use DateTimeImmutable;

/**
 * Stores who belongs to an association. A person has one level in each association.
 */
final class AssociationMemberService
{
    /**
     * @param Database $db The database, normally the global $gDb.
     * @param AssociationService $associations The associations of the organization.
     * @param MemberService $members The members of the organization.
     * @param bool $canEdit Whether the current user may enter something.
     */
    public function __construct(private readonly Database $db, private readonly AssociationService $associations, private readonly MemberService $members, public readonly bool $canEdit)
    {
    }

    /**
     * @param Association $association An association.
     * @return array<int,Membership> Returns everybody who belongs or belonged to it by ID of the person.
     * @throws Exception
     */
    public function getMemberships(Association $association): array
    {
        $statement = $this->db->queryPrepared('SELECT * FROM ' . AssociationService::TABLE_MEMBERS . ' WHERE fam_fas_id = ? ORDER BY fam_id', array($association->id));
        $memberships = array();
        while ($row = $statement->fetch()) {
            $memberships[(int)$row['fam_usr_id']] = new Membership(
                (int)$row['fam_usr_id'],
                (int)$row['fam_fal_id'],
                substr((string)$row['fam_begin'], 0, 10),
                substr((string)$row['fam_end'], 0, 10),
                (string)$row['fam_number'],
                (string)$row['fam_main_last_name'],
                (string)$row['fam_main_first_name'],
                (string)$row['fam_main_number'],
                (bool)$row['fam_is_proven'],
                substr((string)$row['fam_consent_date'], 0, 10),
                (string)$row['fam_timestamp_reported'],
                (string)$row['fam_timestamp_end_reported'],
                (string)$row['fam_reported_data']
            );
        }

        return $memberships;
    }

    /**
     * @return array<int,string> Returns the names of everybody who has a role of the club today, in alphabetical order.
     * @throws Exception
     */
    public function getClubMembers(): array
    {
        $people = array_filter($this->members->getPeople((int)substr(DATE_NOW, 0, 4), array(), array()), static fn (Person $person): bool
            => ($person->exit === null || $person->exit >= DATE_NOW) && array_filter($person->roles, static fn (?string $begin): bool => $begin === null || $begin <= DATE_NOW) !== array());
        $names = $this->members->getNames(array_keys($people));
        uasort($names, static fn (string $a, string $b): int => strcoll(mb_strtolower($a), mb_strtolower($b)));

        return $names;
    }

    /**
     * Enter or change the membership of a person. Whoever comes back or gets another last day has to be reported again.
     * AssociationReportService finds all other changes.
     * @param Association $association The association.
     * @param int $userId ID of the person.
     * @param array<string,mixed> $values The values level (UUID), number, begin, end, main_last_name, main_first_name, main_number, proven, consent and consent_text.
     * @return void
     * @throws Exception if the user has no right to do it or a value is wrong
     */
    public function save(Association $association, int $userId, array $values): void
    {
        if (!$this->canEdit) {
            throw new Exception('SYS_NO_RIGHTS');
        }
        $old = $this->getMemberships($association)[$userId] ?? null;
        if ($old === null && !isset($this->getClubMembers()[$userId])) {
            throw new Exception('PLG_FINANCE_INVALID_SELECTION');
        }
        $this->store($association, $userId, $values, $old);
    }

    /**
     * Check the values and store them.
     * @param Association $association The association.
     * @param int $userId ID of the person.
     * @param array<string,mixed> $values The values of save().
     * @param Membership|null $old What is stored so far, null for a new membership.
     * @return void
     * @throws Exception if a value is wrong
     */
    private function store(Association $association, int $userId, array $values, ?Membership $old): void
    {
        $level = self::findLevel($association, (string)($values['level'] ?? ''));
        $begin = self::date($values, 'begin', 'PLG_FINANCE_MEMBER_BEGIN');
        $end = self::date($values, 'end', 'PLG_FINANCE_MEMBER_END');
        $consent = self::date($values, 'consent', 'PLG_FINANCE_MEMBER_CONSENT');
        if ($begin === '') {
            throw new Exception('SYS_FIELD_EMPTY', array($GLOBALS['gL10n']->get('PLG_FINANCE_MEMBER_BEGIN')));
        }
        if ($end !== '' && $end < $begin) {
            throw new Exception('SYS_FIELD_INVALID_INPUT', array($GLOBALS['gL10n']->get('PLG_FINANCE_MEMBER_END')));
        }
        // a level without a main member must not keep the data of another person
        $main = array('fam_main_last_name' => '', 'fam_main_first_name' => '', 'fam_main_number' => '');
        if ($level->isMainRequired) {
            $main = array(
                'fam_main_last_name' => AssociationService::text($values, 'main_last_name', 100, 'SYS_LASTNAME'),
                'fam_main_first_name' => AssociationService::text($values, 'main_first_name', 100, 'SYS_FIRSTNAME'),
                'fam_main_number' => AssociationService::text($values, 'main_number', 50, 'PLG_FINANCE_MEMBER_MAIN_NUMBER')
            );
        }

        $record = new Entity($this->db, AssociationService::TABLE_MEMBERS, 'fam');
        if ($old === null) {
            $record->setValue('fam_fas_id', $association->id);
            $record->setValue('fam_usr_id', $userId);
        } else {
            $record->readDataByColumns(array('fam_fas_id' => $association->id, 'fam_usr_id' => $userId));
            $isRejoined = !$old->isCurrent(DATE_NOW) && ($end === '' || $end >= DATE_NOW);
            if ($isRejoined) {
                $record->setValue('fam_timestamp_reported', null);
                $record->setValue('fam_reported_data', null);
            } elseif ($old->reported !== '' && $old->reportedData === '') {
                // reports before version 0.4.39 have no checksums, so an empty one marks what is different now
                $changes = array_filter(array(
                    AssociationReportService::LEVEL => $old->levelId !== $level->id,
                    AssociationReportService::MAIN => array_values($main) !== array($old->mainLastName, $old->mainFirstName, $old->mainNumber)
                ));
                if ($changes !== array()) {
                    $record->setValue('fam_reported_data', json_encode(array_fill_keys(array_keys($changes), '')));
                }
            }
            if ($old->end !== $end) {
                $record->setValue('fam_timestamp_end_reported', null);
            }
        }
        foreach ($main + array(
            'fam_fal_id' => $level->id,
            'fam_number' => AssociationService::text($values, 'number', 50, 'PLG_FINANCE_MEMBER_NUMBER'),
            'fam_begin' => $begin,
            'fam_end' => $end === '' ? null : $end,
            'fam_is_proven' => $level->isProofRequired && !empty($values['proven']) ? 1 : 0,
            'fam_consent_date' => $consent === '' ? null : $consent
        ) as $column => $value) {
            $record->setValue($column, $value);
        }
        if (isset($values['consent_text'])) {
            $record->setValue('fam_consent_text', AssociationService::text($values, 'consent_text', 1000, 'PLG_FINANCE_MEMBER_CONSENT'));
        }
        $record->save();
    }

    /**
     * Delete a membership that was entered by mistake.
     * @param Association $association The association.
     * @param int $userId ID of the person.
     * @return void
     * @throws Exception if the user has no right to do it
     */
    public function delete(Association $association, int $userId): void
    {
        if (!$this->canEdit) {
            throw new Exception('SYS_NO_RIGHTS');
        }
        $this->db->queryPrepared('DELETE FROM ' . AssociationService::TABLE_MEMBERS . ' WHERE fam_fas_id = ? AND fam_usr_id = ?', array($association->id, $userId));
    }

    /**
     * Enter all current members of a role. Whoever was entered before stays as is.
     * @param Association $association The association.
     * @param string $levelUuid UUID of the level they get.
     * @param int $roleId ID of the role. Only roles of the organization have members here.
     * @return int Returns the number of new people.
     * @throws Exception if the user has no right to do it or the level is wrong
     */
    public function adopt(Association $association, string $levelUuid, int $roleId): int
    {
        if (!$this->canEdit) {
            throw new Exception('SYS_NO_RIGHTS');
        }
        self::findLevel($association, $levelUuid);
        $new = array_diff_key($this->members->getCurrentMembers(array($roleId)), $this->getMemberships($association));
        $club = $this->getClubMembers();
        $this->db->startTransaction();
        foreach (array_intersect_key($new, $club) as $userId => $begin) {
            $this->store($association, $userId, array('level' => $levelUuid, 'begin' => substr($begin, 0, 10)), null);
        }
        $this->db->endTransaction();

        return count(array_intersect_key($new, $club));
    }

    /**
     * Turn the levels with an amount into tariffs. Their IDs are negative, so that they never meet a tariff of the club.
     * @return array<int,Tariff> Returns the tariffs by ID. Each one belongs to a role with the same ID, see getRoles().
     * @throws Exception
     */
    public function getTariffs(): array
    {
        $tariffs = array();
        foreach ($this->associations->getAll() as $association) {
            foreach ($association->isCollected ? $association->levels : array() as $level) {
                if ($level->amount !== null) {
                    $tariffs[-$level->id] = new Tariff(-$level->id, $association->getLabel() . ' ' . $level->name, -$level->id, amount: $level->amount, period: $association->period, group: 'association ' . $association->uuid, association: $association->name);
                }
            }
        }

        return $tariffs;
    }

    /**
     * Find everybody for whom an association gets a fee in a year.
     * @param int $year The calendar year.
     * @return array<int,array<int,array{string,string|null}>> Returns the first and the last day by ID of the person and ID of the role.
     * @throws Exception
     */
    public function getRoles(int $year): array
    {
        $tariffs = $this->getTariffs();
        $roles = array();
        foreach ($tariffs === array() ? array() : $this->associations->getAll() as $association) {
            foreach ($this->getMemberships($association) as $userId => $membership) {
                if (isset($tariffs[-$membership->levelId]) && $membership->begin <= $year . '-12-31' && $membership->isCurrent($year . '-01-01')) {
                    $roles[$userId][-$membership->levelId] = array($membership->begin, $membership->end === '' ? null : $membership->end);
                }
            }
        }

        return $roles;
    }

    /**
     * @param Association $association The association.
     * @param string $uuid UUID of a level.
     * @return Level Returns the level.
     * @throws Exception if the association has no such level
     */
    private static function findLevel(Association $association, string $uuid): Level
    {
        foreach ($association->levels as $level) {
            if ($level->uuid === $uuid) {
                return $level;
            }
        }

        throw new Exception('PLG_FINANCE_INVALID_SELECTION');
    }

    /**
     * @param array<string,mixed> $values The values of a form.
     * @param string $key Name of the value.
     * @param string $label ID of the text that names the value.
     * @return string Returns the date as YYYY-MM-DD or an empty text.
     * @throws Exception if the value is no date
     */
    public static function date(array $values, string $key, string $label): string
    {
        $value = AssociationService::text($values, $key, 10, $label);
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($value !== '' && ($date === false || $date->format('Y-m-d') !== $value || $value < '1901-01-01')) {
            throw new Exception('SYS_FIELD_INVALID_INPUT', array($GLOBALS['gL10n']->get($label)));
        }

        return $value;
    }
}
