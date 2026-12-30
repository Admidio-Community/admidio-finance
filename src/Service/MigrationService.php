<?php
/**
 ***********************************************************************************************
 * Reads what the plugin Mitgliedsbeitrag has stored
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
use AdmidioPlugin\Finance\Migration\MembershipFee;
use AdmidioPlugin\Finance\Migration\Suggestion;

/**
 * Reads the preferences of the plugin Mitgliedsbeitrag and the roles of one organization. It only reads.
 */
final class MigrationService
{
    /** Mitgliedsbeitrag shares this table with other plugins, its names begin with PREFIX. */
    private const TABLE = '_plugin_preferences';
    private const PREFIX = 'PMB__';

    /** @var array<int,string>|null */
    private ?array $roleNames = null;

    /** @var array<int,string>|null */
    private ?array $fieldNames = null;

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The organization whose roles are read.
     */
    public function __construct(private readonly Database $db, private readonly int $organizationId)
    {
    }

    /**
     * Read the preferences of Mitgliedsbeitrag.
     * @return MembershipFee|null Returns the preferences, null if the organization does not use this plugin.
     * @throws Exception
     */
    public function getMembershipFee(): ?MembershipFee
    {
        $table = TABLE_PREFIX . self::TABLE;
        if (!$this->db->tableExists($table)) {
            return null;
        }

        // the underscore is a wildcard in SQL, therefore the prefix is compared here
        $statement = $this->db->queryPrepared('SELECT plp_name, plp_value FROM ' . $table . ' WHERE plp_org_id = ?', array($this->organizationId));
        $preferences = array();
        while ($row = $statement->fetch()) {
            if (str_starts_with((string)$row['plp_name'], self::PREFIX)) {
                $preferences[substr((string)$row['plp_name'], strlen(self::PREFIX))] = (string)$row['plp_value'];
            }
        }

        return $preferences === array() ? null : new MembershipFee($preferences);
    }

    /**
     * Suggest the tariffs.
     * @param MembershipFee $source The preferences of Mitgliedsbeitrag.
     * @return array<int,Suggestion> Returns the suggestions.
     * @throws Exception
     */
    public function getSuggestions(MembershipFee $source): array
    {
        $statement = $this->db->queryPrepared(
            'SELECT rol_id, rol_name, rol_cost, rol_cost_period
               FROM ' . TBL_ROLES . '
         INNER JOIN ' . TBL_CATEGORIES . ' ON cat_id = rol_cat_id
              WHERE rol_valid = true
                AND rol_cost IS NOT NULL
                AND rol_cost_period IS NOT NULL
                AND (cat_org_id = ? OR cat_org_id IS NULL)
           ORDER BY rol_name, rol_id',
            array($this->organizationId)
        );

        $roles = array();
        while ($row = $statement->fetch()) {
            $roles[(int)$row['rol_id']] = array('name' => (string)$row['rol_name'], 'cost' => (float)$row['rol_cost'], 'period' => (int)$row['rol_cost_period']);
        }

        return $source->getSuggestions($roles, $this->getRoleNames(), $this->getFieldNames());
    }

    /**
     * @return array<int,string> Returns the translated names of all roles of the organization by ID.
     * @throws Exception
     */
    public function getRoleNames(): array
    {
        return $this->roleNames ??= $this->names(
            'SELECT rol_id AS id, rol_name AS name
               FROM ' . TBL_ROLES . '
         INNER JOIN ' . TBL_CATEGORIES . ' ON cat_id = rol_cat_id
              WHERE cat_org_id = ? OR cat_org_id IS NULL'
        );
    }

    /**
     * @return array<int,string> Returns the translated names of all profile fields of the organization by ID.
     * @throws Exception
     */
    public function getFieldNames(): array
    {
        return $this->fieldNames ??= $this->names(
            'SELECT usf_id AS id, usf_name AS name
               FROM ' . TBL_USER_FIELDS . '
         INNER JOIN ' . TBL_CATEGORIES . ' ON cat_id = usf_cat_id
              WHERE cat_org_id = ? OR cat_org_id IS NULL'
        );
    }

    /**
     * Find the profile field in which Mitgliedsbeitrag keeps the date of accession.
     * @return string Returns the name of the field, empty if it does not exist.
     * @throws Exception
     */
    public function getEntryFieldName(): string
    {
        $name = $this->db->queryPrepared(
            'SELECT usf_name FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = ?',
            array('ACCESSION' . $this->organizationId)
        )->fetchColumn();

        return $name === false ? '' : Language::translateIfTranslationStrId((string)$name);
    }

    /**
     * @param string $sql Statement with the columns id and name and the organization as parameter.
     * @return array<int,string> Returns the translated names by ID.
     * @throws Exception
     */
    private function names(string $sql): array
    {
        $statement = $this->db->queryPrepared($sql, array($this->organizationId));
        $names = array();
        while ($row = $statement->fetch()) {
            $names[(int)$row['id']] = Language::translateIfTranslationStrId((string)$row['name']);
        }

        return $names;
    }
}
