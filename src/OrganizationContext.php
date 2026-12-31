<?php
/**
 ***********************************************************************************************
 * Lets a sub-organization work with the finances of its parent organization
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance;

use Admidio\Infrastructure\Exception;
use Admidio\Organizations\Entity\Organization;
use Admidio\ProfileFields\ValueObjects\ProfileFields;
use Admidio\Users\Entity\User;
use AdmidioPlugin\Finance\Service\OrganizationService;

/**
 * Replaces the global objects of Admidio for one request. The objects in the session stay as they are, so every
 * other page still belongs to the sub-organization.
 */
final class OrganizationContext
{
    private const NAMES = array('gCurrentOrganization', 'gCurrentOrgId', 'gSettingsManager', 'gProfileFields', 'gCurrentUser');

    /** The user with the roles of the sub-organization, null as long as nothing is replaced. */
    private static ?User $member = null;
    /** ID of the sub-organization, 0 as long as nothing is replaced. */
    private static int $childId = 0;

    /**
     * @return OrganizationUse Returns how the current organization uses the finances.
     * @throws Exception
     */
    public static function getUse(): OrganizationUse
    {
        global $gCurrentOrgId, $gDb;

        return self::$member !== null ? OrganizationUse::Joint : (new OrganizationService($gDb))->getUse((int)$gCurrentOrgId)[0];
    }

    /**
     * @return User|null Returns the user with the roles of the sub-organization, null outside of joint finances.
     */
    public static function getMember(): ?User
    {
        return self::$member;
    }

    /**
     * @return int Returns the ID of the sub-organization from which the finances were opened, 0 outside of joint finances.
     */
    public static function getChildId(): int
    {
        return self::$childId;
    }

    /**
     * Do something with the objects of the parent organization if the finances are joint, and restore the objects.
     * @template T
     * @param callable(): T $callback What has to be done.
     * @return T Returns the result.
     * @throws Exception
     */
    public static function run(callable $callback): mixed
    {
        if (self::$member !== null) {
            return $callback();
        }

        $before = array();
        foreach (self::NAMES as $name) {
            $before[$name] =& $GLOBALS[$name];
        }
        self::enter();
        try {
            return $callback();
        } finally {
            self::$member = null;
            self::$childId = 0;
            foreach (self::NAMES as $name) {
                unset($GLOBALS[$name]);
                $GLOBALS[$name] =& $before[$name];
            }
        }
    }

    /**
     * Use the objects of the parent organization until the end of the request if the finances are joint.
     * @return void
     * @throws Exception
     */
    public static function enter(): void
    {
        $db = $GLOBALS['gDb'];
        [$use, $parentId] = (new OrganizationService($db))->getUse((int)$GLOBALS['gCurrentOrgId']);
        if (self::$member !== null || $use !== OrganizationUse::Joint) {
            return;
        }

        self::$member = $GLOBALS['gCurrentUser'];
        self::$childId = (int)$GLOBALS['gCurrentOrgId'];
        // these are references into the session, which must keep its own objects
        foreach (self::NAMES as $name) {
            unset($GLOBALS[$name]);
        }
        $GLOBALS['gCurrentOrganization'] = new Organization($db, $parentId);
        $GLOBALS['gCurrentOrgId'] = $parentId;
        $GLOBALS['gSettingsManager'] = $GLOBALS['gCurrentOrganization']->getSettingsManager();
        $GLOBALS['gProfileFields'] = new ProfileFields($db, $parentId);
        // the rights come from the roles in the parent organization
        $GLOBALS['gCurrentUser'] = new User($db, $GLOBALS['gProfileFields'], (int)self::$member->getValue('usr_id'));
    }
}
