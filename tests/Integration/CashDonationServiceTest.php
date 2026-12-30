<?php
/**
 ***********************************************************************************************
 * Tests of the donation certificates with the database
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Integration;

use Admidio\Infrastructure\Exception;
use Admidio\Tests\Support\AdministratorTestCase;
use Admidio\Tests\Support\AdmidioTestFixture;
use AdmidioPlugin\Finance\CashBook\CashAccount;
use AdmidioPlugin\Finance\CashBook\CashLabel;
use AdmidioPlugin\Finance\CashBook\CashLine;
use AdmidioPlugin\Finance\CashBook\DonationNotice;
use AdmidioPlugin\Finance\Service\CashAccountService;
use AdmidioPlugin\Finance\Service\CashDonationService;
use AdmidioPlugin\Finance\Service\CashEntryService;
use AdmidioPlugin\Finance\Service\CashLabelService;
use AdmidioPlugin\Finance\Service\CashReceiptService;
use AdmidioPlugin\Finance\Service\MemberService;

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/PluginTables.php';

/**
 * No donation may be confirmed twice, and what was confirmed must stay as it is.
 */
final class CashDonationServiceTest extends AdministratorTestCase
{
    use PluginTables;

    private CashAccount $account;
    private CashEntryService $entries;
    private CashDonationService $donations;
    private string $gifts;
    private string $sales;
    private int $year;

    protected function setUp(): void
    {
        parent::setUp();
        $orgId = (int)$GLOBALS['gCurrentOrgId'];
        $this->year = (int)substr(DATE_NOW, 0, 4);
        $accounts = new CashAccountService($this->getDatabase(), $orgId);
        $accounts->save('', array('name' => 'Bank', 'kind' => CashAccount::BANK, 'opening' => '0', 'opening_date' => '2020-01-01'), array());
        $this->account = array_values($accounts->getAll())[0];
        $labels = new CashLabelService($this->getDatabase(), $orgId);
        $labels->save('', CashLabel::CATEGORY, array('name' => 'Gifts', 'kind' => 'income', 'donation' => '1'));
        $labels->save('', CashLabel::CATEGORY, array('name' => 'Sales', 'kind' => 'income'));
        [$this->gifts, $this->sales] = array_keys($labels->getAll());
        // whoever changes the name on a form without the checkbox keeps the mark
        $labels->save($this->gifts, '', array('name' => 'Gifts', 'kind' => 'income'));
        $this->entries = new CashEntryService($this->getDatabase(), $accounts, $labels, new CashReceiptService($this->getDatabase(), ADMIDIO_PATH . FOLDER_DATA . '/finance_test'), array($this->account->id => true), 1, true, 'Anna');
        $this->donations = new CashDonationService($this->getDatabase(), $orgId, $labels, $this->entries, new MemberService($this->getDatabase(), $orgId));
    }

    private function add(int $cents, string $category = '', string $partner = 'Kim Muster'): string
    {
        return $this->entries->add($this->account, DATE_NOW, $partner, 'Gift', array(new CashLine($cents, '', $category === '' ? $this->gifts : $category)), 'x')->uuid;
    }

    private function saveNotice(string $date = DATE_NOW): void
    {
        $this->donations->saveNotice(array('issuer' => "Club <1>\nStreet 1", 'place' => 'Town', 'kind' => DonationNotice::EXEMPTION, 'office' => 'Town', 'taxNumber' => '12/345', 'date' => $date, 'period' => '2024', 'purposes' => 'des Sports'));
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

    public function testOnlyBookedDonationsCount(): void
    {
        $gift = $this->add(5000);
        $this->add(700, $this->sales);
        $cancelled = $this->add(900);
        $this->entries->cancel($cancelled, 'Wrong', false);
        $mixed = $this->entries->add($this->account, DATE_NOW, 'Alex', 'Both', array(new CashLine(300, '', $this->gifts), new CashLine(200, '', $this->sales)), 'x')->uuid;
        $this->assertSame(array($mixed => 300, $gift => 5000), array_map(static fn (array $donation): int => $donation['cents'], $this->donations->getDonations($this->year)));
    }

    public function testCertificateKeepsWhatWasPrinted(): void
    {
        $this->saveNotice();
        $first = $this->add(5000);
        $second = $this->add(2050);
        $uuid = $this->donations->issue($this->year, array($second, $first), array('name' => 'Kim Muster', 'address' => "Street 2\n12345 Town", 'waiver_2' => '1'));
        $this->donations->saveNotice(array('issuer' => 'New', 'place' => 'New', 'kind' => DonationNotice::STATUTES, 'office' => 'New', 'taxNumber' => '9', 'date' => DATE_NOW, 'purposes' => 'der Kunst'));

        $certificate = $this->donations->get($uuid);
        $this->assertSame(array(1, 7050, "Street 2\n12345 Town", "Club <1>\nStreet 1", 'des Sports'), array($certificate->number, $certificate->cents, $certificate->address, $certificate->notice->issuer, $certificate->notice->purposes));
        $this->assertSame(array(false, true), array_column($certificate->gifts, 'waiver'));
        $this->assertSame(array($uuid), array_keys($this->donations->getCertificates($this->year)));
        $this->assertSame(array(), $this->donations->getCertificates(0));
        $this->assertRefused('PLG_FINANCE_DONATION_SELECTION', fn () => $this->donations->issue($this->year, array($first), array('name' => 'Kim', 'address' => 'x')));
    }

    public function testConfirmedDonationIsNotCancelled(): void
    {
        $this->saveNotice();
        $gift = $this->add(5000);
        $this->donations->issue($this->year, array($gift), array('name' => 'Kim', 'address' => 'x'));
        $this->assertRefused('PLG_FINANCE_DONATION_LOCKED', fn () => $this->entries->cancel($gift, 'Wrong', false));
    }

    public function testRevokedCertificateKeepsItsNumber(): void
    {
        $this->saveNotice();
        $gift = $this->add(5000);
        $values = array('name' => 'Kim', 'address' => 'x');
        $first = $this->donations->issue($this->year, array($gift), $values);
        $this->donations->revoke($this->donations->get($first), 'Wrong address');
        $second = $this->donations->issue($this->year, array($gift), $values);
        $this->assertSame(array('Wrong address', 'Anna', 2), array($this->donations->get($first)->reason, $this->donations->get($first)->revokedBy, $this->donations->get($second)->number));
        $this->assertRefused('PLG_FINANCE_DONATION_GONE', fn () => $this->donations->revoke($this->donations->get($first), 'Again'));
    }

    public function testOldNoticeIssuesNothing(): void
    {
        $this->saveNotice((new \DateTimeImmutable(DATE_NOW))->modify('-5 years -1 day')->format('Y-m-d'));
        $gift = $this->add(5000);
        $this->assertRefused('PLG_FINANCE_DONATION_NOTICE_OLD', fn () => $this->donations->issue($this->year, array($gift), array('name' => 'Kim', 'address' => 'x')));
    }

    public function testAddressOfAMember(): void
    {
        $db = $this->getDatabase();
        $fixture = new AdmidioTestFixture($db);
        $userId = (int)$fixture->createAndSaveUser('donor', 'donor@example.org', (int)$GLOBALS['gCurrentOrgId'])['usr_id'];
        foreach (array('FIRST_NAME' => 'Kim', 'LAST_NAME' => 'Muster', 'STREET' => 'Street 2', 'POSTCODE' => '12345', 'CITY' => 'Town') as $field => $value) {
            $fieldId = (int)$db->queryPrepared('SELECT usf_id FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = ?', array($field))->fetchColumn();
            $db->queryPrepared('DELETE FROM ' . TBL_USER_DATA . ' WHERE usd_usr_id = ? AND usd_usf_id = ?', array($userId, $fieldId));
            $db->queryPrepared('INSERT INTO ' . TBL_USER_DATA . ' (usd_usr_id, usd_usf_id, usd_value) VALUES (?, ?, ?)', array($userId, $fieldId, $value));
        }
        $this->assertSame('', $this->donations->findAddress('Kim Muster'));
        $roleId = (int)$db->queryPrepared('SELECT MIN(rol_id) FROM ' . TBL_ROLES . ' INNER JOIN ' . TBL_CATEGORIES . ' ON cat_id = rol_cat_id WHERE cat_org_id = ?', array((int)$GLOBALS['gCurrentOrgId']))->fetchColumn();
        $fixture->assignUserToRolePeriod($userId, $roleId, '2015-01-01', '9999-12-31');
        $this->assertSame("Street 2\n12345 Town", $this->donations->findAddress('Kim Muster'));
        $this->assertSame("Street 2\n12345 Town", $this->donations->findAddress('Muster, Kim'));
        $this->assertSame('', $this->donations->findAddress('Kim'));
    }
}
