<?php
/**
 ***********************************************************************************************
 * Fee run
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\Billing\Charge;
use AdmidioPlugin\Finance\Billing\FeeRun;
use AdmidioPlugin\Finance\Billing\RunEntry;
use AdmidioPlugin\Finance\Billing\StoredFee;
use AdmidioPlugin\Finance\Calculation\Fee;
use AdmidioPlugin\Finance\Calculation\LineItem;
use AdmidioPlugin\Finance\Calculation\Notice;
use AdmidioPlugin\Finance\Calculation\Tariff;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * A run never doubles, overwrites by hand changed or deletes fees.
 */
final class FeeRunTest extends TestCase
{
    private static function charge(int $payer, float $amount, string $text = 'Beitrag 2026'): Charge
    {
        return new Charge($payer, $amount, $text, '[]');
    }

    private static function stored(?int $payer, float $amount, bool $manual = false, string $text = 'Beitrag 2026'): StoredFee
    {
        return new StoredFee($payer ?? 99, 'uuid', $payer, 'Name', 2026, $amount, $amount, $text, '[]', $manual, $manual ? 'reason' : '');
    }

    /**
     * @return array<int,string> Payer => status
     */
    private static function statuses(FeeRun $run): array
    {
        return array_map(static fn (RunEntry $entry): string => $entry->status, $run->entries);
    }

    /**
     * @return array<string,array{0:float,1:float,2:int,3:string}> Calculated amount, paid amount, number of payments, status
     */
    public static function paidFees(): array
    {
        return array(
            'nothing changed' => array(48.0, 48.0, 1, RunEntry::SAME),
            'changed after a payment' => array(50.0, 48.0, 1, RunEntry::PAID),
            'changed after a partial payment' => array(50.0, 10.0, 1, RunEntry::PAID),
            'changed after a returned payment' => array(50.0, 0.0, 2, RunEntry::PAID),
            'changed without a payment' => array(50.0, 0.0, 0, RunEntry::UPDATE)
        );
    }

    /**
     * @dataProvider paidFees
     */
    public function testFeeWithPaymentsIsNotChanged(float $calculated, float $paid, int $payments, string $status): void
    {
        $fee = new StoredFee(1, 'uuid', 1, 'Name', 2026, 48.0, 48.0, 'Beitrag 2026', '[]', false, '', $paid, $payments);
        $run = FeeRun::plan(array(self::charge(1, $calculated)), array($fee), array());

        $this->assertSame(array(1 => $status), self::statuses($run));
        $this->assertSame($status === RunEntry::UPDATE, $run->canBeSaved());
    }

    public function testOpenAmount(): void
    {
        $fee = static fn (float $paid, string $last = ''): StoredFee => new StoredFee(1, 'uuid', 1, 'Name', 2026, 0.3, 0.3, '', '[]', false, '', $paid, 1, $last);

        // 0.1 + 0.2 is not exactly 0.3 for a computer
        $this->assertFalse($fee(0.1 + 0.2)->isOpen());
        $this->assertSame(0.0, $fee(0.1 + 0.2)->getOpen());
        $this->assertTrue($fee(0.1)->isOpen());
        $this->assertSame(-0.2, $fee(0.5)->getOpen());
        $this->assertSame(2026, $fee(0.1)->getLastYear());
        $this->assertSame(2028, $fee(0.1, '2028-02-01')->getLastYear());
        $this->assertSame(2026, $fee(0.1, '2025-12-20')->getLastYear());
    }

    public function testEveryCaseGetsItsStatus(): void
    {
        $run = FeeRun::plan(
            array(self::charge(1, 48), self::charge(2, 50), self::charge(3, 48), self::charge(4, 48), self::charge(5, 48), self::charge(7, 0.0)),
            array(self::stored(2, 48), self::stored(3, 48), self::stored(4, 10, true), self::stored(6, 48), self::stored(7, 48), self::stored(null, 48)),
            array(new Notice(Notice::BIRTHDAY_MISSING, array(5)))
        );

        $this->assertSame(array(
            1 => RunEntry::CREATE, 2 => RunEntry::UPDATE, 3 => RunEntry::SAME, 4 => RunEntry::MANUAL,
            5 => RunEntry::PROVISIONAL, 6 => RunEntry::GONE, 7 => RunEntry::GONE
        ), self::statuses($run));
        $this->assertTrue($run->canBeSaved());
    }

    public function testNothingToStoreAfterAStoredRun(): void
    {
        $run = FeeRun::plan(array(self::charge(1, 0.1 + 0.2)), array(self::stored(1, 0.3)));

        $this->assertSame(array(1 => RunEntry::SAME), self::statuses($run));
        $this->assertFalse($run->canBeSaved());
    }

    public function testAnotherTextIsAChange(): void
    {
        $run = FeeRun::plan(array(self::charge(1, 48, 'Neu 2026')), array(self::stored(1, 48)));

        $this->assertSame(array(1 => RunEntry::UPDATE), self::statuses($run));
    }

    public function testProvisionalPayerAndUnclearFamilyAreNotTouched(): void
    {
        // 1 is provisional because of a child, 2 has a stored fee but the payer is not clear any more
        $run = FeeRun::plan(array(self::charge(1, 48)), array(self::stored(1, 40), self::stored(2, 40)), array(new Notice(Notice::PAYER_MUTUAL, array(2, 3))), array(1));

        $this->assertSame(array(1 => RunEntry::PROVISIONAL, 2 => RunEntry::PROVISIONAL), self::statuses($run));
        $this->assertSame(1, $run->openNotices);
    }

    public function testAProblemOfEverybodyBlocksTheRun(): void
    {
        foreach (array(new Notice(Notice::RELATION_MISSING), new Notice(Notice::TARIFF_INCOMPLETE, array(), 1)) as $notice) {
            $run = FeeRun::plan(array(self::charge(1, 48)), array(), array($notice));
            $this->assertTrue($run->isBlocked);
            $this->assertFalse($run->canBeSaved());
        }
    }

    public function testHintsDoNotStopAFee(): void
    {
        $run = FeeRun::plan(array(self::charge(1, 48)), array(), array(new Notice(Notice::ROLE_GAP, array(1))));

        $this->assertSame(array(1 => RunEntry::CREATE), self::statuses($run));
    }

    public function testFingerprintNoticesEveryChange(): void
    {
        $prints = array(
            FeeRun::plan(array(self::charge(1, 48)), array())->getFingerprint(),
            FeeRun::plan(array(self::charge(1, 49)), array())->getFingerprint(),
            FeeRun::plan(array(self::charge(2, 48)), array())->getFingerprint(),
            FeeRun::plan(array(self::charge(1, 48, 'x')), array())->getFingerprint(),
            FeeRun::plan(array(self::charge(1, 48)), array(self::stored(1, 40)))->getFingerprint(),
            FeeRun::plan(array(self::charge(1, 48)), array(self::stored(1, 41)))->getFingerprint()
        );

        $this->assertCount(6, array_unique($prints));
        $this->assertSame($prints[0], FeeRun::plan(array(self::charge(1, 48)), array())->getFingerprint());
    }

    public function testChargeKeepsTheNamesOfTheTariffs(): void
    {
        $tariffs = array(
            1 => new Tariff(1, 'Familie', 5, Tariff::TYPE_TIERS, per: Tariff::PER_FAMILY, tiers: array(48.0, 24.0)),
            2 => new Tariff(2, 'Verband', 5, Tariff::TYPE_FIXED, 10.0, text: 'Verbandsbeitrag')
        );
        $charge = Charge::fromFee(new Fee(7, 82.0, 82.0, array(new LineItem(1, 7, 48.0, 1.0, 1), new LineItem(1, 8, 24.0, 1.0, 2), new LineItem(2, 7, 10.0, 0.5))), $tariffs, 2026);

        $this->assertSame('Familie, Verbandsbeitrag 2026', $charge->text);
        $items = json_decode($charge->items, true);
        $this->assertSame(array('tariff' => 'Familie', 'text' => 'Familie', 'person' => 8, 'place' => 2, 'months' => 12, 'amount' => '24.00'), $items[1]);
        $this->assertSame(6, $items[2]['months']);
    }

    public function testTextIsNeverLongerThanThePurposeOfAPayment(): void
    {
        $text = Charge::buildText(array(array('text' => str_repeat('ä', 200))), 2026);
        $this->assertSame(140, mb_strlen($text));
        $this->assertStringEndsWith(' 2026', $text);
        $this->assertSame('Jahr 2026', Charge::buildText(array(array('text' => 'Jahr 2026')), 2026));
    }
}
