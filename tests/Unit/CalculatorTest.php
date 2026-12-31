<?php
/**
 ***********************************************************************************************
 * Rules of the calculation beyond the agreed cases
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\Calculation\Calculator;
use AdmidioPlugin\Finance\Calculation\Fee;
use AdmidioPlugin\Finance\Calculation\LineItem;
use AdmidioPlugin\Finance\Calculation\Notice;
use AdmidioPlugin\Finance\Calculation\Options;
use AdmidioPlugin\Finance\Calculation\Person;
use AdmidioPlugin\Finance\Calculation\Result;
use AdmidioPlugin\Finance\Calculation\Tariff;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * Places in the family, shares of the year, limits and everything the calculation must not guess.
 * All people and amounts are invented.
 */
final class CalculatorTest extends TestCase
{
    private const ROLE = 1;

    /**
     * @param array<int,Tariff> $tariffs
     * @param array<int,Person> $people
     * @param array<string,mixed> $options
     */
    private function calculate(array $tariffs, array $people, array $options = array()): Result
    {
        return (new Calculator(new Options(2026, ...$options)))->calculate($tariffs, $people);
    }

    /**
     * @param array<string,mixed> $more
     */
    private function person(int $id, ?string $birthday, ?int $payer = null, array $more = array()): Person
    {
        return new Person(...array_merge(array('id' => $id, 'birthday' => $birthday, 'roles' => array(self::ROLE => null), 'payerId' => $payer), $more));
    }

    /**
     * @param array<string,mixed> $more
     */
    private function tiers(array $more = array()): Tariff
    {
        return new Tariff(...array_merge(array(
            'id' => 1, 'name' => 'Association', 'roleId' => self::ROLE, 'type' => Tariff::TYPE_TIERS,
            'per' => Tariff::PER_FAMILY, 'tiers' => array(30.0, 12.0)
        ), $more));
    }

    private function fixed(float $amount, int $id = 1, array $more = array()): Tariff
    {
        return new Tariff(...array_merge(array('id' => $id, 'name' => 'Fee', 'roleId' => self::ROLE, 'amount' => $amount), $more));
    }

    /**
     * @return array<int,int> Person ID => place
     */
    private function places(Result $result, int $payer): array
    {
        $places = array();
        foreach ($result->fees[$payer]->items as $item) {
            $places[$item->personId] = $item->place;
        }

        return $places;
    }

    public function testMainMemberIsFirstEvenIfYounger(): void
    {
        $result = $this->calculate(array($this->tiers()), array(
            $this->person(1, '1950-05-05', 3),
            $this->person(2, '2015-05-05', 3),
            $this->person(3, '1980-05-05')
        ));

        $this->assertSame(array(3 => 1, 1 => 2, 2 => 3), $this->places($result, 3));
        $this->assertSame(array(3 => 54.0), $result->charged());
    }

    public function testNextPersonPaysInFullIfMainMemberIsNotInTheRole(): void
    {
        $result = $this->calculate(array($this->tiers()), array(
            $this->person(1, '1980-05-05', null, array('roles' => array())),
            $this->person(2, '2012-05-05', 1),
            $this->person(3, '2010-05-05', 1)
        ));

        $this->assertSame(array(3 => 1, 2 => 2), $this->places($result, 1));
        $this->assertSame(array(1 => 42.0), $result->charged());
    }

    public function testTwinsKeepTheirPlaces(): void
    {
        $people = array($this->person(1, '1980-05-05'), $this->person(8, '2012-05-05', 1), $this->person(7, '2012-05-05', 1));

        $this->assertSame(array(1 => 1, 7 => 2, 8 => 3), $this->places($this->calculate(array($this->tiers()), $people), 1));
    }

    /**
     * The main member joined in July and pays half of 30, the child was there all year and pays 12.
     */
    public function testTiersUseTheDatesOfEachPerson(): void
    {
        $result = $this->calculate(array($this->tiers(array('period' => 12))), array(
            $this->person(1, '1980-05-05', null, array('entry' => '2026-07-01')),
            $this->person(2, '2012-05-05', 1)
        ));

        $this->assertSame(array(1 => 27.0), $result->charged());
        $this->assertSame(0.5, $result->fees[1]->items[0]->share);
    }

    /**
     * @return array<string,array{?string,?string,int,float}>
     */
    public static function shareProvider(): array
    {
        return array(
            'whole year' => array(null, null, 12, 120.0),
            'entry on 1 January' => array('2026-01-01', null, 12, 120.0),
            'entry on 31 January' => array('2026-01-31', null, 12, 120.0),
            'entry in December' => array('2026-12-31', null, 12, 10.0),
            'exit in June' => array(null, '2026-06-30', 12, 60.0),
            'exit on 31 December' => array(null, '2026-12-31', 12, 120.0),
            'entry and exit in one month' => array('2026-05-02', '2026-05-20', 12, 10.0),
            'one quarter touched twice' => array('2026-03-31', '2026-04-01', 4, 60.0),
            'exit in June, half-yearly' => array(null, '2026-06-30', 2, 60.0),
            'exit in July, half-yearly' => array(null, '2026-07-01', 2, 120.0),
            'one-time, entry in this year' => array('2026-09-30', null, -1, 120.0),
            'one-time, entry before the year' => array('2025-12-31', null, -1, 0.0),
            'one-time, entry unknown' => array(null, null, -1, 0.0),
            'yearly is not reduced' => array('2026-03-01', '2026-06-30', 1, 120.0),
            'entry after the year' => array('2027-01-01', null, 12, 0.0),
            'exit before the year' => array(null, '2025-12-31', 12, 0.0)
        );
    }

    /**
     * @dataProvider shareProvider
     */
    public function testShareOfTheYear(?string $entry, ?string $exit, int $period, float $expected): void
    {
        $result = $this->calculate(
            array($this->fixed(120, 1, array('period' => $period))),
            array($this->person(1, '1980-05-05', null, array('entry' => $entry, 'exit' => $exit)))
        );

        $this->assertSame($expected > 0 ? array(1 => $expected) : array(), $result->charged());
    }

    public function testRoleBeginsTheFeeIfTheEntryIsUnknown(): void
    {
        $tariffs = array($this->fixed(120, 1, array('period' => 12)));
        $role = array('roles' => array(self::ROLE => '2026-10-01'));

        $this->assertSame(array(1 => 120.0), $this->calculate($tariffs, array($this->person(1, null, null, $role + array('entry' => '2020-01-01'))))->charged());
        $this->assertSame(array(1 => 30.0), $this->calculate($tariffs, array($this->person(1, null, null, $role)))->charged());
    }

    /**
     * Somebody changes from one role to another on 1 July and pays half of each fee.
     */
    public function testEndedRoleIsChargedProportionally(): void
    {
        $people = array($this->person(1, '1980-05-05', null, array('roles' => array(1 => null, 2 => '2026-07-01'), 'roleEnds' => array(1 => '2026-06-30'))));
        $tariffs = array($this->fixed(120, 1, array('period' => 12)), $this->fixed(60, 2, array('period' => 12, 'roleId' => 2)));

        $this->assertSame(array(1 => 90.0), $this->calculate($tariffs, $people)->charged());

        // a role that ended before the year does not count any more
        $people = array($this->person(1, '1980-05-05', null, array('roleEnds' => array(1 => '2025-12-31'))));
        $this->assertSame(array(), $this->calculate($tariffs, $people)->charged());
    }

    public function testPercentageCountsAsLongAsTheRole(): void
    {
        $people = array($this->person(1, '1980-05-05', null, array('roles' => array(1 => null, 2 => null), 'roleEnds' => array(2 => '2026-06-30'))));
        $half = $this->fixed(50, 2, array('type' => Tariff::TYPE_PERCENT, 'per' => Tariff::PER_FAMILY, 'roleId' => 2));

        $this->assertSame(array(1 => 90.0), $this->calculate(array($this->fixed(120), $half), $people)->charged());
    }

    /**
     * Mia turns 15 in 2026. Children pay 60 a year, young people 120.
     * @return array<string,array{string,string,float}>
     */
    public static function birthdayProvider(): array
    {
        return array(
            'end of the year' => array('2011-03-15', Options::KEY_DATE_YEAR_END, 120.0),
            'start of the year' => array('2011-03-15', Options::KEY_DATE_YEAR_START, 60.0),
            'birthday in March, new tariff from April' => array('2011-03-15', Options::KEY_DATE_BIRTHDAY, 105.0),
            'birthday on the first day of a month' => array('2011-04-01', Options::KEY_DATE_BIRTHDAY, 105.0),
            'birthday on 1 January' => array('2011-01-01', Options::KEY_DATE_BIRTHDAY, 120.0),
            'birthday in December' => array('2011-12-02', Options::KEY_DATE_BIRTHDAY, 60.0),
            'born on 29 February' => array('2012-02-29', Options::KEY_DATE_BIRTHDAY, 60.0)
        );
    }

    /**
     * @dataProvider birthdayProvider
     */
    public function testAgeByKeyDateOrBirthday(string $birthday, string $keyDate, float $expected): void
    {
        foreach (array(12, 1) as $period) {
            $tariffs = array($this->fixed(60, 1, array('ageTo' => 14, 'period' => $period)), $this->fixed(120, 2, array('ageFrom' => 15, 'period' => $period)));
            $result = $this->calculate($tariffs, array($this->person(1, $birthday)), array('keyDate' => $keyDate));
            $this->assertSame(array(1 => $expected), $result->charged());
        }
    }

    /**
     * Whoever joins after the birthday was never a member at the younger age.
     */
    public function testAgeBeforeTheEntryDoesNotCount(): void
    {
        $tariffs = array($this->fixed(60, 1, array('ageTo' => 14)), $this->fixed(120, 2, array('ageFrom' => 15)), $this->fixed(20, 3, array('ageTo' => 14, 'period' => -1)));
        $people = array($this->person(1, '2011-03-15', null, array('entry' => '2026-07-01')));

        $this->assertSame(array(1 => 120.0), $this->calculate($tariffs, $people, array('keyDate' => Options::KEY_DATE_BIRTHDAY))->charged());
    }

    /**
     * @return array<int,Person> Two adults and a child.
     */
    private function family(array $payer = array()): array
    {
        return array($this->person(1, '1980-05-05', null, $payer), $this->person(2, '1982-05-05', 1), $this->person(3, '2015-05-05', 1));
    }

    public function testFamilyTariffReplacesTheMemberTariff(): void
    {
        $member = $this->fixed(48, 1);
        $family = array('per' => Tariff::PER_FAMILY, 'ageFrom' => 0);

        $this->assertSame(array(1 => 294.0), $this->calculate(array($member, $this->fixed(150, 2, $family)), $this->family())->charged());
        $result = $this->calculate(array($member, $this->fixed(150, 2, $family + array('replaces' => array(1)))), $this->family());
        $this->assertSame(array(1 => 150.0), $result->charged());
        $this->assertCount(1, $result->fees[1]->items);
    }

    /**
     * Only the people the family tariff applies to are covered, and only while it is charged.
     */
    public function testReplacementCoversPeopleAndMonthsOfTheFamilyTariff(): void
    {
        $member = $this->fixed(48, 1, array('period' => 12));
        $children = $this->fixed(100, 2, array('per' => Tariff::PER_FAMILY, 'ageTo' => 17, 'replaces' => array(1)));
        $this->assertSame(array(1 => 196.0), $this->calculate(array($member, $children), $this->family())->charged());

        // the main member joins in July: half a year of the family tariff, before that two single fees
        $family = $this->fixed(150, 2, array('per' => Tariff::PER_FAMILY, 'period' => 12, 'replaces' => array(1)));
        $this->assertSame(array(1 => 123.0), $this->calculate(array($member, $family), $this->family(array('entry' => '2026-07-01')))->charged());
    }

    /**
     * Single members keep paying the member fee, also without a date of birth.
     */
    public function testFamilyTariffFromTwoPeopleLeavesSingleMembersAlone(): void
    {
        $people = array(
            $this->person(1, null), $this->person(2, null, 1), $this->person(3, null, 1),
            $this->person(4, null),
            // only one of the two has the role
            $this->person(5, null, null, array('roles' => array())), $this->person(6, null, 5)
        );
        $family = array('id' => 2, 'tiers' => array(48.0, 24.0), 'replaces' => array(1));
        $tariffsOf = static fn (Result $result, int $payer): array => array_column($result->fees[$payer]->items, 'tariffId');

        $result = $this->calculate(array($this->fixed(48, 1), $this->tiers($family + array('minPeople' => 2))), $people);
        $this->assertSame(array(1 => 96.0, 4 => 48.0, 5 => 48.0), $result->charged());
        $this->assertSame(array(array(2, 2, 2), array(1), array(1)), array($tariffsOf($result, 1), $tariffsOf($result, 4), $tariffsOf($result, 5)));

        // without the setting everything stays as it was
        $result = $this->calculate(array($this->fixed(48, 1), $this->tiers($family)), $people);
        $this->assertSame(array(1 => 96.0, 4 => 48.0, 5 => 48.0), $result->charged());
        $this->assertSame(array(array(2), array(2)), array($tariffsOf($result, 4), $tariffsOf($result, 5)));
    }

    /**
     * People outside the age limits do not count.
     */
    public function testFromTwoPeopleCountsOnlyPeopleOfTheRightAge(): void
    {
        $children = $this->fixed(20, 1, array('per' => Tariff::PER_FAMILY, 'ageTo' => 17, 'minPeople' => 2));

        $this->assertSame(array(), $this->calculate(array($children), $this->family())->charged());
        $this->assertSame(array(1 => 20.0), $this->calculate(array($children), array_merge($this->family(), array($this->person(4, '2016-05-05', 1))))->charged());
    }

    public function testTariffsThatReplaceEachOtherDoNotVanish(): void
    {
        $family = array('per' => Tariff::PER_FAMILY);
        $tariffs = array($this->fixed(10, 1, $family + array('replaces' => array(2))), $this->fixed(20, 2, $family + array('replaces' => array(1))));

        $this->assertSame(array(1 => 30.0), $this->calculate($tariffs, $this->family())->charged());
    }

    public function testMainMemberWhoLeavesDuringTheYearIsReported(): void
    {
        $result = $this->calculate(array($this->fixed(150, 1, array('per' => Tariff::PER_FAMILY, 'period' => 12))), $this->family(array('exit' => '2026-06-30')));

        $this->assertSame(array(1 => 75.0), $result->charged());
        $this->assertCount(1, $result->notices);
        $this->assertSame(Notice::PAYER_LEAVES, $result->notices[0]->code);
        $this->assertSame(array(1, 2, 3), $result->notices[0]->personIds);
    }

    public function testTwoMainMembersAreReportedAndNotCalculated(): void
    {
        $result = $this->calculate(array($this->fixed(48)), array($this->person(1, null), $this->person(2, null), $this->person(3, null, 1, array('otherPayerIds' => array(2)))));

        // both possible payers wait until it is clear who pays
        $this->assertSame(array(), $result->charged());
        $this->assertSame(array(Notice::PAYER_AMBIGUOUS), array_column($result->notices, 'code'));
        $this->assertSame(array(1, 2, 3), $result->notices[0]->personIds);
        $this->assertSame(array(1 => array(), 2 => array(), 3 => array(1, 2)), $result->notices[0]->payers);
    }

    /**
     * Two of three people have entered each other in addition to the common payer.
     */
    public function testMutualEntryIsFoundBehindTheFirstPayer(): void
    {
        $people = array(
            $this->person(1, null),
            $this->person(2, null, 1, array('otherPayerIds' => array(3))),
            $this->person(3, null, 1, array('otherPayerIds' => array(2))),
            $this->person(4, null)
        );
        $result = $this->calculate(array($this->fixed(48)), $people);

        $this->assertSame(array(4 => 48.0), $result->charged());
        $this->assertCount(1, $result->notices);
        $this->assertSame(Notice::PAYER_MUTUAL, $result->notices[0]->code);
        $this->assertSame(array(1 => array(), 2 => array(1, 3), 3 => array(1, 2)), $result->notices[0]->payers);
    }

    /**
     * The main member does not have the role, therefore the dates of the children count.
     */
    public function testFamilyWithoutTheRoleOfTheMainMember(): void
    {
        $people = array(
            $this->person(1, '1980-05-05', null, array('roles' => array())),
            $this->person(2, '2012-05-05', 1, array('roles' => array(self::ROLE => '2026-07-01'))),
            $this->person(3, '2014-05-05', 1, array('roles' => array(self::ROLE => '2026-10-01')))
        );
        $family = array('per' => Tariff::PER_FAMILY);

        $this->assertSame(array(1 => 60.0), $this->calculate(array($this->fixed(120, 1, $family + array('period' => 12))), $people)->charged());
        $this->assertSame(array(1 => 20.0), $this->calculate(array($this->fixed(20, 1, $family + array('period' => -1))), $people)->charged());
    }

    public function testPercentageOnSelectedTariffs(): void
    {
        $result = $this->calculate(
            array(
                $this->fixed(100, 1),
                $this->fixed(30, 2),
                $this->fixed(50, 3, array('type' => Tariff::TYPE_PERCENT, 'per' => Tariff::PER_FAMILY, 'percentOf' => array(1)))
            ),
            array($this->person(1, '1980-05-05'))
        );

        $this->assertSame(array(1 => 80.0), $result->charged());
    }

    public function testSeveralPercentagesAreAppliedOneAfterTheOther(): void
    {
        $percent = array('type' => Tariff::TYPE_PERCENT, 'per' => Tariff::PER_FAMILY);
        $result = $this->calculate(
            array($this->fixed(50, 2, $percent), $this->fixed(80, 3, $percent), $this->fixed(100, 1)),
            array($this->person(1, '1980-05-05'))
        );

        $this->assertSame(array(1 => 40.0), $result->charged());
        $this->assertSame(array(100.0, -50.0, -10.0), array_map(static fn (LineItem $item): float => round($item->amount, 2), $result->fees[1]->items));
    }

    /**
     * @return array<string,array{float,array<string,mixed>,float}>
     */
    public static function limitProvider(): array
    {
        return array(
            'above the minimum' => array(5.01, array('minimum' => 5.0), 5.01),
            'below the minimum' => array(4.99, array('minimum' => 5.0), 0.0),
            'rounded down to the minimum' => array(5.99, array('minimum' => 5.0, 'roundDown' => true), 0.0),
            'below the maximum' => array(99.99, array('maximum' => 100.0), 99.99),
            'above the maximum' => array(150.0, array('maximum' => 100.0), 100.0),
            'maximum, then rounded down' => array(150.0, array('maximum' => 99.5, 'roundDown' => true), 99.0),
            'binary fractions' => array(1.005, array(), 1.01)
        );
    }

    /**
     * @dataProvider limitProvider
     * @param array<string,mixed> $options
     */
    public function testLimits(float $amount, array $options, float $expected): void
    {
        $result = $this->calculate(array($this->fixed($amount)), array($this->person(1, '1980-05-05')), $options);

        $this->assertSame($expected, $result->fees[1]->amount);
    }

    public function testThirdsAreRoundedOnlyOnce(): void
    {
        $people = array();
        foreach (array(1, 2, 3) as $id) {
            $people[] = $this->person($id, '1980-05-05', $id === 1 ? null : 1, array('exit' => '2026-04-30'));
        }

        // three times 3.3333, not three times 3.33
        $this->assertSame(array(1 => 10.0), $this->calculate(array($this->fixed(10, 1, array('period' => 12))), $people)->charged());
    }

    public function testValidYears(): void
    {
        $tariffs = array(
            $this->fixed(40, 1, array('yearTo' => 2025)),
            $this->fixed(48, 2, array('yearFrom' => 2026, 'yearTo' => 2026)),
            $this->fixed(50, 3, array('yearFrom' => 2027))
        );

        $this->assertSame(array(1 => 48.0), $this->calculate($tariffs, array($this->person(1, '1980-05-05')))->charged());
    }

    /**
     * @return array<string,array{string,int,string}>
     */
    public static function keyDateProvider(): array
    {
        return array(
            'end of the year' => array(Options::KEY_DATE_YEAR_END, 0, '2026-12-31'),
            'end of June' => array(Options::KEY_DATE_YEAR_END, -6, '2026-06-30'),
            'end of February' => array(Options::KEY_DATE_YEAR_END, -10, '2026-02-28'),
            'start of the year' => array(Options::KEY_DATE_YEAR_START, 0, '2026-01-01'),
            'start of July' => array(Options::KEY_DATE_YEAR_START, 6, '2026-07-01'),
            'previous year' => array(Options::KEY_DATE_YEAR_START, -3, '2025-10-01')
        );
    }

    /**
     * @dataProvider keyDateProvider
     */
    public function testKeyDate(string $keyDate, int $offset, string $expected): void
    {
        $this->assertSame($expected, (new Options(2026, $keyDate, $offset))->ageDate()->format('Y-m-d'));
    }

    public function testRulesFromPreferences(): void
    {
        $settings = array(
            'finance_age_key_date' => 'year_end', 'finance_age_key_date_offset' => ' -6 ', 'finance_tariff_key_date' => 'year_start',
            'finance_minimum_amount' => '5', 'finance_maximum_amount' => '1.250,50', 'finance_round_down' => true
        );
        $options = Options::fromSettings(2026, $settings);
        $this->assertSame('2026-06-30', $options->ageDate()->format('Y-m-d'));
        $this->assertSame(array(5.0, 1250.5, true), array($options->minimum, $options->maximum, $options->roundDown));
        $this->assertSame(Options::KEY_DATE_YEAR_START, $options->tariffKeyDate);
        $this->assertSame(Options::KEY_DATE_YEAR_END, Options::fromSettings(2026, array('finance_tariff_key_date' => 'year_end') + $settings)->tariffKeyDate);

        foreach (array(
            'finance_age_key_date_offset' => '13', 'finance_minimum_amount' => '-1', 'finance_maximum_amount' => '4', 'finance_age_key_date' => 'other', 'finance_tariff_key_date' => 'birthday'
        ) as $name => $value) {
            try {
                Options::fromSettings(2026, array($name => $value) + $settings);
                $this->fail($name . ' was not refused');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testAgeOnTheKeyDate(): void
    {
        $tariffs = array($this->fixed(80, 1, array('ageFrom' => 18)));
        $people = array($this->person(1, '2008-07-01'));

        $this->assertSame(array(1 => 80.0), $this->calculate($tariffs, $people)->charged());
        $this->assertSame(array(), $this->calculate($tariffs, $people, array('keyDate' => Options::KEY_DATE_YEAR_START))->charged());
    }

    /**
     * @return array<string,array{string,array<int,array{int,?int,2?:string}>,array<int,int>}>
     */
    public static function unclearFamilyProvider(): array
    {
        return array(
            'main member is missing' => array(Notice::PAYER_MISSING, array(array(2, 1), array(3, 1)), array(2, 3)),
            'main member left before the year' => array(Notice::PAYER_INACTIVE, array(array(1, null, '2025-12-31'), array(2, 1)), array(2)),
            'chain' => array(Notice::PAYER_CHAIN, array(array(1, null), array(2, 1), array(3, 2)), array(1, 2, 3)),
            'two people pay for each other' => array(Notice::PAYER_MUTUAL, array(array(1, 2), array(2, 1), array(3, 1)), array(1, 2, 3)),
            'circle of three' => array(Notice::PAYER_CHAIN, array(array(1, 2), array(2, 3), array(3, 1)), array(1, 2, 3))
        );
    }

    /**
     * @dataProvider unclearFamilyProvider
     * @param array<int,array{int,?int,2?:string}> $people
     * @param array<int,int> $concerned
     */
    public function testUnclearFamilyIsReportedAndNotCalculated(string $code, array $people, array $concerned): void
    {
        $members = array($this->person(9, '1980-05-05'));
        foreach ($people as $data) {
            $members[] = $this->person($data[0], '1980-05-05', $data[1], array('exit' => $data[2] ?? null));
        }
        $result = $this->calculate(array($this->tiers()), $members);

        $this->assertSame(array(9 => 30.0), $result->charged());
        $this->assertCount(1, $result->notices);
        $this->assertSame($code, $result->notices[0]->code);
        $this->assertSame($concerned, $result->notices[0]->personIds);
    }

    public function testMissingBirthdayIsReported(): void
    {
        $adult = $this->fixed(80, 2, array('ageFrom' => 18));
        $result = $this->calculate(array($adult), array($this->person(1, null), $this->person(2, '1980-05-05')));
        $this->assertSame(array(2 => 80.0), $result->charged());
        $this->assertSame(array(Notice::BIRTHDAY_MISSING), array_column($result->notices, 'code'));

        // without an age limit nobody has to know the age of a single member
        $this->assertSame(array(), $this->calculate(array($this->tiers()), array($this->person(1, null)))->notices);

        // the places of a family depend on it, but it only matters if the amounts differ
        $people = array($this->person(1, null), $this->person(2, null, 1), $this->person(3, '2010-01-01', 1));
        $result = $this->calculate(array($this->tiers(array('tiers' => array(30.0, 12.0, 6.0)))), $people);
        $this->assertSame(array(1 => 1, 3 => 2, 2 => 3), $this->places($result, 1));
        $this->assertSame(array(Notice::BIRTHDAY_PLACE), array_column($result->notices, 'code'));
        $this->assertSame(array(2), $result->notices[0]->personIds);
        $this->assertTrue($result->fees[1]->isProvisional);

        $result = $this->calculate(array($this->tiers()), $people);
        $this->assertSame(array(1 => 54.0), $result->charged());
        $this->assertSame(array(), $result->notices);
        $this->assertFalse($result->fees[1]->isProvisional);
    }

    /**
     * One notice per person, no matter how many age levels there are.
     */
    public function testMissingBirthdayIsReportedOncePerPerson(): void
    {
        $tariffs = array($this->fixed(24, 1, array('ageTo' => 17)), $this->fixed(48, 2, array('ageFrom' => 18)), $this->fixed(10, 3, array('group' => 'Association')));
        $result = $this->calculate($tariffs, array($this->person(1, '1980-05-05'), $this->person(2, null, 1), $this->person(3, '1980-05-05')));

        $this->assertSame(array(1 => 68.0, 3 => 58.0), $result->charged());
        $this->assertCount(1, $result->notices);
        $this->assertSame(array(array(2), array(1, 2)), array($result->notices[0]->personIds, $result->notices[0]->tariffIds));
        $this->assertSame(array(1 => true, 3 => false), array_map(static fn (Fee $fee): bool => $fee->isProvisional, $result->fees));
    }

    /**
     * Several tariffs of a group are all charged and reported, those of different groups are added without a notice.
     */
    public function testOnlyOneTariffOfAGroup(): void
    {
        $person = array($this->person(1, '1980-05-05'));
        $check = function (array $tariffs, array $people, float $amount, array $conflicts): void {
            $result = $this->calculate($tariffs, $people);
            $this->assertSame(array(1 => $amount), $result->charged());
            $this->assertSame($conflicts, array_map(static fn (Notice $notice): array => array($notice->code, $notice->personIds, $notice->tariffIds), $result->notices));
            $this->assertSame($conflicts !== array(), $result->fees[1]->isProvisional);
        };
        $conflict = static fn (int $id): array => array(Notice::TARIFF_CONFLICT, array($id), array(1, 2));

        $check(array($this->fixed(48), $this->fixed(10, 2)), $person, 58.0, array($conflict(1)));
        $check(array($this->fixed(48), $this->fixed(10, 2, array('group' => 'Association'))), $person, 58.0, array());
        $check(array($this->fixed(48, 1, array('group' => 'Judo')), $this->fixed(10, 2, array('group' => 'JUDO'))), $person, 58.0, array($conflict(1)));
        // free of charge is a tariff, too
        $check(array($this->fixed(48), $this->fixed(0, 2)), $person, 48.0, array($conflict(1)));
        // discounts, one-time fees and percentages are always added
        $check(array(
            $this->fixed(48), $this->fixed(-8, 2), $this->fixed(20, 3, array('period' => -1)),
            $this->fixed(50, 4, array('type' => Tariff::TYPE_PERCENT, 'per' => Tariff::PER_FAMILY))
        ), $person, 20.0, array());

        // a family tariff covers everybody it applies to, unless it replaces the other tariff
        $family = array('per' => Tariff::PER_FAMILY);
        $check(array($this->fixed(48), $this->fixed(150, 2, $family)), $this->family(), 294.0, array($conflict(1), $conflict(2), $conflict(3)));
        $check(array($this->fixed(48), $this->fixed(150, 2, $family + array('replaces' => array(1)))), $this->family(), 150.0, array());
    }

    /**
     * The tariff changes with the birthday, so there are never two of them in one month.
     */
    public function testChangeOfTheAgeLevelIsNoConflict(): void
    {
        $tariffs = array($this->fixed(60, 1, array('ageTo' => 14)), $this->fixed(120, 2, array('ageFrom' => 15)));
        $result = $this->calculate($tariffs, array($this->person(1, '2011-03-15')), array('keyDate' => Options::KEY_DATE_BIRTHDAY));

        $this->assertSame(array(1 => 105.0), $result->charged());
        $this->assertSame(array(), $result->notices);
    }

    /**
     * The roles are 1 with 100, 2 with 60 and 3 with 30, all of them yearly.
     * @return array<string,array{array<int,array{?string,?string}>,array<int,int>,array<int,int>,3?:?string,4?:?string}> role ID => first and last
     *         day, the tariffs charged at the start and at the end of the year, date of accession and exit
     */
    public static function roleChangeProvider(): array
    {
        return array(
            'change in July' => array(array(1 => array(null, '2026-06-30'), 2 => array('2026-07-01', null)), array(1), array(2)),
            'change on the same day' => array(array(1 => array(null, '2026-07-01'), 2 => array('2026-07-01', null)), array(1), array(2)),
            'change on 31 December' => array(array(1 => array(null, '2026-12-30'), 2 => array('2026-12-31', null)), array(1), array(2)),
            'two changes' => array(array(1 => array('2020-01-01', '2026-03-31'), 2 => array('2026-04-01', '2026-08-31'), 3 => array('2026-09-01', '9999-12-31')), array(1), array(3)),
            'joined in March, then changed' => array(array(2 => array('2026-03-01', '2026-06-30'), 1 => array('2026-07-01', null)), array(2), array(1), '2026-03-01'),
            'changed, then left' => array(array(1 => array(null, '2026-03-31'), 2 => array('2026-04-01', '2026-09-30')), array(1), array(2), null, '2026-09-30'),
            'left, the role has no end' => array(array(1 => array(null, '2026-03-31'), 2 => array('2026-04-01', null)), array(1), array(2), null, '2026-09-30'),
            'gap between the roles' => array(array(1 => array(null, '2026-02-28'), 2 => array('2026-10-01', null)), array(1), array(2)),
            'left without a change' => array(array(1 => array(null, '2026-03-31')), array(1), array(1), null, '2026-03-31'),
            'change of the previous year' => array(array(1 => array(null, '2025-12-31'), 2 => array('2026-01-01', null)), array(2), array(2))
        );
    }

    /**
     * @dataProvider roleChangeProvider
     * @param array<int,array{?string,?string}> $roles
     * @param array<int,int> $start
     * @param array<int,int> $end
     */
    public function testOnlyTheYearlyTariffOfTheKeyDateAfterAChange(array $roles, array $start, array $end, ?string $entry = null, ?string $exit = null): void
    {
        $tariffs = array($this->fixed(100), $this->fixed(60, 2, array('roleId' => 2)), $this->fixed(30, 3, array('roleId' => 3)));
        $people = array((new Person(1, '1980-05-05', array(), null, $entry, $exit))->withRoles($roles));
        $inYear = array_keys(array_filter($roles, static fn (array $dates): bool => $dates[1] !== '2025-12-31'));

        foreach (array(Options::KEY_DATE_YEAR_START => $start, Options::KEY_DATE_YEAR_END => $end) as $keyDate => $expected) {
            foreach (array($tariffs, array_reverse($tariffs)) as $list) {
                $result = $this->calculate($list, $people, array('tariffKeyDate' => $keyDate));
                $this->assertSame($expected, array_map(static fn (LineItem $item): int => $item->tariffId, $result->fees[1]->items));
                $this->assertSame(array(1 => 100.0, 2 => 60.0, 3 => 30.0)[$expected[0]], $result->fees[1]->amount);
                $this->assertFalse($result->fees[1]->isProvisional);

                $leftOut = array_merge(array(), ...array_map(static fn (Notice $notice): array => $notice->tariffIds, $result->notices));
                sort($leftOut);
                $missing = array_values(array_diff($inYear, $expected));
                sort($missing);
                $this->assertSame($missing, $leftOut);
                $this->assertSame($missing === array() ? array() : array(Notice::TARIFF_CHANGED), array_column($result->notices, 'code'));
            }
        }
    }

    /**
     * Only yearly tariffs of one group are compared. Everything else is added as before.
     */
    public function testChangeOfTheRoleOutsideTheRule(): void
    {
        $change = array(1 => array(null, '2026-06-30'), 2 => array('2026-07-01', null));
        $check = function (array $more, array $roles, float $amount, array $codes): void {
            foreach (array(Options::KEY_DATE_YEAR_START, Options::KEY_DATE_YEAR_END) as $keyDate) {
                $tariffs = array($this->fixed(120, 1, array_diff_key($more, array('group' => true))), $this->fixed(60, 2, array('roleId' => 2) + $more));
                $result = $this->calculate($tariffs, array((new Person(1, '1980-05-05'))->withRoles($roles)), array('tariffKeyDate' => $keyDate));
                $this->assertSame(array(1 => $amount), $result->charged());
                $this->assertSame($codes, array_column($result->notices, 'code'));
            }
        };

        $check(array('group' => 'Judo'), $change, 180.0, array());
        $check(array('period' => 12), $change, 90.0, array());
        $check(array('period' => 4), $change, 90.0, array());
        $check(array('period' => 2), $change, 90.0, array());
        // roles at the same time are no change
        $check(array(), array(1 => array(null, null), 2 => array('2026-07-01', null)), 180.0, array(Notice::TARIFF_CONFLICT));
        $check(array(), array(1 => array(null, '2026-08-31'), 2 => array('2026-07-01', null)), 180.0, array(Notice::TARIFF_CONFLICT));
    }

    /**
     * A discount and a one-time fee stay, whatever happens to the yearly tariffs.
     */
    public function testDiscountStaysAfterAChange(): void
    {
        $tariffs = array($this->fixed(100), $this->fixed(60, 2, array('roleId' => 2)), $this->fixed(-10, 3, array('roleId' => 2)), $this->fixed(5, 4, array('roleId' => 2, 'period' => -1)));
        $people = array((new Person(1, '1980-05-05'))->withRoles(array(1 => array(null, '2026-06-30'), 2 => array('2026-07-01', null))));

        $this->assertSame(array(1 => 95.0), $this->calculate($tariffs, $people)->charged());
        $this->assertSame(array(1 => 55.0), $this->calculate($tariffs, $people, array('tariffKeyDate' => Options::KEY_DATE_YEAR_END))->charged());
    }

    /**
     * Everybody changes from the tariff for members to that for families, which replaces the first one.
     */
    public function testChangeToAFamilyTariff(): void
    {
        $tariffs = array($this->fixed(48), $this->fixed(100, 2, array('roleId' => 2, 'per' => Tariff::PER_FAMILY, 'replaces' => array(1))));
        $before = array(1 => array(null, '2026-06-30'));
        $after = array(2 => array('2026-07-01', null));
        $people = array((new Person(1, '1980-05-05'))->withRoles($before + $after), (new Person(2, '2012-05-05', array(), 1))->withRoles($before + $after));

        $this->assertSame(array(1 => 96.0), $this->calculate($tariffs, $people)->charged());
        $this->assertSame(array(1 => 100.0), $this->calculate($tariffs, $people, array('tariffKeyDate' => Options::KEY_DATE_YEAR_END))->charged());

        // for a child who is new the family tariff counts, so it is due and replaces the others as before
        $people[1] = (new Person(2, '2012-05-05', array(), 1))->withRoles($after);
        $result = $this->calculate($tariffs, $people);
        $this->assertSame(array(1 => 100.0), $result->charged());
        $this->assertSame(array(), $result->notices);
    }

    /**
     * Whoever does not count any more has no place in the tiers.
     */
    public function testNextPersonMovesUpInTheTiersAfterAChange(): void
    {
        $tariffs = array($this->tiers(), $this->fixed(60, 2, array('roleId' => 2)));
        $people = array(
            (new Person(1, '1980-05-05'))->withRoles(array(1 => array(null, '2026-06-30'), 2 => array('2026-07-01', null))),
            $this->person(2, '2012-05-05', 1)
        );

        $this->assertSame(array(1 => 42.0), $this->calculate($tariffs, $people)->charged());
        $result = $this->calculate($tariffs, $people, array('tariffKeyDate' => Options::KEY_DATE_YEAR_END));
        $this->assertSame(array(1 => 90.0), $result->charged());
        $this->assertSame(1, $this->places($result, 1)[2]);
    }

    public function testProfileFieldValues(): void
    {
        $tariff = new Tariff(1, 'Water', self::ROLE, Tariff::TYPE_FIELD, 0.7, fieldId: 77);
        $people = array(
            $this->person(1, null, null, array('fields' => array(77 => '10,5'))),
            $this->person(2, null, null, array('fields' => array(77 => ''))),
            $this->person(3, null),
            $this->person(4, null, null, array('fields' => array(77 => 'many')))
        );
        $result = $this->calculate(array($tariff), $people);

        $this->assertSame(array(1 => 7.35), $result->charged());
        $this->assertCount(1, $result->notices);
        $this->assertSame(Notice::FIELD_INVALID, $result->notices[0]->code);
        $this->assertSame(array(4), $result->notices[0]->personIds);
    }

    public function testDeletedRoleAndNegativeTotalAreReported(): void
    {
        $result = $this->calculate(
            array($this->fixed(-20, 1), new Tariff(2, 'Without role', null, amount: 10.0)),
            array($this->person(1, '1980-05-05'))
        );

        $this->assertSame(array(), $result->charged());
        $this->assertSame(-20.0, $result->fees[1]->calculated);
        $this->assertSame(array(Notice::TARIFF_INCOMPLETE, Notice::NEGATIVE_TOTAL), array_column($result->notices, 'code'));
    }

    /**
     * @return array<string,array{array<string,mixed>}>
     */
    public static function contradictionProvider(): array
    {
        return array(
            'tiers per member' => array(array('type' => Tariff::TYPE_TIERS, 'tiers' => array(1.0))),
            'percentage per member' => array(array('type' => Tariff::TYPE_PERCENT)),
            'field per family' => array(array('type' => Tariff::TYPE_FIELD, 'per' => Tariff::PER_FAMILY)),
            'no tiers' => array(array('type' => Tariff::TYPE_TIERS, 'per' => Tariff::PER_FAMILY)),
            'member fee replaces' => array(array('replaces' => array(2))),
            'one-time fee replaces' => array(array('per' => Tariff::PER_FAMILY, 'period' => -1, 'replaces' => array(2))),
            'member fee from two people' => array(array('minPeople' => 2)),
            'family of nobody' => array(array('per' => Tariff::PER_FAMILY, 'minPeople' => 0)),
            'reversed ages' => array(array('ageFrom' => 18, 'ageTo' => 17)),
            'unknown period' => array(array('period' => 3))
        );
    }

    /**
     * @dataProvider contradictionProvider
     * @param array<string,mixed> $more
     */
    public function testContradictoryTariffIsRefused(array $more): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->fixed(10, 1, $more);
    }

    public function testAmountsForAssociationsAreNotChangedByTheRulesOfTheClub(): void
    {
        $tariffs = array(
            $this->fixed(60.5),
            $this->fixed(0.0, 2, array('type' => Tariff::TYPE_PERCENT, 'amount' => 50.0, 'per' => Tariff::PER_FAMILY)),
            -7 => new Tariff(-7, 'League Family', -7, amount: 22.8, group: 'association', association: 'Association')
        );
        $person = $this->person(1, '1980-05-01')->withRoles(array(-7 => array('2026-11-15', null)));

        // half of 60.50 is rounded down, the amount for the association is complete although it begins in November
        $fee = $this->calculate($tariffs, array($person), array('roundDown' => true))->fees[1];
        $this->assertSame(52.8, $fee->amount);
        $this->assertSame(53.05, $fee->calculated);
        // the maximum only counts for the club
        $this->assertSame(32.8, $this->calculate($tariffs, array($person), array('maximum' => 10.0))->fees[1]->amount);
        // the club gets nothing, but the association does
        $this->assertSame(22.8, $this->calculate(array($tariffs[-7]), array($person))->fees[1]->amount);
        $this->assertSame(22.8, $this->calculate($tariffs, array($person), array('minimum' => 40.0))->fees[1]->amount);
        // the payer of a family pays it as well
        $child = $this->person(2, '2012-05-01', 1, array('roles' => array(5 => null)))->withRoles(array(-7 => array('2026-01-01', '2026-02-01')));
        $this->assertSame(22.8, $this->calculate(array($tariffs[-7]), array($this->person(1, '1980-05-01'), $child))->fees[1]->amount);
    }

    public function testShareForAnAssociationDependsOnItsOwnDates(): void
    {
        $tariffs = array($this->fixed(48.0, 1, array('period' => 12)), -7 => new Tariff(-7, 'League Member', -7, amount: 45.8, period: 12, group: 'association', association: 'Association'));
        $amounts = function (?string $entry, string $begin, ?string $end = null) use ($tariffs): array {
            $person = $this->person(1, '1980-05-01', null, array('entry' => $entry))->withRoles(array(-7 => array($begin, $end)));

            return array_map(static fn ($item): float => round($item->amount, 2), $this->calculate($tariffs, array($person))->fees[1]->items);
        };

        // in the club for years, in the association since December
        $this->assertSame(array(48.0, 3.82), $amounts('2010-03-01', '2026-12-21'));
        // new in the club, in the association for years
        $this->assertSame(array(24.0, 45.8), $amounts('2026-07-01', '2015-01-01'));
        $this->assertSame(array(48.0, 22.9), $amounts('2010-03-01', '2015-01-01', '2026-06-02'));
    }
}
