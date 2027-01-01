<?php
/**
 ***********************************************************************************************
 * Finds out what is left of the plugin Mitgliedsbeitrag in the installation
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Migration;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Plugins\Plugin;
use Admidio\Infrastructure\Plugins\PluginRegistry;
use AdmidioPlugin\Finance\Extension;

/**
 * Version 7 is a plugin of Admidio 6. Of version 6 there is only a folder without a manifest, which Admidio 6 lists
 * but never runs.
 */
final class OldPlugin
{
    /** ID of version 7. */
    public const ID = 'membershipfee';

    /** Names of the folder in version 6 in lower case. */
    private const FOLDERS = array('membershipfee', 'mitgliedsbeitrag');

    /**
     * @param Database $db The database, normally the global $gDb.
     */
    public function __construct(private readonly Database $db)
    {
    }

    /**
     * @return bool Returns true if version 7 is installed, no matter whether it is enabled.
     * @throws Exception
     */
    public function isInstalled(): bool
    {
        return PluginRegistry::isInstalled(self::ID);
    }

    /**
     * @return bool Returns true if there is a folder of version 6 that the plugin manager can remove.
     * @throws Exception
     */
    public function isLegacy(): bool
    {
        return !$this->isInstalled() && array_filter(PluginRegistry::all(), static fn (Plugin $plugin, string $folder): bool => in_array(strtolower($folder), self::FOLDERS, true) && $plugin->errorCode === Plugin::ERROR_NO_MANIFEST, ARRAY_FILTER_USE_BOTH) !== array();
    }

    /**
     * @param array<int,int> $organizationIds IDs of organizations.
     * @return bool Returns true if version 7 is enabled in at least one of them.
     * @throws Exception
     */
    public function isEnabled(array $organizationIds): bool
    {
        return $this->isInstalled() && $this->isPluginEnabled(self::ID, $organizationIds);
    }

    /**
     * @param int $organizationId ID of an organization.
     * @return bool Returns true if Finance is enabled there.
     * @throws Exception
     */
    public function isFinanceEnabled(int $organizationId): bool
    {
        return $this->isPluginEnabled(Extension::PLUGIN_ID, array($organizationId));
    }

    /**
     * Mitgliedsbeitrag 7.0.0 keeps all of its data if Finance is installed, both when it is removed and on its own page
     * for the uninstallation. Older versions do not know Finance and delete accounts and mandates. The code is checked
     * and not the version number, because the last beta exists with and without this change.
     * @return bool Returns true if the installed version keeps its data for Finance.
     * @throws Exception
     */
    public function keepsData(): bool
    {
        $file = (PluginRegistry::get(self::ID)?->path ?? '') . '/src/Service/Installation.php';

        // the class can not be loaded while the plugin is disabled
        return is_file($file) && self::isProtected((string)file_get_contents($file));
    }

    /**
     * @param string $code The code that removes Mitgliedsbeitrag.
     * @return bool Returns true if the list of plugins that need the data contains Finance.
     */
    public static function isProtected(string $code): bool
    {
        return preg_match('/^\s*(?:(?:public|protected|private|final)\s+)*const\s+(?:array\s+)?DEPENDENT_PLUGINS\s*=\s*(?:array\s*\(|\[)([^)\]]*)[)\]]/m', $code, $match) === 1
            && preg_match('/[\'"]' . Extension::PLUGIN_ID . '[\'"]/', (string)preg_replace('~//.*$|#.*$|/\*.*?\*/~ms', '', $match[1])) === 1;
    }

    /**
     * @param string $id ID of a plugin.
     * @param array<int,int> $organizationIds IDs of organizations.
     * @return bool Returns true if the plugin is enabled in at least one of them.
     * @throws Exception
     */
    private function isPluginEnabled(string $id, array $organizationIds): bool
    {
        return $organizationIds !== array() && (int)$this->db->queryPrepared(
            'SELECT COUNT(*) FROM ' . TBL_PREFERENCES . ' WHERE prf_name = ? AND prf_value = \'1\' AND prf_org_id IN (' . Database::getQmForValues($organizationIds) . ')',
            array('plugin_' . Plugin::getSettingKey($id) . '_enabled', ...array_values($organizationIds))
        )->fetchColumn() > 0;
    }
}
