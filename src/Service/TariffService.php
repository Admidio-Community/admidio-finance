<?php
/**
 ***********************************************************************************************
 * Reads and writes the tariff list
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
use AdmidioPlugin\Finance\Calculation\Tariff;
use AdmidioPlugin\Finance\Entity\TariffRecord;

/**
 * The tariff list of one organization. Tariffs of other organizations can neither be read nor changed.
 */
final class TariffService
{
    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The organization whose tariffs are managed.
     */
    public function __construct(private readonly Database $db, private readonly int $organizationId)
    {
    }

    /**
     * Read the rows of the tariff list with the names of roles and profile fields.
     * @return array<int,array<string,mixed>> Returns the rows by ID of the tariff.
     * @throws Exception
     */
    public function getRows(): array
    {
        $statement = $this->db->queryPrepared(
            'SELECT ftr.*, rol_name, rol_valid, usf_name
               FROM ' . TariffRecord::table() . ' AS ftr
          LEFT JOIN ' . TBL_ROLES . ' ON rol_id = ftr_rol_id
          LEFT JOIN ' . TBL_USER_FIELDS . ' ON usf_id = ftr_usf_id
              WHERE ftr_org_id = ?
           ORDER BY ftr_name, ftr_id',
            array($this->organizationId)
        );

        $rows = array();
        while ($row = $statement->fetch()) {
            $rows[(int)$row['ftr_id']] = $row;
        }

        return $rows;
    }

    /**
     * Read the tariff list for the calculation.
     * @return array<int,Tariff> Returns the tariffs by ID.
     * @throws Exception
     */
    public function getTariffs(): array
    {
        return array_map(TariffRecord::toTariff(...), $this->getRows());
    }

    /**
     * Read one tariff.
     * @param string $uuid UUID of the tariff, empty for a new one.
     * @return TariffRecord Returns the record.
     * @throws Exception if the tariff does not exist in this organization
     */
    public function getRecord(string $uuid): TariffRecord
    {
        $record = new TariffRecord($this->db);

        if ($uuid !== '' && (!$record->readDataByUuid($uuid) || (int)$record->getValue('ftr_org_id') !== $this->organizationId)) {
            throw new Exception('PLG_FINANCE_TARIFF_NOT_FOUND');
        }

        return $record;
    }

    /**
     * Create or change a tariff.
     * @param string $uuid UUID of the tariff, empty for a new one.
     * @param array<string,mixed> $values The values of the form.
     * @return TariffRecord Returns the saved record.
     * @throws Exception if a value is wrong
     */
    public function save(string $uuid, array $values): TariffRecord
    {
        global $gL10n;

        $record = $this->getRecord($uuid);
        $id = (int)$record->getValue('ftr_id');
        $columns = TariffInput::toColumns($values);
        // the default group is stored without a name, so that it is translated
        if (mb_strtolower($columns['ftr_group']) === mb_strtolower($gL10n->get('PLG_FINANCE_GROUP_DEFAULT'))) {
            $columns['ftr_group'] = '';
        }

        if (!isset($this->getRoles($columns['ftr_rol_id'])[$columns['ftr_rol_id']])
            || ($columns['ftr_usf_id'] !== null && !isset($this->getNumberFields()[$columns['ftr_usf_id']]))
            || array_diff(self::ids($columns['ftr_percent_of']), array_keys($this->getPercentTargets($id))) !== array()
            || array_diff(self::ids($columns['ftr_replaces']), array_keys($this->getReplaceTargets($id))) !== array()) {
            throw new Exception('PLG_FINANCE_INVALID_SELECTION');
        }
        // whoever accepts an application must not hand out rights with it
        if ($columns['ftr_offer'] !== '' && $this->hasRights($columns['ftr_rol_id'])) {
            throw new Exception('PLG_FINANCE_OFFER_RIGHTS');
        }
        // a tariff that a percentage applies to must not become a percentage itself
        if ($columns['ftr_type'] === Tariff::TYPE_PERCENT && $id > 0) {
            $this->requireUnused($id);
        }
        // two tariffs that replace each other would both vanish
        if ($columns['ftr_replaces'] !== null && $id > 0) {
            $this->requireUnused($id, array('ftr_replaces'));
        }

        foreach ($columns as $column => $value) {
            $record->setValue($column, $value);
        }
        if ($id === 0) {
            $record->setValue('ftr_org_id', $this->organizationId);
        }
        $record->save();

        return $record;
    }

    /**
     * Delete a tariff.
     * @param string $uuid UUID of the tariff.
     * @return void
     * @throws Exception if the tariff does not exist or another tariff refers to it
     */
    public function delete(string $uuid): void
    {
        $record = $this->getRecord($uuid);
        $id = (int)$record->getValue('ftr_id');
        if ($id === 0) {
            throw new Exception('PLG_FINANCE_TARIFF_NOT_FOUND');
        }
        $this->requireUnused($id);
        $record->delete();
    }

    /**
     * @param int $roleId ID of a role.
     * @return bool Returns true if its members may administrate, assign roles, accept registrations or edit all profiles.
     * @throws Exception
     */
    public function hasRights(int $roleId): bool
    {
        $sql = 'SELECT COUNT(*) FROM ' . TBL_ROLES . ' WHERE rol_id = ? AND (rol_administrator = true OR rol_assign_roles = true OR rol_approve_users = true OR rol_edit_user = true)';

        return (int)$this->db->queryPrepared($sql, array($roleId))->fetchColumn() > 0;
    }

    /**
     * Read the roles a tariff can apply to.
     * @param int $currentRoleId This role is offered even if it is inactive.
     * @return array<int,array{int,string,string}> Returns ID, name and category by ID of the role.
     * @throws Exception
     */
    public function getRoles(int $currentRoleId = 0): array
    {
        $statement = $this->db->queryPrepared(
            'SELECT rol_id, rol_name, cat_name
               FROM ' . TBL_ROLES . '
         INNER JOIN ' . TBL_CATEGORIES . ' ON cat_id = rol_cat_id
              WHERE (rol_valid = true OR rol_id = ?)
                AND cat_name_intern <> \'EVENTS\'
                AND (cat_org_id = ? OR cat_org_id IS NULL)
           ORDER BY cat_sequence, cat_name, rol_name',
            array($currentRoleId, $this->organizationId)
        );

        $roles = array();
        while ($row = $statement->fetch()) {
            $roles[(int)$row['rol_id']] = array((int)$row['rol_id'], (string)$row['rol_name'], (string)$row['cat_name']);
        }

        return $roles;
    }

    /**
     * Read the profile fields that contain numbers.
     * @return array<int,string> Returns the translated names by ID of the field.
     * @throws Exception
     */
    public function getNumberFields(): array
    {
        $statement = $this->db->queryPrepared(
            'SELECT usf_id, usf_name
               FROM ' . TBL_USER_FIELDS . '
         INNER JOIN ' . TBL_CATEGORIES . ' ON cat_id = usf_cat_id
              WHERE usf_type IN (\'NUMBER\', \'DECIMAL\')
                AND (cat_org_id = ? OR cat_org_id IS NULL)
           ORDER BY usf_name',
            array($this->organizationId)
        );

        $fields = array();
        while ($row = $statement->fetch()) {
            $fields[(int)$row['usf_id']] = Language::translateIfTranslationStrId((string)$row['usf_name']);
        }

        return $fields;
    }

    /**
     * Find the tariffs a percentage can apply to.
     * @param int $exceptId The tariff that is edited.
     * @return array<int,string> Returns the names by ID of the tariff.
     * @throws Exception
     */
    public function getPercentTargets(int $exceptId = 0): array
    {
        $names = array();
        foreach ($this->getRows() as $id => $row) {
            if ($id !== $exceptId && $row['ftr_type'] !== Tariff::TYPE_PERCENT) {
                $names[$id] = (string)$row['ftr_name'];
            }
        }

        return $names;
    }

    /**
     * Find the tariffs a family tariff can replace.
     * @param int $exceptId The tariff that is edited.
     * @return array<int,string> Returns the names by ID of the tariff.
     * @throws Exception
     */
    public function getReplaceTargets(int $exceptId = 0): array
    {
        $rows = $this->getRows();

        return array_filter(
            $this->getPercentTargets($exceptId),
            static fn (int $id): bool => (string)$rows[$id]['ftr_replaces'] === '',
            ARRAY_FILTER_USE_KEY
        );
    }

    /**
     * Make sure that no other tariff refers to a tariff. Without this check a percentage would lose its
     * last tariff and silently apply to everything.
     * @param int $id ID of the tariff.
     * @param array<int,string> $columns The columns with references that are checked.
     * @return void
     * @throws Exception if another tariff refers to the tariff
     */
    private function requireUnused(int $id, array $columns = array('ftr_percent_of', 'ftr_replaces')): void
    {
        foreach ($this->getRows() as $row) {
            foreach ($columns as $column) {
                if ((int)$row['ftr_id'] !== $id && in_array($id, self::ids($row[$column]), true)) {
                    throw new Exception('PLG_FINANCE_TARIFF_IN_USE', array($row['ftr_name']));
                }
            }
        }
    }

    /**
     * @param string|null $list IDs separated by commas.
     * @return array<int,int> Returns the IDs.
     */
    private static function ids(?string $list): array
    {
        return (string)$list === '' ? array() : array_map('intval', explode(',', (string)$list));
    }
}
