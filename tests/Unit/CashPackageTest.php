<?php
/**
 ***********************************************************************************************
 * Test of the package for the auditors
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use Admidio\Infrastructure\Database;
use AdmidioPlugin\Finance\CashBook\CashEntry;
use AdmidioPlugin\Finance\CashBook\CashLine;
use AdmidioPlugin\Finance\CashBook\CashReceipt;
use AdmidioPlugin\Finance\Service\CashPackageService;
use AdmidioPlugin\Finance\Service\CashReceiptService;
use PHPUnit\Framework\TestCase;
use ZipArchive;

require_once dirname(__DIR__) . '/autoload.php';

defined('TABLE_PREFIX') || define('TABLE_PREFIX', 'adm');

/**
 * Nothing in the package can be read without the password, and a changed file is never passed on.
 */
final class CashPackageTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/finance-' . bin2hex(random_bytes(6));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->directory . '/*'));
        rmdir($this->directory);
    }

    private function receipt(string $uuid, string $name, string $content, string $type = 'application/pdf'): CashReceipt
    {
        file_put_contents($this->directory . '/' . $uuid . '.bin', $content);

        return new CashReceipt($uuid, 1, $name, $type, strlen($content), hash('sha256', $content), false, 'T', '2026-01-01 00:00:00');
    }

    public function testPackage(): void
    {
        if (!class_exists(ZipArchive::class) || !ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256)) {
            $this->markTestSkipped('This PHP cannot encrypt ZIP files.');
        }
        $good = $this->receipt('a', '../Rechnung: "März".exe', 'secret receipt');
        $changed = $this->receipt('b', 'Erika Muster.png', 'old', 'image/png');
        file_put_contents($this->directory . '/b.bin', 'new');
        $entry = static fn (int $number, string $status, array $receipts): CashEntry => new CashEntry(1, 'x', 1, 'a', '2026-01-01', 1, '', '', $status, array(new CashLine(1)), number: $number, year: $number === 0 ? 0 : 2026, receipts: $receipts);
        $packages = new CashPackageService(new CashReceiptService($this->createStub(Database::class), $this->directory));
        $path = $this->directory . '/package.zip';

        $this->assertSame(array('2026-0033-2.png'), $packages->create($path, 'long password', array('list.csv' => 'secret list'), array($entry(33, CashEntry::BOOKED, array($good, $changed)), $entry(0, CashEntry::DRAFT, array($good))), 'Belege'));

        $zip = new ZipArchive();
        $zip->open($path);
        $names = array();
        for ($i = 0; $i < $zip->numFiles; ++$i) {
            $stat = $zip->statIndex($i);
            $names[] = $stat['name'];
            $this->assertSame(ZipArchive::EM_AES_256, $stat['encryption_method'], $stat['name']);
        }
        $this->assertSame(array('Belege/2026-0033-1.pdf', 'list.csv', 'SHA256.txt', 'MISSING.txt'), $names);
        // not even the raw file contains an original name
        $this->assertDoesNotMatchRegularExpression('/Rechnung|März|Erika|Muster/', (string)file_get_contents($path));
        $this->assertFalse(@$zip->getFromName('list.csv'));
        $zip->setPassword('long password');
        $this->assertSame(array('secret receipt', 'secret list'), array($zip->getFromIndex(0), $zip->getFromName('list.csv')));
        $this->assertSame($good->hash . "  Belege/2026-0033-1.pdf\n", $zip->getFromName('SHA256.txt'));
        $this->assertSame("2026-0033-2.png\n", $zip->getFromName('MISSING.txt'));
        $zip->close();
    }

    public function testNames(): void
    {
        $receipt = static fn (string $name, string $type): CashReceipt => new CashReceipt('a', 1, $name, $type, 1, '', false, 'T', '2026-01-01 00:00:00');
        $entry = static fn (int $number, array $receipts): CashEntry => new CashEntry(1, 'x', 1, 'a', '2027-01-15', 1, '', '', CashEntry::BOOKED, array(new CashLine(1)), number: $number, year: 2026, receipts: $receipts);

        $this->assertSame('', CashPackageService::describeReceipts($entry(1, array())));
        $this->assertSame(
            '2026-0042-1.pdf: Invoice Erika.pdf | 2026-0042-2.jpg: Box.jpeg | 2026-0042-3.bin: x.pdf',
            CashPackageService::describeReceipts($entry(42, array($receipt('Invoice Erika.pdf', 'application/pdf'), $receipt('Box.jpeg', 'image/jpeg'), $receipt('x.pdf', 'text/plain'))))
        );
        // more digits than usual do not make two names equal
        $this->assertSame('2026-12345-1.webp', CashPackageService::getName($entry(12345, array()), 1, $receipt('a.webp', 'image/webp')));
    }
}
