<?php
/**
 ***********************************************************************************************
 * Tests of tax and export with the database
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Integration;

use Admidio\Infrastructure\Exception;
use Admidio\Tests\Support\AdministratorTestCase;
use AdmidioPlugin\Finance\Billing\FinancialYear;
use AdmidioPlugin\Finance\CashBook\CashAccount;
use AdmidioPlugin\Finance\CashBook\CashLabel;
use AdmidioPlugin\Finance\CashBook\CashLine;
use AdmidioPlugin\Finance\Service\CashAccountService;
use AdmidioPlugin\Finance\Service\CashDatevService;
use AdmidioPlugin\Finance\Service\CashEntryService;
use AdmidioPlugin\Finance\Service\CashLabelService;
use AdmidioPlugin\Finance\Service\CashReceiptService;

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/PluginTables.php';

/**
 * Every booked entry must be in the file, and nothing may be in it with a wrong account.
 */
final class CashDatevServiceTest extends AdministratorTestCase
{
    use PluginTables;

    private CashAccountService $accounts;
    private CashLabelService $labels;
    private CashEntryService $entries;
    private CashDatevService $datev;
    private string $bar;
    private FinancialYear $year;

    protected function setUp(): void
    {
        parent::setUp();
        $orgId = (int)$GLOBALS['gCurrentOrgId'];
        $this->accounts = new CashAccountService($this->getDatabase(), $orgId);
        foreach (array('Bank' => CashAccount::BANK, 'Box' => CashAccount::CASH) as $name => $kind) {
            $this->accounts->save('', array('name' => $name, 'kind' => $kind, 'opening' => '100', 'opening_date' => '2020-01-01'), array());
        }
        $this->labels = new CashLabelService($this->getDatabase(), $orgId);
        $this->labels->save('', CashLabel::CATEGORY, array('name' => 'Bar', 'kind' => 'income', 'tax' => '19'));
        $this->bar = array_key_first($this->labels->getAll());
        $this->entries = new CashEntryService($this->getDatabase(), $this->accounts, $this->labels, new CashReceiptService($this->getDatabase(), ADMIDIO_PATH . FOLDER_DATA . '/finance_test'), array_fill_keys(array_keys($this->accounts->getAll()), true), 1, true, 'Anna');
        $this->datev = new CashDatevService($this->getDatabase(), $this->accounts, $this->labels, $this->entries);
        $this->year = FinancialYear::containing(DATE_NOW, 1);
    }

    private function add(string $category): string
    {
        return $this->entries->add(array_values($this->accounts->getAll())[0], DATE_NOW, 'Kim', 'Drinks', array(new CashLine(11900, '', $category)), 'x')->uuid;
    }

    private function saveNumbers(): void
    {
        $values = array('consultant' => '29098', 'client' => '55003', 'length' => '4', 'chart' => '', 'key_' . $this->bar => '3');
        foreach (array_keys($this->datev->getTargets()) as $index => $id) {
            $values['number_' . $id] = (string)(1001 + $index);
        }
        $this->datev->save($values);
    }

    public function testRateStaysWithTheEntry(): void
    {
        $first = $this->add($this->bar);
        $this->labels->save($this->bar, '', array('name' => 'Bar', 'kind' => 'income', 'tax' => '7'));
        $second = $this->add($this->bar);
        $this->entries->cancel($first, 'Wrong', false);
        $this->assertSame(array(19.0, 7.0, 19.0), array($this->entries->get($first)->lines[0]->tax, $this->entries->get($second)->lines[0]->tax, $this->entries->get($this->entries->get($first)->cancelledBy)->lines[0]->tax));
        // whoever has turned the taxes off sends no rate and keeps it
        $this->labels->save($this->bar, '', array('name' => 'Bar', 'kind' => 'income'));
        $this->assertSame(7.0, $this->labels->get($this->bar)->tax);
        $this->expectException(Exception::class);
        $this->labels->save($this->bar, '', array('name' => 'Bar', 'kind' => 'income', 'tax' => '100'));
    }

    public function testFileContainsEverything(): void
    {
        $this->add($this->bar);
        $this->assertSame(3, count($this->datev->getMissing($this->year, '')));
        $this->saveNumbers();
        $this->assertSame(array(), $this->datev->getMissing($this->year, ''));
        $accounts = array_column($this->accounts->getAll(), 'uuid', 'name');
        $this->entries->transfer(array('from' => $accounts['Bank'], 'to' => $accounts['Box'], 'amount' => '20', 'date' => DATE_NOW, 'purpose' => 'Change'));
        [$name, $content] = $this->datev->createFile($this->year, '', false);
        $this->assertSame('EXTF_Buchungsstapel_' . $this->year->year . '.csv', $name);
        $rows = array_map(static fn (string $row): array => array_slice(str_getcsv($row, ';', '"', ''), 0, 9), array_slice(explode("\r\n", trim($content)), 2));
        $this->assertSame(array(array('119,00', 'S', '', '', '', '', '1001', '1004', '0003'), array('20,00', 'H', '', '', '', '', '1001', '1003', ''), array('20,00', 'S', '', '', '', '', '1002', '1003', '')), $rows);
    }

    public function testMissingNumberIsRefused(): void
    {
        $this->saveNumbers();
        $this->labels->save('', CashLabel::CATEGORY, array('name' => 'New', 'kind' => 'income'));
        $this->add(array_search('New', $this->datev->getTargets(), true));
        $this->expectException(Exception::class);
        $this->datev->createFile($this->year, '', false);
    }

    public function testWrongNumberIsRefused(): void
    {
        $this->expectException(Exception::class);
        $this->datev->save(array('consultant' => '29098', 'client' => '55003', 'length' => '4', 'number_' . $this->bar => '12345'));
    }
}
