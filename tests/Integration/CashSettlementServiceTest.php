<?php
/**
 ***********************************************************************************************
 * Tests of the settlements with the database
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
use AdmidioPlugin\Finance\CashBook\CashLabel;
use AdmidioPlugin\Finance\CashBook\CashLine;
use AdmidioPlugin\Finance\CashBook\Settlement;
use AdmidioPlugin\Finance\CashBook\TaxReport;
use AdmidioPlugin\Finance\Service\CashAccountService;
use AdmidioPlugin\Finance\Service\CashEntryService;
use AdmidioPlugin\Finance\Service\CashLabelService;
use AdmidioPlugin\Finance\Service\CashReceiptService;
use AdmidioPlugin\Finance\Service\CashReopenService;
use AdmidioPlugin\Finance\Service\CashSettlementService;

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/ChildOrganizations.php';
require_once __DIR__ . '/PluginTables.php';

/**
 * The youth has a cash box with 50.00 and reports it to the club.
 */
final class CashSettlementServiceTest extends AdministratorTestCase
{
    use ChildOrganizations;
    use PluginTables;

    /** @var array<string,array{accounts:CashAccountService,labels:CashLabelService,entries:CashEntryService,settlements:CashSettlementService}> */
    private array $sides = array();
    private int $youthId;
    private int $year;

    protected function setUp(): void
    {
        parent::setUp();
        $this->year = (int)substr(DATE_NOW, 0, 4) - 1;
        $this->youthId = $this->createChildOrganization('Youth', 'YOUTH', (int)$GLOBALS['gCurrentOrgId']);
        foreach (array('club' => (int)$GLOBALS['gCurrentOrgId'], 'youth' => $this->youthId) as $side => $orgId) {
            $accounts = new CashAccountService($this->getDatabase(), $orgId);
            $accounts->save('', array('name' => 'Youth box', 'kind' => CashAccount::CASH, 'opening' => '50', 'opening_date' => $this->year . '-01-01'), array());
            $labels = new CashLabelService($this->getDatabase(), $orgId);
            foreach (array('Party' => 'income', 'Drinks' => 'expense', 'From the club' => 'income') as $name => $kind) {
                $labels->save('', CashLabel::CATEGORY, array('name' => $name, 'kind' => $kind));
            }
            $entries = new CashEntryService($this->getDatabase(), $accounts, $labels, new CashReceiptService($this->getDatabase(), ADMIDIO_PATH . FOLDER_DATA . '/finance_test'), array_fill_keys(array_keys($accounts->getAll()), true), 1, false, $side);
            $this->sides[$side] = array('accounts' => $accounts, 'labels' => $labels, 'entries' => $entries, 'settlements' => new CashSettlementService($this->getDatabase(), $accounts, $labels, $entries, true));
        }
    }

    private function category(string $side, string $name): string
    {
        return (string)array_search($name, array_map(static fn (CashLabel $label): string => $label->name, $this->sides[$side]['labels']->getAll(CashLabel::CATEGORY)), true);
    }

    private function account(string $side): CashAccount
    {
        return array_values($this->sides[$side]['accounts']->getAll())[0];
    }

    private function add(string $side, string $day, int $cents, string $category): void
    {
        $this->sides[$side]['entries']->add($this->account($side), $this->year . '-' . $day, 'Somebody', 'Test', array(new CashLine($cents, '', $this->category($side, $category))), 'Test');
    }

    private function submit(): Settlement
    {
        return $this->sides['youth']['settlements']->get($this->sides['youth']['settlements']->submit(), array($this->youthId));
    }

    /**
     * @param array<string,string> $selected
     */
    private function confirm(Settlement $settlement, array $selected = array()): void
    {
        $values = array('account' => $this->account('club')->uuid);
        foreach ($settlement->getSums()['categories'] as $index => $category) {
            $values['category_' . $index] = $selected[$category['name']] ?? $this->category('club', $category['name']);
        }
        $this->sides['club']['settlements']->confirm($settlement, $this->sides['youth']['settlements'], 'Youth', 'Settlement', $values);
    }

    private function assertRefused(string $id, callable $callback): void
    {
        try {
            $callback();
        } catch (Exception $exception) {
            $this->assertSame($id, $exception->getTranslationId());
            return;
        }
        $this->fail('Not refused: ' . $id);
    }

    public function testConfirmedSettlement(): void
    {
        $youth = $this->sides['youth'];
        $this->add('youth', '01-10', 12000, 'Party');
        $this->add('youth', '01-20', -3050, 'Drinks');
        // nothing is closed yet
        $this->assertNull($youth['settlements']->getNextPeriod());
        $youth['entries']->close($this->year . '-01');

        $settlement = $this->submit();
        $this->assertSame(array($this->year . '-01-01', $this->year . '-01-31', Settlement::OPEN, 'youth'), array($settlement->begin, $settlement->end, $settlement->status, $settlement->user));
        $sums = $settlement->getSums();
        $this->assertSame(array(5000, 13950, 2), array($sums['opening'], $sums['closing'], $sums['count']));
        $this->assertSame(array(array('name' => 'Drinks', 'kind' => 'expense', 'in' => 0, 'out' => -3050), array('name' => 'Party', 'kind' => 'income', 'in' => 12000, 'out' => 0)), $sums['categories']);

        $this->confirm($settlement);
        $this->assertSame(13950, $this->sides['club']['entries']->getBalance($this->account('club')));
        $entries = $this->sides['club']['entries']->getEntries($this->year . '-01-31', $this->year . '-01-31');
        $this->assertEqualsCanonicalizing(array(12000, -3050), array_column($entries, 'cents'));
        $this->assertSame('Youth', $entries[0]->partner);
        $confirmed = $this->sides['club']['settlements']->getAll(array($this->youthId))[0];
        $this->assertSame(array(Settlement::CONFIRMED, 'club', $this->account('club')->id), array($confirmed->status, $confirmed->decidedBy, $confirmed->accountId));

        // not twice
        $this->assertNull($youth['settlements']->getNextPeriod());
        $this->assertRefused('PLG_FINANCE_BOOKING_CHANGED', fn () => $this->confirm($settlement));
    }

    public function testTwoTaxRates(): void
    {
        $club = $this->sides['club'];
        $club['labels']->save($this->category('club', 'Party'), CashLabel::CATEGORY, array('name' => 'Party', 'kind' => 'income', 'tax' => '7'));
        $club['labels']->save('', CashLabel::CATEGORY, array('name' => 'Bar', 'kind' => 'income', 'tax' => '19'));
        $this->sides['youth']['labels']->save('', CashLabel::CATEGORY, array('name' => 'Bar', 'kind' => 'income'));
        $this->add('youth', '01-10', 10700, 'Party');
        $this->add('youth', '01-11', 11900, 'Bar');
        $this->add('youth', '01-12', -2000, 'Drinks');
        $this->sides['youth']['entries']->close($this->year . '-01');
        $this->confirm($this->submit());

        // each sum gets the rate of its category in the club, and what has no rate contains no tax
        $report = new TaxReport($club['entries']->getEntries($this->year . '-01-01', $this->year . '-01-31'), $club['labels']->getAll());
        $this->assertEquals(array('19' => array('income' => 11900, 'expense' => 0), '7' => array('income' => 10700, 'expense' => 0)), $report->rates);
        $this->assertSame(array(1900, 700), array(TaxReport::getTax(11900, 19.0), TaxReport::getTax(10700, 7.0)));
    }

    public function testNextPeriodBeginsAfterTheLastOne(): void
    {
        $this->add('youth', '01-10', 1000, 'Party');
        $this->sides['youth']['entries']->close($this->year . '-01');
        $this->confirm($this->submit());
        $this->add('youth', '03-10', 2000, 'Party');
        $this->sides['youth']['entries']->close($this->year . '-03');

        $settlement = $this->submit();
        $this->assertSame(array($this->year . '-02-01', $this->year . '-03-31', 6000, 8000), array($settlement->begin, $settlement->end, $settlement->getSums()['opening'], $settlement->getSums()['closing']));
        // one after the other
        $this->sides['youth']['entries']->close($this->year . '-04');
        $this->assertNull($this->sides['youth']['settlements']->getNextPeriod());
        // the club has already closed the month
        $this->sides['club']['entries']->close($this->year . '-05');
        $this->confirm($settlement);
        $this->assertSame($this->year . '-06-01', $this->sides['club']['entries']->getEntries($this->year . '-02-01', '9999-12-31')[0]->date);
        $this->assertSame(8000, $this->sides['club']['entries']->getBalance($this->account('club')));
    }

    public function testMoneyFromTheClubIsNotBookedTwice(): void
    {
        $this->add('youth', '01-05', 20000, 'From the club');
        $this->sides['youth']['entries']->close($this->year . '-01');
        $settlement = $this->submit();
        // the club has booked its side as well, so the balance would be wrong
        $this->add('club', '01-05', 20000, 'From the club');
        $this->assertRefused('PLG_FINANCE_SETTLEMENT_DIFFERENCE', fn () => $this->confirm($settlement));
    }

    public function testAlreadyBookedMoney(): void
    {
        $this->add('youth', '01-05', 20000, 'From the club');
        $this->add('youth', '01-06', 500, 'Party');
        $this->sides['youth']['entries']->close($this->year . '-01');
        $this->add('club', '01-05', 20000, 'From the club');
        $this->confirm($this->submit(), array('From the club' => CashSettlementService::BOOKED));
        $this->assertSame(25500, $this->sides['club']['entries']->getBalance($this->account('club')));
    }

    public function testReturnedSettlement(): void
    {
        $this->add('youth', '01-05', 700, 'Party');
        $this->sides['youth']['entries']->close($this->year . '-01');
        $settlement = $this->submit();
        $this->assertRefused('SYS_FIELD_EMPTY', fn () => $this->sides['club']['settlements']->return($settlement, ' '));
    }

    public function testReturnedSettlementIsReportedAgain(): void
    {
        $this->add('youth', '01-05', 700, 'Party');
        $this->sides['youth']['entries']->close($this->year . '-01');
        $this->sides['club']['settlements']->return($this->submit(), 'One receipt is missing');
        $this->assertSame(array(Settlement::RETURNED, 'One receipt is missing'), array($this->sides['youth']['settlements']->getAll(array($this->youthId))[0]->status, $this->sides['youth']['settlements']->getAll(array($this->youthId))[0]->reason));
        $this->assertSame($this->year . '-01-01', $this->submit()->begin);
    }

    public function testReportedMonthsAreNotOpened(): void
    {
        $youth = $this->sides['youth'];
        $reopening = new CashReopenService($this->getDatabase(), $this->youthId, $youth['entries'], $youth['settlements'], 1, true);
        $this->add('youth', '01-05', 700, 'Party');
        $youth['entries']->close($this->year . '-01');
        $settlement = $this->submit();
        $this->assertRefused('PLG_FINANCE_REOPEN_SETTLEMENT_OPEN', fn () => $reopening->open($this->year . '-01', 'Forgotten'));

        // a returned settlement can be corrected
        $this->sides['club']['settlements']->return($settlement, 'Something is missing');
        $reopening->open($this->year . '-01', 'Forgotten');
        $this->add('youth', '01-06', 300, 'Party');
        $youth['entries']->close($this->year . '-01');
        $settlement = $this->submit();
        $this->assertSame(6000, $settlement->getSums()['closing']);
        $this->confirm($settlement);
        $this->assertRefused('PLG_FINANCE_REOPEN_SETTLEMENT', fn () => $reopening->open($this->year . '-01', 'Forgotten'));

        // later months are not reported yet
        $youth['entries']->close($this->year . '-03');
        $this->assertRefused('PLG_FINANCE_REOPEN_SETTLEMENT', fn () => $reopening->open($this->year . '-01', 'Forgotten'));
        $reopening->open($this->year . '-02', 'Forgotten');
        $this->assertSame($this->year . '-01-31', $youth['entries']->getClosedUntil());
        $this->assertNull($youth['settlements']->getNextPeriod());
        // the settlement of the youth does not lock the months of the club
        $this->sides['club']['entries']->close($this->year . '-01');
        (new CashReopenService($this->getDatabase(), (int)$GLOBALS['gCurrentOrgId'], $this->sides['club']['entries'], $this->sides['club']['settlements'], 1, true))->open($this->year . '-01', 'Forgotten');
        $this->assertSame(($this->year - 1) . '-12-31', $this->sides['club']['entries']->getClosedUntil());
    }

    public function testChangesBehindTheBackAreNoticed(): void
    {
        $this->add('youth', '01-05', 700, 'Party');
        $this->sides['youth']['entries']->close($this->year . '-01');
        $settlement = $this->submit();
        $this->getDatabase()->queryPrepared('UPDATE ' . CashEntryService::TABLE . ' SET fce_amount = 9 WHERE fce_org_id = ?', array($this->youthId));
        $this->assertRefused('PLG_FINANCE_SETTLEMENT_CHANGED', fn () => $this->confirm($settlement));
    }

    public function testOnlyManagersAndOwnOrganizations(): void
    {
        $youth = $this->sides['youth'];
        $this->add('youth', '01-05', 700, 'Party');
        $youth['entries']->close($this->year . '-01');
        $this->assertRefused('SYS_NO_RIGHTS', fn () => (new CashSettlementService($this->getDatabase(), $youth['accounts'], $youth['labels'], $youth['entries'], false))->submit());
        $settlement = $this->submit();
        $this->assertRefused('PLG_FINANCE_SETTLEMENT_GONE', fn () => $youth['settlements']->get($settlement->uuid, array((int)$GLOBALS['gCurrentOrgId'])));
    }
}
