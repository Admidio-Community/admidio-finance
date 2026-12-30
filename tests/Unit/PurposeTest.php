<?php
/**
 ***********************************************************************************************
 * Tests of the purpose of a direct debit
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\DirectDebit\Purpose;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * The text of the fee comes first, then the names.
 */
final class PurposeTest extends TestCase
{
    public function testNamesFollowTheText(): void
    {
        $this->assertSame('Beitrag 2026', Purpose::create('Beitrag 2026'));
        $this->assertSame('Beitrag 2026 Anna Muster, Joerg Muster', Purpose::create('Beitrag 2026', array(array('Anna', 'Muster'), array('', ''), array('Jörg', 'Muster'))));
        $this->assertSame('Anna Muster', Purpose::create('', array(array('Anna', 'Muster'))));
    }

    public function testShortensTheNamesButNeverTheText(): void
    {
        $people = array_fill(0, 8, array('Maximiliane', 'Mustermann-Beispiel'));
        $purpose = Purpose::create('Beitrag 2026', $people);
        $this->assertSame('Beitrag 2026 ' . implode(', ', array_fill(0, 8, 'Maximiliane')), $purpose);

        $purpose = Purpose::create('Beitrag 2026', array_fill(0, 20, array('Maximiliane', 'Muster')));
        $this->assertLessThanOrEqual(140, strlen($purpose));
        $this->assertStringEndsWith(', Maximiliane', $purpose);

        $text = str_repeat('A', 140);
        $this->assertSame($text, Purpose::create($text . 'B', $people));
    }
}
