<?php
/**
 ***********************************************************************************************
 * Manifest and languages
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use Admidio\Infrastructure\Plugins\Plugin;
use Admidio\Tests\Unit\Plugins\Support\PluginTestCase;
use AdmidioPlugin\Finance\Calculation\Options;

require_once dirname(__DIR__) . '/autoload.php';

/**
 * Admidio accepts the manifest, and every text exists in every language.
 */
final class ManifestTest extends PluginTestCase
{
    /**
     * @return array<string,string> Language key => text
     */
    private function strings(string $language): array
    {
        $xml = simplexml_load_file(dirname(__DIR__, 2) . '/languages/' . $language . '.xml');
        $this->assertNotFalse($xml);
        $strings = array();
        foreach ($xml->string as $string) {
            $this->assertArrayNotHasKey((string)$string['name'], $strings);
            $strings[(string)$string['name']] = (string)$string;
        }

        return $strings;
    }

    public function testManifestIsValid(): void
    {
        $plugin = Plugin::read(dirname(__DIR__, 2));

        $this->assertNull($plugin->error);
        $this->assertTrue($plugin->isValid());
        $this->assertSame('finance', $plugin->id);
    }

    public function testDefaultsAreValidRules(): void
    {
        $options = Options::fromSettings(2026, array_column(
            array_map(null, array_keys(Plugin::read(dirname(__DIR__, 2))->settings), array_column(Plugin::read(dirname(__DIR__, 2))->settings, 'default')),
            1,
            0
        ));

        $this->assertSame('2026-12-31', $options->ageDate()->format('Y-m-d'));
        $this->assertSame(0.0, $options->minimum);
        $this->assertNull($options->maximum);
    }

    public function testLanguagesHaveTheSameKeysAndPlaceholders(): void
    {
        $placeholders = static function (string $text): array {
            preg_match_all('/#VAR\d(?:_BOLD)?#/', $text, $matches);
            sort($matches[0]);
            return $matches[0];
        };
        $english = $this->strings('en');

        foreach (array('de', 'de-DE') as $language) {
            $strings = $this->strings($language);
            $this->assertSame(array_keys($english), array_keys($strings));
            foreach ($strings as $key => $text) {
                $this->assertNotSame('', $text, $key);
                $this->assertSame($placeholders($english[$key]), $placeholders($text), $key);
            }
        }
    }

    /**
     * Every key in the code has a text, and no text is left over.
     */
    public function testUsedKeysExist(): void
    {
        $directory = dirname(__DIR__, 2);
        $used = array();
        foreach (array_merge(
            array($directory . '/plugin.json'),
            glob($directory . '/{modules,templates,src,src/*}/*.{php,tpl}', GLOB_BRACE)
        ) as $file) {
            preg_match_all('/PLG_FINANCE_[A-Z_]*[A-Z]\b/', (string)file_get_contents($file), $matches);
            array_push($used, ...$matches[0]);
        }
        // these keys are put together in TariffPresenter::getTypes()
        array_push($used, 'PLG_FINANCE_TYPE_FIXED', 'PLG_FINANCE_TYPE_PERCENT', 'PLG_FINANCE_TYPE_FIELD', 'PLG_FINANCE_TYPE_TIERS');
        // these keys are put together from the constants and messages of Account and the fields of AccountService
        foreach (array(
            'AMEND_DATE', 'AMEND_INCOMPLETE', 'AMEND_SAME', 'BIC_INVALID', 'BIC_MISSING', 'DATE_INVALID', 'DATE_MISSING', 'IBAN_INVALID',
            'IBAN_MISSING', 'IBAN_NOT_SEPA', 'REFERENCE_INVALID', 'REFERENCE_MISSING', 'RENEW_REFERENCE'
        ) as $key) {
            $used[] = 'PLG_FINANCE_ACCOUNT_' . $key;
        }
        foreach (array('BANK', 'BIC', 'DEBTOR', 'IBAN', 'MANDATEDATE', 'MANDATEID', 'ORIG_DEBTOR_AGENT', 'ORIG_IBAN', 'ORIG_MANDATEID') as $key) {
            $used[] = 'PLG_FINANCE_FIELD_' . $key;
        }
        foreach (array_diff(array_merge(...array_map(static fn (\AdmidioPlugin\Finance\Mail\MailKind $kind): array => array_merge($kind->getRequired(), $kind->getOptional()), \AdmidioPlugin\Finance\Mail\MailKind::cases())), array('#iban#')) as $placeholder) {
            $used[] = 'PLG_FINANCE_PLACEHOLDER_' . strtoupper(trim($placeholder, '#'));
        }
        // AdmissionPresenter adds the constants of Newcomer
        array_push($used, 'PLG_FINANCE_NEW_MISSING_BIRTHDAY', 'PLG_FINANCE_NEW_MISSING_ENTRY', 'PLG_FINANCE_NEW_MISSING_NUMBER', 'PLG_FINANCE_NEW_MISSING_PAYER', 'PLG_FINANCE_NEW_MISSING_ACCOUNT', 'PLG_FINANCE_NEW_MISSING_ADDRESS', 'PLG_FINANCE_NEW_MISSING_EMAIL', 'PLG_FINANCE_NEW_MISSING_FIELD');
        // BillingPresenter adds "_DESC" to these keys
        array_push($used, 'PLG_FINANCE_EXPORT_PAYMENTS_DESC', 'PLG_FINANCE_EXPORT_RECEIVED_DESC');
        $used = array_values(array_unique($used));
        sort($used);
        $existing = array_keys($this->strings('en'));
        sort($existing);

        $this->assertSame($existing, $used);
    }

    /**
     * Admidio ignores every step after "stop", without a message.
     */
    public function testUpdatesEndWithStopAndCreateEveryTable(): void
    {
        $directory = dirname(__DIR__, 2) . '/db_scripts/';
        $updates = '';
        foreach (glob($directory . 'update_*.xml') as $file) {
            $steps = array();
            foreach (simplexml_load_file($file)->step as $step) {
                $steps[] = trim((string)$step);
            }
            $this->assertSame('stop', end($steps), $file);
            $this->assertCount(1, array_keys($steps, 'stop', true), $file);
            $updates .= implode("\n", $steps);
        }

        preg_match_all('/CREATE TABLE IF NOT EXISTS (\S+)/', file_get_contents($directory . 'install.sql'), $tables);
        foreach (array_diff($tables[1], array('%PREFIX%_finance_tariffs')) as $table) {
            $this->assertStringContainsString('CREATE TABLE ' . $table, $updates);
        }
    }
}
