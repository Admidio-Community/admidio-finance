<?php
/**
 ***********************************************************************************************
 * Installation, saving and pages with a database
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Integration;

use Admidio\Infrastructure\Exception;
use Admidio\Tests\Support\AdmidioTestFixture;
use Admidio\Tests\Support\DatabaseTestCase;
use AdmidioPlugin\Finance\Calculation\Calculator;
use AdmidioPlugin\Finance\Calculation\Options;
use AdmidioPlugin\Finance\Calculation\Person;
use AdmidioPlugin\Finance\Calculation\Tariff;
use AdmidioPlugin\Finance\Entity\TariffRecord;
use AdmidioPlugin\Finance\Migration\Suggestion;
use AdmidioPlugin\Finance\Service\SuggestedTariffService;
use AdmidioPlugin\Finance\Service\TariffService;

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/PluginTables.php';

/**
 * Runs on the database engine that TEST_DATABASE_ENGINE names. All data is invented.
 */
final class TariffServiceTest extends DatabaseTestCase
{
    use PluginTables;

    private int $orgId;
    private int $otherOrgId;
    private int $roleId;
    private int $otherRoleId;
    private TariffService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $fixture = new AdmidioTestFixture($this->getDatabase());
        $this->orgId = (int)$fixture->createAndSaveOrganization('Test club', 'FINA')['org_id'];
        $this->otherOrgId = (int)$fixture->createAndSaveOrganization('Other club', 'FINB')['org_id'];
        $this->roleId = (int)$fixture->createAndSaveRole('Members', $this->orgId)['rol_id'];
        $this->otherRoleId = (int)$fixture->createAndSaveRole('Members', $this->otherOrgId)['rol_id'];
        $this->service = new TariffService($this->getDatabase(), $this->orgId);
    }

    /**
     * @param array<string,mixed> $more
     * @return array<string,mixed>
     */
    private function values(array $more = array()): array
    {
        return array_merge(array('ftr_name' => 'Club fee', 'ftr_rol_id' => $this->roleId, 'ftr_type' => 'fixed', 'ftr_amount' => '48', 'ftr_per' => 'member', 'ftr_period' => '1'), $more);
    }

    private function save(array $more = array(), string $uuid = ''): int
    {
        return (int)$this->service->save($uuid, $this->values($more))->getValue('ftr_id');
    }

    private function uuid(int $id): string
    {
        return (string)$this->service->getRows()[$id]['ftr_uuid'];
    }

    public function testEveryColumnSurvivesSavingAndReading(): void
    {
        $id = $this->save(array(
            'ftr_name' => 'Family "Größe" & more', 'ftr_amount' => '-1.234,56', 'ftr_per' => 'family', 'ftr_period' => '-1', 'ftr_age_from' => '0',
            'ftr_age_to' => '99', 'ftr_composition' => "18-59: 2\n0-17: 0-2", 'ftr_from_two' => '1', 'ftr_year_from' => '2026', 'ftr_year_to' => '2027', 'ftr_text' => 'Fee 2026'
        ));
        $tariff = $this->service->getTariffs()[$id];

        $this->assertValidUuid($this->uuid($id));
        $this->assertSame('Family "Größe" & more', $tariff->name);
        $this->assertSame(-1234.56, $tariff->amount);
        $this->assertSame(array(Tariff::PER_FAMILY, -1, 0, 99, 2026, 2027, 'Fee 2026'), array($tariff->per, $tariff->period, $tariff->ageFrom, $tariff->ageTo, $tariff->yearFrom, $tariff->yearTo, $tariff->text));
        $this->assertSame("18-59: 2\n0-17: 0-2", $tariff->composition->toText());
        $this->assertSame($this->roleId, $tariff->roleId);
        $this->assertSame(2, $tariff->minPeople);
    }

    public function testGroupsAreSavedAndTheDefaultGroupHasNoName(): void
    {
        global $gL10n;

        $group = function (string $name): string {
            $id = $this->save(array('ftr_group' => $name));
            return $this->service->getTariffs()[$id]->group;
        };

        $this->assertSame('Verband "Ü" & Co', $group(' Verband "Ü" & Co '));
        $this->assertSame('', $group(''));
        $this->assertSame('', $group(mb_strtoupper($gL10n->get('PLG_FINANCE_GROUP_DEFAULT'))));
        $this->expectException(Exception::class);
        $group(str_repeat('a', 51));
    }

    public function testChangingATariffEmptiesLimits(): void
    {
        $id = $this->save(array('ftr_age_from' => '18', 'ftr_text' => 'Old'));
        $this->save(array('ftr_type' => 'tiers', 'ftr_tiers' => "30\n12,50"), $this->uuid($id));
        $tariffs = $this->service->getTariffs();

        $this->assertCount(1, $tariffs);
        $this->assertSame(array(30.0, 12.5), $tariffs[$id]->tiers);
        $this->assertNull($tariffs[$id]->ageFrom);
        $this->assertSame('', $tariffs[$id]->text);
    }

    /**
     * Case V02 with tariffs from the database: 4 x 48 + 30 + 3 x 12.
     */
    public function testSavedTariffsCanBeCalculated(): void
    {
        $this->save();
        $this->save(array('ftr_name' => 'Association', 'ftr_type' => 'tiers', 'ftr_tiers' => "30\n12"));
        $people = array();
        foreach (array(1 => 1981, 2 => 1983, 3 => 2011, 4 => 2017) as $id => $year) {
            $people[] = new Person($id, $year . '-01-01', array($this->roleId => null), $id === 1 ? null : 1);
        }

        $this->assertSame(array(1 => 258.0), (new Calculator(new Options(2026)))->calculate($this->service->getTariffs(), $people)->charged());
    }

    public function testOtherOrganizationsAreOutOfReach(): void
    {
        $uuid = $this->uuid($this->save());
        $other = new TariffService($this->getDatabase(), $this->otherOrgId);

        $this->assertSame(array(), $other->getRows());
        $this->assertArrayNotHasKey($this->otherRoleId, $this->service->getRoles());
        foreach (array(
            fn () => $other->getRecord($uuid),
            fn () => $other->delete($uuid),
            fn () => $other->save($uuid, $this->values(array('ftr_rol_id' => $this->otherRoleId))),
            fn () => $this->save(array('ftr_rol_id' => $this->otherRoleId)),
            fn () => $this->service->delete('')
        ) as $index => $forbidden) {
            try {
                $forbidden();
                $this->fail('Access ' . $index . ' was not refused');
            } catch (Exception) {
                $this->assertCount(1, $this->service->getRows());
            }
        }
    }

    public function testTariffOfAPercentageCannotBeDeletedOrTurnedIntoOne(): void
    {
        $fee = $this->save();
        $percent = $this->save(array('ftr_name' => 'Family discount', 'ftr_type' => 'percent', 'ftr_amount' => '60', 'ftr_percent_of' => array((string)$fee)));
        $this->assertSame(array($fee), $this->service->getTariffs()[$percent]->percentOf);
        $this->assertSame(array($fee), array_keys($this->service->getPercentTargets($percent)));

        foreach (array(
            fn () => $this->service->delete($this->uuid($fee)),
            fn () => $this->save(array('ftr_type' => 'percent', 'ftr_amount' => '10'), $this->uuid($fee)),
            fn () => $this->save(array('ftr_type' => 'percent', 'ftr_amount' => '10', 'ftr_percent_of' => array((string)$percent)))
        ) as $index => $forbidden) {
            try {
                $forbidden();
                $this->fail('Change ' . $index . ' was not refused');
            } catch (Exception) {
                $this->assertSame(Tariff::TYPE_FIXED, $this->service->getTariffs()[$fee]->type);
            }
        }

        $this->service->delete($this->uuid($percent));
        $this->service->delete($this->uuid($fee));
        $this->assertSame(array(), $this->service->getRows());
    }

    public function testReplacedTariffsAreProtected(): void
    {
        $fee = $this->save();
        $family = $this->save(array('ftr_name' => 'Family', 'ftr_per' => 'family', 'ftr_replaces' => array((string)$fee)));
        $this->assertSame(array($fee), $this->service->getTariffs()[$family]->replaces);
        $this->assertSame(array($fee), array_keys($this->service->getReplaceTargets()));

        foreach (array(
            fn () => $this->service->delete($this->uuid($fee)),
            fn () => $this->save(array('ftr_per' => 'family', 'ftr_replaces' => array((string)$family)), $this->uuid($fee)),
            fn () => $this->save(array('ftr_name' => 'Third', 'ftr_per' => 'family', 'ftr_replaces' => array((string)$family)))
        ) as $index => $forbidden) {
            try {
                $forbidden();
                $this->fail('Change ' . $index . ' was not refused');
            } catch (Exception) {
                $this->assertCount(2, $this->service->getRows());
            }
        }
    }

    public function testNumberFieldIsKeptAndADeletedRoleLeavesTheTariff(): void
    {
        $db = $this->getDatabase();
        $category = $db->queryPrepared('SELECT MIN(cat_id) FROM ' . TBL_CATEGORIES . ' WHERE cat_type = ? AND cat_org_id IS NULL', array('USF'))->fetchColumn();
        $db->queryPrepared(
            'INSERT INTO ' . TBL_USER_FIELDS . ' (usf_cat_id, usf_uuid, usf_type, usf_name_intern, usf_name, usf_sequence) VALUES (?, ?, ?, ?, ?, ?)',
            array($category, '11111111-1111-4111-8111-111111111111', 'DECIMAL', 'FINANCE_TEST_WATER', 'Water', 99)
        );
        $fieldId = (int)$db->lastInsertId();
        $id = $this->save(array('ftr_type' => 'field', 'ftr_amount' => '0,7055', 'ftr_usf_id' => (string)$fieldId));
        $this->assertSame(array(0.7055, $fieldId), array($this->service->getTariffs()[$id]->amount, $this->service->getTariffs()[$id]->fieldId));

        $db->queryPrepared('DELETE FROM ' . TBL_USER_FIELDS . ' WHERE usf_id = ?', array($fieldId));
        $db->queryPrepared('DELETE FROM ' . TBL_ROLES . ' WHERE rol_id = ?', array($this->roleId));
        $this->assertNull($this->service->getTariffs()[$id]->fieldId);
        $this->assertNull($this->service->getTariffs()[$id]->roleId);
        $this->assertStringEndsWith('_finance_tariffs', TariffRecord::table());
    }

    public function testSuggestedTariffsAreCreatedOnce(): void
    {
        $fixture = new AdmidioTestFixture($this->getDatabase());
        $role = fn (string $name): int => (int)$fixture->createAndSaveRole($name, $this->orgId)['rol_id'];
        $judo = $role('Judo');
        $family = $role('Family');
        $discount = $role('Discount');
        $water = $role('Water');
        $age = new Suggestion(Suggestion::FROM_AGE, 'Members', Tariff::TYPE_FIXED, 60.5, Tariff::PER_MEMBER, 12, array($this->roleId), 0, 14);
        $fixed = new Suggestion(Suggestion::FROM_FIXED, 'Judo', Tariff::TYPE_FIXED, -1024.0, Tariff::PER_MEMBER, 1, array($judo));
        $familyFee = new Suggestion(Suggestion::FROM_FAMILY, 'Family', Tariff::TYPE_FIXED, 100.0, Tariff::PER_FAMILY, 1, array($family));
        $percent = new Suggestion(Suggestion::FROM_MULTIPLIER, 'Discount', Tariff::TYPE_PERCENT, 60.0, Tariff::PER_FAMILY, 1, array($discount));
        $individual = new Suggestion(Suggestion::FROM_INDIVIDUAL, 'Water', Tariff::TYPE_FIXED, 30.0, Tariff::PER_MEMBER, 1, array($water));
        $common = new Suggestion(Suggestion::FROM_FAMILY, 'Fam', Tariff::TYPE_FIXED, 80.0, Tariff::PER_FAMILY, 1, array($family, $judo));
        $broken = new Suggestion(Suggestion::FROM_INDIVIDUAL, 'Power', Tariff::TYPE_FIELD, 0.7, Tariff::PER_MEMBER, 1, array($water));
        $foreign = new Suggestion(Suggestion::FROM_FIXED, 'Foreign', Tariff::TYPE_FIXED, 5.0, Tariff::PER_MEMBER, 1, array($this->otherRoleId));
        $service = new SuggestedTariffService($this->getDatabase(), $this->service, array($percent, $age, $fixed, $familyFee, $individual));
        $key = SuggestedTariffService::getKey(...);

        $all = new SuggestedTariffService($this->getDatabase(), $this->service, array($age, $percent, $individual, $common, $broken, $foreign));
        $this->assertSame(array('ready', 'waiting', 'ready', 'common_role', 'incomplete', 'incomplete'), array_values($all->getStates()));
        foreach (array(array(), array('unknown'), array($key($common)), array($key($broken)), array(array('nested'))) as $keys) {
            try {
                $all->create($keys);
                $this->fail('Created');
            } catch (Exception) {
                $this->assertSame(array(), $this->service->getTariffs());
            }
        }

        $this->assertSame(4, $service->create(array($key($percent), $key($age), $key($fixed), $key($familyFee))));
        $tariffs = array_column($this->service->getTariffs(), null, 'name');
        $this->assertSame(array(60.5, 12, '', null, null, $this->roleId), array($tariffs['Members']->amount, $tariffs['Members']->period, $tariffs['Members']->group, $tariffs['Members']->ageFrom, $tariffs['Members']->ageTo, $tariffs['Members']->roleId));
        $this->assertSame(array(-1024.0, 'Judo', Tariff::PER_FAMILY, 60.0), array($tariffs['Judo']->amount, $tariffs['Judo']->group, $tariffs['Family']->per, $tariffs['Discount']->amount));
        // the percentage knows the other tariffs, so the individual fee stays as it is
        $this->assertEqualsCanonicalizing(array($tariffs['Members']->id, $tariffs['Judo']->id, $tariffs['Family']->id), $tariffs['Discount']->percentOf);
        $this->assertSame(array('exists', 'exists', 'exists', 'exists', 'ready'), array_values($service->getStates()));
        $this->expectException(Exception::class);
        $service->create(array($key($age)));
    }
}
