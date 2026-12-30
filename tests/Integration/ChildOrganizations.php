<?php
/**
 ***********************************************************************************************
 * Creates sub-organizations for a test class
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Integration;

use Admidio\Tests\Support\AdmidioTestFixture;

/**
 * The test fixture of Admidio 6.0 cannot create an organization with a parent, the one of 6.1 can.
 */
trait ChildOrganizations
{
    /**
     * Create a sub-organization in every supported version of Admidio.
     * @param string $name The name.
     * @param string $shortName The short name.
     * @param int $parentId ID of the main organization.
     * @return int Returns the ID of the new organization.
     */
    private function createChildOrganization(string $name, string $shortName, int $parentId): int
    {
        $id = (int)(new AdmidioTestFixture($this->getDatabase()))->createAndSaveOrganization($name, $shortName)['org_id'];
        $this->getDatabase()->queryPrepared('UPDATE ' . TBL_ORGANIZATIONS . ' SET org_org_id_parent = ? WHERE org_id = ?', array($parentId, $id));

        return $id;
    }
}
