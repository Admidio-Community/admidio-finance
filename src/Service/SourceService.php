<?php
/**
 ***********************************************************************************************
 * Where families and the date of accession come from
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Language;
use Admidio\Users\Entity\UserRelationType;

/**
 * Manages two preferences whose choices depend on the installation: the relationship type that leads to
 * the main member and the profile field with the date of accession. Both are stored as UUID.
 */
final class SourceService
{
    /** Choice of the form that creates the relationship type or the profile field. */
    public const CREATE = 'create';

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The organization whose preferences are managed.
     */
    public function __construct(private readonly Database $db, private readonly int $organizationId)
    {
    }

    /**
     * Read the relationship types with a direction. Only they can tell who pays for whom.
     * @return array<string,string> Returns the translated names by UUID.
     * @throws Exception
     */
    public function getRelationTypes(): array
    {
        $statement = $this->db->queryPrepared(
            'SELECT urt.urt_uuid, urt.urt_name, inverse.urt_name AS inverse_name
               FROM ' . TBL_USER_RELATION_TYPES . ' AS urt
         INNER JOIN ' . TBL_USER_RELATION_TYPES . ' AS inverse ON inverse.urt_id = urt.urt_id_inverse
              WHERE urt.urt_id_inverse <> urt.urt_id
           ORDER BY urt.urt_name'
        );

        $types = array();
        while ($row = $statement->fetch()) {
            $types[(string)$row['urt_uuid']] = Language::translateIfTranslationStrId((string)$row['urt_name'])
                . ' (↔ ' . Language::translateIfTranslationStrId((string)$row['inverse_name']) . ')';
        }

        return $types;
    }

    /**
     * Read the profile fields that may contain the date of accession. Fields of payments and mandates are left
     * out, unless one of them has been selected before.
     * @return array<string,string> Returns the translated names by UUID.
     * @throws Exception
     */
    public function getDateFields(): array
    {
        global $gSettingsManager;

        $selected = $gSettingsManager->has('finance_entry_field') ? $gSettingsManager->getString('finance_entry_field') : '';
        $statement = $this->db->queryPrepared(
            'SELECT usf_uuid, usf_name
               FROM ' . TBL_USER_FIELDS . '
         INNER JOIN ' . TBL_CATEGORIES . ' ON cat_id = usf_cat_id
              WHERE usf_type = \'DATE\'
                AND (usf_name_intern NOT IN (\'BIRTHDAY\', ?, ?, ?) OR usf_uuid = ?)
                AND (cat_org_id = ? OR cat_org_id IS NULL)
           ORDER BY usf_name',
            array('MANDATEDATE' . $this->organizationId, 'DUEDATE' . $this->organizationId, 'PAID' . $this->organizationId, $selected, $this->organizationId)
        );

        $fields = array();
        while ($row = $statement->fetch()) {
            $fields[(string)$row['usf_uuid']] = Language::translateIfTranslationStrId((string)$row['usf_name']);
        }

        return $fields;
    }

    /**
     * @param string $uuid UUID of the profile field from the preferences.
     * @return string|null Returns the internal name of this field, null if none is selected.
     * @throws Exception
     */
    public function getEntryField(string $uuid): ?string
    {
        if ($uuid === '') {
            return null;
        }
        $name = $this->db->queryPrepared('SELECT usf_name_intern FROM ' . TBL_USER_FIELDS . ' WHERE usf_uuid = ?', array($uuid))->fetchColumn();

        return $name === false ? null : (string)$name;
    }

    /**
     * Save both preferences.
     * @param array<string,mixed> $values The values that FormPresenter::validate() returned.
     * @return void
     * @throws Exception if a choice is not available
     */
    public function save(array $values): void
    {
        global $gProfileFields, $gSettingsManager;

        $type = (string)($values['finance_payer_relation_type'] ?? '');
        $field = (string)($values['finance_entry_field'] ?? '');
        if (($type !== '' && $type !== self::CREATE && !isset($this->getRelationTypes()[$type]))
            || ($field !== '' && $field !== self::CREATE && !isset($this->getDateFields()[$field]))) {
            throw new Exception('PLG_FINANCE_INVALID_SELECTION');
        }

        $this->db->startTransaction();
        if ($type === self::CREATE) {
            $type = $this->createRelationType();
        }
        if ($field === self::CREATE) {
            $field = $this->createEntryField();
        }
        $gSettingsManager->set('finance_payer_relation_type', $type);
        $gSettingsManager->set('finance_entry_field', $field);
        $this->db->endTransaction();
        if (($values['finance_entry_field'] ?? '') === self::CREATE) {
            $gProfileFields->readProfileFields($this->organizationId);
        }
    }

    /**
     * The relationship type can be created as long as both names are free, also if another type is selected.
     * @return bool Returns true if there is no type with one of the names.
     * @throws Exception
     */
    public function canCreateRelationType(): bool
    {
        return (int)$this->db->queryPrepared('SELECT COUNT(*) FROM ' . TBL_USER_RELATION_TYPES . ' WHERE urt_name IN (?, ?)', self::getNewTypeNames())->fetchColumn() === 0;
    }

    /**
     * The profile field can be created as long as there is none for this purpose and none with the same name.
     * @return bool Returns true if the field can be created.
     * @throws Exception
     */
    public function canCreateEntryField(): bool
    {
        global $gL10n;

        return !in_array($gL10n->get('PLG_FINANCE_SOURCE_ENTRY'), $this->getDateFields(), true)
            && (int)$this->db->queryPrepared('SELECT COUNT(*) FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = ?', array($this->getEntryFieldName()))->fetchColumn() === 0;
    }

    /**
     * @return string Returns the internal name of the profile field, which Mitgliedsbeitrag uses as well.
     */
    private function getEntryFieldName(): string
    {
        return 'ACCESSION' . $this->organizationId;
    }

    /**
     * Create the profile field for the date of accession in the category of the member number.
     * @return string Returns the UUID of the field.
     * @throws Exception if there is already such a field
     */
    private function createEntryField(): string
    {
        global $gL10n;

        if (!$this->canCreateEntryField()) {
            throw new Exception('PLG_FINANCE_INVALID_SELECTION');
        }
        $fields = new ProfileFieldService($this->db, $this->organizationId);
        $categoryId = $fields->getCategory('MEMBERSHIP' . $this->organizationId, $gL10n->get('PLG_FINANCE_FIELDS_MEMBERSHIP'), true);
        $fields->create($categoryId, $this->getEntryFieldName(), $gL10n->get('PLG_FINANCE_SOURCE_ENTRY'), 'DATE', true);

        return (string)$this->db->queryPrepared('SELECT usf_uuid FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = ?', array($this->getEntryFieldName()))->fetchColumn();
    }

    /**
     * @return array{string,string} Returns the names of the new relationship type and its counterpart.
     */
    private static function getNewTypeNames(): array
    {
        global $gL10n;

        return array($gL10n->get('PLG_FINANCE_RELATION_PAYER'), $gL10n->get('PLG_FINANCE_RELATION_PAID_FOR'));
    }

    /**
     * Create the relationship type for main members with its counterpart. It gives nobody the right to
     * edit the profile of somebody else.
     * @return string Returns the UUID of the type.
     * @throws Exception if there is already a type with one of the names
     */
    private function createRelationType(): string
    {
        $names = self::getNewTypeNames();
        if (!$this->canCreateRelationType()) {
            throw new Exception('PLG_FINANCE_RELATION_EXISTS', array($names[0]));
        }

        $types = array();
        foreach ($names as $name) {
            $type = new UserRelationType($this->db);
            foreach (array('urt_name', 'urt_name_male', 'urt_name_female') as $column) {
                $type->setValue($column, $name);
            }
            $type->setValue('urt_edit_user', 0);
            $type->save();
            $types[] = $type;
        }
        foreach ($types as $index => $type) {
            $type->setValue('urt_id_inverse', (int)$types[1 - $index]->getValue('urt_id'));
            $type->save();
        }

        return (string)$types[0]->getValue('urt_uuid');
    }
}
