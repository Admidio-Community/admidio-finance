<?php
/**
 ***********************************************************************************************
 * Tests for the payer proposals
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\Migration\Family;
use AdmidioPlugin\Finance\Migration\FamilyPlanner;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * All people are invented. L = leader, I = IBAN, M = minor.
 */
final class FamilyPlannerTest extends TestCase
{
    /**
     * @param array<int,array<int,string>> $roles Role ID => user ID => letters.
     * @param array<int,array<int,int>> $payers Entered payers.
     * @return array<int,Family>
     */
    private function plan(array $roles, array $payers = array()): array
    {
        return (new FamilyPlanner($payers))->plan(array_map(static fn (array $members): array => array_map(static fn (string $letters): array => array(
            'leader' => str_contains($letters, 'L'), 'iban' => str_contains($letters, 'I'), 'minor' => str_contains($letters, 'M')
        ), $members), $roles));
    }

    /**
     * @return array<string,array<int,mixed>> members, payers, status, payer, reasons
     */
    public function families(): array
    {
        return array(
            'one leader' => array(array(1 => '', 2 => 'L', 3 => 'I'), array(), Family::CLEAR, 2, array()),
            'the leader is a minor' => array(array(1 => '', 2 => 'LM'), array(), Family::CONFIRM, 2, array(Family::REASON_MINOR)),
            'no leader, first IBAN' => array(array(1 => '', 2 => 'I', 3 => 'I'), array(), Family::CONFIRM, 2, array(Family::REASON_NO_LEADER)),
            // Mitgliedsbeitrag would silently take the last member, number 3
            'no leader, no IBAN' => array(array(1 => '', 2 => '', 3 => ''), array(), Family::CHOOSE, null, array(Family::REASON_NO_LEADER, Family::REASON_NO_IBAN)),
            'two leaders' => array(array(1 => 'L', 2 => 'LI', 3 => ''), array(), Family::CHOOSE, null, array(Family::REASON_SEVERAL_LEADERS)),
            'one person' => array(array(1 => ''), array(), Family::DONE, 1, array(Family::REASON_SINGLE)),
            'done' => array(array(1 => 'L', 2 => '', 3 => ''), array(2 => array(1), 3 => array(1)), Family::DONE, 1, array()),
            'partly done' => array(array(1 => '', 2 => 'L', 3 => ''), array(3 => array(1)), Family::CONFIRM, 1, array(Family::REASON_PARTLY)),
            'payer from outside' => array(array(1 => 'L', 2 => ''), array(2 => array(9)), Family::CONFLICT, null, array(Family::REASON_OTHER_PAYER)),
            'the leader has a payer' => array(array(1 => 'L', 2 => ''), array(1 => array(9)), Family::CONFLICT, null, array(Family::REASON_OTHER_PAYER)),
            'two entered payers' => array(array(1 => 'L', 2 => '', 3 => ''), array(3 => array(1, 2)), Family::CONFLICT, null, array(Family::REASON_OTHER_PAYER)),
            'another member already pays for somebody' => array(array(1 => 'L', 2 => '', 3 => ''), array(9 => array(2)), Family::CHOOSE, null, array(Family::REASON_OTHER_PAYER))
        );
    }

    /**
     * @dataProvider families
     * @param array<int,string> $members
     * @param array<int,array<int,int>> $payers
     * @param array<int,string> $reasons
     */
    public function testFamily(array $members, array $payers, string $status, ?int $payer, array $reasons): void
    {
        $family = $this->plan(array(10 => $members), $payers)[0];

        $this->assertSame(array($status, $payer, $reasons), array($family->status, $family->payerId, $family->reasons));
        if ($payer !== null && $family->canBeLinked()) {
            $this->assertContains($payer, $family->candidates);
        }
    }

    public function testTwoFamiliesWithTheSamePerson(): void
    {
        $families = $this->plan(array(10 => array(1 => 'L', 2 => ''), 11 => array(2 => '', 3 => 'L'), 12 => array(4 => 'L', 5 => '')));

        $this->assertSame(array(Family::CONFLICT, Family::CONFLICT, Family::CLEAR), array_column($families, 'status'));
        $this->assertSame(array(2), $families[0]->concerned);
        $this->assertFalse($families[0]->canBeLinked());
    }

    public function testRolesWithTheSameMembersAreOneFamily(): void
    {
        // a family with a discount has a second role
        $families = $this->plan(array(10 => array(1 => 'L', 2 => ''), 11 => array(2 => '', 1 => ''), 12 => array()));

        $this->assertCount(1, $families);
        $this->assertSame(array(10, 11), $families[0]->roleIds);
        $this->assertSame(Family::CLEAR, $families[0]->status);
    }
}
