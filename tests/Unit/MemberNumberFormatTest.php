<?php
/**
 ***********************************************************************************************
 * Tests of the format of the member numbers
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\Calculation\MemberNumberFormat;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * The next numbers for different formats.
 */
final class MemberNumberFormatTest extends TestCase
{
    /**
     * @dataProvider provideNumbers
     * @param array<int,string> $used
     * @param array<int,string> $expected
     */
    public function testNext(string $format, array $used, array $expected): void
    {
        $this->assertSame($expected, (new MemberNumberFormat($format))->next($used, count($expected)));
    }

    /**
     * @return array<string,array{string,array<int,string>,array<int,string>}>
     */
    public function provideNumbers(): array
    {
        return array(
            'first numbers' => array('#', array(), array('1', '2')),
            'gaps stay' => array('#', array('1', '7', '3'), array('8', '9')),
            'leading zeros count' => array('#', array('0042'), array('43')),
            'longer than the format' => array('##', array('99'), array('100')),
            'text around' => array('DEU####GYM', array('DEU0009GYM', 'DEU0500', '900'), array('DEU0010GYM')),
            'capital letters do not matter' => array('M-###', array('m-004'), array('M-005')),
            'other formats are not counted' => array('M-#', array('17', 'X-9', '', 'M-abc'), array('M-1')),
            'special characters' => array('A/B.#', array('A/B.3', 'A/Bx9'), array('A/B.4')),
            'umlauts' => array('Ü-#', array('ü-3'), array('Ü-4')),
            'nothing needed' => array('#', array('5'), array())
        );
    }

    /**
     * @dataProvider provideInvalid
     */
    public function testInvalidFormat(string $format): void
    {
        $this->expectException(InvalidArgumentException::class);
        new MemberNumberFormat($format);
    }

    /**
     * @dataProvider provideValid
     */
    public function testIsValid(string $format): void
    {
        $this->assertTrue(MemberNumberFormat::isValid($format));
    }

    /**
     * @dataProvider provideInvalid
     */
    public function testIsNotValid(string $format): void
    {
        $this->assertFalse(MemberNumberFormat::isValid($format));
    }

    /**
     * isValid() and the constructor must always give the same answer.
     * @dataProvider provideValid
     * @dataProvider provideInvalid
     */
    public function testIsValidAgreesWithConstructor(string $format): void
    {
        try {
            $this->assertInstanceOf(MemberNumberFormat::class, new MemberNumberFormat($format));
            $accepted = true;
        } catch (InvalidArgumentException) {
            $accepted = false;
        }
        $this->assertSame($accepted, MemberNumberFormat::isValid($format));
    }

    /**
     * The constructor keeps its messages.
     * @dataProvider provideMessages
     */
    public function testMessage(string $format, string $message): void
    {
        $this->expectExceptionObject(new InvalidArgumentException($message));
        $this->assertInstanceOf(MemberNumberFormat::class, new MemberNumberFormat($format));
    }

    /**
     * @return array<string,array{string,string}>
     */
    public function provideMessages(): array
    {
        return array(
            'empty' => array('', 'Invalid format'), 'two groups' => array('##-##', 'Invalid format'),
            'digit before' => array('2027###', 'Digit next to the running number'), 'digit behind' => array('###1', 'Digit next to the running number')
        );
    }

    /**
     * @return array<string,array{string}>
     */
    public function provideValid(): array
    {
        return array(
            'one sign' => array('#'), 'nine signs' => array('#########'), 'text around' => array('DEU####GYM'), 'dash' => array('M-###'),
            'special characters' => array('A/B.#'), 'umlauts' => array('Ü-#'), 'longest' => array(str_repeat('M', 29) . '#'),
            'digit with a dash before' => array('2027-###')
        );
    }

    /**
     * @return array<string,array{string}>
     */
    public function provideInvalid(): array
    {
        return array(
            'empty' => array(''), 'no number' => array('M-'), 'two groups' => array('##-##'), 'too many digits' => array('##########'),
            'digit before' => array('2027###'), 'digit behind' => array('###1'), 'tag' => array('<b>#'), 'space' => array(' #'),
            'line break' => array("#\n"), 'too long' => array(str_repeat('M', 30) . '#')
        );
    }
}
