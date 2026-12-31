<?php
/**
 ***********************************************************************************************
 * The sub-organizations and how they use the finances
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use Admidio\Preferences\ValueObject\SettingsManager;
use AdmidioPlugin\Finance\CashBook\CashLabel;
use AdmidioPlugin\Finance\Module;
use AdmidioPlugin\Finance\OrganizationUse;

/**
 * Stores the choice with the preferences of the sub-organization. It is no setting of the plugin, so the
 * sub-organization can not change it.
 */
final class OrganizationService
{
    public const PREFERENCE = 'finance_organization_use';
    public const DETAILS = 'finance_organization_details';
    public const CENTER = 'finance_organization_center';

    /**
     * @param Database $db The database, normally the global $gDb.
     */
    public function __construct(private readonly Database $db)
    {
    }

    /**
     * Find out how an organization uses the finances. The answer comes from the database and not from the session,
     * so a change counts at once.
     * @param int $organizationId ID of the organization.
     * @return array{OrganizationUse,int} Returns the use and the ID of the parent organization, 0 if there is none.
     * @throws Exception
     */
    public function getUse(int $organizationId): array
    {
        $row = $this->db->queryPrepared(
            'SELECT org_org_id_parent, prf_value
               FROM ' . TBL_ORGANIZATIONS . '
          LEFT JOIN ' . TBL_PREFERENCES . ' ON prf_org_id = org_id AND prf_name = ?
              WHERE org_id = ?',
            array(self::PREFERENCE, $organizationId)
        )->fetch();
        $parentId = (int)($row['org_org_id_parent'] ?? 0);

        // without a parent there is nobody to share with
        return array($parentId === 0 ? OrganizationUse::Separate : OrganizationUse::tryFrom((string)$row['prf_value']) ?? OrganizationUse::Separate, $parentId);
    }

    /**
     * @param int $organizationId ID of a sub-organization.
     * @return bool Returns true if the parent organization sees the single entries of its cash boxes and not only sums.
     * @throws Exception
     */
    public function showsDetails(int $organizationId): bool
    {
        return (string)$this->db->queryPrepared('SELECT prf_value FROM ' . TBL_PREFERENCES . ' WHERE prf_org_id = ? AND prf_name = ?', array($organizationId, self::DETAILS))->fetchColumn() === '1';
    }

    /**
     * @param int $organizationId ID of any organization.
     * @return bool Returns true if it uses the cash book with value added tax.
     * @throws Exception
     */
    public function usesTax(int $organizationId): bool
    {
        $rows = $this->db->queryPrepared('SELECT prf_name, prf_value FROM ' . TBL_PREFERENCES . ' WHERE prf_org_id = ? AND prf_name IN (?, ?)', array($organizationId, Module::CashBook->value, Module::CashTax->value))->fetchAll();

        return Module::apply(array_column($rows, 'prf_value', 'prf_name'))[Module::CashTax->value];
    }

    /**
     * @param int $organizationId ID of a sub-organization.
     * @param CashLabelService $labels The cost centers of the parent organization.
     * @return string Returns the UUID of the cost center that is suggested for it, empty if none was chosen or it is not offered anymore.
     * @throws Exception
     */
    public function getCenter(int $organizationId, CashLabelService $labels): string
    {
        $uuid = (string)$this->db->queryPrepared('SELECT prf_value FROM ' . TBL_PREFERENCES . ' WHERE prf_org_id = ? AND prf_name = ?', array($organizationId, self::CENTER))->fetchColumn();

        return isset($labels->getAll(CashLabel::CENTER, false)[$uuid]) ? $uuid : '';
    }

    /**
     * @param int $parentId ID of the parent organization.
     * @return array<int,array{name:string,use:OrganizationUse,details:bool}> Returns its sub-organizations by ID.
     * @throws Exception
     */
    public function getChildren(int $parentId): array
    {
        $children = array();
        $statement = $this->db->queryPrepared('SELECT org_id, org_longname FROM ' . TBL_ORGANIZATIONS . ' WHERE org_org_id_parent = ? ORDER BY org_longname, org_id', array($parentId));
        foreach ($statement->fetchAll() as $row) {
            $children[(int)$row['org_id']] = array('name' => (string)$row['org_longname'], 'use' => $this->getUse((int)$row['org_id'])[0], 'details' => $this->showsDetails((int)$row['org_id']));
        }

        return $children;
    }

    /**
     * Store the choices for the sub-organizations of an organization. Nothing is deleted or moved.
     * @param int $parentId ID of the parent organization.
     * @param array<string,mixed> $values The values of the form, use_, details_ and center_ with the ID of the sub-organization as key. Without
     *        center_ the cost center stays as it is.
     * @return void
     * @throws Exception if there is no such choice
     */
    public function save(int $parentId, array $values): void
    {
        $uses = array();
        $centers = array();
        $labels = new CashLabelService($this->db, $parentId);
        foreach (array_keys($this->getChildren($parentId)) as $id) {
            $uses[$id] = OrganizationUse::tryFrom((string)($values['use_' . $id] ?? '')) ?? throw new Exception('SYS_FIELD_INVALID_INPUT', array('PLG_FINANCE_ORGANIZATIONS'));
            if (isset($values['center_' . $id])) {
                $centers[$id] = $labels->find($values, 'center_' . $id, CashLabel::CENTER)->uuid ?? '';
            }
        }
        foreach ($uses as $id => $use) {
            $settings = new SettingsManager($this->db, $id);
            $settings->set(self::PREFERENCE, $use->value);
            $settings->set(self::DETAILS, empty($values['details_' . $id]) ? '0' : '1');
            if (isset($centers[$id])) {
                $settings->set(self::CENTER, $centers[$id]);
            }
        }
    }

    /**
     * Read the roles of the sub-organizations that work with the finances of this organization.
     * @param int $parentId ID of the parent organization.
     * @return array<int,array{int,string,string}> Returns the roles like TariffService::getRoles(), with the name of the sub-organization as group.
     * @throws Exception
     */
    public function getJointRoles(int $parentId): array
    {
        $roles = array();
        foreach ($this->getChildren($parentId) as $id => $child) {
            if ($child['use'] !== OrganizationUse::Joint) {
                continue;
            }
            // roles of all organizations are already among those of the parent organization
            $statement = $this->db->queryPrepared('SELECT rol_id, rol_name FROM ' . TBL_ROLES . ' INNER JOIN ' . TBL_CATEGORIES . ' ON cat_id = rol_cat_id WHERE rol_valid = true AND cat_name_intern <> \'EVENTS\' AND cat_org_id = ? ORDER BY rol_name', array($id));
            while ($row = $statement->fetch()) {
                $roles[(int)$row['rol_id']] = array((int)$row['rol_id'], (string)$row['rol_name'], $child['name']);
            }
        }

        return $roles;
    }
}
