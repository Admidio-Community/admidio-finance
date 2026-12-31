<?php
/**
 ***********************************************************************************************
 * The order of the steps of the change from Mitgliedsbeitrag
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\Migration\MembershipFee;
use AdmidioPlugin\Finance\Migration\OldPlugin;
use AdmidioPlugin\Finance\Migration\Progress;
use AdmidioPlugin\Finance\Migration\SettingsTransfer;
use AdmidioPlugin\Finance\Migration\WizardNavigation;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * Nothing here needs a database.
 */
final class MigrationProgressTest extends TestCase
{
    private const DAY = '2026-12-30';

    public function testStepsFollowEachOther(): void
    {
        $stored = array();
        $state = static function () use (&$stored): Progress {
            return new Progress($stored, 1, 1);
        };
        foreach (array(Progress::PREPARE, Progress::SETTINGS, Progress::TARIFFS, Progress::COMPARE, Progress::SWITCH, Progress::FINISH) as $step) {
            $this->assertSame($step, $state()->getCurrent());
            $this->assertTrue($state()->canConfirm($step), $step);
            foreach (array_diff(Progress::STEPS, array($step)) as $other) {
                $this->assertFalse($state()->canConfirm($other), $step . ' before ' . $other);
            }
            $stored[$step] = self::DAY;
            $this->assertTrue($state()->isDone($step));
        }
        $this->assertNull($state()->getCurrent());
    }

    public function testPagesFollowEachOther(): void
    {
        $follow = static function (string $mode, bool $withPayments): array {
            $modes = array();
            while ($mode !== WizardNavigation::OVERVIEW) {
                $modes[] = $mode;
                $mode = WizardNavigation::getPlace($mode, $withPayments)['next'];
            }

            return $modes;
        };
        $this->assertSame(array('families', 'migration_tariffs'), $follow('families', true));
        $this->assertSame(array('preview', 'run', 'fees', 'paid'), $follow('preview', true));
        $this->assertSame(array('preview', 'run', 'fees'), $follow('preview', false));
        $this->assertNull(WizardNavigation::getPlace(WizardNavigation::OVERVIEW, true));
        $this->assertNull(WizardNavigation::getPlace('collections', true));

        // "back" is the way in the other direction, and nothing is deleted with "next"
        foreach (array('families', 'migration_tariffs', 'compare', 'preview', 'run', 'fees', 'paid', 'migration_role', 'migration_finish') as $mode) {
            $place = WizardNavigation::getPlace($mode, true);
            $this->assertContains($place['step'], Progress::STEPS);
            if ($place['back'] !== WizardNavigation::OVERVIEW && $mode !== 'migration_role') {
                $this->assertSame($mode, WizardNavigation::getPlace($place['back'], true)['next']);
            }
        }
        $this->assertSame('', WizardNavigation::getPlace('migration_finish', true)['next']);
    }

    public function testStepsWithoutContentAreDone(): void
    {
        $progress = new Progress(array(Progress::PREPARE => self::DAY), hasTariffs: false, hasOldFees: false, hasFees: false);
        $this->assertSame(Progress::SWITCH, $progress->getCurrent());
        // without previous fees there is nothing to store or to take over
        $this->assertTrue($progress->canConfirm(Progress::SWITCH));
        // a backup is always necessary
        $this->assertSame(Progress::PREPARE, (new Progress(array(), hasOldFees: false))->getCurrent());
    }

    public function testObstacles(): void
    {
        $before = array(Progress::PREPARE => self::DAY, Progress::SETTINGS => self::DAY);
        $this->assertFalse((new Progress($before, openTariffs: 1, hasTariffs: false))->canConfirm(Progress::TARIFFS));
        $before[Progress::TARIFFS] = self::DAY;
        foreach (array(1, null) as $differences) {
            $this->assertFalse((new Progress($before, openDifferences: $differences))->canConfirm(Progress::COMPARE));
        }
        $before[Progress::COMPARE] = '2026';
        $this->assertFalse((new Progress($before, hasFees: false))->canConfirm(Progress::SWITCH));
        $this->assertFalse((new Progress($before, openPayments: 1))->canConfirm(Progress::SWITCH));
        $this->assertFalse((new Progress($before, isOldEnabled: true))->canConfirm(Progress::SWITCH));
        // a disabled plugin is no obstacle, although it is still installed
        $this->assertTrue((new Progress($before, isOldPresent: true, openOrganizations: 1))->canConfirm(Progress::SWITCH));

        $after = array(Progress::SWITCH => self::DAY);
        $this->assertSame(Progress::FINISH, (new Progress($after, 5, 5, false, true, 5, false, 5, false, true))->getCurrent());
        $this->assertFalse((new Progress($after, isOldPresent: true))->canConfirm(Progress::FINISH));
        $this->assertFalse((new Progress($after, openOrganizations: 1))->canConfirm(Progress::FINISH));
        $this->assertTrue((new Progress($after))->canConfirm(Progress::FINISH));
        // somebody has enabled the old plugin again
        $this->assertSame(Progress::SWITCH, (new Progress($after, isOldEnabled: true))->getCurrent());
    }

    public function testFormatOfTheMemberNumbers(): void
    {
        $this->assertSame('#', (new MembershipFee(array()))->getNumberFormat());
        $this->assertSame('#', (new MembershipFee(array('membernumber__format' => '')))->getNumberFormat());
        $this->assertSame('M-####', (new MembershipFee(array('membernumber__format' => 'M-####')))->getNumberFormat());

        $this->assertSame('', SettingsTransfer::checkFormat('#', array()));
        $this->assertSame('', SettingsTransfer::checkFormat('#', array('0007', '12')));
        $this->assertSame('', SettingsTransfer::checkFormat('M-####', array('M-0012')));
        $this->assertSame(SettingsTransfer::RESTART, SettingsTransfer::checkFormat('#', array('M-0012')));
        foreach (array('ohne', '#-#', '1#') as $format) {
            $this->assertSame(SettingsTransfer::UNCLEAR, SettingsTransfer::checkFormat($format, array()), $format);
        }
    }

    public function testOnlyAVersionThatKnowsFinanceKeepsTheAccounts(): void
    {
        foreach (array(
            "    public const DEPENDENT_PLUGINS = array('other', 'finance');",
            "    private const DEPENDENT_PLUGINS = [\n        'finance',\n    ];",
            "    final public const array DEPENDENT_PLUGINS = array(\"finance\");"
        ) as $code) {
            $this->assertTrue(OldPlugin::isProtected($code), $code);
        }
        foreach (array(
            '',
            "    public const DEPENDENT_PLUGINS = array('other');\n    public const NAMES = array('finance');",
            "    public const DEPENDENT_PLUGINS = array('finance-other');",
            "    // public const DEPENDENT_PLUGINS = array('finance');",
            "    public const DEPENDENT_PLUGINS = array(\n        // 'finance'\n        'other'\n    );"
        ) as $code) {
            $this->assertFalse(OldPlugin::isProtected($code), $code);
        }
    }

    public function testOnlyAdministratorsAndNoCollectionBeforeTheSwitch(): void
    {
        $code = str_replace("\r\n", "\n", file_get_contents(dirname(__DIR__, 2) . '/modules/index.php'));
        $this->assertMatchesRegularExpression('/if \(\(str_starts_with\(\$getMode, \'migration\'\) \|\| in_array\([^\n]+ && !\$gCurrentUser->isAdministrator\(\)\) \{\n\s+throw new Exception\(\'SYS_NO_RIGHTS\'\);/', $code);
        $lock = strpos($code, 'if ($isLocked && in_array($getMode, ProgressService::LOCKED_MODES, true)) {');
        $this->assertNotFalse($lock);
        $this->assertLessThan(strpos($code, 'switch ($getMode)'), $lock);
    }
}
