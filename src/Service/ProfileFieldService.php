<?php
/**
 ***********************************************************************************************
 * Profile fields that the plugin shares with Mitgliedsbeitrag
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
use Admidio\Users\Entity\User;

/**
 * Creates profile fields and loads the people whose fields are changed. The fields stay when the plugin is removed.
 */
final class ProfileFieldService
{
    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The current organization.
     */
    public function __construct(private readonly Database $db, private readonly int $organizationId)
    {
    }

    /**
     * Create a profile field at the end of its category. Only people who may edit a profile can see it.
     * @param int $categoryId ID of the category, see getCategory().
     * @param string $internalName Internal name of the field.
     * @param string $name Name of the field.
     * @param string $type Type of the field, e.g. "TEXT" or "DATE".
     * @param bool $isDisabled True if members may not change their own value.
     * @return void
     * @throws Exception
     */
    public function create(int $categoryId, string $internalName, string $name, string $type, bool $isDisabled): void
    {
        $field = new Entity($this->db, TBL_USER_FIELDS, 'usf');
        $field->setValue('usf_cat_id', $categoryId);
        $field->setValue('usf_type', $type);
        $field->setValue('usf_name_intern', $internalName);
        $field->setValue('usf_name', $name);
        $field->setValue('usf_hidden', 1);
        $field->setValue('usf_disabled', $isDisabled ? 1 : 0);
        $field->setValue('usf_sequence', 1 + (int)$this->db->queryPrepared('SELECT MAX(usf_sequence) FROM ' . TBL_USER_FIELDS . ' WHERE usf_cat_id = ?', array($categoryId))->fetchColumn());
        $field->save();
    }

    /**
     * Find or create a category of profile fields.
     * @param string $internalName Internal name of the category.
     * @param string $name Name of a new category.
     * @param bool $perOrganization True if the category belongs to the current organization only.
     * @return int Returns the ID of the category.
     * @throws Exception
     */
    public function getCategory(string $internalName, string $name, bool $perOrganization): int
    {
        $id = $this->db->queryPrepared('SELECT cat_id FROM ' . TBL_CATEGORIES . ' WHERE cat_type = \'USF\' AND cat_name_intern = ?', array($internalName))->fetchColumn();
        if ($id !== false) {
            return (int)$id;
        }

        $category = new Entity($this->db, TBL_CATEGORIES, 'cat');
        if ($perOrganization) {
            $category->setValue('cat_org_id', $this->organizationId);
        }
        $category->setValue('cat_type', 'USF');
        $category->setValue('cat_name_intern', $internalName);
        $category->setValue('cat_name', $name);
        $category->setValue('cat_sequence', 1 + (int)$this->db->queryPrepared('SELECT MAX(cat_sequence) FROM ' . TBL_CATEGORIES . ' WHERE cat_type = \'USF\'')->fetchColumn());
        $category->save();

        return (int)$category->getValue('cat_id');
    }

    /**
     * Load a person to change fields of this plugin. The caller has to check the rights, and may only change
     * these fields, because the object does not check whether the current user may edit the profile.
     * @param int $userId ID of a person.
     * @return User Returns the person with the profile fields.
     * @throws Exception
     */
    public function loadUser(int $userId): User
    {
        global $gProfileFields;

        $user = new User($this->db, $gProfileFields, $userId);
        $user->saveChangesWithoutRights();

        return $user;
    }
}
