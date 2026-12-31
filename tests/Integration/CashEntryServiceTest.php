<?php
/**
 ***********************************************************************************************
 * Entries of the cash book in the database
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Integration;

use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Plugins\Plugin;
use Admidio\Tests\Support\AdministratorTestCase;
use Admidio\Tests\Support\AdmidioTestFixture;
use Admidio\Infrastructure\Utils\FileSystemUtils;
use AdmidioPlugin\Finance\Billing\FinancialYear;
use AdmidioPlugin\Finance\CashBook\CashAccount;
use AdmidioPlugin\Finance\CashBook\CashAudit;
use AdmidioPlugin\Finance\CashBook\CashEntry;
use AdmidioPlugin\Finance\CashBook\CashLabel;
use AdmidioPlugin\Finance\Export\Table;
use AdmidioPlugin\Finance\Presenter\CashEntryPresenter;
use AdmidioPlugin\Finance\Service\BillingService;
use AdmidioPlugin\Finance\Service\CashAccountService;
use AdmidioPlugin\Finance\Service\CashMailer;
use AdmidioPlugin\Finance\Service\CashAuditService;
use AdmidioPlugin\Finance\Service\CashDeputyService;
use AdmidioPlugin\Finance\Service\CashEntryService;
use AdmidioPlugin\Finance\Service\CashPackageService;
use AdmidioPlugin\Finance\Service\CashLabelService;
use AdmidioPlugin\Finance\Service\CashNumberService;
use AdmidioPlugin\Finance\Service\CashReceiptService;
use AdmidioPlugin\Finance\Service\CashReopenService;
use AdmidioPlugin\Finance\Service\CashSettlementService;
use AdmidioPlugin\Finance\Service\CashYearService;
use AdmidioPlugin\Finance\Service\MailService;
use AdmidioPlugin\Finance\Service\MemberService;
use AdmidioPlugin\Finance\Tests\ReceiptPhotos;
use ZipArchive;

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/PluginTables.php';
require_once dirname(__DIR__) . '/ReceiptPhotos.php';

/**
 * Nothing with a number disappears, and nothing final changes.
 */
final class CashEntryServiceTest extends AdministratorTestCase
{
    use PluginTables;
    use ReceiptPhotos;

    private CashAccountService $accounts;
    private CashLabelService $labels;
    private CashEntryService $entries;
    private int $year;
    private CashReceiptService $receipts;
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $orgId = (int)$GLOBALS['gCurrentOrgId'];
        $this->year = (int)substr(DATE_NOW, 0, 4);
        $this->accounts = new CashAccountService($this->getDatabase(), $orgId);
        $this->labels = new CashLabelService($this->getDatabase(), $orgId);
        // inside the folder of the tests, because Admidio only works with folders that it knows
        $this->directory = ADMIDIO_PATH . FOLDER_DATA . '/finance_test_' . bin2hex(random_bytes(6));
        $this->receipts = new CashReceiptService($this->getDatabase(), $this->directory);
        $opening = ($this->year - 2) . '-01-01';
        $this->accounts->save('', array('name' => 'Bank', 'kind' => CashAccount::BANK, 'opening' => '100', 'opening_date' => $opening), array());
        $this->accounts->save('', array('name' => 'Box', 'kind' => CashAccount::CASH, 'opening' => '10', 'opening_date' => $opening), array());
        $this->labels->save('', CashLabel::CATEGORY, array('name' => 'Gifts', 'kind' => 'income'));
        $this->entries = $this->createService();
    }

    protected function tearDown(): void
    {
        FileSystemUtils::deleteDirectoryIfExists($this->directory, true);
        parent::tearDown();
    }

    /**
     * @return array<string,string>
     */
    private function file(string $content, string $name = 'receipt.pdf'): array
    {
        FileSystemUtils::createDirectoryIfNotExists($this->directory);
        $path = $this->directory . '/' . bin2hex(random_bytes(6)) . '.tmp';
        file_put_contents($path, $content);

        return array($path => $name);
    }

    /**
     * @param array<int,bool>|null $rights
     */
    private function createService(bool $isFinalAtOnce = true, int $firstMonth = 1, ?array $rights = null): CashEntryService
    {
        return new CashEntryService($this->getDatabase(), $this->accounts, $this->labels, $this->receipts, $rights ?? array_fill_keys(array_keys($this->accounts->getAll()), true), $firstMonth, $isFinalAtOnce, 'Tina Test');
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
     * @param array<string,mixed> $values
     */
    private function draft(array $values = array(), string $uuid = '', ?CashEntryService $service = null): string
    {
        return ($service ?? $this->entries)->save($uuid, $values + array('account' => $this->account('Bank')->uuid, 'date' => ($this->year - 1) . '-05-10', 'direction' => 'in', 'amount' => '25', 'partner' => 'Erika', 'purpose' => 'Gift', 'line_category_1' => $this->label('Gifts')));
    }

    /**
     * @param array<string,mixed> $values
     */
    private function book(array $values = array(), ?CashEntryService $service = null): CashEntry
    {
        $service ??= $this->entries;
        $uuid = $this->draft($values, '', $service);
        $service->book($uuid);

        return $service->get($uuid);
    }

    private function assertRefused(string $id, callable $action): void
    {
        try {
            $action();
        } catch (Exception $exception) {
            $this->assertSame($id, $exception->getTranslationId());
            return;
        }
        $this->fail('Not refused: ' . $id);
    }

    public function testDraftHasNoNumberAndDoesNotCount(): void
    {
        $uuid = $this->draft(array('amount' => '1.234,50', 'direction' => 'out'));
        $entry = $this->entries->get($uuid);

        $this->assertSame(array(CashEntry::DRAFT, 0, -123450, false), array($entry->status, $entry->number, $entry->cents, $entry->isFinal()));
        $this->assertSame(10000, $this->entries->getBalance($this->account('Bank')));
        $this->draft(array('amount' => '5'), $uuid);
        $this->assertSame(500, $this->entries->get($uuid)->cents);
        $this->entries->discard($uuid);
        $this->assertRefused('PLG_FINANCE_BOOKING_GONE', fn () => $this->entries->get($uuid));
        $this->assertSame(array('discarded'), array_column($this->entries->getLog($uuid), 'action'));
    }

    public function testAFormThatIsSentTwiceBooksOnce(): void
    {
        $values = array('new_uuid' => '11111111-1111-4111-8111-111111111111', 'book' => '1');
        $this->assertSame($values['new_uuid'], $this->draft($values));
        $this->assertSame(1, $this->entries->get($values['new_uuid'])->number);
        $this->assertRefused('PLG_FINANCE_BOOKING_CHANGED', fn () => $this->draft($values));
        $this->assertSame(12500, $this->entries->getBalance($this->account('Bank')));
    }

    public function testNumbersHaveNoGapsAndBeginAgainEveryYear(): void
    {
        $numbers = array();
        foreach (array($this->year - 1, $this->year - 2, $this->year - 1) as $year) {
            $entry = $this->book(array('date' => $year . '-03-01'));
            $numbers[] = array($entry->year, $entry->number, $entry->position);
        }

        $this->assertSame(array(array($this->year - 1, 1, 1), array($this->year - 2, 1, 1), array($this->year - 1, 2, 2)), $numbers);
        $this->assertSame('Tina Test', $entry->bookedBy);
        $this->assertSame(17500, $this->entries->getBalance($this->account('Bank')));
        $this->assertRefused('PLG_FINANCE_BOOKING_CHANGED', fn () => $this->entries->book($entry->uuid));
    }

    public function testFinancialYearDecidesAboutTheNumber(): void
    {
        $service = $this->createService(true, 7);

        $this->assertSame($this->year - 2, $this->book(array('date' => ($this->year - 1) . '-06-30'), $service)->year);
        $this->assertSame($this->year - 1, $this->book(array('date' => ($this->year - 1) . '-07-01'), $service)->year);
    }

    public function testAFinalEntryCanOnlyBeCancelled(): void
    {
        $entry = $this->book();

        $this->assertTrue($entry->isFinal());
        $this->assertRefused('PLG_FINANCE_BOOKING_FINAL', fn () => $this->draft(array('amount' => '1'), $entry->uuid));
        $this->assertRefused('PLG_FINANCE_BOOKING_CHANGED', fn () => $this->entries->discard($entry->uuid));
        $this->assertRefused('SYS_FIELD_EMPTY', fn () => $this->entries->cancel($entry->uuid, ' ', true));

        $copy = $this->entries->get($this->entries->cancel($entry->uuid, 'Wrong amount', true));
        $this->assertSame(array(CashEntry::DRAFT, 2500, $entry->date), array($copy->status, $copy->cents, $copy->date));
        $original = $this->entries->get($entry->uuid);
        $second = $this->entries->get($original->cancelledBy);
        $this->assertSame(array($entry->hash, $entry->uuid, -2500, DATE_NOW, 'Wrong amount', true), array($original->hash, $second->cancels, $second->cents, $second->date, $second->reason, $second->isFinal()));
        $this->assertSame(10000, $this->entries->getBalance($this->account('Bank')));
        // neither twice nor the cancellation itself
        $this->assertRefused('PLG_FINANCE_BOOKING_CHANGED', fn () => $this->entries->cancel($entry->uuid, 'Again', false));
        $this->assertRefused('PLG_FINANCE_BOOKING_CHANGED', fn () => $this->entries->cancel($second->uuid, 'Again', false));
    }

    public function testUntilTheMonthIsClosedEveryChangeIsLogged(): void
    {
        $service = $this->createService(false);
        $entry = $this->book(array(), $service);
        $void = $this->book(array('date' => ($this->year - 1) . '-04-10'), $service);
        $this->assertFalse($entry->isFinal());

        $this->draft(array('amount' => '30'), $entry->uuid, $service);
        $service->cancel($void->uuid, 'Twice', false);
        $log = $service->getLog($entry->uuid);
        $this->assertSame(array('booked', 'changed'), array_column($log, 'action'));
        $this->assertSame(array('25.00', '30.00'), $log[1]['changes']['PLG_FINANCE_EXPORT_AMOUNT']);
        $this->assertSame(array(1, CashEntry::VOIDED), array($service->get($entry->uuid)->number, $service->get($void->uuid)->status));
        $this->assertSame(13000, $service->getBalance($this->account('Bank')));
        $this->assertRefused('PLG_FINANCE_BOOKING_OTHER_YEAR', fn () => $this->draft(array('date' => ($this->year - 2) . '-05-10'), $entry->uuid, $service));
    }

    public function testClosingAMonth(): void
    {
        $service = $this->createService(false);
        $entry = $this->book(array(), $service);
        $later = $this->book(array('date' => ($this->year - 1) . '-06-01'), $service);
        $draft = $this->draft(array(), '', $service);
        $month = ($this->year - 1) . '-05';
        $this->assertRefused('PLG_FINANCE_CLOSE_DRAFTS', fn () => $service->close($month));
        $service->discard($draft);
        $service->close($month);

        $this->assertSame($month . '-31', $service->getClosedUntil());
        $this->assertSame(array(true, false), array($service->get($entry->uuid)->isFinal(), $service->get($later->uuid)->isFinal()));
        $this->assertRefused('PLG_FINANCE_BOOKING_CLOSED', fn () => $this->book(array(), $service));
        $this->assertRefused('PLG_FINANCE_BOOKING_CLOSED', fn () => $this->draft(array('date' => $month . '-31'), $later->uuid, $service));
        $this->assertRefused('SYS_FIELD_INVALID_INPUT', fn () => $service->close($month));
        $this->assertRefused('SYS_FIELD_INVALID_INPUT', fn () => $service->close(substr(DATE_NOW, 0, 7)));
        // the copy of an entry in a closed month belongs to the first open day
        $this->assertSame(($this->year - 1) . '-06-01', $service->get($service->cancel($entry->uuid, 'Wrong', true))->date);
    }

    private function createReopening(CashEntryService $entries, bool $isAdministrator = true): CashReopenService
    {
        $db = $this->getDatabase();

        return new CashReopenService($db, (int)$GLOBALS['gCurrentOrgId'], $entries, new CashSettlementService($db, $this->accounts, $this->labels, $entries, true), 1, $isAdministrator);
    }

    public function testAMonthIsOpenedForAdditionalEntries(): void
    {
        foreach (array($this->year - 2 => false, $this->year - 1 => true) as $year => $isFinalAtOnce) {
            $service = $this->createService($isFinalAtOnce);
            $reopening = $this->createReopening($service);
            $may = $this->book(array('date' => $year . '-05-10'), $service);
            $june = $this->book(array('date' => $year . '-06-10'), $service);
            $service->close($year . '-06');
            $hashes = array($service->get($may->uuid)->hash, $service->get($june->uuid)->hash);

            // only administrators, only with a reason and only what is closed
            $this->assertRefused('SYS_NO_RIGHTS', fn () => $this->createReopening($service, false)->open($year . '-05', 'Forgotten'));
            $this->assertRefused('SYS_FIELD_EMPTY', fn () => $reopening->open($year . '-05', ' <b></b> '));
            $this->assertRefused('SYS_FIELD_INVALID_INPUT', fn () => $reopening->open($year . '-07', 'Forgotten'));
            $this->assertRefused('SYS_FIELD_INVALID_INPUT', fn () => $reopening->open('x', 'Forgotten'));
            $this->assertSame($year . '-06-30', $service->getClosedUntil());

            $reopening->open($year . '-05', 'Forgotten');
            $this->assertSame(array($year . '-04-30', $year . '-05-01', $year . '-06-30'), array($service->getClosedUntil(), $service->getFirstOpenDay(), $service->getOnceClosedUntil()));
            $this->assertRefused('SYS_FIELD_INVALID_INPUT', fn () => $reopening->open($year . '-05', 'Forgotten'));
            $event = $reopening->getHistory()[0];
            $this->assertSame(array($year . '-05-01', 'Forgotten', 'Tina Test'), array($event['from'], $event['reason'], $event['user']));

            // what was final stays final
            $this->assertRefused('PLG_FINANCE_BOOKING_FINAL', fn () => $this->draft(array('amount' => '1'), $may->uuid, $service));
            $draft = $this->draft(array('date' => $year . '-04-30'), '', $service);
            $this->assertRefused('PLG_FINANCE_BOOKING_CLOSED', fn () => $service->book($draft));
            $service->discard($draft);
            $added = $this->book(array('date' => $year . '-05-20'), $service);
            $this->assertSame(array(3, $isFinalAtOnce), array($added->number, $added->isFinal()));
            $service->cancel($june->uuid, 'Wrong', false);
            $this->assertSame(DATE_NOW, $service->get($service->get($june->uuid)->cancelledBy)->date);

            $service->close($year . '-06');
            $this->assertSame($year . '-06-30', $service->getClosedUntil());
            $this->assertTrue($service->get($added->uuid)->isFinal());
            $draft = $this->draft(array('date' => $year . '-05-20'), '', $service);
            $this->assertRefused('PLG_FINANCE_BOOKING_CLOSED', fn () => $service->book($draft));
            $service->discard($draft);
            $this->assertSame($hashes, array($service->get($may->uuid)->hash, $service->get($june->uuid)->hash));
            $this->assertSame(array('count' => 3, 'problems' => array()), array_diff_key($service->check($year), array('hash' => '')));
        }
    }

    public function testAnAuditedOrClosedYearIsNotOpened(): void
    {
        $db = $this->getDatabase();
        $year = new FinancialYear($this->year - 1, 1);
        $this->book();
        $years = new CashYearService($db, $this->accounts, $this->labels, $this->entries, true);
        $audits = new CashAuditService($db, (int)$GLOBALS['gCurrentOrgId'], $this->entries, $years, true, true);
        $reopening = $this->createReopening($this->entries);
        $this->entries->close($year->year . '-12');
        $this->assertSame(array('end' => '', 'reason' => ''), $reopening->getLock());

        $audits->release($year);
        $this->assertRefused('PLG_FINANCE_REOPEN_AUDIT', fn () => $reopening->open($year->year . '-12', 'Forgotten'));
        // the balances of the audited year depend on the years before
        $this->assertRefused('PLG_FINANCE_REOPEN_AUDIT', fn () => $reopening->open(($year->year - 1) . '-12', 'Forgotten'));
        $audits->complete($year->year, array('auditors' => 'A, B', 'sample' => '1'));
        $this->assertRefused('PLG_FINANCE_REOPEN_AUDIT', fn () => $reopening->open($year->year . '-12', 'Forgotten'));

        // without the release it is possible again, and then the year can not be released before it is closed
        $audits->reopen($year->year);
        $audits->withdraw($year->year);
        $reopening->open($year->year . '-12', 'Forgotten');
        $this->assertRefused('PLG_FINANCE_AUDIT_NOT_CLOSED', fn () => $audits->release($year));
        $this->entries->close($year->year . '-12');

        $years->close($year, null, true);
        $this->assertSame(array('end' => $year->getEnd(), 'reason' => 'PLG_FINANCE_CASH_YEAR_IS_CLOSED'), $reopening->getLock());
        $this->assertRefused('PLG_FINANCE_CASH_YEAR_IS_CLOSED', fn () => $reopening->open($year->year . '-12', 'Forgotten'));
        $this->assertSame(array(), $years->getDifferences($year));
    }

    public function testAudit(): void
    {
        $db = $this->getDatabase();
        $orgId = (int)$GLOBALS['gCurrentOrgId'];
        $year = new FinancialYear($this->year - 1, 1);
        $first = $this->book();
        $second = $this->book(array('date' => $year->year . '-07-01'));
        $current = $this->book(array('date' => DATE_NOW));
        $years = new CashYearService($db, $this->accounts, $this->labels, $this->entries, true);
        $treasurer = new CashAuditService($db, $orgId, $this->entries, $years, true, false);
        // the auditor has no right for any account
        $view = fn (): CashEntryService => new CashEntryService($db, $this->accounts, $this->labels, $this->receipts, array(), 1, true, 'Anna Audit', CashAuditService::getVisibleYears($db, $orgId));
        $auditor = fn (): CashAuditService => new CashAuditService($db, $orgId, $view(), $years, false, true);

        $this->assertRefused('PLG_FINANCE_AUDIT_NOT_CLOSED', fn () => $treasurer->release($year));
        $this->entries->close($year->year . '-12');
        $this->assertRefused('SYS_NO_RIGHTS', fn () => $auditor()->release($year));
        $this->assertRefused('PLG_FINANCE_BOOKING_GONE', fn () => $view()->get($first->uuid));
        $this->assertRefused('PLG_FINANCE_BOOKING_CHANGED', fn () => $treasurer->withdraw($year->year));
        $treasurer->release($year);
        $this->assertRefused('PLG_FINANCE_BOOKING_CHANGED', fn () => $treasurer->release($year));

        // the auditor sees this year only and changes nothing in it
        $this->assertSame(array($first->uuid, $second->uuid), array_column($view()->getEntriesOfYear($year->year), 'uuid'));
        $this->assertRefused('PLG_FINANCE_BOOKING_GONE', fn () => $view()->get($current->uuid));
        $this->assertSame(array(), $view()->getEntriesOfYear($this->year));
        foreach (array(fn () => $view()->cancel($first->uuid, 'No', false), fn () => $view()->attach($first->uuid, $this->file('%PDF-1.4 x')), fn () => $treasurer->check($first->uuid, true), fn () => $treasurer->ask($first->uuid, array('text' => 'x')), fn () => $auditor()->answer($first->uuid, array('text' => 'x'))) as $action) {
            $this->assertRefused('SYS_NO_RIGHTS', $action);
        }

        // check marks lead to the next entry
        $this->assertSame($second->uuid, $auditor()->check($first->uuid, true));
        $this->assertSame(array(true, false), array($auditor()->get($year->year)->isChecked($first->uuid), $auditor()->get($year->year)->isChecked($second->uuid)));
        $this->entries->attach($first->uuid, $this->file("%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF"));
        $this->assertSame(array(false, true), array($auditor()->get($year->year)->isChecked($first->uuid), $auditor()->get($year->year)->isChanged($first->uuid)));
        $this->assertSame($first->uuid, $auditor()->check($second->uuid, true));

        // a question has to be answered and settled
        $this->assertRefused('PLG_FINANCE_BOOKING_CHANGED', fn () => $treasurer->answer($first->uuid, array('text' => 'x')));
        $this->assertRefused('SYS_FIELD_EMPTY', fn () => $auditor()->ask($first->uuid, array('text' => ' <b></b> ')));
        $auditor()->ask($first->uuid, array('text' => 'What is it?'));
        $this->assertRefused('PLG_FINANCE_AUDIT_QUESTIONS_OPEN', fn () => $auditor()->complete($year->year, array('auditors' => 'A, B', 'sample' => '1')));
        $treasurer->answer($first->uuid, array('text' => 'A gift'));
        $audit = $auditor()->get($year->year);
        $this->assertSame(array(CashAudit::ANSWER, 1), array($audit->getQuestion($first->uuid), $audit->countQuestions()));
        $auditor()->settle($first->uuid);

        // a sample has to be confirmed
        $this->assertRefused('PLG_FINANCE_AUDIT_SAMPLE_MISSING', fn () => $auditor()->complete($year->year, array('auditors' => 'A, B')));
        $this->assertRefused('SYS_FIELD_EMPTY', fn () => $auditor()->complete($year->year, array('sample' => '1')));
        $this->assertRefused('SYS_NO_RIGHTS', fn () => $treasurer->complete($year->year, array('auditors' => 'A, B', 'sample' => '1')));
        $auditor()->complete($year->year, array('auditors' => 'A, B', 'notes' => 'Fine', 'sample' => '1'));
        $audit = $auditor()->get($year->year);
        $this->assertSame(array('auditors' => 'A, B', 'notes' => 'Fine', 'checked' => 1, 'total' => 2, 'hash' => $this->entries->check($year->year)['hash']), $audit->getResult());
        $this->assertRefused('PLG_FINANCE_BOOKING_CHANGED', fn () => $auditor()->check($first->uuid, true));
        $this->assertRefused('PLG_FINANCE_BOOKING_CHANGED', fn () => $treasurer->withdraw($year->year));
        $auditor()->reopen($year->year);
        $this->assertRefused('PLG_FINANCE_CASH_YEAR_AUDIT_MISSING', fn () => $years->close($year, $auditor()->get($year->year), false));
        $treasurer->withdraw($year->year);
        $this->assertSame(array(), CashAuditService::getVisibleYears($db, $orgId));
        $this->assertRefused('PLG_FINANCE_BOOKING_GONE', fn () => $view()->get($first->uuid));

        // the audit does not disturb the log and the checksums of the entries
        $this->assertSame(array('booked', 'attached'), array_column($this->entries->getLog($first->uuid), 'action'));
        $this->assertSame(array(), $this->entries->check($year->year)['problems']);

        // nothing about the audit changes after the year was closed
        $treasurer->release($year);
        $auditor()->complete($year->year, array('auditors' => 'A, B', 'sample' => '1'));
        $years->close($year, $auditor()->get($year->year), false);
        $this->assertSame('A, B', $years->get($year->year)['auditors']);
        $this->assertRefused('PLG_FINANCE_CASH_YEAR_IS_CLOSED', fn () => $auditor()->reopen($year->year));
        $this->assertRefused('PLG_FINANCE_BOOKING_CHANGED', fn () => $years->close($year, null, true));
    }

    public function testClosingAYear(): void
    {
        $db = $this->getDatabase();
        $year = new FinancialYear($this->year - 1, 1);
        $years = new CashYearService($db, $this->accounts, $this->labels, $this->entries, true);
        $this->labels->save('', CashLabel::CATEGORY, array('name' => 'Shares', 'kind' => CashLabel::TRANSIT));
        $this->book(array('date' => ($this->year - 2) . '-05-01', 'amount' => '7'));
        $this->book(array('amount' => '5', 'line_category_1' => $this->label('Shares')));
        $entry = $this->book();
        $this->book(array('date' => DATE_NOW, 'amount' => '1'));

        $this->assertRefused('PLG_FINANCE_AUDIT_NOT_CLOSED', fn () => $years->close($year, null, true));
        $this->entries->close($year->year . '-12');
        $this->assertRefused('SYS_NO_RIGHTS', fn () => (new CashYearService($db, $this->accounts, $this->labels, $this->entries, false))->close($year, null, true));
        $this->assertRefused('PLG_FINANCE_CASH_YEAR_AUDIT_MISSING', fn () => $years->close($year, null, false));
        $this->assertSame(array('Shares' => 500), $years->getTransits($year));
        $this->assertNull($years->get($year->year));
        $years->close($year, null, true);

        $closing = $years->get($year->year);
        $this->assertSame(array('Bank' => array(10700, 13700), 'Box' => array(1000, 1000)), array_map(static fn (array $account): array => array($account['begin'], $account['end']), array_column($closing['accounts'], null, 'name')));
        $this->assertSame(array('', $this->entries->check($year->year)['hash'], 'Tina Test'), array($closing['auditors'], $closing['hash'], $closing['user']));
        // the next year begins with the balances
        $this->assertSame(13700, $years->getBalances(new FinancialYear($this->year, 1))[$this->account('Bank')->uuid]['begin']);

        // a correction belongs to the current year and changes nothing in the closed one
        $this->entries->cancel($entry->uuid, 'Wrong', false);
        $this->assertSame(array(), $years->getDifferences($year));
        $db->queryPrepared('UPDATE ' . CashEntryService::TABLE . ' SET fce_amount = 26 WHERE fce_id = ?', array($entry->id));
        $this->assertSame(array('Bank'), $years->getDifferences($year));
    }

    public function testPackageNeedsLongPassword(): void
    {
        $path = sys_get_temp_dir() . '/finance-package-test.zip';
        $this->assertRefused('PLG_FINANCE_PACKAGE_PASSWORD_SHORT', fn () => (new CashPackageService(new CashReceiptService($this->getDatabase(), sys_get_temp_dir())))->create($path, 'too short', array(), array(), 'x'));
        $this->assertFileDoesNotExist($path);
    }

    public function testPackageShowsWhichReceiptBelongsToWhichEntry(): void
    {
        if (!class_exists(ZipArchive::class) || !ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256)) {
            $this->markTestSkipped('This PHP cannot encrypt ZIP files.');
        }
        $first = $this->book();
        $this->entries->attach($first->uuid, $this->file('%PDF-1.4 one', 'Invoice Erika Muster.pdf'));
        $this->entries->attach($first->uuid, $this->file('%PDF-1.4 two', 'Letter Muster GmbH.pdf'));
        $second = $this->book(array('partner' => 'Max'));
        $this->entries->attach($second->uuid, $this->file('%PDF-1.4 three', 'Invoice Max.pdf'));
        $this->draft();

        $year = new FinancialYear($this->year - 1, 1);
        $entries = $this->entries->getEntriesOfYear($year->year);
        $pages = new CashEntryPresenter(Plugin::read(dirname(__DIR__, 2)), $this->accounts, $this->labels, $this->entries, true);
        $table = $pages->createPackageList($year, $entries);
        $name = static fn (CashEntry $entry, int $index): string => sprintf('%d-%04d-%d.pdf', $year->year, $entry->number, $index);
        $this->assertSame(array(
            array($first->number, $name($first, 1) . ': Invoice Erika Muster.pdf | ' . $name($first, 2) . ': Letter Muster GmbH.pdf'),
            array($second->number, $name($second, 1) . ': Invoice Max.pdf')
        ), array_map(static fn (array $row): array => array($row[0], $row[count($row) - 1]), $table->rows));
        $this->assertCount(count($table->columns), $table->rows[0]);
        // the normal download has no column for the package
        $export = $pages->createExport($year, '', '');
        $this->assertSame(array(count($table->columns) - 1, 2), array(count($export->columns), count($export->rows)));

        $path = $this->directory . '/package.zip';
        $this->assertSame(array(), (new CashPackageService($this->receipts))->create($path, 'long password', array($table->name . '.xlsx' => $table->create(Table::XLSX, 'en', 'Y-m-d')), $entries, 'Receipts'));
        $zip = new ZipArchive();
        $zip->open($path);
        $names = array_map(static fn (int $index): string => (string)$zip->getNameIndex($index), range(0, $zip->numFiles - 1));
        $zip->close();
        $this->assertSame(array('Receipts/' . $name($first, 1), 'Receipts/' . $name($first, 2), 'Receipts/' . $name($second, 1), $table->name . '.xlsx', 'SHA256.txt'), $names);
        $this->assertDoesNotMatchRegularExpression('/Erika|Muster|Invoice/', (string)file_get_contents($path));
    }

    public function testDeputy(): void
    {
        $userId = BillingService::userId();
        $deputies = new CashDeputyService($this->getDatabase(), (int)$GLOBALS['gCurrentOrgId']);
        $this->assertRefused('SYS_NO_RIGHTS', fn () => $deputies->start($this->entries, false, 30, 'Ill'));
        $this->assertRefused('SYS_FIELD_EMPTY', fn () => $deputies->start($this->entries, true, 30, ' <i></i> '));
        $this->assertSame(array(), $deputies->getActive());

        $deputies->start($this->entries, true, 3, 'Ill');
        $this->assertSame(array($userId => array('until' => date('Y-m-d', strtotime(DATE_NOW . ' +3 days')), 'reason' => 'Ill', 'user' => 'Tina Test')), $deputies->getActive());
        // the reason stays when the time is extended
        $deputies->start($this->entries, true, 30, '');
        $this->assertSame(array(date('Y-m-d', strtotime(DATE_NOW . ' +30 days')), 'Ill'), array($deputies->getActive()[$userId]['until'], $deputies->getActive()[$userId]['reason']));
        $this->assertRefused('SYS_NO_RIGHTS', fn () => $deputies->end($this->entries, $userId + 1, false));
        $this->assertRefused('PLG_FINANCE_BOOKING_CHANGED', fn () => $deputies->end($this->entries, $userId + 1, true));
        $deputies->end($this->entries, $userId, false);
        $this->assertSame(array(), $deputies->getActive());

        // it ends by itself
        $this->getDatabase()->queryPrepared('INSERT INTO ' . CashEntryService::TABLE_LOG . ' (fcg_org_id, fcg_action, fcg_text, fcg_usr_id_create) VALUES (?, ?, ?, ?)', array((int)$GLOBALS['gCurrentOrgId'], 'deputy_started', json_encode(array('reason' => 'Ill', 'until' => date('Y-m-d', strtotime(DATE_NOW . ' -1 day')))), $userId));
        $this->assertSame(array(), (new CashDeputyService($this->getDatabase(), (int)$GLOBALS['gCurrentOrgId']))->getActive());
    }

    public function testAuditMails(): void
    {
        $sent = array();
        $members = new MemberService($this->getDatabase(), (int)$GLOBALS['gCurrentOrgId']);
        $mails = new MailService($this->getDatabase(), (int)$GLOBALS['gCurrentOrgId'], $members, 'TSV Muster', function (string ...$mail) use (&$sent): void {
            $sent[] = $mail;
        });
        $mailer = new CashMailer($mails, $members, array(), array());
        // without roles, or for actions that need no answer, nobody gets an e-mail
        $this->assertSame(array(0, 0), array($mailer->notify('release', '2025', 'https://example.org'), $mailer->notify('check', '2025', 'https://example.org')));
        $this->assertSame(array(), $sent);

        $fields = $GLOBALS['gProfileFields'];
        $fixture = new AdmidioTestFixture($this->getDatabase());
        $userId = (int)$fixture->createAndSaveUser('auditor', 'auditor@example.org', (int)$GLOBALS['gCurrentOrgId'])['usr_id'];
        $this->getDatabase()->queryPrepared('INSERT INTO ' . TBL_USER_DATA . ' (usd_usr_id, usd_usf_id, usd_value) VALUES (?, ?, ?)', array($userId, $fields->getProperty('EMAIL', 'usf_id'), 'auditor@example.org'));
        $roleId = (int)$this->getDatabase()->queryPrepared('SELECT mem_rol_id FROM ' . TBL_MEMBERS . ' WHERE mem_usr_id = ? ORDER BY mem_id LIMIT 1', array(BillingService::userId()))->fetchColumn();
        $fixture->assignUserToRolePeriod($userId, $roleId, '2015-01-01', '9999-12-31');
        $mailer = new CashMailer($mails, $members, array($roleId), array());
        // whoever did it gets no e-mail
        $mailer->notify('release', '2025', 'https://example.org/x');
        $mailer->notify('ask', '2025', 'https://example.org/x');
        $this->assertSame(1, count(array_keys(array_column($sent, 0), 'auditor@example.org', true)));
        $this->assertStringContainsString('https://example.org/x', $sent[0][4]);
    }

    public function testCashIsNeverNegative(): void
    {
        $box = $this->account('Box')->uuid;
        $this->assertRefused('PLG_FINANCE_BOOKING_NO_CASH', fn () => $this->book(array('account' => $box, 'direction' => 'out', 'amount' => '10,01')));
    }

    public function testCashIsCheckedOnLaterDaysToo(): void
    {
        $box = $this->account('Box')->uuid;
        $this->book(array('account' => $box, 'direction' => 'out', 'amount' => '10', 'date' => ($this->year - 1) . '-05-12'));
        // there was enough on this day, but not two days later
        $this->assertRefused('PLG_FINANCE_BOOKING_NO_CASH', fn () => $this->book(array('account' => $box, 'direction' => 'out', 'amount' => '1')));
    }

    public function testSplitEntry(): void
    {
        $this->labels->save('', CashLabel::CENTER, array('name' => 'Youth', 'kind' => 'ideal'));
        $this->labels->save('', CashLabel::CATEGORY, array('name' => 'Federation', 'kind' => CashLabel::TRANSIT));
        $split = array('amount' => '93,80', 'line_center_1' => $this->label('Youth'), 'line_category_2' => $this->label('Federation'), 'line_center_2' => $this->label('Youth'), 'line_amount_2' => '45,80');

        $this->assertSame(array(4800, 4580), array_column($this->book($split)->lines, 'cents'));
        $this->assertRefused('PLG_FINANCE_BOOKING_SPLIT_WRONG', fn () => $this->draft(array('line_amount_1' => '40') + $split));
        $this->assertRefused('PLG_FINANCE_BOOKING_SPLIT_WRONG', fn () => $this->draft(array('line_amount_2' => '93,80') + $split));
        $this->assertRefused('PLG_FINANCE_BOOKING_SPLIT_WRONG', fn () => $this->draft(array('line_amount_2' => '') + $split));
        $this->assertRefused('PLG_FINANCE_LABEL_GONE', fn () => $this->draft(array('line_center_1' => $this->label('Gifts'))));
        // as soon as there are cost centers every part needs one
        $this->assertRefused('SYS_FIELD_EMPTY', fn () => $this->book());
    }

    /**
     * @return array<int,string> Returns the numbers of the receipts of an entry.
     */
    private function numbers(CashEntry $entry): array
    {
        return array_column($entry->lines, 'number');
    }

    public function testReceiptNumbersCountForEachCenter(): void
    {
        $before = $this->book();
        $this->assertSame('', $before->getReceiptNumbers());
        $numbers = new CashNumberService($this->getDatabase(), $this->accounts->organizationId, $this->labels);
        $this->assertRefused('PLG_FINANCE_RECEIPT_PATTERN_INVALID', fn () => $numbers->save(array('pattern' => '{KS}')));
        $this->assertRefused('PLG_FINANCE_RECEIPT_CODE_MISSING', fn () => $numbers->save(array('pattern' => '{KS}-{NNN}')));
        $this->labels->save('', CashLabel::CENTER, array('name' => 'Youth', 'kind' => 'ideal', 'code' => '100'));
        $this->labels->save('', CashLabel::CENTER, array('name' => 'Party', 'kind' => 'business', 'code' => 'p2'));
        foreach (array('T', '100', 'P2', 'A-1') as $code) {
            $this->assertRefused('PLG_FINANCE_CENTER_CODE_INVALID', fn () => $this->labels->save('', CashLabel::CENTER, array('name' => 'Other', 'kind' => 'ideal', 'code' => $code)));
        }
        $numbers->save(array('pattern' => '{KS}-{NNN}'));
        $youth = array('line_center_1' => $this->label('Youth'));
        $party = array('line_center_1' => $this->label('Party'));

        $this->assertSame(array(''), $this->numbers($this->entries->get($this->draft($youth))));
        $first = $this->book($youth);
        $this->assertSame(array('100-001'), $this->numbers($first));
        $this->assertSame(array('P2-001', '100-002'), $this->numbers($this->book($party + array('line_center_2' => $this->label('Youth'), 'line_category_2' => $this->label('Gifts'), 'line_amount_2' => '5'))));
        // another year starts again
        $this->assertSame(array('100-001'), $this->numbers($this->book($youth + array('date' => ($this->year - 2) . '-05-10'))));
        // both sides of a transfer have the same number
        $transfer = $this->entries->get($this->entries->transfer(array('from' => $this->account('Bank')->uuid, 'to' => $this->account('Box')->uuid, 'amount' => '5', 'date' => ($this->year - 1) . '-05-10')));
        $this->assertSame('T-001', $transfer->getReceiptNumbers());
        $this->assertSame('T-001', $this->entries->getOtherSide($transfer)->getReceiptNumbers());

        // a cancellation is about the same paper, the corrected copy gets a new number
        $copy = $this->entries->cancel($first->uuid, 'Wrong', true);
        $this->assertSame('100-001', $this->entries->get($this->entries->get($first->uuid)->cancelledBy)->getReceiptNumbers());
        $this->assertSame('', $this->entries->get($copy)->getReceiptNumbers());
        $this->entries->book($copy);
        $this->assertSame('100-003', $this->entries->get($copy)->getReceiptNumbers());
        $this->assertSame(array(), $this->entries->check($this->year - 1)['problems']);

        // a number behind the back of the plugin is noticed
        $this->getDatabase()->queryPrepared('UPDATE ' . CashEntryService::TABLE_LINES . ' SET fcn_number = ? WHERE fcn_fce_id = ?', array('100-009', $first->id));
        $this->assertNotSame(array(), $this->entries->check($this->year - 1)['problems']);
    }

    public function testPatternOfAYearIsFixed(): void
    {
        $service = $this->createService(false);
        $numbers = new CashNumberService($this->getDatabase(), $this->accounts->organizationId, $this->labels);
        $numbers->save(array('pattern' => 'KB-{NN}'));
        $two = array('line_category_2' => $this->label('Gifts'), 'line_amount_2' => '5');
        $entry = $this->book($two, $service);
        $this->assertSame(array('KB-01', 'KB-02'), $this->numbers($entry));

        // the part that stays keeps its number, and the one of the removed part is not given again
        $this->draft(array('amount' => '5'), $entry->uuid, $service);
        $this->assertSame(array('KB-02'), $this->numbers($service->get($entry->uuid)));
        $this->draft($two, $entry->uuid, $service);
        $this->assertSame(array('KB-03', 'KB-02'), $this->numbers($service->get($entry->uuid)));

        $numbers->save(array('pattern' => ''));
        $this->assertSame(array('KB-04'), $this->numbers($this->book(array(), $service)));
        $this->assertSame(array(''), $this->numbers($this->book(array('date' => ($this->year - 2) . '-05-10'), $service)));
        $this->assertSame('KB-{NN}', $numbers->getPattern($this->year - 1));
        $this->assertSame('', $numbers->getPattern($this->year));
    }

    public function testWrongDays(): void
    {
        $this->assertRefused('PLG_FINANCE_BOOKING_FUTURE', fn () => $this->book(array('date' => ($this->year + 1) . '-01-01')));
        $this->assertRefused('PLG_FINANCE_BOOKING_BEFORE_OPENING', fn () => $this->book(array('date' => ($this->year - 3) . '-12-31')));
        $this->assertRefused('SYS_FIELD_INVALID_INPUT', fn () => $this->draft(array('date' => $this->year . '-02-30')));
        $this->assertRefused('PLG_FINANCE_INVALID_AMOUNT', fn () => $this->draft(array('amount' => '-5')));
    }

    public function testRightsCountForEveryAction(): void
    {
        $bank = $this->book();
        $draft = $this->draft();
        $box = $this->account('Box');
        $viewer = $this->createService(true, 1, array($bank->accountId => false));
        $boxOnly = $this->createService(true, 1, array($box->id => true));

        $this->assertCount(2, $viewer->getEntries('1901-01-01', '9998-12-31'));
        $this->assertSame(array(), $boxOnly->getEntries('1901-01-01', '9998-12-31'));
        $this->assertSame(array(), $boxOnly->getEntries('1901-01-01', '9998-12-31', $bank->accountId));
        $this->assertRefused('PLG_FINANCE_BOOKING_GONE', fn () => $boxOnly->get($bank->uuid));
        foreach (array(
            fn () => $this->draft(array(), '', $viewer),
            fn () => $this->draft(array(), '', $boxOnly),
            fn () => $viewer->book($draft),
            fn () => $viewer->discard($draft),
            fn () => $viewer->cancel($bank->uuid, 'No', false),
            fn () => $viewer->close(($this->year - 1) . '-01'),
            fn () => $boxOnly->close(($this->year - 1) . '-01')
        ) as $action) {
            $this->assertRefused('SYS_NO_RIGHTS', $action);
        }
        // moving an entry of another account into the own one
        $this->assertRefused('PLG_FINANCE_BOOKING_GONE', fn () => $this->draft(array('account' => $box->uuid), $draft, $boxOnly));
    }

    /**
     * @return array<string,array{string,string}>
     */
    public function provideManipulations(): array
    {
        return array(
            'amount' => array('UPDATE entries SET fce_amount = 99 WHERE fce_number = 2', 'PLG_FINANCE_CHECK_CHANGED'),
            'part' => array("UPDATE lines SET fcn_text = 'x' WHERE fcn_fce_id = (SELECT MIN(fce_id) FROM entries)", 'PLG_FINANCE_CHECK_CHANGED'),
            'purpose' => array("UPDATE entries SET fce_purpose = 'x' WHERE fce_number = 1", 'PLG_FINANCE_CHECK_CHANGED'),
            'last one deleted' => array('DELETE FROM entries WHERE fce_number = 3', 'PLG_FINANCE_CHECK_MISSING')
        );
    }

    /**
     * @dataProvider provideManipulations
     */
    public function testChangesInTheDatabaseAreFound(string $sql, string $problem): void
    {
        for ($index = 0; $index < 3; ++$index) {
            $this->book(array('purpose' => "Ä 'quoted' & <b>marked</b> 100 %"));
        }
        $check = $this->entries->check($this->year - 1);
        $this->assertSame(array(3, array()), array($check['count'], $check['problems']));
        $this->assertNotSame('', $check['hash']);

        $this->getDatabase()->query(strtr($sql, array('entries' => CashEntryService::TABLE, 'lines' => CashEntryService::TABLE_LINES)));
        $this->assertSame(array($problem), array_column($this->entries->check($this->year - 1)['problems'], 0));
    }

    public function testUsedAccountsAndLabelsStay(): void
    {
        $entry = $this->book();
        $gifts = $this->label('Gifts');
        $this->assertRefused('PLG_FINANCE_LABEL_USED', fn () => $this->labels->delete($gifts));
        $this->assertRefused('PLG_FINANCE_LABEL_USED', fn () => $this->labels->save($gifts, '', array('name' => 'Gifts', 'kind' => 'expense')));
        $this->labels->save($gifts, '', array('name' => 'Donations', 'kind' => 'income', 'hidden' => '1'));
        $this->assertRefused('PLG_FINANCE_CASH_ACCOUNT_USED', fn () => $this->accounts->delete($entry->accountUuid));
        $values = array('name' => 'Main', 'kind' => CashAccount::BANK, 'opening_date' => $this->account('Bank')->openingDate);
        $this->assertRefused('PLG_FINANCE_CASH_ACCOUNT_USED', fn () => $this->accounts->save($entry->accountUuid, $values + array('opening' => '1'), array()));
        // another name does not change what was booked
        $this->accounts->save($entry->accountUuid, $values + array('opening' => '100'), array());
        $this->assertSame(array(), $this->entries->check($entry->year)['problems']);
    }

    public function testReceiptIsPartOfTheChecksum(): void
    {
        $uuid = $this->entries->save('', array('account' => $this->account('Bank')->uuid, 'date' => ($this->year - 1) . '-05-10', 'direction' => 'in', 'amount' => '25', 'purpose' => 'Gift', 'line_category_1' => $this->label('Gifts'), 'book' => '1'), $this->file('%PDF-1.4 one', '../<b>Bill.pdf'));
        $entry = $this->entries->get($uuid);
        [$receipt] = $entry->receipts;

        $this->assertSame(array('..bBill.pdf', 'application/pdf', hash('sha256', '%PDF-1.4 one'), false), array($receipt->name, $receipt->type, $receipt->hash, $receipt->isLate));
        $this->assertTrue($entry->isFinal());
        $this->assertSame(array(), $this->entries->check($entry->year)['problems']);
        $this->assertRefused('PLG_FINANCE_BOOKING_FINAL', fn () => $this->entries->detach($uuid, $receipt->uuid));

        $this->entries->attach($uuid, $this->file('%PDF-1.4 two'));
        $this->assertSame(array(false, true), array_column($this->entries->get($uuid)->receipts, 'isLate'));
        $this->assertSame(array('booked', 'attached'), array_column($this->entries->getLog($uuid), 'action'));
        $this->assertSame(array(), $this->entries->check($entry->year)['problems']);

        file_put_contents($this->receipts->getPath($receipt), '%PDF-1.4 bad');
        $this->assertSame(array(array('PLG_FINANCE_CHECK_RECEIPT', array('..bBill.pdf', '1'))), $this->entries->check($entry->year)['problems']);
        // whoever changes the stored checksum as well breaks the chain
        $this->getDatabase()->queryPrepared('UPDATE ' . CashReceiptService::TABLE . ' SET fcv_hash = ? WHERE fcv_uuid = ?', array(hash('sha256', '%PDF-1.4 bad'), $receipt->uuid));
        $this->assertSame(array('PLG_FINANCE_CHECK_CHANGED'), array_column($this->entries->check($entry->year)['problems'], 0));
    }

    public function testReceiptsFollowTheirEntry(): void
    {
        $service = $this->createService(false);
        $uuid = $this->draft();
        $service->attach($uuid, $this->file('%PDF-1.4 one'));
        [$receipt] = $service->get($uuid)->receipts;
        $path = $this->receipts->getPath($receipt);
        $this->assertFileExists($path);
        $service->detach($uuid, $receipt->uuid);
        $this->assertFileDoesNotExist($path);
        $this->assertSame(array(), $service->getLog($uuid));

        $service->attach($uuid, $this->file('%PDF-1.4 two'));
        $service->book($uuid);
        $copy = $service->get($service->cancel($uuid, 'Wrong', true));
        $this->assertSame(array(hash('sha256', '%PDF-1.4 two')), array_column($copy->receipts, 'hash'));
        $service->discard($copy->uuid);
        $this->assertFileDoesNotExist($this->receipts->getPath($copy->receipts[0]));
        $this->assertTrue($this->receipts->isUnchanged($service->get($uuid)->receipts[0]));
    }

    public function testPlaceOfAPhotoIsNeverStored(): void
    {
        $photo = self::photo('image/jpeg', self::exif(6));
        $uuid = $this->draft();
        $this->entries->attach($uuid, $this->file($photo, 'photo.jpg'));
        [$receipt] = $this->entries->get($uuid)->receipts;
        $stored = (string)file_get_contents($this->receipts->getPath($receipt));

        $this->assertStringNotContainsString(self::PLACE, $stored);
        $this->assertSame(array(40, 60, 'blue', 'red', 'white', 'green'), self::describe($stored));
        $this->assertSame(array('photo.jpg', 'image/jpeg', strlen($stored), hash('sha256', $stored)), array($receipt->name, $receipt->type, $receipt->size, $receipt->hash));
        $this->assertTrue($this->receipts->isUnchanged($receipt));

        // without metadata and as a PDF the file stays as it is
        $clean = self::photo('image/jpeg');
        $pdf = '%PDF-1.4 ' . self::PLACE;
        $this->entries->attach($uuid, $this->file($clean, 'clean.jpg') + $this->file($pdf));
        $this->assertSame(array(hash('sha256', $clean), hash('sha256', $pdf)), array_slice(array_column($this->entries->get($uuid)->receipts, 'hash'), 1));
    }

    public function testPhotoThatCannotBeCleanedIsRefused(): void
    {
        $uuid = $this->draft();
        $this->assertRefused('PLG_FINANCE_RECEIPT_METADATA', fn () => $this->entries->attach($uuid, $this->file(self::brokenPhoto(), 'photo.jpg')));
        $this->assertSame(array(), $this->entries->get($uuid)->receipts);
        $this->assertSame(array(), glob($this->directory . '/*.bin'));
    }

    public function testStoredReceiptIsNeverChanged(): void
    {
        $service = $this->createService(false);
        $uuid = $this->draft();
        // a photo that was stored before the metadata was removed
        $photo = self::photo('image/jpeg', self::exif(6));
        [$path] = array_keys($this->file($photo));
        $old = $this->receipts->add($service->get($uuid)->id, $path, 'old.jpg', false, 'Tina Test', true);
        $service->book($uuid);
        $copy = $service->get($service->cancel($uuid, 'Wrong', true));

        $this->assertSame(array(hash('sha256', $photo)), array_column($copy->receipts, 'hash'));
        $this->assertSame($photo, file_get_contents($this->receipts->getPath($copy->receipts[0])));
        $this->assertSame($photo, file_get_contents($this->receipts->getPath($old)));
    }

    public function testReceiptsAreCheckedAndProtected(): void
    {
        $uuid = $this->draft();
        foreach (array('<?php echo 1;', '<html><script>alert(1)</script></html>', '<svg xmlns="http://www.w3.org/2000/svg"/>', '', "\xFF\xD8\xFF\xE0 no image") as $content) {
            $this->assertRefused('PLG_FINANCE_RECEIPT_TYPE', fn () => $this->entries->attach($uuid, $this->file($content, 'photo.jpg')));
        }
        $this->assertRefused('PLG_FINANCE_RECEIPT_TOO_LARGE', fn () => $this->entries->attach($uuid, $this->file('%PDF-1.4' . str_repeat('x', CashReceiptService::getMaximumSize()))));
        $this->entries->attach($uuid, $this->file('%PDF-1.4 one'));
        $receipt = $this->entries->get($uuid)->receipts[0]->uuid;

        $other = $this->draft();
        $this->assertRefused('PLG_FINANCE_RECEIPT_GONE', fn () => $this->entries->getReceipt($this->entries->get($other), $receipt));
        $foreign = $this->createService(true, 1, array($this->account('Box')->id => true));
        $this->assertRefused('PLG_FINANCE_BOOKING_GONE', fn () => $foreign->attach($uuid, $this->file('%PDF-1.4 one')));
        $reader = $this->createService(true, 1, array($this->account('Bank')->id => false));
        $this->assertRefused('SYS_NO_RIGHTS', fn () => $reader->attach($uuid, $this->file('%PDF-1.4 one')));
        $this->assertRefused('SYS_NO_RIGHTS', fn () => $reader->detach($uuid, $receipt));
        $this->assertRefused('PLG_FINANCE_RECEIPT_TOO_MANY', function () use ($uuid): void {
            $files = array();
            for ($number = 1; $number <= CashReceiptService::MAXIMUM_FILES; ++$number) {
                $files += $this->file('%PDF-1.4 ' . $number);
            }
            $this->entries->attach($uuid, $files);
        });
    }

    /**
     * @param array<string,mixed> $values
     */
    private function transfer(array $values = array(), ?CashEntryService $service = null): string
    {
        return ($service ?? $this->entries)->transfer($values + array('from' => $this->account('Bank')->uuid, 'to' => $this->account('Box')->uuid, 'amount' => '30', 'date' => ($this->year - 1) . '-05-10'));
    }

    public function testTransferBooksBothSides(): void
    {
        $values = array('new_uuid' => '11111111-1111-4111-8111-111111111111', 'date_to' => ($this->year - 1) . '-05-12');
        $first = $this->entries->get($this->transfer($values));
        $second = $this->entries->getOtherSide($first);

        $this->assertSame(array(-3000, 3000), array($first->cents, $second->cents));
        $this->assertSame(array(1, 2, ($this->year - 1) . '-05-12', 'Box', 'Bank'), array($first->number, $second->number, $second->date, $first->partner, $second->partner));
        $this->assertSame(array(7000, 4000), array($this->entries->getBalance($this->account('Bank')), $this->entries->getBalance($this->account('Box'))));
        $this->assertFalse($first->lacksReceipt());
        $this->assertSame(array(), $this->entries->check($this->year - 1)['problems']);
        $this->assertRefused('PLG_FINANCE_BOOKING_CHANGED', fn () => $this->transfer($values));
        $this->getDatabase()->queryPrepared('UPDATE ' . CashEntryService::TABLE . ' SET fce_transfer = NULL WHERE fce_uuid = ?', array($second->uuid));
        $this->assertSame(array('PLG_FINANCE_CHECK_CHANGED'), array_column($this->entries->check($this->year - 1)['problems'], 0));
    }

    public function testTransferIsCancelledOnBothSides(): void
    {
        foreach (array($this->entries, $this->createService(false)) as $service) {
            $uuid = $this->transfer(array(), $service);
            // the second side cancels the first one as well
            $service->cancel($service->getOtherSide($service->get($uuid))->uuid, 'Wrong', true);
            $this->assertSame(array(10000, 1000), array($service->getBalance($this->account('Bank')), $service->getBalance($this->account('Box'))));
            $this->assertRefused('PLG_FINANCE_BOOKING_CHANGED', fn () => $service->cancel($uuid, 'Wrong', false));
        }
        $this->assertSame(array(), $this->entries->check($this->year)['problems']);
        $this->assertSame(array(), $this->entries->check($this->year - 1)['problems']);
        $this->assertSame(array(), array_filter($this->entries->getEntries('2000-01-01', DATE_NOW), static fn (CashEntry $entry): bool => $entry->status === CashEntry::DRAFT));
    }

    public function testTransferIsRefused(): void
    {
        $box = $this->account('Box');
        $this->assertRefused('PLG_FINANCE_TRANSFER_SAME', fn () => $this->transfer(array('from' => $box->uuid)));
        $this->assertRefused('SYS_FIELD_INVALID_INPUT', fn () => $this->transfer(array('date_to' => ($this->year - 1) . '-05-09')));
        $this->assertRefused('PLG_FINANCE_INVALID_AMOUNT', fn () => $this->transfer(array('amount' => '-5')));
        $this->assertRefused('SYS_NO_RIGHTS', fn () => $this->transfer(array(), $this->createService(true, 1, array($box->id => true))));
        $service = $this->createService(false);
        $uuid = $this->transfer(array(), $service);
        $this->assertRefused('PLG_FINANCE_BOOKING_CONNECTED', fn () => $this->draft(array(), $uuid, $service));
        $limited = $this->createService(false, 1, array($box->id => true));
        $other = $service->getOtherSide($service->get($uuid));
        $this->assertNull($limited->getOtherSide($other));
        $this->assertRefused('SYS_NO_RIGHTS', fn () => $limited->cancel($other->uuid, 'Wrong', false));
    }

    public function testNoCashIsMovedThatIsNotThere(): void
    {
        $this->assertRefused('PLG_FINANCE_BOOKING_NO_CASH', fn () => $this->transfer(array('from' => $this->account('Box')->uuid, 'to' => $this->account('Bank')->uuid)));
    }

    public function testCountBooksTheDifference(): void
    {
        $box = $this->account('Box');
        $this->assertSame('', $this->entries->count($box->uuid, array('amount' => '10', 'expected' => '1000')));
        $this->assertRefused('PLG_FINANCE_COUNT_OUTDATED', fn () => $this->entries->count($box->uuid, array('amount' => '10', 'expected' => '900')));
        $uuid = $this->entries->count($box->uuid, array('amount' => '8,50', 'expected' => '1000', 'category' => $this->label('Gifts'), 'note' => 'Lost'));
        $entry = $this->entries->get($uuid);

        $this->assertSame(array(-150, 1, true, false), array($entry->cents, $entry->number, $entry->isFinal(), $entry->lacksReceipt()));
        $this->assertSame(850, $this->entries->getBalance($box));
        $this->assertSame(array(array(1000, 850, $uuid), array(1000, 1000, '')), array_map(static fn (array $count): array => array($count['expected'], $count['counted'], $count['entry']), $this->entries->getCounts($box)));
        $this->assertSame(array(), $this->entries->getCounts($this->account('Bank')));
    }

    public function testCountIsRefused(): void
    {
        $box = $this->account('Box');
        $this->assertRefused('PLG_FINANCE_INVALID_AMOUNT', fn () => $this->entries->count($this->account('Bank')->uuid, array('amount' => '10', 'expected' => '10000')));
        $this->assertRefused('SYS_NO_RIGHTS', fn () => $this->createService(true, 1, array($box->id => false))->count($box->uuid, array('amount' => '10', 'expected' => '1000')));
        $this->assertRefused('SYS_FIELD_EMPTY', fn () => $this->entries->count($box->uuid, array('amount' => '9', 'expected' => '1000')));
    }

    public function testReasonForAMissingReceiptIsPartOfTheChecksum(): void
    {
        $this->assertTrue($this->book()->lacksReceipt());
        $entry = $this->book(array('no_receipt' => 'Statement'));
        $this->assertFalse($entry->lacksReceipt());
        $this->getDatabase()->queryPrepared('UPDATE ' . CashEntryService::TABLE . ' SET fce_no_receipt = ? WHERE fce_uuid = ?', array('Other', $entry->uuid));
        $this->assertSame(array('PLG_FINANCE_CHECK_CHANGED'), array_column($this->entries->check($entry->year)['problems'], 0));
    }
}
