<?php
/**
 ***********************************************************************************************
 * Remembers how far an organization is with the change from Mitgliedsbeitrag
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Migration;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use Admidio\Preferences\ValueObject\SettingsManager;
use AdmidioPlugin\Finance\OrganizationUse;
use AdmidioPlugin\Finance\Service\MigrationService;
use AdmidioPlugin\Finance\Service\OrganizationService;

/**
 * Stores the confirmed steps with the preferences of the organization. They are no settings of the plugin, and they
 * do not depend on the data of Mitgliedsbeitrag, which may delete its own data when it is removed.
 */
final class ProgressService
{
    /** Beginning of the names of the preferences. They are also listed in db_scripts/uninstall.sql. */
    private const PREFIX = 'finance_migration_';

    /** Pages that lead to a direct debit. A collection that already exists can still be completed or discarded. */
    public const LOCKED_MODES = array('collection_new', 'collection_save', 'collection_file', 'collection_notify');

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The organization.
     */
    public function __construct(private readonly Database $db, private readonly int $organizationId)
    {
    }

    /**
     * @return array<string,string> Returns the confirmed steps with their values. This is a day, or the year of the comparison.
     * @throws Exception
     */
    public function getStored(): array
    {
        $names = array_map(static fn (string $step): string => self::PREFIX . $step, Progress::STEPS);
        $statement = $this->db->queryPrepared('SELECT prf_name, prf_value FROM ' . TBL_PREFERENCES . ' WHERE prf_org_id = ? AND prf_name IN (' . Database::getQmForValues($names) . ')', array($this->organizationId, ...$names));
        $stored = array();
        foreach ($statement->fetchAll() as $row) {
            if ((string)$row['prf_value'] !== '') {
                $stored[substr((string)$row['prf_name'], strlen(self::PREFIX))] = (string)$row['prf_value'];
            }
        }

        return $stored;
    }

    /**
     * Remember that a step is done.
     * @param string $step One of Progress::STEPS.
     * @param string $value The day or the year.
     * @return void
     * @throws Exception
     */
    public function store(string $step, string $value): void
    {
        (new SettingsManager($this->db, $this->organizationId))->set(self::PREFIX . $step, $value);
    }

    /**
     * @return bool Returns true if there are data of Mitgliedsbeitrag or the change has begun and is not completed.
     * @throws Exception
     */
    public function isActive(): bool
    {
        $stored = $this->getStored();

        return !isset($stored[Progress::FINISH]) && ($stored !== array() || (new MigrationService($this->db, $this->organizationId))->getMembershipFee() !== null);
    }

    /**
     * Two plugins must neither collect the same fees nor assign member numbers side by side.
     * @return bool Returns true as long as Mitgliedsbeitrag is responsible for both.
     * @throws Exception
     */
    public function isLocked(): bool
    {
        return $this->isActive() && (!isset($this->getStored()[Progress::SWITCH]) || (new OldPlugin($this->db))->isEnabled(array($this->organizationId)));
    }

    /**
     * Find the organizations whose fees, families and numbers have not been taken over completely.
     * @return array<int,string> Returns their names by ID.
     * @throws Exception
     */
    public function getUnswitched(): array
    {
        return array_filter($this->getUnfinished(), fn (int $id): bool => !isset((new self($this->db, $id))->getStored()[Progress::SWITCH]), ARRAY_FILTER_USE_KEY);
    }

    /**
     * Find the organizations that have not completed the change.
     * @return array<int,string> Returns their names by ID.
     * @throws Exception
     */
    public function getUnfinished(): array
    {
        return array_filter($this->getOrganizations(), fn (int $id): bool => (new self($this->db, $id))->isActive(), ARRAY_FILTER_USE_KEY);
    }

    /**
     * Find the other organizations that still depend on Mitgliedsbeitrag. An organization with old data that neither
     * uses Mitgliedsbeitrag nor Finance any more does not count, because nobody could ever finish its change.
     * @return array<int,string> Returns their names by ID.
     * @throws Exception
     */
    public function getWaitingFor(): array
    {
        $old = new OldPlugin($this->db);
        $organizations = new OrganizationService($this->db);

        return array_filter($this->getUnfinished(), fn (int $id): bool => $id !== $this->organizationId && (
            $old->isEnabled(array($id))
            || (!isset((new self($this->db, $id))->getStored()[Progress::SWITCH]) && $organizations->getUse($id)[0] === OrganizationUse::Separate && $old->isFinanceEnabled($id))
        ), ARRAY_FILTER_USE_KEY);
    }

    /**
     * @return array<int,string> Returns the names of all organizations by ID.
     * @throws Exception
     */
    private function getOrganizations(): array
    {
        $names = array();
        foreach ($this->db->queryPrepared('SELECT org_id, org_longname FROM ' . TBL_ORGANIZATIONS . ' ORDER BY org_longname, org_id')->fetchAll() as $row) {
            $names[(int)$row['org_id']] = (string)$row['org_longname'];
        }

        return $names;
    }
}
