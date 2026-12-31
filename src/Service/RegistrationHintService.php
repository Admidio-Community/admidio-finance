<?php
/**
 ***********************************************************************************************
 * Explains whether an accepted registration gets a member number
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
use Admidio\Roles\ValueObject\RoleDependency;
use AdmidioPlugin\Finance\Migration\ProgressService;

/**
 * Compares the roles that Admidio gives to new registrations with the roles whose members get a number.
 */
final class RegistrationHintService
{
    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The current organization.
     * @param array<string,mixed> $settings The settings of the plugin.
     */
    public function __construct(private readonly Database $db, private readonly int $organizationId, private readonly array $settings)
    {
    }

    /**
     * @return array{bool,string} Returns whether an accepted registration can get a number, and the explanation as plain text.
     * @throws Exception
     */
    public function describe(): array
    {
        global $gL10n;

        if ((new ProgressService($this->db, $this->organizationId))->isLocked()) {
            return array(false, $gL10n->get('PLG_FINANCE_REGISTRATION_LOCKED'));
        }
        $tariffs = new TariffService($this->db, $this->organizationId);
        $numberRoles = MemberNumberService::getRoleIds($this->settings, $tariffs->getTariffs());
        $numbers = new MemberNumberService($this->db, $this->organizationId, new MemberService($this->db, $this->organizationId), $numberRoles, (string)($this->settings['finance_member_number_format'] ?? '#'), false);
        if (!$numbers->canCreateNumbers()) {
            return array(false, $gL10n->get('PLG_FINANCE_REGISTRATION_NOT_READY'));
        }

        $names = array_column($tariffs->getRoles(), 1, 0);
        $defaultRoles = $this->getDefaultRoles();
        $isEffective = array_intersect($defaultRoles, $numberRoles, array_keys($names)) !== array();
        $describe = static fn (array $roleIds): string => implode(', ', array_map(Language::translateIfTranslationStrId(...), array_intersect_key($names, array_flip($roleIds)))) ?: '–';

        return array($isEffective, $gL10n->get($isEffective ? 'PLG_FINANCE_REGISTRATION_NUMBER' : 'PLG_FINANCE_REGISTRATION_NO_NUMBER', array($describe($defaultRoles), $describe($numberRoles))));
    }

    /**
     * @return array<int,int> Returns the IDs of the roles that every new registration gets, with the roles that depend on them.
     * @throws Exception
     */
    private function getDefaultRoles(): array
    {
        $sql = 'SELECT rol_id FROM ' . TBL_ROLES . ' INNER JOIN ' . TBL_CATEGORIES . ' ON cat_id = rol_cat_id WHERE rol_default_registration = true AND cat_org_id = ?';
        $open = array_map('intval', $this->db->queryPrepared($sql, array($this->organizationId))->fetchAll(\PDO::FETCH_COLUMN));
        $roleIds = array();
        while ($open !== array()) {
            $roleId = array_shift($open);
            if (!in_array($roleId, $roleIds, true)) {
                $roleIds[] = $roleId;
                array_push($open, ...array_map('intval', RoleDependency::getParentRoles($this->db, $roleId)));
            }
        }

        return $roleIds;
    }
}
