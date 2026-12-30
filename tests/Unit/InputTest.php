<?php
/**
 ***********************************************************************************************
 * Reading of amounts and compositions
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\Calculation\Composition;
use AdmidioPlugin\Finance\Calculation\Decimal;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * What a person types is either understood without doubt or refused.
 */
final class InputTest extends TestCase
{
    /**
     * @return array<int,array{string,float,2?:int}>
     */
    public static function validNumberProvider(): array
    {
        return array(
            array('48', 48.0), array(' 99,90 ', 99.9), array('99.9', 99.9), array('-20', -20.0), array('0', 0.0),
            array('1.234,50', 1234.5), array('1,234.50', 1234.5), array('0,1234', 0.1234, 4)
        );
    }

    /**
     * @dataProvider validNumberProvider
     */
    public function testValidNumber(string $text, float $expected, int $decimals = 2): void
    {
        $this->assertSame($expected, Decimal::parse($text, $decimals));
    }

    /**
     * @return array<int,array{string}>
     */
    public static function invalidNumberProvider(): array
    {
        return array(
            array(''), array('abc'), array('1.234'), array('1,234'), array('1.23.4'), array('12,345'), array('5 €'),
            array('1e3'), array('--5'), array('100000000'), array("5\n5"), array('12.34,5')
        );
    }

    /**
     * @dataProvider invalidNumberProvider
     */
    public function testInvalidNumber(string $text): void
    {
        $this->expectException(InvalidArgumentException::class);
        Decimal::parse($text);
    }

    public function testFormat(): void
    {
        $this->assertSame('1234,50', Decimal::format(1234.5, 'de-DE'));
        $this->assertSame('-20.00', Decimal::format(-20.0, 'en'));
        $this->assertSame('0,70', Decimal::format(0.7, 'de', 4));
        $this->assertSame('0,1234', Decimal::format(0.1234, 'de', 4));
        $this->assertSame('60', Decimal::format(60.0, 'de', 4, 0));
        $this->assertSame('66,5', Decimal::format(66.5, 'de', 4, 0));
    }

    public function testComposition(): void
    {
        $composition = Composition::parse("18-59: 2\r\n 0-17 : 1-3, 5 \n\n");

        $this->assertSame("18-59: 2\n0-17: 1-3, 5", $composition->toText());
        $this->assertTrue($composition->matches(array(45, 43, 15)));
        $this->assertFalse($composition->matches(array(45, 43)));
        $this->assertFalse($composition->matches(array(45, 43, 1, 2, 3, 4)));
        $this->assertNull(Composition::parse(" \n "));
    }

    /**
     * @return array<int,array{string}>
     */
    public static function invalidCompositionProvider(): array
    {
        return array(array('18-59'), array('59-18: 2'), array('18-59: two'), array('0-17: 3-1'), array('0-17: 1,,2'), array('0-999: 1'), array('0-17: 1,'));
    }

    /**
     * @dataProvider invalidCompositionProvider
     */
    public function testInvalidComposition(string $text): void
    {
        $this->expectException(InvalidArgumentException::class);
        Composition::parse($text);
    }
}
