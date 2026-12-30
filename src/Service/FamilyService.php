<?php
/**
 ***********************************************************************************************
 * Connects the members of family roles with their payer
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use Admidio\Users\Entity\UserRelation;
use Admidio\Users\Entity\UserRelationType;
use AdmidioPlugin\Finance\Migration\Family;
use AdmidioPlugin\Finance\Migration\FamilyPlanner;
use AdmidioPlugin\Finance\Migration\MembershipFee;
use DateTimeImmutable;
use Ramsey\Uuid\Uuid;

/**
 * Reads the family roles of Mitgliedsbeitrag and creates the relationships to the payers. The roles stay as
 * they are. Every created relationship is recorded, so that exactly these can be removed again.
 */
final class FamilyService
{
    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The organization whose roles are read.
     * @param string $typeUuid UUID of the relationship type that leads to the payer.
     */
    public function __construct(private readonly Database $db, private readonly int $organizationId, private readonly string $typeUuid)
    {
    }

    /**
     * Without a relationship type there is nothing to connect.
     * @return bool Returns true if the selected type exists and has a counterpart.
     * @throws Exception
     */
    public function hasRelationType(): bool
    {
        return isset((new SourceService($this->db, $this->organizationId))->getRelationTypes()[$this->typeUuid]);
    }

    /**
     * Plan the families.
     * @param MembershipFee $source The preferences of Mitgliedsbeitrag.
     * @return array<int,Family> Returns the families by key.
     * @throws Exception
     */
    public function getFamilies(MembershipFee $source): array
    {
        // an empty prefix would turn every role into a family
        if (!$source->hasValidPrefixes()) {
            return array();
        }

        $adult = (new DateTimeImmutable(DATE_NOW))->modify('-18 years')->format('Y-m-d');
        $statement = $this->db->queryPrepared(
            'SELECT rol_id, rol_name, mem_usr_id, mem_leader, iban.usd_value AS iban, birthday.usd_value AS birthday
               FROM ' . TBL_ROLES . '
         INNER JOIN ' . TBL_CATEGORIES . ' ON cat_id = rol_cat_id
         INNER JOIN ' . TBL_MEMBERS . ' ON mem_rol_id = rol_id
         INNER JOIN ' . TBL_USERS . ' ON usr_id = mem_usr_id
          LEFT JOIN ' . TBL_USER_DATA . ' AS iban
                 ON iban.usd_usr_id = mem_usr_id
                AND iban.usd_usf_id = (SELECT usf_id FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = \'IBAN\')
          LEFT JOIN ' . TBL_USER_DATA . ' AS birthday
                 ON birthday.usd_usr_id = mem_usr_id
                AND birthday.usd_usf_id = (SELECT usf_id FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = \'BIRTHDAY\')
              WHERE rol_valid = true
                AND rol_cost IS NOT NULL
                AND rol_cost_period IS NOT NULL
                AND (cat_org_id = ? OR cat_org_id IS NULL)
                AND mem_begin <= ?
                AND mem_end >= ?
                AND usr_valid = true
           ORDER BY rol_name, rol_id, mem_usr_id',
            array($this->organizationId, DATE_NOW, DATE_NOW)
        );

        $roles = array();
        while ($row = $statement->fetch()) {
            if ($source->isFamily((string)$row['rol_name'])) {
                $roles[(int)$row['rol_id']][(int)$row['mem_usr_id']] = array(
                    'leader' => (bool)$row['mem_leader'],
                    'iban' => trim((string)$row['iban']) !== '',
                    'minor' => (string)$row['birthday'] !== '' && substr((string)$row['birthday'], 0, 10) > $adult
                );
            }
        }

        $payers = (new MemberService($this->db, $this->organizationId))->getPayers($this->typeUuid);
        $families = array();
        foreach ((new FamilyPlanner($payers))->plan($roles) as $family) {
            $families[$family->key()] = $family;
        }

        return $families;
    }

    /**
     * Connect everybody in the selected families with the payer. Either all families are saved or none.
     * @param MembershipFee $source The preferences of Mitgliedsbeitrag.
     * @param array<int|string,mixed> $selection Key of the family => ID of the payer. Empty entries are ignored.
     * @return int Returns the number of families.
     * @throws Exception if nothing is selected or the data have changed since the page was shown
     */
    public function link(MembershipFee $source, array $selection): int
    {
        $selection = array_filter(array_map(static fn (mixed $payer): int => is_scalar($payer) ? (int)$payer : -1, $selection));
        if ($selection === array()) {
            throw new Exception('PLG_FINANCE_FAMILIES_NOTHING_SELECTED');
        }
        $type = new UserRelationType($this->db);
        if (!$this->hasRelationType() || !$type->readDataByUuid($this->typeUuid)) {
            throw new Exception('PLG_FINANCE_NOTICE_RELATION_MISSING');
        }

        $families = $this->getFamilies($source);
        $payers = (new MemberService($this->db, $this->organizationId))->getPayers($this->typeUuid);
        foreach ($selection as $key => $payerId) {
            if (!isset($families[$key]) || !$families[$key]->canBeLinked() || !in_array($payerId, $families[$key]->candidates, true)) {
                throw new Exception('PLG_FINANCE_FAMILIES_CHANGED');
            }
        }

        $run = (string)Uuid::uuid4();
        $this->db->startTransaction();
        foreach ($selection as $key => $payerId) {
            foreach ($families[$key]->memberIds as $memberId) {
                if ($memberId !== $payerId && ($payers[$memberId] ?? array()) === array()) {
                    $this->create($type, $memberId, $payerId, $run);
                }
            }
        }
        $this->db->endTransaction();

        return count($selection);
    }

    /**
     * Read what has been created. Relationships that somebody has removed since then do not count any more.
     * @return array<int,array{run:string,time:string,userId:int,count:int}> Returns the runs, the latest one first.
     * @throws Exception
     */
    public function getRuns(): array
    {
        $statement = $this->db->queryPrepared(
            'SELECT ffl_run, MIN(ffl_timestamp_create) AS time, MIN(ffl_usr_id_create) AS user_id, COUNT(*) AS number
               FROM ' . self::table() . '
              WHERE ffl_org_id = ?
           GROUP BY ffl_run
           ORDER BY MIN(ffl_id) DESC',
            array($this->organizationId)
        );

        $runs = array();
        while ($row = $statement->fetch()) {
            $runs[] = array('run' => (string)$row['ffl_run'], 'time' => (string)$row['time'], 'userId' => (int)$row['user_id'], 'count' => (int)$row['number']);
        }

        return $runs;
    }

    /**
     * Remove the relationships of one run. All others stay.
     * @param string $run The run of getRuns().
     * @return int Returns the number of removed connections.
     * @throws Exception
     */
    public function undo(string $run): int
    {
        $ids = $this->db->queryPrepared(
            'SELECT ffl_ure_id FROM ' . self::table() . ' WHERE ffl_org_id = ? AND ffl_run = ?',
            array($this->organizationId, $run)
        )->fetchAll(\PDO::FETCH_COLUMN);

        $this->db->startTransaction();
        foreach ($ids as $id) {
            // the record of the run is deleted with the relationship
            (new UserRelation($this->db, (int)$id))->delete();
        }
        $this->db->endTransaction();

        return count($ids);
    }

    /**
     * Create one relationship in both directions and record it.
     * @param UserRelationType $type The type that leads to the payer.
     * @param int $memberId The person somebody else pays for.
     * @param int $payerId The payer.
     * @param string $run Identifies everything that is created together.
     * @return void
     * @throws Exception
     */
    private function create(UserRelationType $type, int $memberId, int $payerId, string $run): void
    {
        $id = AdmissionService::connect($this->db, $type, $memberId, $payerId);
        $this->db->queryPrepared(
            'INSERT INTO ' . self::table() . ' (ffl_org_id, ffl_ure_id, ffl_run, ffl_usr_id_create, ffl_timestamp_create) VALUES (?, ?, ?, ?, ?)',
            array($this->organizationId, $id, $run, $GLOBALS['gCurrentUserId'] ?: null, DATETIME_NOW)
        );
    }

    /**
     * @return string Returns the name of the table with the created relationships.
     */
    private static function table(): string
    {
        return TABLE_PREFIX . '_finance_family_links';
    }
}
