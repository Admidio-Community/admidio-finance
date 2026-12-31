<?php
/**
 ***********************************************************************************************
 * Statements of the bank with a database
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Integration;

use Admidio\Infrastructure\Exception;
use Admidio\Tests\Support\AdministratorTestCase;
use AdmidioPlugin\Finance\CashBook\CashAccount;
use AdmidioPlugin\Finance\CashBook\CashEntry;
use AdmidioPlugin\Finance\CashBook\CashLabel;
use AdmidioPlugin\Finance\CashBook\CashLine;
use AdmidioPlugin\Finance\CashBook\Movement;
use AdmidioPlugin\Finance\CashBook\Statement;
use AdmidioPlugin\Finance\Service\CashAccountService;
use AdmidioPlugin\Finance\Service\CashEntryService;
use AdmidioPlugin\Finance\Service\CashLabelService;
use AdmidioPlugin\Finance\Service\CashReceiptService;
use AdmidioPlugin\Finance\Service\CashReopenService;
use AdmidioPlugin\Finance\Service\CashRuleService;
use AdmidioPlugin\Finance\Service\CashSettlementService;
use AdmidioPlugin\Finance\Service\CashStatementService;

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/PluginTables.php';

/**
 * Every movement of the bank gets one entry at most, and nothing is booked by itself.
 */
final class CashStatementServiceTest extends AdministratorTestCase
{
    use PluginTables;

    private const IBAN = 'DE02120300000000202051';
    private const HEAD = "Buchungstag;Name;IBAN Auftragskonto;IBAN;Verwendungszweck;Betrag;Saldo\n";

    private int $year;
    private string $path;
    private CashAccountService $accounts;
    private CashLabelService $labels;
    private CashEntryService $entries;
    private CashStatementService $statements;
    private CashRuleService $rules;

    protected function setUp(): void
    {
        parent::setUp();
        $db = $this->getDatabase();
        $this->year = (int)substr(DATE_NOW, 0, 4) - 1;
        $this->path = (string)tempnam(sys_get_temp_dir(), 'fin');
        $this->accounts = new CashAccountService($db, (int)$GLOBALS['gCurrentOrgId']);
        $this->labels = new CashLabelService($db, (int)$GLOBALS['gCurrentOrgId']);
        foreach (array('Bank' => array(CashAccount::BANK, self::IBAN), 'Other' => array(CashAccount::BANK, 'DE89370400440532013000'), 'Box' => array(CashAccount::CASH, '')) as $name => [$kind, $iban]) {
            $this->accounts->save('', array('name' => $name, 'kind' => $kind, 'iban' => $iban, 'opening' => '100', 'opening_date' => $this->year . '-01-01', 'default' => $name === 'Bank' ? '1' : ''), array());
        }
        $this->labels->save('', CashLabel::CATEGORY, array('name' => 'Rent', 'kind' => 'expense'));
        $this->labels->save('', CashLabel::CATEGORY, array('name' => 'Power', 'kind' => 'expense'));
        $this->createServices(true);
    }

    protected function tearDown(): void
    {
        unlink($this->path);
        parent::tearDown();
    }

    private function createServices(bool $canBook): void
    {
        $db = $this->getDatabase();
        $this->entries = new CashEntryService($db, $this->accounts, $this->labels, new CashReceiptService($db, ADMIDIO_PATH . FOLDER_DATA . '/finance_test_unused'), array_fill_keys(array_keys($this->accounts->getAll()), $canBook), 1, true, 'Tina Test');
        $this->rules = new CashRuleService($db, (int)$GLOBALS['gCurrentOrgId'], $this->labels);
        $this->statements = new CashStatementService($db, $this->accounts, $this->entries, $this->rules);
    }

    private function account(string $name): CashAccount
    {
        return array_column($this->accounts->getAll(), null, 'name')[$name];
    }

    private function label(string $name): string
    {
        return array_column($this->labels->getAll(), 'uuid', 'name')[$name];
    }

    /**
     * @param array<int,array{string,string,string,string,string}> $rows Day, name, purpose, amount and balance.
     * @return array<string,int>
     */
    private function import(array $rows, string $iban = self::IBAN, string $account = ''): array
    {
        $lines = array_map(fn (array $row): string => implode(';', array($this->year . '-' . $row[0], $row[1], $iban, '', $row[2], $row[3], $row[4])), $rows);
        file_put_contents($this->path, self::HEAD . implode("\n", $lines));

        return $this->statements->import($this->path, $account);
    }

    /**
     * @return array<string,string>
     */
    private function values(Movement $movement, string $category = 'Rent'): array
    {
        return array('account' => $this->account('Bank')->uuid, 'date' => $movement->date, 'direction' => $movement->cents < 0 ? 'out' : 'in', 'amount' => number_format(abs($movement->cents) / 100, 2, ',', ''), 'partner' => $movement->partner, 'purpose' => $movement->purpose, 'no_receipt' => 'Test', 'line_category_1' => $this->label($category));
    }

    private function refuse(string $message, callable $action): void
    {
        try {
            $action();
            $this->fail('Not refused: ' . $message);
        } catch (Exception $exception) {
            $this->assertStringContainsString($message, $exception->getMessage());
        }
    }

    public function testOverlappingFiles(): void
    {
        $first = array(array('02-01', 'Hall', 'Rent <b>1</b> & more', '-20,00', '80,00'), array('02-01', 'Shop', 'Coffee', '-5,00', '75,00'), array('02-01', 'Shop', 'Coffee', '-5,00', '70,00'));
        $this->assertSame(array('new' => 3, 'known' => 0, 'before' => 0, 'skipped' => 0, 'matched' => 0), $this->import($first));
        // the same file changes nothing, a longer one adds the rest, and equal payments on one day stay two
        $this->assertSame(array(0, 3), array_slice(array_values($this->import($first)), 0, 2));
        $this->assertCount(1, $this->statements->getStatements());
        $second = array_merge($first, array(array('02-03', 'Erika', 'Fee', '30,00', '100,00')));
        $this->assertSame(array(1, 3), array_slice(array_values($this->import($second)), 0, 2));
        $this->assertCount(4, $this->statements->getOpen());
        $this->assertCount(2, $this->statements->getStatements());
        // an empty account is a known balance, an unreadable row makes the statement incomplete
        $this->assertSame(1, $this->import(array(array('02-04', 'Shop', 'Boat', '-100,00', '0,00'), array('02-99', '', '', '1,00', '')))['skipped']);
        $this->assertSame(array(array(0, false), array(10000, true), array(7000, true)), array_map(static fn (Statement $statement): array => array($statement->closing, $statement->isComplete), $this->statements->getStatements()));
        $this->assertSame(array(), $this->entries->getEntries($this->year . '-01-01', DATE_NOW));
    }

    public function testAccounts(): void
    {
        $row = array(array('02-01', 'Hall', 'Rent', '-20,00', ''));
        $this->refuse('belongs to the account', fn () => $this->import($row, 'DE75512108001245126199'));
        $this->refuse('belongs to the account', fn () => $this->import($row, self::IBAN, $this->account('Other')->uuid));
        $this->refuse('contains no IBAN', fn () => $this->import($row, ''));
        $this->refuse('contains no IBAN', fn () => $this->import($row, '', $this->account('Box')->uuid));
        $this->assertSame(array(), $this->statements->getOpen());
        $this->import($row, '', $this->account('Other')->uuid);
        [$movement] = $this->statements->getOpen();
        $this->assertSame($this->account('Other')->id, $movement->accountId);

        // whoever may not book sees nothing
        $this->createServices(false);
        $this->assertSame(array(array(), array(), array()), array($this->statements->getOpen(), $this->statements->getStatements(), $this->statements->compare()));
        $this->refuse('does not exist anymore', fn () => $this->statements->ignore($movement->uuid));
        $this->refuse('belongs to the account', fn () => $this->import($row));
    }

    public function testBookAndCompare(): void
    {
        $this->import(array(array('02-01', 'Hall', 'Rent', '-20,00', '80,00'), array('02-05', 'Hall', 'Rent', '-25,00', '55,00')));
        [$first, $second] = $this->statements->getOpen();
        $this->assertSame(array(), $this->statements->suggest($first));

        $uuid = $this->statements->book($first->uuid, $this->values($first));
        $this->refuse('in the meantime', fn () => $this->statements->book($first->uuid, $this->values($first)));
        $this->assertSame(array(-2500, $this->label('Rent')), array($this->statements->suggest($second)[0]->cents, $this->statements->suggest($second)[0]->category));
        $result = $this->statements->compare()[$this->account('Bank')->id];
        $this->assertSame(array($this->year . '-02-05', 5500, 8000, 1), array($result['date'], $result['bank'], $result['book'], $result['open']));
        $this->statements->book($second->uuid, $this->values($second));
        $result = $this->statements->compare()[$this->account('Bank')->id];
        $this->assertSame(array($result['bank'], 0, array(), array()), array($result['book'], $result['open'], $result['gaps'], $result['missing']));

        // without its entry the movement is open again
        $this->entries->cancel($uuid, 'Wrong', false);
        $this->assertSame(array($first->uuid), array_column($this->statements->getOpen(), 'uuid'));
        $this->statements->ignore($first->uuid);
        $this->assertSame(array(), $this->statements->getOpen());
        $this->statements->release($first->uuid);
        $this->assertCount(1, $this->statements->getOpen());

        [$statement] = $this->statements->getStatements();
        $this->assertCount(2, $this->statements->getMovements($statement));
        $this->statements->delete($statement->uuid);
        $this->assertSame(array(), $this->statements->getOpen());
        $this->assertCount(3, $this->entries->getEntries($this->year . '-01-01', DATE_NOW));
    }

    public function testStatementOfAMonthThatWasOpenedAgainStays(): void
    {
        $this->import(array(array('02-01', 'Hall', 'Rent', '-20,00', '80,00')));
        [$statement] = $this->statements->getStatements();
        $this->entries->close($this->year . '-02');
        $this->refuse('This month is closed', fn () => $this->statements->delete($statement->uuid));
        $orgId = (int)$GLOBALS['gCurrentOrgId'];
        (new CashReopenService($this->getDatabase(), $orgId, $this->entries, new CashSettlementService($this->getDatabase(), $this->accounts, $this->labels, $this->entries, true), 1, true))->open($this->year . '-02', 'Forgotten');
        $this->refuse('This month is closed', fn () => $this->statements->delete($statement->uuid));

        // what was forgotten can be booked from it
        [$movement] = $this->statements->getOpen();
        $this->assertSame($this->year . '-02-01', $this->entries->get($this->statements->book($movement->uuid, $this->values($movement)))->date);
    }

    public function testMatch(): void
    {
        $add = fn (string $day, int $cents): CashEntry => $this->entries->add($this->account('Bank'), $this->year . '-' . $day, 'Hall', 'Rent', array(new CashLine($cents, '', $this->label('Rent'))), 'Test');
        $clear = $add('02-01', -2000);
        $twins = array($add('03-01', -700), $add('03-02', -700));
        $far = $add('04-01', -900);
        $other = $add('05-01', -100);
        $result = $this->import(array(array('02-03', 'Hall', 'Rent', '-20,00', ''), array('03-02', 'Shop', 'A', '-7,00', ''), array('04-20', 'Shop', 'B', '-9,00', '')));
        // only the pair without doubt is connected
        $this->assertSame(array(3, 1), array($result['new'], $result['matched']));
        [$movement, $late] = $this->statements->getOpen();
        $this->assertSame(array($twins[1]->uuid, $twins[0]->uuid), array_column($this->statements->getCandidates($movement), 'uuid'));
        $this->assertSame(array($far->uuid), array_column($this->statements->getCandidates($late), 'uuid'));
        $this->refuse('in the meantime', fn () => $this->statements->match($movement->uuid, $other->uuid));
        $this->refuse('in the meantime', fn () => $this->statements->match($movement->uuid, $clear->uuid));
        $this->statements->match($movement->uuid, $twins[0]->uuid);
        $this->assertSame(array($late->uuid), array_column($this->statements->getOpen(), 'uuid'));
        $this->assertSame(array($far->uuid, $twins[1]->uuid), array_column($this->statements->compare()[$this->account('Bank')->id]['missing'], 'uuid'));
        // the end of the request takes back the entry
        $this->refuse('have to be the same', fn () => $this->statements->book($late->uuid, array('amount' => '8,00') + $this->values($late)));
    }

    public function testAdapt(): void
    {
        $lines = array(new CashLine(-3000, 'a', 'b', 'c', 'KB-1'), new CashLine(-1000, 'd', 'e'));
        $this->assertEquals(array(new CashLine(-4000, 'a', 'b', 'c'), new CashLine(-1000, 'd', 'e')), CashStatementService::adapt($lines, -5000));
        $this->assertEquals(array(new CashLine(-900, 'a', 'b', 'c')), CashStatementService::adapt($lines, -900));
    }

    public function testRulesComeBeforeTheLastEntry(): void
    {
        $this->import(array(array('02-01', 'Stadtwerke Nord', 'Hall', '-20,00', ''), array('02-05', 'Stadtwerke Nord', 'Hall 2', '-25,00', '')));
        [$first, $second] = $this->statements->getOpen();
        $this->statements->book($first->uuid, $this->values($first));
        $category = fn (Movement $movement): string => $this->statements->suggest($movement)[0]->category ?? '';
        $this->assertSame($this->label('Rent'), $category($second));

        $rule = array('text' => 'STADTWERK', 'direction' => 'out', 'category' => $this->label('Power'), 'center' => '');
        $this->refuse('at least 3', fn () => $this->rules->save('', array('text' => ' -a!b ') + $rule));
        $this->refuse('Category', fn () => $this->rules->save('', array('category' => '') + $rule));
        $this->rules->save('', $rule);
        $this->assertSame($this->label('Power'), $category($second));
        $this->assertSame('', $category(new Movement($second->date, 2500, 'Stadtwerke', accountId: $second->accountId)), 'income');
        $this->assertSame('', $category(new Movement($second->date, -2500, 'Altstadtwerke', accountId: $second->accountId)), 'within a word');

        // the longer text is more precise
        $this->rules->save('', array('text' => "Stadtwerke Nord' Hall", 'category' => $this->label('Rent')) + $rule);
        $this->assertSame($this->label('Rent'), $category($second));
        $uuid = array_column($this->rules->getAll(), 'uuid', 'text')["Stadtwerke Nord' Hall"];
        $this->rules->save($uuid, array('text' => 'Something else') + $rule);
        $this->assertCount(2, $this->rules->getAll());
        $this->rules->delete($uuid);
        $this->refuse('does not exist', fn () => $this->rules->delete($uuid));

        // a hidden category is not suggested, and a rule disappears with its category
        $this->labels->save($this->label('Power'), CashLabel::CATEGORY, array('name' => 'Power', 'kind' => 'expense', 'hidden' => '1'));
        $this->assertSame($this->label('Rent'), $category($second));
        $this->labels->delete($this->label('Power'));
        $this->assertSame(array(), (new CashRuleService($this->getDatabase(), (int)$GLOBALS['gCurrentOrgId'], $this->labels))->getAll());
    }

    public function testNamesAreRemovedAfterSomeTime(): void
    {
        $rows = array(array('02-01', 'Hall', 'Rent', '-20,00', '80,00'), array('02-02', 'Erika', 'Gift', '5,00', '85,00'), array('02-03', 'Max', 'Open', '6,00', '91,00'));
        $this->import($rows);
        [$first, $second, $third] = $this->statements->getOpen();
        $this->statements->book($first->uuid, $this->values($first));
        $this->statements->ignore($second->uuid);
        $before = $this->statements->compare();

        $this->assertSame(array(0, 0), array($this->statements->clean(0), $this->statements->clean(120)));
        $this->assertSame(2, $this->statements->clean(1));
        $this->assertSame(array(), $this->statements->getExpired(1));
        $this->assertSame(array('', '', -2000), array($this->statements->get($first->uuid)->partner, $this->statements->get($first->uuid)->purpose, $this->statements->get($first->uuid)->cents));
        $this->assertSame('Max', $this->statements->get($third->uuid)->partner);
        // the entry keeps its name, the comparison stays, and the same file is still known
        $this->assertSame('Hall', $this->entries->get($this->statements->get($first->uuid)->entryUuid)->partner);
        $this->assertEquals($before, $this->statements->compare());
        $this->assertSame(array(0, 3), array_slice(array_values($this->import($rows)), 0, 2));
    }
}
