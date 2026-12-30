<?php
/**
 ***********************************************************************************************
 * Data of Mitgliedsbeitrag with a database
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Integration;

use Admidio\Tests\Support\AdmidioTestFixture;
use Admidio\Tests\Support\DatabaseTestCase;
use AdmidioPlugin\Finance\Migration\Suggestion;
use AdmidioPlugin\Finance\Service\MigrationService;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * Creates the table of Mitgliedsbeitrag with invented preferences. The plugin itself is not needed.
 */
final class MigrationServiceTest extends DatabaseTestCase
{
    private int $orgId;
    private int $otherOrgId;
    private AdmidioTestFixture $fixture;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        // outside of the transaction of a test, because MariaDB would end it
        self::$gDb->queryPrepared('CREATE TABLE IF NOT EXISTS ' . TABLE_PREFIX . '_plugin_preferences (plp_id integer NOT NULL, plp_org_id integer NOT NULL, plp_name varchar(255) NOT NULL, plp_value text)');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixture = new AdmidioTestFixture($this->getDatabase());
        $this->orgId = (int)$this->fixture->createAndSaveOrganization('Test club', 'FINM')['org_id'];
        $this->otherOrgId = (int)$this->fixture->createAndSaveOrganization('Other club', 'FINN')['org_id'];
    }

    private function preference(int $orgId, string $name, string $value): void
    {
        $this->getDatabase()->queryPrepared('INSERT INTO ' . TABLE_PREFIX . '_plugin_preferences (plp_id, plp_org_id, plp_name, plp_value) VALUES (0, ?, ?, ?)', array($orgId, $name, $value));
    }

    private function role(string $name, int $orgId, ?string $cost, ?int $period, bool $valid = true): int
    {
        $id = (int)$this->fixture->createAndSaveRole($name, $orgId)['rol_id'];
        $this->getDatabase()->queryPrepared('UPDATE ' . TBL_ROLES . ' SET rol_cost = ?, rol_cost_period = ? WHERE rol_id = ?', array($cost, $period, $id));
        $this->fixture->setRoleValidity($id, $valid);

        return $id;
    }

    public function testOnlyDataOfMitgliedsbeitragInThisOrganizationCounts(): void
    {
        $service = new MigrationService($this->getDatabase(), $this->orgId);
        $this->assertNull($service->getMembershipFee());

        $this->preference($this->otherOrgId, 'PMB__Beitrag__beitrag_abrunden', '1');
        $this->preference($this->orgId, 'PXX__Beitrag__beitrag_abrunden', '1');
        $this->assertNull($service->getMembershipFee());

        $this->preference($this->orgId, 'PMB__Beitrag__beitrag_abrunden', '0');
        $source = $service->getMembershipFee();
        $this->assertNotNull($source);
        $this->assertFalse($source->isRoundedDown());
    }

    public function testSuggestionsFromRoles(): void
    {
        $this->preference($this->orgId, 'PMB__Altersrollen__altersrollen_token', '((*))');
        $this->preference($this->orgId, 'PMB__Familienrollen__familienrollen_prefix', '((Familie))');
        $age = $this->role('Kinder *0* bis *14*', $this->orgId, '60.00', 12);
        $family = $this->role('Familie Muster', $this->orgId, '100.50', 1);
        $free = $this->role('Ehrenmitglied', $this->orgId, '0', 1);
        $this->role('Ohne Zeitraum', $this->orgId, '10', null);
        $this->role('Ohne Beitrag', $this->orgId, null, 12);
        $this->role('Inaktiv', $this->orgId, '10', 12, false);
        $this->role('Fremd', $this->otherOrgId, '10', 12);
        $service = new MigrationService($this->getDatabase(), $this->orgId);

        $source = $service->getMembershipFee();
        $this->assertNotNull($source);
        $this->assertSame(array(
            array(Suggestion::FROM_AGE, 60.0, array($age)),
            array(Suggestion::FROM_FIXED, 0.0, array($free)),
            array(Suggestion::FROM_FAMILY, 100.5, array($family))
        ), array_map(static fn (Suggestion $s): array => array($s->source, $s->amount, $s->roleIds), $service->getSuggestions($source)));
        $this->assertSame('Familie Muster', $service->getRoleNames()[$family]);
    }

    public function testEntryFieldOfTheOrganization(): void
    {
        $db = $this->getDatabase();
        $service = new MigrationService($db, $this->orgId);
        $this->assertSame('', $service->getEntryFieldName());

        $category = $db->queryPrepared('SELECT MIN(cat_id) FROM ' . TBL_CATEGORIES . ' WHERE cat_type = ? AND cat_org_id IS NULL', array('USF'))->fetchColumn();
        $db->queryPrepared(
            'INSERT INTO ' . TBL_USER_FIELDS . ' (usf_cat_id, usf_uuid, usf_type, usf_name_intern, usf_name, usf_sequence) VALUES (?, ?, ?, ?, ?, ?)',
            array($category, '55555555-5555-4555-8555-555555555555', 'DATE', 'ACCESSION' . $this->orgId, 'Accession', 99)
        );
        $this->assertSame('Accession', $service->getEntryFieldName());
        $this->assertContains('Accession', $service->getFieldNames());
    }
}
