<?php
/**
 ***********************************************************************************************
 * Entry file of the plugin Finance. Admidio includes it once per request if the plugin is enabled.
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

use Admidio\Hooks\Hooks;
use Admidio\Infrastructure\Plugins\PluginPanel;
use AdmidioPlugin\Finance\Extension;

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    exit('This page may not be called directly!');
}

Hooks::addFilter('menu_item_visible', array(Extension::class, 'isMenuItemVisible'), 20, 3, 'finance');
Hooks::addFilter('plugin_removal_warnings', array(Extension::class, 'addRemovalWarning'), 20, 2, 'finance');
Hooks::addFilter(PluginPanel::HOOK, array(Extension::class, 'addPreferencesPanel'), 20, 1, 'finance');
Hooks::addAction('user_registration_accepted', array(Extension::class, 'completeRegistration'), 20, 1, 'finance');
// the plugin DeclarationOfMembership calls these hooks when somebody accepts an application
Hooks::addResolver('declarationofmembership_payers', array(Extension::class, 'getAcceptancePayers'), 20, 2, 'finance');
Hooks::addResolver('declarationofmembership_choices', array(Extension::class, 'getApplicationChoices'), 20, 1, 'finance');
Hooks::addResolver('declarationofmembership_payer_hint', array(Extension::class, 'describePayer'), 20, 4, 'finance');
Hooks::addAction('declarationofmembership_accepted', array(Extension::class, 'completeAcceptance'), 20, 1, 'finance');
Hooks::addFilter('declarationofmembership_accept_mail', array(Extension::class, 'addMemberNumber'), 20, 3, 'finance');
