<?php
/**
 ***********************************************************************************************
 * Texts in the forms
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The core prints the values of a form as they are.
 */
final class FormTest extends TestCase
{
    public function testStoredTextsAreEncoded(): void
    {
        $count = 0;
        foreach (glob(dirname(__DIR__, 2) . '/src/Presenter/*.php') as $file) {
            foreach (file($file) as $number => $line) {
                if (preg_match('/->add(Input|MultilineTextInput)\(.*->(name|short|text|number|main[A-Z]\w+|partner|purpose|noReceipt|reason|note|bic|bank|holder|reference)\b/', $line) === 1) {
                    ++$count;
                    $this->assertStringContainsString('SecurityUtils::encodeHTML(', $line, basename($file) . ':' . ($number + 1));
                }
            }
        }
        $this->assertGreaterThan(15, $count);
    }
}
