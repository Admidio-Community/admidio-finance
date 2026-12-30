<?php
/**
 ***********************************************************************************************
 * Tests of open items and recurring entries with the database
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
use AdmidioPlugin\Finance\CashBook\CashItem;
use AdmidioPlugin\Finance\CashBook\CashLabel;
use AdmidioPlugin\Finance\CashBook\CashLine;
use AdmidioPlugin\Finance\Service\CashAccountService;
use AdmidioPlugin\Finance\Service\CashEntryService;
use AdmidioPlugin\Finance\Service\CashItemService;
use AdmidioPlugin\Finance\Service\CashLabelService;
use AdmidioPlugin\Finance\Service\CashReceiptService;
use AdmidioPlugin\Finance\Service\CashRecurringService;

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/PluginTables.php';

/**
 * What is open follows from the entries, whatever happens to them.
 */
final class CashItemServiceTest extends AdministratorTestCase
{
    use PluginTables;

    private CashAccount $account;
    private CashEntryService $entries;
    private CashItemService $items;
    private CashRecurringService $recurring;
    private string $category;

    protected function setUp(): void
    {
        parent::setUp();
        $orgId = (int)$GLOBALS['gCurrentOrgId'];
        $accounts = new CashAccountService($this->getDatabase(), $orgId);
        $accounts->save('', array('name' => 'Bank', 'kind' => CashAccount::BANK, 'opening' => '1000', 'opening_date' => '2020-01-01'), array());
        $this->account = array_values($accounts->getAll())[0];
        $labels = new CashLabelService($this->getDatabase(), $orgId);
        $labels->save('', CashLabel::CATEGORY, array('name' => 'Rent', 'kind' => 'expense'));
        $this->category = (string)array_key_first($labels->getAll());
        $this->entries = new CashEntryService($this->getDatabase(), $accounts, $labels, new CashReceiptService($this->getDatabase(), ADMIDIO_PATH . FOLDER_DATA . '/finance_test'), array($this->account->id => true), 1, true, 'Anna');
        $this->items = new CashItemService($this->getDatabase(), $accounts, $labels, $this->entries);
        $this->recurring = new CashRecurringService($this->getDatabase(), $accounts, $labels, $this->entries);
    }

    /**
     * @param array<string,string> $values
     */
    private function create(array $values = array()): CashItem
    {
        return $this->items->get($this->items->save('', $values + array('kind' => CashItem::DEBT, 'amount' => '100,00', 'partner' => 'Printer', 'purpose' => 'Flyers', 'date' => '2026-01-05', 'due' => '2026-01-20', 'category' => $this->category)));
    }

    private function pay(CashItem $item, string $amount): string
    {
        return $this->items->pay($item, array('account' => $this->account->uuid, 'date' => DATE_NOW, 'amount' => $amount));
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

    public function testRestFollowsFromTheEntries(): void
    {
        $item = $this->create();
        $this->assertSame(array(10000, true, 1), array($item->getRest(), $item->isOverdue(DATE_NOW), $this->items->countOverdue()));

        $first = $this->pay($item, '40');
        // a draft is no payment yet
        $this->assertSame(10000, $this->items->get($item->uuid)->getRest());
        $this->assertSame(array(-4000, $this->category), array($this->entries->get($first)->cents, $this->entries->get($first)->lines[0]->category));
        $this->entries->book($first);
        $this->assertSame(6000, $this->items->get($item->uuid)->getRest());
        $second = $this->pay($item, '60');
        $this->entries->book($second);
        $this->assertSame(array(0, false), array($this->items->get($item->uuid)->getRest(), $this->items->get($item->uuid)->isOverdue(DATE_NOW)));

        // the entry is final, so cancelling adds a second one
        $this->entries->cancel($first, 'Wrong account', false);
        $this->assertSame(4000, $this->items->get($item->uuid)->getRest());
    }

    public function testNothingIsPaidTwice(): void
    {
        $item = $this->create();
        $this->entries->book($this->pay($item, '100'));
        $this->assertRefused('PLG_FINANCE_ITEM_CHANGED', fn () => $this->pay($item, '1'));
    }

    public function testExistingEntryIsAssigned(): void
    {
        $item = $this->create();
        $out = $this->entries->add($this->account, DATE_NOW, 'Printer', 'Flyers', array(new CashLine(-10000, '', $this->category)), 'x');
        $in = $this->entries->add($this->account, DATE_NOW, 'Somebody', 'Gift', array(new CashLine(10000, '', $this->category)), 'x');
        $this->assertSame(array($out->uuid), array_column($this->items->getCandidates($item), 'uuid'));
        $this->items->assign($item, $out->uuid);
        $this->assertSame(0, $this->items->get($item->uuid)->getRest());
        $this->assertSame(array(), $this->items->getCandidates($item));
        $this->items->release($item, $out->uuid);
        $this->assertSame(10000, $this->items->get($item->uuid)->getRest());
        $this->assertRefused('PLG_FINANCE_ITEM_CHANGED', fn () => $this->items->assign($item, $in->uuid));
    }

    public function testClosedItem(): void
    {
        $item = $this->create(array('kind' => CashItem::CLAIM));
        $this->items->close($item, 'Insolvent');
        $closed = $this->items->get($item->uuid);
        $this->assertSame(array(0, 'Insolvent', 'Anna'), array($closed->getRest(), $closed->reason, $closed->decidedBy));
        $this->assertRefused('PLG_FINANCE_ITEM_CHANGED', fn () => $this->items->save($item->uuid, array('kind' => CashItem::CLAIM, 'amount' => '1', 'partner' => 'x', 'purpose' => 'x', 'date' => '2026-01-05')));
    }

    public function testWrongAmount(): void
    {
        $this->assertRefused('PLG_FINANCE_INVALID_AMOUNT', fn () => $this->create(array('amount' => '-5')));
    }

    private function submit(string $amount = '30'): CashItem
    {
        return $this->items->get($this->items->submit(array('amount' => $amount, 'date' => '2026-01-05', 'purpose' => 'Cake', 'no_receipt' => 'Lost'), $this->account, array()));
    }

    /**
     * Pretend that somebody else has submitted it.
     */
    private function giveAway(CashItem $item): CashItem
    {
        $this->getDatabase()->queryPrepared('UPDATE ' . CashItemService::TABLE . ' SET fit_usr_id_create = NULL WHERE fit_id = ?', array($item->id));

        return $this->items->get($item->uuid);
    }

    /**
     * Choose the category that the submitter does not know.
     */
    private function complete(CashItem $item, string $amount): string
    {
        $entry = $this->entries->getEntriesOfItem($item->id)[0];

        return $this->entries->save($entry->uuid, array('no_receipt' => 'Lost') + CashItemService::getEntryValues($this->account->uuid, DATE_NOW, -100 * (int)$amount, 'Anna', 'Cake', $this->category, ''));
    }

    public function testExpenseNeedsAnApprovalOfSomebodyElse(): void
    {
        $item = $this->submit();
        $this->assertSame(array(CashItem::EXPENSE, CashItem::SUBMITTED, 'Anna', 3000, 1), array($item->kind, $item->status, $item->partner, $item->getRest(), $this->items->countSubmitted()));
        $this->assertRefused('PLG_FINANCE_EXPENSE_OWN', fn () => $this->items->approve($item));
        $item = $this->giveAway($item);
        $this->assertRefused('PLG_FINANCE_ITEM_CHANGED', fn () => $this->pay($item, '30'));
        $this->items->approve($item);
        $this->entries->book($this->complete($item, '30'));
        $this->assertSame(array(0, 3000, CashItem::OPEN), array($this->items->get($item->uuid)->getRest(), $this->items->get($item->uuid)->paid, $this->items->get($item->uuid)->status));
    }

    public function testUndecidedExpenseIsNotRefunded(): void
    {
        $item = $this->giveAway($this->submit());
        $uuid = $this->complete($item, '30');
        $this->assertRefused('PLG_FINANCE_EXPENSE_UNDECIDED', fn () => $this->items->release($item, $uuid));
        $this->assertRefused('PLG_FINANCE_EXPENSE_NOT_APPROVED', fn () => $this->entries->book($uuid));
    }

    public function testUndecidedDraftIsNotDiscarded(): void
    {
        $uuid = $this->entries->getEntriesOfItem($this->submit()->id)[0]->uuid;
        $this->assertRefused('PLG_FINANCE_EXPENSE_UNDECIDED', fn () => $this->entries->discard($uuid));
    }

    public function testNotMoreThanApprovedIsRefunded(): void
    {
        $item = $this->giveAway($this->submit());
        $this->items->approve($item);
        $uuid = $this->complete($item, '31');
        $this->assertRefused('PLG_FINANCE_EXPENSE_NOT_APPROVED', fn () => $this->entries->book($uuid));
    }

    public function testDeclinedExpense(): void
    {
        $item = $this->submit();
        $this->items->decline($item, 'Not <b>agreed</b>');
        $declined = $this->items->get($item->uuid);
        $this->assertSame(array(CashItem::DECLINED, 'Not agreed', 0, array()), array($declined->status, $declined->reason, $declined->getRest(), $this->entries->getEntriesOfItem($item->id)));
    }

    public function testExpenseNeedsAReceiptOrAReason(): void
    {
        $this->assertRefused('PLG_FINANCE_EXPENSE_RECEIPT', fn () => $this->items->submit(array('amount' => '5', 'date' => '2026-01-05', 'purpose' => 'Cake'), $this->account, array()));
        // an expense can not be created like another item, that would be without a decision
        $this->assertRefused('SYS_FIELD_EMPTY', fn () => $this->create(array('kind' => CashItem::EXPENSE)));
    }

    public function testRecurringEntriesBecomeDraftsOnce(): void
    {
        $begin = (new \DateTimeImmutable(substr(DATE_NOW, 0, 7) . '-01'))->modify('-2 months')->format('Y-m-d');
        $this->recurring->save('', array('account' => $this->account->uuid, 'direction' => 'out', 'amount' => '250', 'partner' => 'Landlord', 'purpose' => 'Rent', 'months' => '1', 'next' => $begin, 'category' => $this->category));
        $this->assertSame(3, $this->recurring->countDue());
        $this->assertSame(3, $this->recurring->createDrafts());
        $this->assertSame(0, $this->recurring->createDrafts());
        $drafts = $this->entries->getEntries($begin, DATE_NOW);
        $this->assertSame(array(-25000, -25000, -25000), array_column($drafts, 'cents'));
        $this->assertSame(array('draft'), array_values(array_unique(array_column($drafts, 'status'))));
        $this->assertSame((new \DateTimeImmutable($begin))->modify('+3 months')->format('Y-m-d'), array_values($this->recurring->getAll())[0]->next);
        $this->recurring->delete((string)array_key_first($this->recurring->getAll()));
        $this->assertSame(array(), $this->recurring->getAll());
    }

    public function testRecurringEntryInAClosedMonth(): void
    {
        $month = (new \DateTimeImmutable(substr(DATE_NOW, 0, 7) . '-01'))->modify('-1 month');
        $this->entries->close($month->format('Y-m'));
        $this->assertRefused('PLG_FINANCE_BOOKING_CLOSED', fn () => $this->recurring->save('', array('account' => $this->account->uuid, 'direction' => 'out', 'amount' => '5', 'purpose' => 'x', 'months' => '1', 'next' => $month->format('Y-m-d'))));
    }
}
