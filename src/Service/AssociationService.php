<?php
/**
 ***********************************************************************************************
 * Associations and their levels
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Entity\Entity;
use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\Association\Association;
use AdmidioPlugin\Finance\Association\Level;
use AdmidioPlugin\Finance\Calculation\Decimal;
use InvalidArgumentException;

/**
 * The associations of one organization. Those of other organizations can neither be read nor changed.
 */
final class AssociationService
{
    public const TABLE = TABLE_PREFIX . '_finance_associations';
    public const TABLE_LEVELS = TABLE_PREFIX . '_finance_association_levels';
    public const TABLE_MEMBERS = TABLE_PREFIX . '_finance_association_members';

    /** @var array<int,Association>|null */
    private ?array $associations = null;

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The organization whose associations are managed.
     */
    public function __construct(private readonly Database $db, public readonly int $organizationId)
    {
    }

    /**
     * Read all associations with their levels.
     * @return array<int,Association> Returns the associations by ID in alphabetical order. The levels have the order in which they were created.
     * @throws Exception
     */
    public function getAll(): array
    {
        if ($this->associations !== null) {
            return $this->associations;
        }

        $number = static fn (mixed $value): ?int => (string)$value === '' ? null : (int)$value;
        $levels = array();
        $statement = $this->db->queryPrepared('SELECT fal.* FROM ' . self::TABLE_LEVELS . ' AS fal INNER JOIN ' . self::TABLE . ' ON fas_id = fal_fas_id WHERE fas_org_id = ? ORDER BY fal_id', array($this->organizationId));
        while ($row = $statement->fetch()) {
            $levels[(int)$row['fal_fas_id']][(int)$row['fal_id']] = new Level(
                (int)$row['fal_id'],
                (string)$row['fal_uuid'],
                (string)$row['fal_name'],
                (string)$row['fal_amount'] === '' ? null : (float)$row['fal_amount'],
                (string)$row['fal_text'],
                $number($row['fal_age_from']),
                $number($row['fal_age_to']),
                (bool)$row['fal_is_main_required'],
                (bool)$row['fal_is_proof_required'],
                (bool)$row['fal_is_offered']
            );
        }

        $this->associations = array();
        $statement = $this->db->queryPrepared('SELECT * FROM ' . self::TABLE . ' WHERE fas_org_id = ? ORDER BY fas_name, fas_id', array($this->organizationId));
        while ($row = $statement->fetch()) {
            $id = (int)$row['fas_id'];
            $this->associations[$id] = new Association(
                $id,
                (string)$row['fas_uuid'],
                (string)$row['fas_name'],
                (string)$row['fas_short'],
                (bool)$row['fas_is_collected'],
                (string)$row['fas_text'],
                (string)$row['fas_fields'] === '' ? array() : explode(',', (string)$row['fas_fields']),
                $levels[$id] ?? array(),
                (int)$row['fas_period'],
                (int)$row['fas_fcb_id']
            );
        }

        return $this->associations;
    }

    /**
     * @param string $uuid UUID of an association.
     * @return Association Returns the association.
     * @throws Exception if it does not exist in this organization
     */
    public function get(string $uuid): Association
    {
        foreach ($this->getAll() as $association) {
            if ($association->uuid === $uuid) {
                return $association;
            }
        }

        throw new Exception('PLG_FINANCE_ASSOCIATION_GONE');
    }

    /**
     * @param string $uuid UUID of a level.
     * @return array{Association,Level} Returns the level and its association.
     * @throws Exception if it does not exist in this organization
     */
    public function getLevel(string $uuid): array
    {
        foreach ($this->getAll() as $association) {
            foreach ($association->levels as $level) {
                if ($level->uuid === $uuid) {
                    return array($association, $level);
                }
            }
        }

        throw new Exception('PLG_FINANCE_ASSOCIATION_GONE');
    }

    /**
     * Create or change an association.
     * @param string $uuid UUID of the association, empty for a new one.
     * @param array<string,mixed> $values The values name, short, collected, period, text and fields.
     * @return void
     * @throws Exception if a value is wrong
     */
    public function save(string $uuid, array $values): void
    {
        $id = $uuid === '' ? 0 : $this->get($uuid)->id;
        $name = self::text($values, 'name', 100, 'SYS_NAME');
        if ($name === '') {
            throw self::error('SYS_FIELD_EMPTY', 'SYS_NAME');
        }
        foreach ($this->getAll() as $other) {
            if ($other->id !== $id && mb_strtolower($other->name) === mb_strtolower($name)) {
                throw new Exception('PLG_FINANCE_ASSOCIATION_EXISTS');
            }
        }
        $allowed = array(Association::FIELD_BEGIN, Association::FIELD_MEMBERNUMBER, ...Association::PROFILE_FIELDS);
        $record = new Entity($this->db, self::TABLE, 'fas', $id);
        $record->setValue('fas_name', $name);
        $record->setValue('fas_short', self::text($values, 'short', 20, 'PLG_FINANCE_ASSOCIATION_SHORT'));
        $record->setValue('fas_is_collected', !empty($values['collected']) ? 1 : 0);
        $record->setValue('fas_period', (int)($values['period'] ?? 0) === Association::PERIOD_MONTH ? Association::PERIOD_MONTH : Association::PERIOD_YEAR);
        $record->setValue('fas_text', self::text($values, 'text', 500, 'PLG_FINANCE_ASSOCIATION_TEXT'));
        $record->setValue('fas_fields', implode(',', array_values(array_intersect($allowed, (array)($values['fields'] ?? array())))));
        if ($id === 0) {
            $record->setValue('fas_org_id', $this->organizationId);
        }
        $record->save();
        $this->associations = null;
    }

    /**
     * @param int $id ID of an association of this organization.
     * @param int $labelId ID of the category in the cash book for its share.
     * @return void
     * @throws Exception
     */
    public function saveLabel(int $id, int $labelId): void
    {
        $this->db->queryPrepared('UPDATE ' . self::TABLE . ' SET fas_fcb_id = ? WHERE fas_id = ? AND fas_org_id = ?', array($labelId, $id, $this->organizationId));
        $this->associations = null;
    }

    /**
     * Create or change a level.
     * @param Association $association The association of the level.
     * @param string $uuid UUID of the level, empty for a new one.
     * @param array<string,mixed> $values The values name, amount, text, age_from, age_to, main, proof and offered.
     * @return void
     * @throws Exception if a value is wrong
     */
    public function saveLevel(Association $association, string $uuid, array $values): void
    {
        $id = 0;
        if ($uuid !== '') {
            [$owner, $level] = $this->getLevel($uuid);
            if ($owner->id !== $association->id) {
                throw new Exception('PLG_FINANCE_ASSOCIATION_GONE');
            }
            $id = $level->id;
        }
        $name = self::text($values, 'name', 100, 'PLG_FINANCE_LEVEL');
        if ($name === '') {
            throw self::error('SYS_FIELD_EMPTY', 'PLG_FINANCE_LEVEL');
        }
        foreach ($association->levels as $other) {
            if ($other->id !== $id && mb_strtolower($other->name) === mb_strtolower($name)) {
                throw new Exception('PLG_FINANCE_LEVEL_EXISTS');
            }
        }
        $amount = trim((string)($values['amount'] ?? ''));
        if ($amount !== '') {
            try {
                $amount = Decimal::parse($amount);
            } catch (InvalidArgumentException) {
                throw self::error('PLG_FINANCE_INVALID_AMOUNT', 'PLG_FINANCE_LEVEL_AMOUNT');
            }
            if ($amount < 0) {
                throw self::error('PLG_FINANCE_INVALID_AMOUNT', 'PLG_FINANCE_LEVEL_AMOUNT');
            }
        }
        $ages = array();
        foreach (array('age_from' => 'PLG_FINANCE_AGE_FROM', 'age_to' => 'PLG_FINANCE_AGE_TO') as $key => $label) {
            $ages[$key] = trim((string)($values[$key] ?? ''));
            if ($ages[$key] !== '' && (!ctype_digit($ages[$key]) || (int)$ages[$key] > 150)) {
                throw self::error('SYS_FIELD_INVALID_INPUT', $label);
            }
        }
        if ($ages['age_from'] !== '' && $ages['age_to'] !== '' && (int)$ages['age_from'] > (int)$ages['age_to']) {
            throw self::error('SYS_FIELD_INVALID_INPUT', 'PLG_FINANCE_AGE_TO');
        }

        $record = new Entity($this->db, self::TABLE_LEVELS, 'fal', $id);
        $record->setValue('fal_name', $name);
        $record->setValue('fal_amount', $amount === '' ? null : number_format((float)$amount, 2, '.', ''));
        $record->setValue('fal_text', self::text($values, 'text', 250, 'PLG_FINANCE_LEVEL_TEXT'));
        $record->setValue('fal_age_from', $ages['age_from'] === '' ? null : (int)$ages['age_from']);
        $record->setValue('fal_age_to', $ages['age_to'] === '' ? null : (int)$ages['age_to']);
        foreach (array('main' => 'fal_is_main_required', 'proof' => 'fal_is_proof_required', 'offered' => 'fal_is_offered') as $key => $column) {
            $record->setValue($column, !empty($values[$key]) ? 1 : 0);
        }
        if ($id === 0) {
            $record->setValue('fal_fas_id', $association->id);
        }
        $record->save();
        $this->associations = null;
    }

    /**
     * Delete an association that nobody belongs to, with its levels.
     * @param string $uuid UUID of the association.
     * @return void
     * @throws Exception if somebody belongs to it
     */
    public function delete(string $uuid): void
    {
        $association = $this->get($uuid);
        $this->requireUnused('fam_fas_id', $association->id);
        (new Entity($this->db, self::TABLE, 'fas', $association->id))->delete();
        $this->associations = null;
    }

    /**
     * Delete a level that nobody has.
     * @param string $uuid UUID of the level.
     * @return void
     * @throws Exception if somebody has it
     */
    public function deleteLevel(string $uuid): void
    {
        $level = $this->getLevel($uuid)[1];
        $this->requireUnused('fam_fal_id', $level->id);
        (new Entity($this->db, self::TABLE_LEVELS, 'fal', $level->id))->delete();
        $this->associations = null;
    }

    /**
     * @param string $column Column of the table with the memberships.
     * @param int $id The value to look for.
     * @return void
     * @throws Exception if there is a membership, also an ended one, because its fees and reports refer to it
     */
    private function requireUnused(string $column, int $id): void
    {
        $count = (int)$this->db->queryPrepared('SELECT COUNT(*) FROM ' . self::TABLE_MEMBERS . ' WHERE ' . $column . ' = ?', array($id))->fetchColumn();
        if ($count > 0) {
            throw new Exception('PLG_FINANCE_ASSOCIATION_IN_USE', array((string)$count));
        }
    }

    /**
     * Read a text of a form.
     * @param array<string,mixed> $values The values of the form.
     * @param string $key Name of the value.
     * @param int $length Longest text.
     * @param string $label ID of the text that names the value.
     * @return string Returns the text without spaces around it.
     * @throws Exception if the text is too long
     */
    public static function text(array $values, string $key, int $length, string $label): string
    {
        $text = is_scalar($values[$key] ?? '') ? trim((string)($values[$key] ?? '')) : '';
        if (mb_strlen($text) > $length) {
            throw self::error('SYS_FIELD_INVALID_INPUT', $label);
        }

        return $text;
    }

    /**
     * @param string $id ID of the message.
     * @param string $label ID of the text that names the value.
     * @return Exception Returns the error.
     */
    private static function error(string $id, string $label): Exception
    {
        global $gL10n;

        return new Exception($id, array($gL10n->get($label, array($gL10n->get('PLG_FINANCE_ASSOCIATION')))));
    }
}
