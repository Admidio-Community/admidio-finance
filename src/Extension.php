<?php
/**
 ***********************************************************************************************
 * What the plugin contributes to Admidio through hooks, and who may use it
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance;

use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Plugins\Plugin;
use Admidio\Infrastructure\Plugins\PluginRegistry;
use Admidio\Infrastructure\Utils\SecurityUtils;
use Admidio\UI\Presenter\PluginSettingsPresenter;
use Admidio\UI\Presenter\PreferencesPresenter;
use Admidio\Users\Entity\User;
use AdmidioPlugin\Finance\Calculation\Options;
use AdmidioPlugin\Finance\Migration\OldPlugin;
use AdmidioPlugin\Finance\Migration\ProgressService;
use AdmidioPlugin\Finance\Service\AcceptanceService;
use AdmidioPlugin\Finance\Service\ApplicationOfferService;
use AdmidioPlugin\Finance\Service\CashAccountService;
use AdmidioPlugin\Finance\Service\CashDeputyService;
use AdmidioPlugin\Finance\Service\RegistrationHintService;
use Throwable;

/**
 * Visibility of the menu entry, the warning before the plugin is removed, the access check and the connection to
 * DeclarationOfMembership and to accepted registrations.
 */
final class Extension
{
    /** ID of the plugin, which is also the name of its directory. */
    public const PLUGIN_ID = 'finance';

    /**
     * Check whether the current user may manage the tariffs of the current organization.
     * @return bool Returns true for administrators and for members of the roles chosen in the preferences.
     * @throws Exception
     */
    public static function hasAccess(): bool
    {
        global $gCurrentUser, $gValidLogin;

        if (empty($gValidLogin) || !isset($gCurrentUser) || OrganizationContext::getUse() === OrganizationUse::None) {
            return false;
        }
        if ($gCurrentUser->isAdministrator()) {
            return true;
        }

        return self::isMemberOfSetting('finance_roles_manage');
    }

    /**
     * Check whether the current user may see complete account numbers and change accounts and mandates. The
     * chosen roles only count for people who have access to the plugin at all.
     * @return bool Returns true for everybody who may edit all profiles and for members of the chosen roles.
     */
    public static function canManageAccounts(): bool
    {
        global $gCurrentUser;

        return self::hasAccess() && ($gCurrentUser->isAdministratorUsers() || self::isMemberOfSetting('finance_roles_accounts'));
    }

    /**
     * Check whether the current user may see at least one account of the cash book.
     * @return bool Returns true for everybody who may manage the finances, for auditors, for deputies and for members of the roles of an account.
     * @throws Exception
     */
    public static function hasCashAccess(): bool
    {
        global $gCurrentOrgId, $gCurrentUser, $gDb, $gValidLogin;

        if (empty($gValidLogin) || !isset($gCurrentUser) || OrganizationContext::getUse() === OrganizationUse::None || empty(self::getSettings()[Module::CashBook->value])) {
            return false;
        }

        return self::isAuditor() || self::getCashRights(new CashAccountService($gDb, (int)$gCurrentOrgId)) !== array();
    }

    /**
     * Find out which accounts of the cash book the current user may see.
     * @param CashAccountService $accounts The accounts.
     * @return array<int,bool> Returns the IDs of the accounts, true if the user may also book.
     * @throws Exception
     */
    public static function getCashRights(CashAccountService $accounts): array
    {
        global $gCurrentUser, $gDb;

        $rights = $accounts->getRights($gCurrentUser, self::hasAccess());
        // a role of the sub-organization can have rights for an account of the parent organization
        foreach (OrganizationContext::getMember() === null ? array() : $accounts->getRights(OrganizationContext::getMember(), false) as $id => $canBook) {
            $rights[$id] = $canBook || ($rights[$id] ?? false);
        }
        if (self::isDeputy()) {
            $isActive = isset((new CashDeputyService($gDb, $accounts->organizationId))->getActive()[(int)$gCurrentUser->getValue('usr_id')]);
            foreach ($accounts->getAll() as $account) {
                $rights[$account->id] = $isActive || ($rights[$account->id] ?? false);
            }
        }

        return $rights;
    }

    /**
     * Check whether the current user may stand in for the treasurer.
     * @return bool Returns true for members of the chosen roles who do not manage the finances anyway.
     */
    public static function isDeputy(): bool
    {
        return !self::hasAccess() && self::isMemberOfSetting('finance_roles_deputy');
    }

    /**
     * Check whether the current user audits the cash book.
     * @return bool Returns true only for members of the chosen roles, not for administrators in general.
     */
    public static function isAuditor(): bool
    {
        return !empty(self::getSettings()[Module::CashAudit->value]) && self::isMemberOfSetting('finance_roles_audit');
    }

    /**
     * Check whether the current user may submit own expenses.
     * @return bool Returns true for everybody who may manage the finances and for members of the chosen roles.
     * @throws Exception
     */
    public static function canSubmitExpenses(): bool
    {
        global $gCurrentUser, $gValidLogin;

        return !empty($gValidLogin) && isset($gCurrentUser) && OrganizationContext::getUse() !== OrganizationUse::None && !empty(self::getSettings()[Module::CashItems->value])
            && (self::hasAccess() || self::isMemberOfSetting('finance_roles_expenses'));
    }

    /**
     * @return array<string,mixed> Returns the settings with the modules that are really on, nothing if the plugin is off.
     * @throws Exception
     */
    public static function getSettings(): array
    {
        $plugin = PluginRegistry::get(self::PLUGIN_ID);

        return $plugin === null ? array() : OrganizationContext::getUse()->apply(Module::apply($plugin->getSettingValues()));
    }

    /**
     * @param string $setting Name of a setting with roles.
     * @return bool Returns true if the current user is a member of one of these roles.
     */
    private static function isMemberOfSetting(string $setting): bool
    {
        global $gCurrentUser;

        $roles = PluginRegistry::get(self::PLUGIN_ID)?->getSettingValues()[$setting] ?? array();
        foreach ($roles as $roleId) {
            if ($gCurrentUser->isMemberOfRole((int)$roleId)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Show the menu entry only to people who may open the page. It never makes a hidden entry visible.
     * @param bool $visible The decision of Admidio.
     * @param int $menuId ID of the menu entry.
     * @param string $component Internal name of the component the menu entry belongs to.
     * @return bool Returns whether the menu entry is shown.
     */
    public static function isMenuItemVisible(bool $visible, int $menuId, string $component = ''): bool
    {
        if (!$visible || $component !== self::PLUGIN_ID) {
            return $visible;
        }

        try {
            return OrganizationContext::run(static fn (): bool => self::hasAccess() || self::hasCashAccess() || self::canSubmitExpenses());
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Point out that removing the plugin deletes its data, and that removing Mitgliedsbeitrag deletes data that both use.
     * @param array<int,string> $warnings The warnings collected so far.
     * @param Plugin $plugin The plugin that shall be removed.
     * @return array<int,string> Returns the warnings.
     */
    public static function addRemovalWarning(array $warnings, Plugin $plugin): array
    {
        global $gCurrentOrgId, $gDb, $gL10n;

        if ($plugin->id === self::PLUGIN_ID) {
            $warnings[] = $gL10n->get('PLG_FINANCE_REMOVAL_WARNING');
            $unfinished = (new ProgressService($gDb, (int)$gCurrentOrgId))->getUnfinished();
            if ($unfinished !== array()) {
                $warnings[] = $gL10n->get('PLG_FINANCE_WIZARD_REMOVAL', array(implode(', ', $unfinished)));
            }
        } elseif ($plugin->id === OldPlugin::ID) {
            // newer versions know Finance and keep all data
            $keepsData = (new OldPlugin($gDb))->keepsData();
            if (!$keepsData) {
                $warnings[] = $gL10n->get('PLG_FINANCE_REMOVAL_WARNING_MEMBERSHIP_FEE');
            }
            $unswitched = (new ProgressService($gDb, (int)$gCurrentOrgId))->getUnswitched();
            if ($unswitched !== array()) {
                $warnings[] = $gL10n->get($keepsData ? 'PLG_FINANCE_WIZARD_REMOVAL_KEPT' : 'PLG_FINANCE_WIZARD_REMOVAL_OLD', array(implode(', ', $unswitched)));
            }
        }

        return $warnings;
    }

    /**
     * Put a link to the page with the other settings above the form that Admidio creates from the manifest.
     * @param array<int,array<string,mixed>> $panels The panels collected so far.
     * @return array<int,array<string,mixed>> Returns the panels.
     */
    public static function addPreferencesPanel(array $panels): array
    {
        global $gL10n;

        $plugin = PluginRegistry::get(self::PLUGIN_ID);
        $panels[] = array(
            'id' => $plugin->id,
            'title' => $gL10n->get($plugin->name),
            'icon' => $plugin->icon,
            'create' => static fn (PreferencesPresenter $page): string => '<p><a class="btn btn-secondary" href="' . SecurityUtils::encodeUrl($plugin->getUrl('index.php'), array('mode' => 'settings')) . '"><i class="bi bi-gear-fill" aria-hidden="true"></i> '
                . $gL10n->get('PLG_FINANCE_SETUP_LINK') . '</a></p>' . self::createRegistrationHint() . PluginSettingsPresenter::createForm($plugin, $plugin->id, $page)
        );

        return $panels;
    }

    /**
     * Show above the preferences whether an accepted registration gets a member number.
     * @return string Returns the HTML, empty for an organization without own fees.
     * @throws Exception
     */
    private static function createRegistrationHint(): string
    {
        global $gDb, $gCurrentOrgId, $gL10n;

        if (OrganizationContext::getUse() !== OrganizationUse::Separate) {
            return '';
        }
        $settings = self::getSettings();
        [$isEffective, $text] = (new RegistrationHintService($gDb, (int)$gCurrentOrgId, $settings))->describe();
        $isWarning = !$isEffective && !empty($settings['finance_number_registration']);

        return '<div class="alert alert-' . ($isWarning ? 'warning' : 'info') . ' d-flex gap-2" role="note" id="adm_finance_registration_hint"><i class="bi bi-' . ($isWarning ? 'exclamation-triangle-fill' : 'info-circle-fill') . ' flex-shrink-0" aria-hidden="true"></i><div class="text-break"><strong>'
            . $gL10n->get('PLG_FINANCE_SETTING_NUMBER_REGISTRATION') . '</strong><br>' . SecurityUtils::encodeHTML($text) . '</div></div>';
    }

    /**
     * Offer the payers when somebody accepts an application for membership.
     * @param int $organizationId ID of the organization.
     * @param int $roleId ID of the role that accepted people get.
     * @return array<string,string>|null Returns the names by UUID, null if there is nothing to choose.
     * @throws Exception
     */
    public static function getAcceptancePayers(int $organizationId, int $roleId): ?array
    {
        return self::createAcceptanceService($organizationId)?->getPayers($roleId);
    }

    /**
     * Offer tariffs and associations in the application for membership.
     * @param int $organizationId ID of the organization.
     * @return array<int,array<string,mixed>>|null Returns the groups of ApplicationOfferService::getGroups(), null for another organization or without own finances.
     * @throws Exception
     */
    public static function getApplicationChoices(int $organizationId): ?array
    {
        global $gDb, $gCurrentOrgId;

        $plugin = PluginRegistry::get(self::PLUGIN_ID);
        if ($plugin === null || $organizationId !== (int)$gCurrentOrgId || OrganizationContext::getUse() !== OrganizationUse::Separate) {
            return null;
        }

        $settings = Module::apply($plugin->getSettingValues());

        return (new ApplicationOfferService($gDb, $organizationId, $settings[Module::Associations->value]))->getGroups(Options::fromSettings((int)substr(DATE_NOW, 0, 4), $settings));
    }

    /**
     * Tell whoever accepts applications whether the payer in an application is known.
     * @param int $organizationId ID of the organization.
     * @param string $number The member number in the application.
     * @param string $lastName The last name in the application.
     * @param string $firstName The first name in the application.
     * @return string|null Returns the hint, null for another organization or without own finances.
     * @throws Exception
     */
    public static function describePayer(int $organizationId, string $number, string $lastName, string $firstName): ?string
    {
        return self::createAcceptanceService($organizationId)?->describePayer($number, $lastName, $firstName);
    }

    /**
     * Enter payer, member number and date of accession of somebody whose application was accepted.
     * @param array<string,mixed> $acceptance The values organization_id, user_id, role_id, accepted, resolution,
     *        payer_uuid and choices.
     * @return void
     * @throws Exception if something can not be entered
     */
    public static function completeAcceptance(array $acceptance): void
    {
        self::createAcceptanceService((int)($acceptance['organization_id'] ?? 0))?->complete(
            (int)($acceptance['user_id'] ?? 0),
            (int)($acceptance['role_id'] ?? 0),
            (string)($acceptance['accepted'] ?? DATE_NOW),
            (string)($acceptance['resolution'] ?? ''),
            (string)($acceptance['payer_uuid'] ?? ''),
            (array)($acceptance['choices'] ?? array())
        );
    }

    /**
     * Give a member number to somebody whose registration was accepted, if the club has turned this on. Admidio calls
     * this after the person got the default roles, and logs an error without taking back the acceptance.
     * @param User $user The accepted person.
     * @return void
     * @throws Exception if the number can not be stored
     */
    public static function completeRegistration(User $user): void
    {
        self::createAcceptanceService((int)$GLOBALS['gCurrentOrgId'])?->completeRegistration((int)$user->getValue('usr_id'));
    }

    /**
     * Fill the placeholder for the member number in the e-mail to somebody whose application was accepted.
     * @param array<string,string> $placeholders The texts by placeholder.
     * @param int $userId ID of the accepted person.
     * @param int $organizationId ID of the organization.
     * @return array<string,string> Returns the texts with the member number.
     * @throws Exception
     */
    public static function addMemberNumber(array $placeholders, int $userId, int $organizationId): array
    {
        $placeholders['#member_number#'] = self::createAcceptanceService($organizationId)?->getMemberNumber($userId) ?? '';

        return $placeholders;
    }

    /**
     * @param int $organizationId ID of the organization.
     * @return AcceptanceService|null Returns the service, null for another organization, whose settings are unknown here, or without own finances.
     * @throws Exception
     */
    private static function createAcceptanceService(int $organizationId): ?AcceptanceService
    {
        global $gDb, $gCurrentOrgId;

        $plugin = PluginRegistry::get(self::PLUGIN_ID);
        if ($plugin === null || $organizationId !== (int)$gCurrentOrgId || OrganizationContext::getUse() !== OrganizationUse::Separate) {
            return null;
        }

        // two plugins must not assign member numbers side by side
        return new AcceptanceService($gDb, $organizationId, Module::apply($plugin->getSettingValues()), !(new ProgressService($gDb, $organizationId))->isLocked());
    }
}
