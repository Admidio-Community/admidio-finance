<?php
/**
 ***********************************************************************************************
 * Choice of the profile field with the date of accession
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Integration;

use Admidio\Infrastructure\Exception;
use Admidio\Tests\Support\AdministratorTestCase;
use AdmidioPlugin\Finance\Service\ProfileFieldService;
use AdmidioPlugin\Finance\Service\SourceService;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * The fields are created in the test organization.
 */
final class SourceServiceTest extends AdministratorTestCase
{
    private int $orgId;
    private SourceService $sources;

    protected function setUp(): void
    {
        parent::setUp();
        $this->orgId = (int)$GLOBALS['gCurrentOrgId'];
        $this->sources = new SourceService($this->getDatabase(), $this->orgId);
        $GLOBALS['gSettingsManager']->set('finance_entry_field', '');
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $GLOBALS['gProfileFields']->readProfileFields((int)$GLOBALS['gCurrentOrgId']);
        $GLOBALS['gSettingsManager']->resetAll();
    }

    private function field(string $internalName, string $name): string
    {
        $fields = new ProfileFieldService($this->getDatabase(), $this->orgId);
        $fields->create($fields->getCategory('FINTEST', 'Test', true), $internalName, $name, 'DATE', true);

        return (string)$this->getDatabase()->queryPrepared('SELECT usf_uuid FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = ?', array($internalName))->fetchColumn();
    }

    public function testFieldIsCreatedAndSelected(): void
    {
        global $gL10n, $gProfileFields, $gSettingsManager;

        $this->assertTrue($this->sources->canCreateEntryField());
        $this->sources->save(array('finance_payer_relation_type' => '', 'finance_entry_field' => SourceService::CREATE));
        $uuid = $gSettingsManager->getString('finance_entry_field');
        $this->assertSame(array($uuid => $gL10n->get('PLG_FINANCE_SOURCE_ENTRY')), array_intersect_key($this->sources->getDateFields(), array($uuid => '')));
        $this->assertSame('DATE', $gProfileFields->getProperty('ACCESSION' . $this->orgId, 'usf_type'));
        $this->assertFalse($this->sources->canCreateEntryField());
        try {
            $this->sources->save(array('finance_payer_relation_type' => '', 'finance_entry_field' => SourceService::CREATE));
        } catch (Exception $exception) {
            $this->assertSame('PLG_FINANCE_INVALID_SELECTION', $exception->getTranslationId());
        }
        $this->assertSame($uuid, $gSettingsManager->getString('finance_entry_field'));
    }

    public function testFieldWithTheSameNameIsUsed(): void
    {
        $uuid = $this->field('FINTESTOWN', $GLOBALS['gL10n']->get('PLG_FINANCE_SOURCE_ENTRY'));
        $this->assertArrayHasKey($uuid, $this->sources->getDateFields());
        $this->assertFalse($this->sources->canCreateEntryField());
    }

    public function testOtherDatesAreLeftOutUnlessSelected(): void
    {
        $uuids = array();
        foreach (array('MANDATEDATE', 'DUEDATE', 'PAID') as $name) {
            $uuids[] = $this->field($name . $this->orgId, $name);
        }
        $this->assertSame(array(), array_intersect($uuids, array_keys($this->sources->getDateFields())));
        $GLOBALS['gSettingsManager']->set('finance_entry_field', $uuids[0]);
        $this->assertSame(array($uuids[0]), array_values(array_intersect($uuids, array_keys($this->sources->getDateFields()))));
    }
}
