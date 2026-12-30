<?php
/**
 ***********************************************************************************************
 * Tests of the text before a direct debit
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\Mail\MailKind;
use AdmidioPlugin\Finance\Mail\MailText;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * All values are invented.
 */
final class MailTextTest extends TestCase
{
    private const TEXT = "Hallo,\n#fee# am #due_day#, #mandate_id#, #creditor_id#";

    public function testStoredTextIsReadAgain(): void
    {
        $text = MailText::fromText((new MailText('Betreff', self::TEXT))->toText());
        $this->assertSame(array('Betreff', self::TEXT), array($text->subject, $text->text));
        // a text as Mitgliedsbeitrag stores it
        $old = MailText::fromText("#subject# Abbuchung\r\n#content# Hallo,\r\n#fee# Euro von #iban#");
        $this->assertSame(array('Abbuchung', "Hallo,\n#fee# Euro von #iban#"), array($old->subject, $old->text));
        $this->assertSame(array(), $old->getUnknown(MailKind::Prenotification));
        $this->assertSame(array('', ''), array(MailText::fromText('x')->text, MailText::fromText('')->subject));
    }

    public function testPlaceholdersAreChecked(): void
    {
        $this->assertSame(array(), (new MailText('A', self::TEXT))->getMissing(MailKind::Prenotification));
        // the subject is not enough
        $this->assertSame(array('#fee#', '#mandate_id#'), (new MailText('#fee#', '#due_day# #creditor_id#'))->getMissing(MailKind::Prenotification));
        $this->assertSame(array('#phone#', '#bic#'), (new MailText('#phone#', '#bic# #phone# Platz #1 # x #fee#'))->getUnknown(MailKind::Prenotification));
    }

    public function testEachKindHasItsOwnPlaceholders(): void
    {
        $text = new MailText('A', '#fee# #pay_day# #creditor_iban# #due_day#');
        $this->assertSame(array(), $text->getMissing(MailKind::PaymentRequest));
        $this->assertSame(array('#due_day#'), $text->getUnknown(MailKind::PaymentRequest));
        $this->assertSame(array('#pay_day#', '#creditor_iban#'), $text->getUnknown(MailKind::Prenotification));
    }

    public function testValuesAreNotReplacedAgain(): void
    {
        $mail = (new MailText("An\n#user_first_name#", '#user_first_name# #fee#'))->fill(array('#user_first_name#' => "#fee#\r\nBcc: <x>", '#fee#' => '48,00'));
        $this->assertSame('An #fee# Bcc: x', $mail->subject);
        $this->assertSame("#fee#\r\nBcc: x 48,00", $mail->text);
    }
}
