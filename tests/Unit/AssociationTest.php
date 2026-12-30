<?php
/**
 ***********************************************************************************************
 * Levels and memberships of associations
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\Association\Association;
use AdmidioPlugin\Finance\Association\Level;
use AdmidioPlugin\Finance\Association\Membership;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * The association and its members are invented.
 */
final class AssociationTest extends TestCase
{
    private static function association(bool $isCollected): Association
    {
        return new Association(1, 'a', 'Invented League', '', $isCollected, '', array(), array(
            5 => new Level(5, 'l5', 'Member', 45.6),
            6 => new Level(6, 'l6', 'Family', 22.8, isMainRequired: true),
            7 => new Level(7, 'l7', 'Student', isProofRequired: true)
        ));
    }

    public function testIssues(): void
    {
        $issues = static fn (Membership $membership, bool $isCollected = true, bool $isClubMember = true): array => $membership->getIssues(self::association($isCollected), $isClubMember);

        $this->assertSame(array(Membership::NUMBER), $issues(new Membership(1, 5, '2026-01-01')));
        $this->assertSame(array(), $issues(new Membership(1, 5, '2026-01-01', number: '77')));
        $this->assertSame(array(Membership::LEFT), $issues(new Membership(1, 5, '2026-01-01', number: '77'), true, false));
        // the main member needs a number, too
        $this->assertSame(array(Membership::MAIN), $issues(new Membership(1, 6, '2026-01-01', number: '77', mainLastName: 'Example', mainFirstName: 'Max')));
        $this->assertSame(array(), $issues(new Membership(1, 6, '2026-01-01', number: '77', mainLastName: 'Example', mainFirstName: 'Max', mainNumber: '76')));
        $this->assertSame(array(Membership::PROOF), $issues(new Membership(1, 7, '2026-01-01', number: '77')));
        // a consent is only needed if the club just reports its members
        $this->assertSame(array(Membership::CONSENT), $issues(new Membership(1, 5, '2026-01-01', number: '77'), false));
        $this->assertSame(array(), $issues(new Membership(1, 5, '2026-01-01', number: '77', consentDate: '2026-01-01'), false));
    }

    public function testEndAndNames(): void
    {
        $membership = new Membership(1, 6, '2026-01-01', '2026-06-30', mainLastName: 'Example', mainNumber: '76');
        $this->assertTrue($membership->isCurrent('2026-06-30'));
        $this->assertFalse($membership->isCurrent('2026-07-01'));
        $this->assertSame('Example, 76', $membership->getMain());
        $this->assertSame('Invented League', self::association(true)->getLabel());
        $this->assertTrue(self::association(true)->hasMainMembers());
    }

    public function testAgeIsOnlyAHint(): void
    {
        $youth = new Level(1, 'l', 'Youth', ageTo: 17);
        $this->assertFalse($youth->isOutsideAge('2009-07-01', '2027-06-30'));
        $this->assertTrue($youth->isOutsideAge('2009-07-01', '2027-07-01'));
        $this->assertFalse($youth->isOutsideAge('', '2027-07-01'));
        $this->assertTrue((new Level(1, 'l', 'Adult', ageFrom: 18))->isOutsideAge('2009-07-02', '2027-07-01'));
        $this->assertFalse((new Level(1, 'l', 'Everybody'))->isOutsideAge('2009-07-02', '2027-07-01'));
    }
}
