<?php
/**
 ***********************************************************************************************
 * Suggestions for the change from Mitgliedsbeitrag
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\Calculation\Calculator;
use AdmidioPlugin\Finance\Calculation\Options;
use AdmidioPlugin\Finance\Calculation\Person;
use AdmidioPlugin\Finance\Calculation\Tariff;
use AdmidioPlugin\Finance\Migration\MembershipFee;
use AdmidioPlugin\Finance\Migration\Suggestion;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * All roles and amounts are invented.
 */
final class MembershipFeeTest extends TestCase
{
    /**
     * @param array<string,string> $more
     */
    private function source(array $more = array()): MembershipFee
    {
        return new MembershipFee(array_merge(array(
            'Altersrollen__altersrollen_token' => '((*#_#-))',
            'Altersrollen__altersrollen_offset' => '0',
            'Familienrollen__familienrollen_prefix' => '((Fam100#_#Rabatt))',
            'multiplier__roles' => '((8#_#9))',
            'individual_contributions__desc' => '(( ))',
            'individual_contributions__role' => '(( ))',
            'individual_contributions__amount' => '(( ))',
            'individual_contributions__profilefield' => '(( ))'
        ), $more));
    }

    /**
     * @return array{name:string,cost:float,period:int}
     */
    private function role(string $name, float $cost, int $period = 12): array
    {
        return array('name' => $name, 'cost' => $cost, 'period' => $period);
    }

    public function testKindsOfRoles(): void
    {
        $suggestions = $this->source()->getSuggestions(array(
            1 => $this->role('Mitglieder *0* bis *14* Jahre', 60),
            2 => $this->role('-17- bis -15-', 80),
            3 => $this->role('Judo', 24.5, 1),
            4 => $this->role('Aufnahme', 20, -1),
            5 => $this->role('Fam100 Muster', 100),
            6 => $this->role('Fam100 Beispiel *1* *2*', 100),
            7 => $this->role('Fam100 Anders', 90),
            8 => $this->role('Rabatt Muster', 60),
            9 => $this->role('Rabatt Beispiel', 60),
            10 => $this->role('Alter *x* bis *y*', 5),
            11 => $this->role('Nur *3*', 6)
        ), array(), array());

        $this->assertSame(array(
            array('age', 'Mitglieder *0* bis *14* Jahre', 'fixed', 60.0, 'member', 12, array(1), 0, 14),
            array('age', '-17- bis -15-', 'fixed', 80.0, 'member', 12, array(2), 15, 17),
            array('fixed', 'Judo', 'fixed', 24.5, 'member', 1, array(3), null, null),
            array('fixed', 'Aufnahme', 'fixed', 20.0, 'member', -1, array(4), null, null),
            array('fixed', 'Alter *x* bis *y*', 'fixed', 5.0, 'member', 12, array(10), null, null),
            array('fixed', 'Nur *3*', 'fixed', 6.0, 'member', 12, array(11), null, null),
            array('family', 'Fam100', 'fixed', 100.0, 'family', 12, array(5, 6), null, null),
            array('family', 'Fam100 Anders', 'fixed', 90.0, 'family', 12, array(7), null, null),
            array('multiplier', 'Rabatt', 'percent', 60.0, 'family', 1, array(8, 9), null, null)
        ), array_map(static fn (Suggestion $s): array => array($s->source, $s->name, $s->type, $s->amount, $s->per, $s->period, $s->roleIds, $s->ageFrom, $s->ageTo), $suggestions));
        $this->assertSame(array(Suggestion::NOTE_AGE), $suggestions[0]->notes);
        $this->assertSame(array(), $suggestions[2]->notes);
        $this->assertSame(array(Suggestion::NOTE_ONE_TIME), $suggestions[3]->notes);
        $this->assertSame(array(Suggestion::NOTE_COMMON_ROLE, Suggestion::NOTE_ADDED), $suggestions[6]->notes);
        $this->assertSame(array(Suggestion::NOTE_ADDED), $suggestions[7]->notes);
        $this->assertSame(array(Suggestion::NOTE_COMMON_ROLE, Suggestion::NOTE_PERCENT), $suggestions[8]->notes);
    }

    public function testIndividualFees(): void
    {
        $source = $this->source(array(
            'individual_contributions__desc' => '((Water base#_#Water#_#Broken))',
            'individual_contributions__role' => '((3#_#3#_#77))',
            'individual_contributions__amount' => '((30#_#0,7055#_#1.234))',
            'individual_contributions__profilefield' => '((#_#21#_#99))'
        ));
        list($base, $water, $broken) = $source->getSuggestions(array(), array(3 => 'Garden'), array(21 => 'Consumption'));

        $this->assertSame(array('fixed', 30.0, 1, array(3), null, array(Suggestion::NOTE_INDIVIDUAL)), array($base->type, $base->amount, $base->period, $base->roleIds, $base->fieldId, $base->notes));
        $this->assertSame(array('field', 0.7055, array(3), 21), array($water->type, $water->amount, $water->roleIds, $water->fieldId));
        // with four decimals 1.234 is clear, but the role and the field are gone
        $this->assertSame(array('field', 1.234, array(), null, array(Suggestion::NOTE_INDIVIDUAL, Suggestion::NOTE_ROLE_MISSING, Suggestion::NOTE_FIELD_MISSING)), array($broken->type, $broken->amount, $broken->roleIds, $broken->fieldId, $broken->notes));

        $unclear = $this->source(array('individual_contributions__desc' => '((X))', 'individual_contributions__role' => '((3))', 'individual_contributions__amount' => '((abc))'));
        $suggestion = $unclear->getSuggestions(array(), array(3 => 'Garden'), array())[0];
        $this->assertNull($suggestion->amount);
        $this->assertContains(Suggestion::NOTE_AMOUNT_INVALID, $suggestion->notes);
    }

    public function testPreferences(): void
    {
        $source = $this->source(array('Beitrag__beitrag_anteilig' => '1', 'Beitrag__beitrag_abrunden' => '1', 'Beitrag__beitrag_mindestbetrag' => '5,50'));
        $this->assertSame(array(true, true, 5.5, true), array($source->beginsWithRole(), $source->isRoundedDown(), $source->getMinimum(), $source->hasValidPrefixes()));

        $empty = new MembershipFee(array());
        $this->assertSame(array(false, false, 0.0, false), array($empty->beginsWithRole(), $empty->isRoundedDown(), $empty->getMinimum(), $empty->hasValidPrefixes()));
        $this->assertSame(array(), $empty->getSuggestions(array(), array(), array()));
        $this->assertFalse($this->source(array('Familienrollen__familienrollen_prefix' => '(())'))->hasValidPrefixes());
        $this->assertNull($this->source(array('Beitrag__beitrag_mindestbetrag' => 'x'))->getMinimum());
    }

    /**
     * Months in Mitgliedsbeitrag and the day on which it counts the age in 2026.
     * @return array<int,array{string,string|null}>
     */
    public static function keyDateProvider(): array
    {
        return array(array('0', '2025-12-31'), array('1', '2026-01-31'), array('2', '2026-02-28'), array('6', '2026-06-30'), array('12', '2026-12-31'), array('-1', null), array('25', null));
    }

    /**
     * @dataProvider keyDateProvider
     */
    public function testKeyDateIsTheSameDay(string $offset, ?string $expected): void
    {
        $months = $this->source(array('Altersrollen__altersrollen_offset' => $offset))->getKeyDateOffset();

        $this->assertSame($expected, $months === null ? null : (new Options(2026, Options::KEY_DATE_YEAR_END, $months))->ageDate()->format('Y-m-d'));
    }

    /**
     * The examples of the manual of Mitgliedsbeitrag: a family role with 60 and four members with 50 each
     * lead to 260 as a fee and to 120 as a multiplier.
     */
    public function testSuggestedTariffsLeadToTheSameFees(): void
    {
        foreach (array('((0))' => 260.0, '((2))' => 120.0) as $multiplier => $expected) {
            $suggestions = $this->source(array('multiplier__roles' => $multiplier))->getSuggestions(
                array(1 => $this->role('Mitglied', 50), 2 => $this->role('Fam100 Muster', 60)),
                array(),
                array()
            );
            $tariffs = array();
            foreach ($suggestions as $index => $suggestion) {
                $tariffs[] = new Tariff($index + 1, $suggestion->name, $suggestion->roleIds[0], $suggestion->type, (float)$suggestion->amount, $suggestion->per, $suggestion->period);
            }
            // only the payer needs the role of the family
            $people = array(new Person(1, null, array(1 => '2020-01-01', 2 => '2020-01-01')));
            foreach (array(2, 3, 4) as $id) {
                $people[] = new Person($id, null, array(1 => '2020-01-01'), 1);
            }

            $this->assertSame(array(1 => $expected), (new Calculator(new Options(2026)))->calculate($tariffs, $people)->charged());
        }
    }
}
