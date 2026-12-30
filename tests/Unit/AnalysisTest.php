<?php
/**
 ***********************************************************************************************
 * Sums of the stored fees
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\Billing\Analysis;
use AdmidioPlugin\Finance\Billing\StoredFee;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * All fees are invented.
 */
final class AnalysisTest extends TestCase
{
    /**
     * @param array<int,array{string,int,string}> $items Tariff, person and amount.
     */
    private static function fee(?int $payer, float $amount, float $calculated, array $items, float $paid = 0.0): StoredFee
    {
        $json = json_encode(array_map(static fn (array $item): array => array('tariff' => $item[0], 'text' => $item[0], 'person' => $item[1], 'place' => null, 'months' => 12, 'amount' => $item[2]), $items));

        return new StoredFee($payer ?? 99, 'uuid', $payer, 'Name', 2026, $amount, $calculated, '', $json, $amount !== $calculated, '', $paid, $paid > 0 ? 1 : 0);
    }

    public function testTariffsAndCorrectionsAddUpToTheTotal(): void
    {
        $analysis = Analysis::fromFees(array(
            // rounded down from 88.90
            self::fee(1, 88.0, 88.0, array(array('Adults', 1, '48.10'), array('Youth', 2, '30.80'), array('Judo', 1, '10.00'))),
            // changed by hand
            self::fee(3, 40.0, 38.10, array(array('Adults', 3, '48.10'), array('Discount', 3, '-10.00'))),
            // the same person twice counts once
            self::fee(null, 20.0, 20.0, array(array('Judo', 5, '10.00'), array('Judo', 5, '10.00')))
        ));

        $this->assertSame(array(
            array('name' => 'Adults', 'count' => 2, 'amount' => 96.2),
            array('name' => 'Youth', 'count' => 1, 'amount' => 30.8),
            array('name' => 'Judo', 'count' => 2, 'amount' => 30),
            array('name' => 'Discount', 'count' => 1, 'amount' => -10)
        ), $analysis->tariffs);
        $this->assertSame(-0.9, $analysis->rounding);
        $this->assertSame(1.9, $analysis->manual);
        $this->assertEqualsWithDelta($analysis->total['amount'], array_sum(array_column($analysis->tariffs, 'amount')) + $analysis->rounding + $analysis->manual, 0.001);
        $this->assertNull($analysis->debit);
        $this->assertNull($analysis->transfer);
    }

    public function testPaymentsAndWays(): void
    {
        $fees = array(
            self::fee(1, 50.0, 50.0, array(), 50.0),
            self::fee(2, 50.0, 50.0, array(), 20.0),
            self::fee(3, 50.0, 50.0, array(), 60.0),
            self::fee(null, 50.0, 50.0, array())
        );
        $analysis = Analysis::fromFees($fees, array(1, 2, 77));

        $this->assertEquals(array('payers' => 4, 'openPayers' => 2, 'amount' => 200, 'paid' => 130, 'open' => 80, 'overpaid' => 10), $analysis->total);
        $this->assertEquals(array('payers' => 2, 'openPayers' => 1, 'amount' => 100, 'paid' => 70, 'open' => 30, 'overpaid' => 0), $analysis->debit);
        $this->assertEquals(array('payers' => 2, 'openPayers' => 1, 'amount' => 100, 'paid' => 60, 'open' => 50, 'overpaid' => 10), $analysis->transfer);
        $this->assertSame(60, $analysis->getPaidPercent());
    }

    public function testPercentIsOnlyFullIfNothingIsOpen(): void
    {
        $this->assertSame(99, Analysis::fromFees(array(self::fee(1, 1000.0, 1000.0, array(), 999.99)))->getPaidPercent());
        $this->assertSame(100, Analysis::fromFees(array(self::fee(1, 0.3, 0.3, array(), 0.1 + 0.2)))->getPaidPercent());
        $this->assertSame(0, Analysis::fromFees(array())->getPaidPercent());
        $this->assertSame(array(), Analysis::fromFees(array())->tariffs);
    }

    public function testAmountsForAssociationsAreKeptApart(): void
    {
        $json = json_encode(array(
            array('tariff' => 'Adults', 'person' => 1, 'amount' => '48.00'),
            array('association' => 'League', 'tariff' => 'Adults', 'person' => 1, 'amount' => '22.80'),
            array('association' => 'League', 'tariff' => 'Adults', 'person' => 2, 'amount' => '22.80')
        ));
        $analysis = Analysis::fromFees(array(new StoredFee(1, 'uuid', 1, 'Name', 2026, 93.6, 93.6, '', $json, false, '', 0.0, 0)));

        $this->assertEquals(array(array('name' => 'Adults', 'count' => 1, 'amount' => 48)), $analysis->tariffs);
        $this->assertEquals(array(array('name' => 'Adults', 'count' => 2, 'amount' => 45.6, 'association' => 'League')), $analysis->associations);
        $this->assertEquals(0, $analysis->rounding);
    }
}
