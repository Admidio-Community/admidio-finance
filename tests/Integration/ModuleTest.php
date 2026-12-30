<?php
/**
 ***********************************************************************************************
 * Tests of the modules with the database
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Integration;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use Admidio\Tests\Support\AdministratorTestCase;
use AdmidioPlugin\Finance\Module;
use AdmidioPlugin\Finance\Service\ApplicationOfferService;
use AdmidioPlugin\Finance\Service\AssociationService;

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/PluginTables.php';

/**
 * An update turns nothing off that a club uses, and turning a module off keeps its data.
 */
final class ModuleTest extends AdministratorTestCase
{
    use PluginTables;

    protected function tearDown(): void
    {
        parent::tearDown();
        $GLOBALS['gSettingsManager']->resetAll();
    }

    /**
     * Run the two steps of the update that choose the modules of an existing installation.
     * @return array<string,string> Returns the stored modules of the current organization.
     */
    private function update(): array
    {
        foreach (simplexml_load_file(dirname(__DIR__, 2) . '/db_scripts/update_0_4.xml')->step as $step) {
            if (in_array((string)$step['id'], array('230', '240'), true)) {
                $this->getDatabase()->query(Database::prepareSqlAdmidioParameters((string)$step));
            }
        }

        $settings = array();
        $statement = $this->getDatabase()->queryPrepared("SELECT prf_name, prf_value FROM " . TBL_PREFERENCES . " WHERE prf_org_id = ? AND prf_name IN ('finance_payments', 'finance_associations') ORDER BY prf_name", array($GLOBALS['gCurrentOrgId']));
        while ($row = $statement->fetch()) {
            $settings[$row['prf_name']] = $row['prf_value'];
        }

        return $settings;
    }

    private function clear(): void
    {
        $this->getDatabase()->queryPrepared("DELETE FROM " . TBL_PREFERENCES . " WHERE prf_name IN ('finance_payments', 'finance_associations', 'finance_direct_debit', 'finance_payment_requests')");
    }

    private function createAssociation(): AssociationService
    {
        $associations = new AssociationService($this->getDatabase(), (int)$GLOBALS['gCurrentOrgId']);
        $this->getDatabase()->queryPrepared('INSERT INTO ' . TABLE_PREFIX . '_finance_associations (fas_uuid, fas_org_id, fas_name) VALUES (?, ?, ?)', array('0b0b0b0b-1111-4222-8333-444455556666', $GLOBALS['gCurrentOrgId'], 'League'));
        $this->getDatabase()->queryPrepared('INSERT INTO ' . TABLE_PREFIX . '_finance_association_levels (fal_uuid, fal_fas_id, fal_name, fal_is_offered) SELECT ?, fas_id, ?, true FROM ' . TABLE_PREFIX . '_finance_associations', array('0c0c0c0c-1111-4222-8333-444455556666', 'Full'));

        return $associations;
    }

    public function testUpdateKeepsUnusedModulesOff(): void
    {
        $this->clear();

        $this->assertSame(array(), $this->update());
    }

    public function testUpdateKeepsUsedModulesOnAndCanBeRepeated(): void
    {
        $this->clear();
        $this->createAssociation();
        $this->getDatabase()->queryPrepared('INSERT INTO ' . TBL_PREFERENCES . ' (prf_org_id, prf_name, prf_value) VALUES (?, ?, ?)', array($GLOBALS['gCurrentOrgId'], 'finance_direct_debit', '1'));

        $expected = array('finance_associations' => '1', 'finance_payments' => '1');
        $this->assertSame($expected, $this->update());
        $this->assertSame($expected, $this->update());
    }

    public function testUpdateKeepsPaymentsWithStoredFees(): void
    {
        $this->clear();
        $this->getDatabase()->queryPrepared('INSERT INTO ' . TABLE_PREFIX . '_finance_fees (ffe_uuid, ffe_org_id, ffe_usr_id, ffe_name, ffe_year, ffe_amount, ffe_calculated, ffe_text, ffe_items) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', array('0d0d0d0d-1111-4222-8333-444455556666', $GLOBALS['gCurrentOrgId'], $GLOBALS['gCurrentUserId'], 'Test', 2026, 48, 48, 'Fee', '[]'));

        $this->assertSame(array('finance_payments' => '1'), $this->update());
    }

    public function testUpdateRespectsADecision(): void
    {
        $this->clear();
        $this->createAssociation();
        $this->getDatabase()->queryPrepared('INSERT INTO ' . TBL_PREFERENCES . ' (prf_org_id, prf_name, prf_value) VALUES (?, ?, ?)', array($GLOBALS['gCurrentOrgId'], 'finance_associations', '0'));

        $this->assertSame(array('finance_associations' => '0'), $this->update());
    }

    public function testAssociationsAreHiddenButKept(): void
    {
        $associations = $this->createAssociation();
        $organizationId = (int)$GLOBALS['gCurrentOrgId'];

        $this->assertCount(1, (new ApplicationOfferService($this->getDatabase(), $organizationId, true))->getGroups());
        $this->assertSame(array(), (new ApplicationOfferService($this->getDatabase(), $organizationId, false))->getGroups());
        $this->assertCount(1, $associations->getAll());
        $this->assertCount(1, (new ApplicationOfferService($this->getDatabase(), $organizationId, true))->getGroups());
    }

    public function testSelectionWithoutTheRequiredModuleIsRefused(): void
    {
        $this->expectException(Exception::class);

        Module::select(array('finance_direct_debit' => '1'));
    }
}
