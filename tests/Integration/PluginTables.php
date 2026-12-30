<?php
/**
 ***********************************************************************************************
 * Creates the tables of the plugin for a test class
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Integration;

use Admidio\Infrastructure\Database;

/**
 * For test classes that need the tables of the plugin.
 */
trait PluginTables
{
    /**
     * The tables are created outside of the transaction of a test, because MariaDB ends a
     * transaction with every CREATE TABLE.
     */
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::runScript('uninstall.sql');
        // a second run has to be harmless, an interrupted installation is repeated
        self::runScript('install.sql');
        self::runScript('install.sql');
        self::$gDb->initializeTableColumnProperties();
    }

    public static function tearDownAfterClass(): void
    {
        self::runScript('uninstall.sql');
        parent::tearDownAfterClass();
    }

    private static function runScript(string $name): void
    {
        foreach (Database::getSqlStatementsFromSqlFile(dirname(__DIR__, 2) . '/db_scripts/' . $name) as $statement) {
            self::$gDb->query(Database::prepareSqlAdmidioParameters($statement));
        }
    }
}
