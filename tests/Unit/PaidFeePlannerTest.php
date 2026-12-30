<?php
/**
 ***********************************************************************************************
 * Payments of Mitgliedsbeitrag and stored fees
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\Billing\StoredFee;
use AdmidioPlugin\Finance\Migration\PaidFee;
use AdmidioPlugin\Finance\Migration\PaidFeePlanner;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * All people and amounts are invented.
 */
final class PaidFeePlannerTest extends TestCase
{
    private const TODAY = '2026-12-28';

    private function fee(int $payerId, float $amount, int $payments = 0, bool $isReserved = false): StoredFee
    {
        return new StoredFee($payerId * 10, 'uuid-' . $payerId, $payerId, 'Invented', 2026, $amount, $amount, '', '[]', paid: $payments * 1.0, payments: $payments, isReserved: $isReserved);
    }

    private function one(float|null $amount, ?string $date, ?StoredFee $fee): PaidFee
    {
        return PaidFeePlanner::plan(2026, array(1 => $amount), array(1 => $date), array(), $fee === null ? array() : array($fee), self::TODAY)[1];
    }

    public function testExactMatch(): void
    {
        $row = $this->one(48.0, '2026-03-01', $this->fee(1, 48.0));

        $this->assertSame(array(PaidFee::READY, array(), 48.0, true), array($row->status, $row->notes, $row->getPaid(), $row->isSelectable()));
    }

    /**
     * @dataProvider provideDoubts
     */
    public function testDoubts(float|null $amount, ?string $date, ?StoredFee $fee, string $status, array $notes): void
    {
        $row = $this->one($amount, $date, $fee);

        $this->assertSame(array($status, $notes, $status === PaidFee::CHECK), array($row->status, $row->notes, $row->isSelectable()));
    }

    public function provideDoubts(): array
    {
        return array(
            'other amount' => array(40.0, '2026-03-01', $this->fee(1, 48.0), PaidFee::CHECK, array(PaidFee::NOTE_AMOUNT)),
            'year before' => array(48.0, '2025-12-31', $this->fee(1, 48.0), PaidFee::CHECK, array(PaidFee::NOTE_YEAR)),
            'both' => array(40.0, '2025-03-01', $this->fee(1, 48.0), PaidFee::CHECK, array(PaidFee::NOTE_YEAR, PaidFee::NOTE_AMOUNT)),
            'no fee' => array(48.0, '2026-03-01', null, PaidFee::BLOCKED, array(PaidFee::NOTE_NO_FEE)),
            'no amount' => array(null, '2026-03-01', $this->fee(1, 48.0), PaidFee::BLOCKED, array(PaidFee::NOTE_NO_AMOUNT)),
            'zero' => array(0.0, '2026-03-01', $this->fee(1, 48.0), PaidFee::BLOCKED, array(PaidFee::NOTE_NO_AMOUNT)),
            'unreadable date' => array(48.0, null, $this->fee(1, 48.0), PaidFee::BLOCKED, array(PaidFee::NOTE_DATE)),
            'tomorrow' => array(48.0, '2026-12-29', $this->fee(1, 48.0), PaidFee::BLOCKED, array(PaidFee::NOTE_DATE)),
            'collection' => array(48.0, '2026-03-01', $this->fee(1, 48.0, 0, true), PaidFee::BLOCKED, array(PaidFee::NOTE_RESERVED)),
            'already recorded' => array(40.0, '2025-03-01', $this->fee(1, 48.0, 1), PaidFee::DONE, array())
        );
    }

    public function testFamilyIsSummedForThePayer(): void
    {
        $amounts = array(1 => 48.0, 2 => 24.0, 3 => 24.0);
        $dates = array(3 => '2026-04-01', 1 => '2026-03-01', 2 => '2026-03-01');
        $rows = PaidFeePlanner::plan(2026, $amounts, $dates, array(2 => array(1), 3 => array(1)), array($this->fee(1, 96.0)), self::TODAY);

        $this->assertSame(array(1), array_keys($rows));
        $this->assertSame(array(PaidFee::READY, 96.0), array($rows[1]->status, $rows[1]->getPaid()));
        $this->assertSame(array(1, 2, 3), array_column($rows[1]->payments, 'person'));

        // one member of the family has not paid yet
        unset($dates[3]);
        $this->assertSame(array(PaidFee::NOTE_AMOUNT), PaidFeePlanner::plan(2026, $amounts, $dates, array(2 => array(1), 3 => array(1)), array($this->fee(1, 96.0)), self::TODAY)[1]->notes);
    }

    public function testOwnFeeAndSeveralPayers(): void
    {
        $dates = array(2 => '2026-03-01', 3 => '2026-03-01');
        $rows = PaidFeePlanner::plan(2026, array(2 => 24.0, 3 => 24.0), $dates, array(2 => array(1), 3 => array(1, 4)), array($this->fee(1, 48.0), $this->fee(2, 24.0)), self::TODAY);

        $this->assertSame(array(2 => PaidFee::READY, 3 => PaidFee::BLOCKED), array_map(static fn (PaidFee $row): string => $row->status, $rows));
    }

    public function testFingerprintChangesWithTheData(): void
    {
        $first = $this->one(48.0, '2026-03-01', $this->fee(1, 48.0))->getFingerprint();

        $this->assertSame($first, $this->one(48.0, '2026-03-01', $this->fee(1, 48.0))->getFingerprint());
        $this->assertNotSame($first, $this->one(48.0, '2026-03-02', $this->fee(1, 48.0))->getFingerprint());
        $this->assertNotSame($first, $this->one(48.0, '2026-03-01', $this->fee(1, 50.0))->getFingerprint());
    }
}
