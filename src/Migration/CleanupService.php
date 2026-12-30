<?php
/**
 ***********************************************************************************************
 * Deletes what Mitgliedsbeitrag has left behind and nobody needs any more
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Migration;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Language;
use Admidio\Menu\Entity\MenuEntry;
use Admidio\ProfileFields\Entity\ProfileField;
use Admidio\Roles\Entity\Role;
use Throwable;

/**
 * Lists and deletes the data of one organization. Accounts, mandates, member numbers and the date of accession are
 * never on the list, because Finance uses them. Data of other organizations and of other plugins stay as well.
 */
final class CleanupService
{
    /** Mitgliedsbeitrag shares this table with other plugins, so only its own entries are deleted. */
    private const TABLE = '_plugin_preferences';
    private const PREFIX = 'PMB__';

    /** Internal names of the texts for e-mails. */
    private const TEXTS = array('PMBMAIL_CONTRIBUTION_PAYMENTS', 'PMBMAIL_PRE_NOTIFICATION', 'PMBMAIL_BILL');

    /** Internal names of the profile fields that Finance does not need, without the ID of the organization. */
    private const FIELDS = array('FEE', 'CONTRIBUTORY_TEXT', 'PAID', 'DUEDATE');

    /** Settings of Finance that contain roles. */
    private const ROLE_SETTINGS = 'finance_roles_';

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The current organization.
     * @param array<string,mixed> $settings The values of Plugin::getSettingValues().
     */
    public function __construct(private readonly Database $db, private readonly int $organizationId, private readonly array $settings)
    {
    }

    /**
     * Find out what can be deleted. Nothing is changed.
     * @return array{preferences:array<int,string>,texts:array<int,string>,role:array{id:int,name:string,count:int}|null,keptRole:string,menu:array{id:int,name:string}|null,fields:array<int,array{name:string,count:int}>}
     *         Returns the names of the preferences and texts, the role that gave access, its name if it has to stay, the
     *         menu entry and the profile fields by ID with the number of their values.
     * @throws Exception
     */
    public function plan(): array
    {
        $preferences = $this->getPreferences();
        $role = $this->getRole((int)($preferences[self::PREFIX . 'install__access_role_id'] ?? 0));
        $isNeeded = $role !== null && $this->isRoleNeeded($role['id']);

        return array(
            'preferences' => array_keys($preferences),
            'texts' => array_map(strval(...), $this->db->queryPrepared('SELECT txt_name FROM ' . TBL_TEXTS . ' WHERE txt_org_id = ? AND txt_name IN (' . Database::getQmForValues(self::TEXTS) . ') ORDER BY txt_name', array($this->organizationId, ...self::TEXTS))->fetchAll(\PDO::FETCH_COLUMN)),
            'role' => $isNeeded ? null : $role,
            'keptRole' => $isNeeded ? $role['name'] : '',
            'menu' => $this->getMenuEntry((int)($preferences[self::PREFIX . 'install__menu_item_id'] ?? 0)),
            'fields' => $this->getFields()
        );
    }

    /**
     * @param array<string,mixed> $plan The result of plan().
     * @return string Returns a value that changes with everything on the list.
     */
    public static function getFingerprint(array $plan): string
    {
        return hash('sha256', (string)json_encode($plan));
    }

    /**
     * Delete everything on the list or nothing, and remember that the change is completed.
     * @param string $fingerprint The value of getFingerprint() of the page.
     * @return void
     * @throws Exception if the list has changed in the meantime
     */
    public function delete(string $fingerprint): void
    {
        $plan = $this->plan();
        if (!hash_equals(self::getFingerprint($plan), $fingerprint)) {
            throw new Exception('PLG_FINANCE_WIZARD_CHANGED');
        }

        $this->db->startTransaction();
        try {
            if ($plan['menu'] !== null) {
                (new MenuEntry($this->db, $plan['menu']['id']))->delete();
            }
            if ($plan['role'] !== null) {
                (new Role($this->db, $plan['role']['id']))->delete();
            }
            foreach (array_keys($plan['fields']) as $id) {
                (new ProfileField($this->db, $id))->delete();
            }
            foreach ($plan['texts'] as $name) {
                $this->db->queryPrepared('DELETE FROM ' . TBL_TEXTS . ' WHERE txt_org_id = ? AND txt_name = ?', array($this->organizationId, $name));
            }
            foreach ($plan['preferences'] as $name) {
                $this->db->queryPrepared('DELETE FROM ' . TABLE_PREFIX . self::TABLE . ' WHERE plp_org_id = ? AND plp_name = ?', array($this->organizationId, $name));
            }
            (new ProgressService($this->db, $this->organizationId))->store(Progress::FINISH, DATE_NOW);
        } catch (Throwable $exception) {
            $this->db->rollback();
            throw $exception;
        }
        $this->db->endTransaction();
    }

    /**
     * @return array<string,string> Returns the preferences of Mitgliedsbeitrag in this organization by their complete name.
     * @throws Exception
     */
    private function getPreferences(): array
    {
        if (!$this->db->tableExists(TABLE_PREFIX . self::TABLE)) {
            return array();
        }

        $preferences = array();
        foreach ($this->db->queryPrepared('SELECT plp_name, plp_value FROM ' . TABLE_PREFIX . self::TABLE . ' WHERE plp_org_id = ? ORDER BY plp_name', array($this->organizationId))->fetchAll() as $row) {
            // the underscore is a wildcard in SQL, therefore the prefix is compared here
            if (str_starts_with((string)$row['plp_name'], self::PREFIX)) {
                $preferences[(string)$row['plp_name']] = (string)$row['plp_value'];
            }
        }

        return $preferences;
    }

    /**
     * @param int $id ID of the role from the preferences.
     * @return array{id:int,name:string,count:int}|null Returns the role with the number of its memberships, null if it does not exist in this organization.
     * @throws Exception
     */
    private function getRole(int $id): ?array
    {
        $name = $this->db->queryPrepared('SELECT rol_name FROM ' . TBL_ROLES . ' INNER JOIN ' . TBL_CATEGORIES . ' ON cat_id = rol_cat_id WHERE rol_id = ? AND cat_org_id = ?', array($id, $this->organizationId))->fetchColumn();
        if ($name === false) {
            return null;
        }

        return array(
            'id' => $id,
            'name' => Language::translateIfTranslationStrId((string)$name),
            'count' => (int)$this->db->queryPrepared('SELECT COUNT(*) FROM ' . TBL_MEMBERS . ' WHERE mem_rol_id = ?', array($id))->fetchColumn()
        );
    }

    /**
     * Somebody may have chosen the role for something else, or another role as access to Mitgliedsbeitrag.
     * @param int $id ID of a role.
     * @return bool Returns true if Admidio or Finance need the role, or if it has a fee.
     * @throws Exception
     */
    private function isRoleNeeded(int $id): bool
    {
        foreach ($this->settings as $name => $roles) {
            if (str_starts_with((string)$name, self::ROLE_SETTINGS) && in_array($id, array_map(intval(...), (array)$roles), true)) {
                return true;
            }
        }

        return (int)$this->db->queryPrepared('SELECT COUNT(*) FROM ' . TBL_ROLES . ' WHERE rol_id = ? AND (rol_system = true OR rol_administrator = true OR rol_default_registration = true OR rol_cost IS NOT NULL)', array($id))->fetchColumn() > 0
            || (int)$this->db->queryPrepared('SELECT COUNT(*) FROM ' . TABLE_PREFIX . '_finance_tariffs WHERE ftr_rol_id = ?', array($id))->fetchColumn() > 0;
    }

    /**
     * @param int $id ID of the menu entry from the preferences.
     * @return array{id:int,name:string}|null Returns the menu entry, null if it does not lead to Mitgliedsbeitrag.
     * @throws Exception
     */
    private function getMenuEntry(int $id): ?array
    {
        // Admidio removes the entry of version 7 itself
        $row = $this->db->queryPrepared('SELECT men_name, men_url FROM ' . TBL_MENU . ' WHERE men_id = ? AND men_com_id IS NULL', array($id))->fetch();
        if ($row === false || preg_match('~/(membershipfee|mitgliedsbeitrag)/~i', (string)$row['men_url']) !== 1) {
            return null;
        }

        // the text of the old plugin does not exist any more
        $name = (string)$row['men_name'];

        return array('id' => $id, 'name' => Language::isTranslationStringId($name) ? 'Mitgliedsbeitrag' : $name);
    }

    /**
     * @return array<int,array{name:string,count:int}> Returns the profile fields that nobody needs by ID.
     * @throws Exception
     */
    private function getFields(): array
    {
        $names = array_map(fn (string $name): string => $name . $this->organizationId, self::FIELDS);
        $statement = $this->db->queryPrepared(
            'SELECT usf_id, usf_name, (SELECT COUNT(*) FROM ' . TBL_USER_DATA . ' WHERE usd_usf_id = usf_id) AS number
               FROM ' . TBL_USER_FIELDS . '
              WHERE usf_name_intern IN (' . Database::getQmForValues($names) . ')
                AND usf_system = false
                AND usf_uuid <> ?
                AND NOT EXISTS (SELECT 1 FROM ' . TABLE_PREFIX . '_finance_tariffs WHERE ftr_usf_id = usf_id)
           ORDER BY usf_id',
            array(...$names, (string)($this->settings['finance_entry_field'] ?? ''))
        );
        $fields = array();
        foreach ($statement->fetchAll() as $row) {
            $fields[(int)$row['usf_id']] = array('name' => Language::translateIfTranslationStrId((string)$row['usf_name']), 'count' => (int)$row['number']);
        }

        return $fields;
    }
}
