<?php
/**
 ***********************************************************************************************
 * Check of the tariff form
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use Admidio\Infrastructure\Exception;
use Admidio\Tests\Unit\Plugins\Support\PluginTestCase;
use AdmidioPlugin\Finance\Service\TariffInput;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * Only complete and unambiguous tariffs reach the database.
 */
final class TariffInputTest extends PluginTestCase
{
    /**
     * @param array<string,mixed> $more
     * @return array<string,mixed>
     */
    private static function values(array $more = array()): array
    {
        return array_merge(array(
            'ftr_name' => 'Club fee', 'ftr_rol_id' => '7', 'ftr_type' => 'fixed', 'ftr_amount' => '48,50', 'ftr_tiers' => "30\n12",
            'ftr_usf_id' => '5', 'ftr_percent_of' => array('3', '4'), 'ftr_replaces' => array('6', '7'), 'ftr_per' => 'member', 'ftr_period' => '12', 'ftr_age_from' => '',
            'ftr_age_to' => '', 'ftr_composition' => '18-59: 2', 'ftr_from_two' => '1', 'ftr_group' => ' Association ', 'ftr_year_from' => '', 'ftr_year_to' => '', 'ftr_text' => ''
        ), $more);
    }

    public function testFieldsOfOtherTypesAreEmptied(): void
    {
        $fixed = TariffInput::toColumns(self::values());
        $this->assertSame(48.5, $fixed['ftr_amount']);
        $this->assertSame(12, $fixed['ftr_period']);
        foreach (array('ftr_tiers', 'ftr_usf_id', 'ftr_percent_of', 'ftr_composition', 'ftr_replaces') as $column) {
            $this->assertNull($fixed[$column], $column);
        }

        $this->assertSame(1, $fixed['ftr_min_people']);
        $this->assertSame('Association', $fixed['ftr_group']);
        foreach (array(array('ftr_type' => 'percent'), array('ftr_type' => 'field'), array('ftr_period' => '-1')) as $more) {
            $this->assertSame('', TariffInput::toColumns(self::values($more))['ftr_group']);
        }

        $tiers = TariffInput::toColumns(self::values(array('ftr_type' => 'tiers', 'ftr_amount' => 'ignored')));
        $this->assertSame(2, $tiers['ftr_min_people']);
        $this->assertSame(1, TariffInput::toColumns(self::values(array('ftr_type' => 'tiers', 'ftr_from_two' => '0')))['ftr_min_people']);
        $this->assertSame(array('family', '30.00;12.00', 0.0, '18-59: 2'), array($tiers['ftr_per'], $tiers['ftr_tiers'], $tiers['ftr_amount'], $tiers['ftr_composition']));

        $this->assertSame('6,7', $tiers['ftr_replaces']);
        $this->assertNull(TariffInput::toColumns(self::values(array('ftr_per' => 'family', 'ftr_period' => '-1')))['ftr_replaces']);

        $percent = TariffInput::toColumns(self::values(array('ftr_type' => 'percent', 'ftr_amount' => '60')));
        $this->assertSame(array('family', '3,4', 1), array($percent['ftr_per'], $percent['ftr_percent_of'], $percent['ftr_period']));

        $this->assertNull($percent['ftr_replaces']);

        $field = TariffInput::toColumns(self::values(array('ftr_type' => 'field', 'ftr_per' => 'family', 'ftr_amount' => '0,1234')));
        $this->assertSame(array('member', 5, 0.1234), array($field['ftr_per'], $field['ftr_usf_id'], $field['ftr_amount']));
    }

    /**
     * @return array<string,array{array<string,mixed>}>
     */
    public static function invalidProvider(): array
    {
        return array(
            'no name' => array(array('ftr_name' => ' ')),
            'no role' => array(array('ftr_rol_id' => '')),
            'unknown type' => array(array('ftr_type' => 'other')),
            'no amount' => array(array('ftr_amount' => '')),
            'ambiguous amount' => array(array('ftr_amount' => '1.234')),
            'unknown period' => array(array('ftr_period' => '3')),
            'unknown scope' => array(array('ftr_per' => 'club')),
            'age is no number' => array(array('ftr_age_from' => '1.5')),
            'reversed ages' => array(array('ftr_age_from' => '18', 'ftr_age_to' => '17')),
            'reversed years' => array(array('ftr_year_from' => '2027', 'ftr_year_to' => '2026')),
            'no tiers' => array(array('ftr_type' => 'tiers', 'ftr_tiers' => " \n ")),
            'wrong tier' => array(array('ftr_type' => 'tiers', 'ftr_tiers' => "30\ntwelve")),
            'no field' => array(array('ftr_type' => 'field', 'ftr_usf_id' => '')),
            'negative percentage' => array(array('ftr_type' => 'percent', 'ftr_amount' => '-10')),
            'wrong composition' => array(array('ftr_per' => 'family', 'ftr_composition' => 'two adults'))
        );
    }

    /**
     * @dataProvider invalidProvider
     * @param array<string,mixed> $more
     */
    public function testInvalidInputIsRefused(array $more): void
    {
        $this->expectException(Exception::class);
        TariffInput::toColumns(self::values($more));
    }
}
