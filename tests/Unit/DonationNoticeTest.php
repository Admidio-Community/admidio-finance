<?php
/**
 ***********************************************************************************************
 * Tests of the notice for donation certificates
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\CashBook\DonationNotice;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * An incomplete or old notice would make certificates worthless.
 */
final class DonationNoticeTest extends TestCase
{
    public function testAge(): void
    {
        $create = static fn (string $kind, string $period = '2022'): DonationNotice => new DonationNotice('Club', 'Town', $kind, 'Town', '1/2', '2022-03-10', $period, 'des Sports');
        $this->assertTrue($create(DonationNotice::EXEMPTION)->isValid('2027-03-10'));
        $this->assertFalse($create(DonationNotice::EXEMPTION)->isValid('2027-03-11'));
        $this->assertFalse($create(DonationNotice::EXEMPTION, '')->isValid('2023-01-01'));
        $this->assertTrue($create(DonationNotice::STATUTES, '')->isValid('2025-03-10'));
        $this->assertFalse($create(DonationNotice::STATUTES, '')->isValid('2025-03-11'));
        $this->assertFalse((new DonationNotice())->isValid('2025-01-01'));
    }

    public function testAmountInWords(): void
    {
        $this->assertSame('X eins - drei - zwei - zwei Euro X', DonationNotice::spell(132200));
        $this->assertSame('X null Euro, null - fünf Cent X', DonationNotice::spell(5));
    }
}
