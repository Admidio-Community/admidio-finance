<?php
/**
 ***********************************************************************************************
 * Tariff list of the plugin Finance
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

/**
 * Parameters:
 *
 * mode : list   - (default) Show the overview
 *        settings - Show what is set up once
 *        tariffs - Show the tariff list
 *        modules, modules_save - Choose the parts of the plugin that the club uses
 *        edit   - Show the form to create or edit a tariff
 *        save   - Save the data of the form
 *        delete - Delete a tariff
 *        preview - Show the calculated fees of a year without saving anything
 *        run, run_save - Show what a fee run would store, and store it
 *        fees   - Show the stored fees of a year
 *        analysis, analysis_export - Show and download the sums of the stored fees of a year
 *        fee_edit, fee_save, fee_reset, fee_delete - Change one stored fee
 *        payment, payment_save, payment_delete - Show, add and delete the payments of one fee
 *        payments, payments_save - Record that several fees were paid
 *        year_close, year_open - Protect the fees of a year against changes
 *        retention, retention_delete - Show and delete fees whose retention period is over
 *        accounts - Show for whom a direct debit is possible
 *        account_edit, account_save - Change the account and the mandate of one person
 *        account_assign - Give a mandate reference to everybody who needs one
 *        account_fields - Create the profile fields for accounts and mandates
 *        newcomers - Show who is new and what is missing for the first fee
 *        newcomer, newcomer_save - Enter everything that is missing for one person
 *        numbers - Show who has no member number
 *        number_assign, number_field - Assign the missing numbers, create the profile field
 *        roles - Show who is in no role with a tariff or in roles that exclude each other
 *        collections - Show the collections by direct debit
 *        collection_new, collection_save - Show which open fees can be collected, and prepare the collection
 *        collection, collection_file - Show a collection, download its file for the bank
 *        collection_complete, collection_discard - Record the payments of a collection, or remove it
 *        collection_notify - Inform the payers of a collection by e-mail
 *        collection_text, collection_text_save - Show and save the text of this e-mail
 *        requests - Show who still has to pay, to choose who gets an e-mail
 *        requests_send - Send these e-mails
 *        request_text, request_text_save - Show and save the text of this e-mail
 *        request_letters - Download who needs a letter instead
 *        fees_export, payments_export, received_export - Download the fees of a year, their payments or what was paid in the year
 *        collection_export, collection_letters - Download the direct debits, or who needs a letter
 *        cash_accounts - Show the accounts of the club
 *        cash_account_edit, cash_account_save, cash_account_delete - Show the form of an account of the club, save or delete it
 *        cash_labels, cash_label_edit, cash_label_save, cash_label_delete - Set up cost centers and categories
 *        cash_fees, cash_fees_save - Show the payments of fees that are not in the cash book yet and book them
 *        cash_fees_setup, cash_fees_setup_save - Select the categories for them
 *        cash_entries, cash_entry - Show the entries of the cash book
 *        cash_entry_edit, cash_entry_save, cash_entry_book, cash_entry_discard - Write, book and throw away an entry
 *        cash_entry_attach, cash_entry_detach, cash_entry_receipt - Add, remove and show receipts of an entry
 *        cash_entry_cancel, cash_entry_cancel_save - Cancel an entry that was booked
 *        cash_entry_transfer, cash_entry_transfer_save - Move money between two accounts
 *        cash_entry_count, cash_entry_count_save - Count the money in a cash box
 *        cash_entries_export - Download the entries
 *        cash_entries_deputy, cash_handover - Stand in for the treasurer, or print the record for the next one
 *        cash_months_package - Download the encrypted package for the auditors
 *        cash_report - Show the report of the treasurer
 *        cash_items, cash_item, cash_item_edit, cash_item_save - Show, create and change open items
 *        cash_item_pay_save, cash_item_assign, cash_item_release, cash_item_close - Pay an item, connect it with an entry or stop waiting
 *        cash_item_approve, cash_item_decline - Decide about an expense
 *        cash_expenses, cash_expense_edit, cash_expense_save - Show and submit own expenses
 *        cash_recurring, cash_recurring_edit, cash_recurring_save, cash_recurring_delete, cash_recurring_run - Set up recurring entries, prepare the drafts
 *        cash_donations, cash_donation - Show donations and a certificate
 *        cash_donation_edit, cash_donation_save, cash_donation_revoke - Issue and revoke certificates
 *        cash_donation_notice, cash_donation_notice_save - Notice of the tax office that they name
 *        cash_tax - Show the value added tax
 *        cash_datev, cash_datev_edit, cash_datev_save, cash_datev_export - Hand the entries over to a tax office
 *        cash_settlements, cash_settlement, cash_settlement_receipt - Show the settlements of sub-organizations
 *        cash_settlement_submit, cash_settlement_save, cash_settlement_return - Report, book or return a settlement
 *        cash_audit, cash_audit_save, cash_audit_state - Audit a year: show it, check an entry or ask, release or complete it
 *        cash_statements, cash_statement, cash_statement_import, cash_statement_delete - Show, read and delete statements of the bank
 *        cash_statement_rules, cash_statement_rule_edit, cash_statement_rule_save, cash_statement_rule_delete - Set up rules for suggestions
 *        cash_statement_clean - Remove names and account numbers from old movements
 *        cash_statement_fee, cash_statement_fee_save - Assign a movement to a fee
 *        cash_statement_book, cash_statement_book_save, cash_statement_decide - Create, choose or decline the entry of a movement
 *        cash_months, cash_months_close - Close months and check the checksums
 *        associations - Show the associations and their levels
 *        association_edit, association_save, association_delete - Show the form of an association, save or delete it
 *        level_edit, level_save, level_delete - The same for a level
 *        association_members - Show who belongs to an association
 *        association_member, association_member_save, association_member_delete - The same for the membership of a person
 *        association_adopt, association_adopt_save - Enter all members of a role
 *        association_report, association_export, association_reported - Show or download the list for the association, remember who was reported
 *        sources - Show the form that defines where families and the date of accession come from
 *        save_sources - Save the data of this form
 *        entries, entries_save - Suggest and enter the date of accession of everybody who has none
 *        migration - Guide through the change from the plugin Mitgliedsbeitrag
 *        migration_step_save, migration_settings_save - Confirm a step, take over the settings
 *        migration_tariffs, migration_save - Suggest tariffs, create the selected ones
 *        migration_role, migration_role_save - Show and create the common role of several families
 *        migration_finish, migration_finish_save - List and delete what Mitgliedsbeitrag has left behind
 *        families - Suggest who pays for the family roles of Mitgliedsbeitrag
 *        families_save - Connect the members of the selected families with their payers
 *        families_undo - Remove the connections of one run
 *        compare - Compare the stored fees of Mitgliedsbeitrag with the calculated ones
 *        compare_save - Save why a difference is right
 *        paid - Show which fees are already paid in Mitgliedsbeitrag
 *        paid_save, paid_undo - Record these payments, delete the payments of one run
 * uuid : UUID of the tariff, the fee, the person or the collection
 * key : Suggestion for which a common role is created
 * association : UUID of the association of a new level
 * person : UUID of the person whose membership is edited
 * level : UUID of the level to show
 * months : How far to look back for new members
 * date : Wanted due date of a new collection
 * year : Calendar year of the preview and of the comparison, the current one by default
 * status : Group of entries to show in the lists of families and of the comparison
 * assigned : Number of new mandate references, member numbers or dates for the message
 * sent, failed, left : Numbers for the message after payment requests were sent
 * linked, added, removed : Numbers for the message after something was taken over or removed again
 */

use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Plugins\PluginRegistry;
use Admidio\Infrastructure\Utils\SecurityUtils;
use AdmidioPlugin\Finance\Billing\FinancialYear;
use AdmidioPlugin\Finance\CashBook\CashAccount;
use AdmidioPlugin\Finance\DirectDebit\Creditor;
use AdmidioPlugin\Finance\Extension;
use AdmidioPlugin\Finance\CashBook\CashEntry;
use AdmidioPlugin\Finance\CashBook\CashLabel;
use AdmidioPlugin\Finance\CashBook\Settlement;
use AdmidioPlugin\Finance\Export\Table;
use AdmidioPlugin\Finance\Http\JsonResponseHeaders;
use AdmidioPlugin\Finance\Mail\MailKind;
use AdmidioPlugin\Finance\Migration\Assistant;
use AdmidioPlugin\Finance\Migration\AssistantController;
use AdmidioPlugin\Finance\Migration\ProgressService;
use AdmidioPlugin\Finance\Migration\WizardNavigation;
use AdmidioPlugin\Finance\Module;
use AdmidioPlugin\Finance\OrganizationContext;
use AdmidioPlugin\Finance\OrganizationUse;
use AdmidioPlugin\Finance\Presenter\AccountPresenter;
use AdmidioPlugin\Finance\Presenter\AdmissionPresenter;
use AdmidioPlugin\Finance\Presenter\AnalysisPresenter;
use AdmidioPlugin\Finance\Presenter\AssociationPresenter;
use AdmidioPlugin\Finance\Presenter\BillingPresenter;
use AdmidioPlugin\Finance\Presenter\CashAccountPresenter;
use AdmidioPlugin\Finance\Presenter\CashAuditPresenter;
use AdmidioPlugin\Finance\Presenter\CashEntryPresenter;
use AdmidioPlugin\Finance\Presenter\CashHandoverPresenter;
use AdmidioPlugin\Finance\Presenter\CashReportPresenter;
use AdmidioPlugin\Finance\Presenter\CashSettlementPresenter;
use AdmidioPlugin\Finance\Presenter\CashFeePresenter;
use AdmidioPlugin\Finance\Presenter\CashRulePresenter;
use AdmidioPlugin\Finance\Presenter\CashStatementPresenter;
use AdmidioPlugin\Finance\Presenter\CashTaxPresenter;
use AdmidioPlugin\Finance\Presenter\CashDatevPresenter;
use AdmidioPlugin\Finance\Presenter\CashDonationPresenter;
use AdmidioPlugin\Finance\Presenter\CashItemPresenter;
use AdmidioPlugin\Finance\Presenter\CashLabelPresenter;
use AdmidioPlugin\Finance\Presenter\CollectionPresenter;
use AdmidioPlugin\Finance\Presenter\ComparisonPresenter;
use AdmidioPlugin\Finance\Presenter\EntryDatePresenter;
use AdmidioPlugin\Finance\Presenter\ExportPresenter;
use AdmidioPlugin\Finance\Presenter\FamilyPresenter;
use AdmidioPlugin\Finance\Presenter\MailPresenter;
use AdmidioPlugin\Finance\Presenter\MemberNumberPresenter;
use AdmidioPlugin\Finance\Presenter\ModulePresenter;
use AdmidioPlugin\Finance\Presenter\PaidFeePresenter;
use AdmidioPlugin\Finance\Presenter\OrganizationPresenter;
use AdmidioPlugin\Finance\Presenter\OverviewPresenter;
use AdmidioPlugin\Finance\Presenter\PaymentPresenter;
use AdmidioPlugin\Finance\Presenter\PaymentRequestPresenter;
use AdmidioPlugin\Finance\Presenter\PreviewPresenter;
use AdmidioPlugin\Finance\Presenter\RoleCheckPresenter;
use AdmidioPlugin\Finance\Presenter\SettingsPresenter;
use AdmidioPlugin\Finance\Presenter\SourcesPresenter;
use AdmidioPlugin\Finance\Presenter\TariffPresenter;
use AdmidioPlugin\Finance\Service\AccountService;
use AdmidioPlugin\Finance\Service\AdmissionService;
use AdmidioPlugin\Finance\Service\AssociationMemberService;
use AdmidioPlugin\Finance\Service\AssociationReportService;
use AdmidioPlugin\Finance\Service\AssociationService;
use AdmidioPlugin\Finance\Service\BillingService;
use AdmidioPlugin\Finance\Service\CashAccountService;
use AdmidioPlugin\Finance\Service\CashMailer;
use AdmidioPlugin\Finance\Service\CashAuditService;
use AdmidioPlugin\Finance\Service\CashDeputyService;
use AdmidioPlugin\Finance\Service\CashEntryService;
use AdmidioPlugin\Finance\Service\CashFeeService;
use AdmidioPlugin\Finance\Service\CashDatevService;
use AdmidioPlugin\Finance\Service\CashDonationService;
use AdmidioPlugin\Finance\Service\CashItemService;
use AdmidioPlugin\Finance\Service\CashLabelService;
use AdmidioPlugin\Finance\Service\CashNumberService;
use AdmidioPlugin\Finance\Service\CashMatchService;
use AdmidioPlugin\Finance\Service\CashPackageService;
use AdmidioPlugin\Finance\Service\CashReceiptService;
use AdmidioPlugin\Finance\Service\CashReopenService;
use AdmidioPlugin\Finance\Service\CashRecurringService;
use AdmidioPlugin\Finance\Service\CashRuleService;
use AdmidioPlugin\Finance\Service\CashSettlementService;
use AdmidioPlugin\Finance\Service\CashStatementService;
use AdmidioPlugin\Finance\Service\CashYearService;
use AdmidioPlugin\Finance\Service\CollectionService;
use AdmidioPlugin\Finance\Service\ComparisonService;
use AdmidioPlugin\Finance\Service\EntryDateService;
use AdmidioPlugin\Finance\Service\FamilyService;
use AdmidioPlugin\Finance\Service\FeeService;
use AdmidioPlugin\Finance\Service\MemberNumberService;
use AdmidioPlugin\Finance\Service\MailService;
use AdmidioPlugin\Finance\Service\MemberService;
use AdmidioPlugin\Finance\Service\MigrationService;
use AdmidioPlugin\Finance\Service\OrganizationService;
use AdmidioPlugin\Finance\Service\PaidFeeService;
use AdmidioPlugin\Finance\Service\PaymentRequestService;
use AdmidioPlugin\Finance\Service\PaymentService;
use AdmidioPlugin\Finance\Service\PrenotificationService;
use AdmidioPlugin\Finance\Service\RegistrationHintService;
use AdmidioPlugin\Finance\Service\RetentionService;
use AdmidioPlugin\Finance\Service\RoleCheckService;
use AdmidioPlugin\Finance\Service\SourceService;
use AdmidioPlugin\Finance\Service\TariffService;
use AdmidioPlugin\Finance\Service\YearService;

$getMode = 'list';

try {
    require_once(__DIR__ . '/../../../system/common.php');

    $getMode = admFuncVariableIsValid($_GET, 'mode', 'string', array('defaultValue' => 'list', 'validValues' => array('list', 'settings', 'tariffs', 'organizations', 'organizations_save', 'modules', 'modules_save', 'edit', 'save', 'delete', 'preview', 'run', 'run_save', 'fees', 'analysis', 'analysis_export', 'fee_edit', 'fee_save', 'fee_reset', 'fee_delete', 'payment', 'payment_save', 'payment_delete', 'payments', 'payments_save', 'year_close', 'year_open', 'retention', 'retention_delete', 'accounts', 'account_edit', 'account_save', 'account_assign', 'account_fields', 'collections', 'collection_new', 'collection_save', 'collection', 'collection_file', 'collection_complete', 'collection_discard', 'collection_notify', 'collection_text', 'collection_text_save', 'collection_export', 'collection_letters', 'fees_export', 'payments_export', 'received_export', 'requests', 'requests_send', 'request_text', 'request_text_save', 'request_letters', 'newcomers', 'newcomer', 'newcomer_save', 'numbers', 'number_assign', 'number_field', 'roles', 'associations', 'association_edit', 'association_save', 'association_delete', 'level_edit', 'level_save', 'level_delete', 'association_members', 'association_member', 'association_member_save', 'association_member_delete', 'association_adopt', 'association_adopt_save', 'association_report', 'association_export', 'association_reported', 'cash_accounts', 'cash_account_edit', 'cash_account_save', 'cash_account_delete', 'cash_labels', 'cash_label_edit', 'cash_label_save', 'cash_label_delete', 'cash_numbers', 'cash_numbers_save', 'cash_fees', 'cash_fees_save', 'cash_fees_setup', 'cash_fees_setup_save', 'cash_entries', 'cash_entry', 'cash_entry_edit', 'cash_entry_save', 'cash_entry_book', 'cash_entry_discard', 'cash_entry_cancel', 'cash_entry_cancel_save', 'cash_entry_attach', 'cash_entry_detach', 'cash_entry_receipt', 'cash_entry_transfer', 'cash_entry_transfer_save', 'cash_entry_count', 'cash_entry_count_save', 'cash_entries_export', 'cash_entries_deputy', 'cash_handover', 'cash_report', 'cash_settlements', 'cash_settlement', 'cash_settlement_submit', 'cash_settlement_save', 'cash_settlement_return', 'cash_settlement_receipt', 'cash_items', 'cash_item', 'cash_item_edit', 'cash_item_save', 'cash_item_pay_save', 'cash_item_assign', 'cash_item_release', 'cash_item_close', 'cash_item_approve', 'cash_item_decline', 'cash_expenses', 'cash_expense_edit', 'cash_expense_save', 'cash_tax', 'cash_datev', 'cash_datev_edit', 'cash_datev_save', 'cash_datev_export', 'cash_donations', 'cash_donation', 'cash_donation_edit', 'cash_donation_save', 'cash_donation_revoke', 'cash_donation_notice', 'cash_donation_notice_save', 'cash_recurring', 'cash_recurring_edit', 'cash_recurring_save', 'cash_recurring_delete', 'cash_recurring_run', 'cash_months', 'cash_months_close', 'cash_months_reopen', 'cash_months_year', 'cash_months_package', 'cash_audit', 'cash_audit_save', 'cash_audit_state', 'cash_audit_report', 'cash_statements', 'cash_statement', 'cash_statement_import', 'cash_statement_book', 'cash_statement_book_save', 'cash_statement_decide', 'cash_statement_fee', 'cash_statement_fee_save', 'cash_statement_rules', 'cash_statement_rule_edit', 'cash_statement_rule_save', 'cash_statement_rule_delete', 'cash_statement_clean', 'cash_statement_delete', 'sources', 'save_sources', 'entries', 'entries_save', 'migration', 'migration_step_save', 'migration_settings_save', 'migration_tariffs', 'migration_save', 'migration_role', 'migration_role_save', 'migration_finish', 'migration_finish_save', 'families', 'families_save', 'families_undo', 'compare', 'compare_save', 'paid', 'paid_save', 'paid_undo')));
    JsonResponseHeaders::applyForMode($getMode);
    $getUuid = admFuncVariableIsValid($_GET, 'uuid', 'uuid');
    $getYear = max(1901, min(9998, admFuncVariableIsValid($_GET, 'year', 'int', array('defaultValue' => (int)date('Y')))));
    $getStatus = admFuncVariableIsValid($_GET, 'status', 'string');
    $getPrint = admFuncVariableIsValid($_GET, 'print', 'bool');

    // a request that is larger than the server allows arrives without any values
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST === array() && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        throw CashReceiptService::tooLarge();
    }
    // everything that follows belongs to the parent organization if the finances are joint
    OrganizationContext::enter();
    $organizationUse = OrganizationContext::getUse();
    if (!$organizationUse->allows($getMode)) {
        throw new Exception($organizationUse === OrganizationUse::None ? 'PLG_FINANCE_USE_NONE_HINT' : 'PLG_FINANCE_USE_CASH_HINT');
    }
    // whoever only looks after an account sees nothing but its entries, and an auditor only the years that were released
    if (str_starts_with($getMode, 'cash_expense') && Extension::canSubmitExpenses()) {
        // everybody sees only the own expenses there
    } elseif (!Extension::hasAccess() && Extension::hasCashAccess()) {
        if ($getMode === 'list') {
            admRedirect(SecurityUtils::encodeUrl(PluginRegistry::get(Extension::PLUGIN_ID)->getUrl('index.php'), array('mode' => Extension::isAuditor() ? 'cash_audit' : 'cash_entries')));
            // => EXIT
        }
        if (!str_starts_with($getMode, 'cash_entr') && !(Extension::isAuditor() && str_starts_with($getMode, 'cash_audit'))) {
            throw new Exception('SYS_NO_RIGHTS');
        }
    } elseif ($getMode === 'list' && !Extension::hasAccess() && Extension::canSubmitExpenses()) {
        admRedirect(SecurityUtils::encodeUrl(PluginRegistry::get(Extension::PLUGIN_ID)->getUrl('index.php'), array('mode' => 'cash_expenses')));
        // => EXIT
    } elseif (!Extension::hasAccess()) {
        throw new Exception('SYS_NO_RIGHTS');
    }
    // the sources may create a relationship type and the accounts profile fields, which Admidio reserves for administrators,
    // the migration shows the preferences of another plugin, opening a year or a month and deleting old fees need special care
    if ((str_starts_with($getMode, 'migration') || in_array($getMode, array('modules', 'modules_save', 'organizations', 'organizations_save', 'account_fields', 'number_field', 'year_open', 'retention', 'retention_delete', 'cash_statement_clean', 'cash_months_reopen', 'sources', 'save_sources', 'entries', 'entries_save', 'families', 'families_save', 'families_undo', 'compare', 'compare_save', 'paid', 'paid_save', 'paid_undo'), true)) && !$gCurrentUser->isAdministrator()) {
        throw new Exception('SYS_NO_RIGHTS');
    }

    $plugin = PluginRegistry::get(Extension::PLUGIN_ID);
    $service = new TariffService($gDb, $gCurrentOrgId);
    $organizations = new OrganizationService($gDb);
    $members = new MemberService($gDb, $gCurrentOrgId);
    $sources = new SourceService($gDb, $gCurrentOrgId);
    $migration = new MigrationService($gDb, $gCurrentOrgId);
    // both plugins must not collect or assign numbers side by side
    $progress = new ProgressService($gDb, $gCurrentOrgId);
    $isLocked = $progress->isLocked();
    if ($isLocked && in_array($getMode, ProgressService::LOCKED_MODES, true)) {
        throw new Exception('PLG_FINANCE_WIZARD_LOCKED');
    }
    $settings = Extension::getSettings();
    $module = Module::ofMode($getMode);
    if ($module !== null && !$settings[$module->value]) {
        throw new Exception('PLG_FINANCE_MODULE_OFF', array($gL10n->get($module->describe()[0])));
    }
    $associations = new AssociationService($gDb, $gCurrentOrgId);
    // whoever may edit all profiles could enter the same facts there as well
    $memberships = new AssociationMemberService($gDb, $associations, $members, $gCurrentUser->isAdministratorUsers());
    $fees = new FeeService($service, $members, $settings, $settings[Module::Associations->value] ? $memberships : null);
    $years = new YearService($gDb, $gCurrentOrgId);
    $billing = new BillingService($gDb, $gCurrentOrgId, $fees, $members, $years);
    $payments = new PaymentService($gDb, $gCurrentOrgId, $billing, $years);
    $financialYear = new FinancialYear($getYear, (int)$settings['finance_year_begin']);
    $retention = new RetentionService($gDb, $billing, (int)$settings['finance_retention_years']);
    $billingPages = new BillingPresenter($plugin, $billing, $members, $years, $settings[Module::Payments->value] ? $financialYear : null);
    // the file contains all complete account numbers
    if (str_starts_with($getMode, 'collection') && !Extension::canManageAccounts()) {
        throw new Exception('SYS_NO_RIGHTS');
    }
    $accounts = new AccountService($gDb, $gCurrentOrgId, (string)$settings['finance_mandate_prefix'], Extension::canManageAccounts(), $settings['finance_mandate_number'] === 'member_number' ? $members : null);
    $accountPages = new AccountPresenter($plugin, $accounts, $fees, $members, (string)$settings['finance_payer_relation_type']);
    $creditor = new Creditor((string)$settings['finance_creditor_name'] !== '' ? (string)$settings['finance_creditor_name'] : (string)$gCurrentOrganization->getValue('org_longname', 'database'), (string)$settings['finance_creditor_iban'], (string)$settings['finance_creditor_bic'], (string)$settings['finance_creditor_id']);
    $collections = new CollectionService($gDb, $gCurrentOrgId, $billing, $payments, $accounts, $members, $creditor, $gSettingsManager->getString('system_currency'), (bool)$settings['finance_purpose_names']);
    $mails = new MailService($gDb, $gCurrentOrgId, $members, (string)$gCurrentOrganization->getValue('org_longname', 'database'));
    $prenotifications = new PrenotificationService($gDb, $collections, $members, $mails);
    $requests = new PaymentRequestService($gDb, $billing, $members, $mails, $settings[Module::DirectDebit->value] ? $accounts : null, $creditor);
    $collectionPages = new CollectionPresenter($plugin, $collections, $billing, $members, $prenotifications, $isLocked);
    $families = new FamilyService($gDb, $gCurrentOrgId, (string)$settings['finance_payer_relation_type']);
    $paid = new PaidFeeService($gDb, $gCurrentOrgId, new ComparisonService($gDb, $gCurrentOrgId), $billing, $payments, $members, (string)$settings['finance_payer_relation_type']);
    $comparison = new ComparisonPresenter($plugin, new ComparisonService($gDb, $gCurrentOrgId), $fees, $members);
    $cashAccounts = new CashAccountService($gDb, $gCurrentOrgId, $organizationUse === OrganizationUse::Cash);
    $cashLabels = new CashLabelService($gDb, $gCurrentOrgId);
    $cashReceipts = new CashReceiptService($gDb, ADMIDIO_PATH . FOLDER_DATA . '/finance/receipts/' . $gCurrentOrgId);
    $cashDeputies = new CashDeputyService($gDb, $gCurrentOrgId);
    $isActiveDeputy = Extension::isDeputy() && isset($cashDeputies->getActive()[(int)$gCurrentUser->getValue('usr_id')]);
    $cashEntries = !$settings[Module::CashBook->value] ? null : new CashEntryService($gDb, $cashAccounts, $cashLabels, $cashReceipts, Extension::getCashRights($cashAccounts), (int)$settings['finance_year_begin'], $settings['finance_cash_final'] !== 'month', trim($gCurrentUser->getValue('FIRST_NAME', 'database') . ' ' . $gCurrentUser->getValue('LAST_NAME', 'database')) . ($isActiveDeputy ? CashDeputyService::MARK : ''), Extension::isAuditor() ? CashAuditService::getVisibleYears($gDb, $gCurrentOrgId) : array());
    $cashYears = $cashEntries === null ? null : new CashYearService($gDb, $cashAccounts, $cashLabels, $cashEntries, Extension::hasAccess());
    $cashAudits = $cashEntries === null ? null : new CashAuditService($gDb, $gCurrentOrgId, $cashEntries, $cashYears, Extension::hasAccess(), Extension::isAuditor());
    $cashSettlements = $cashEntries === null ? null : new CashSettlementService($gDb, $cashAccounts, $cashLabels, $cashEntries, Extension::hasAccess());
    $cashReopening = $cashEntries === null ? null : new CashReopenService($gDb, $gCurrentOrgId, $cashEntries, $cashSettlements, (int)$settings['finance_year_begin'], $gCurrentUser->isAdministrator());
    $cashItems = !$settings[Module::CashItems->value] ? null : new CashItemService($gDb, $cashAccounts, $cashLabels, $cashEntries);
    $cashDonations = !$settings[Module::CashDonations->value] ? null : new CashDonationService($gDb, $gCurrentOrgId, $cashLabels, $cashEntries, $members);
    $cashDatev = !$settings[Module::CashDatev->value] ? null : new CashDatevService($gDb, $cashAccounts, $cashLabels, $cashEntries);
    $cashRecurring = $cashItems === null ? null : new CashRecurringService($gDb, $cashAccounts, $cashLabels, $cashEntries);
    // a sub-organization sees its own settlements, the parent organization those of all sub-organizations
    $childNames = $organizationUse === OrganizationUse::Cash ? array((int)$gCurrentOrgId => (string)$gCurrentOrganization->getValue('org_longname', 'database')) : array_map(static fn (array $child): string => $child['name'], $organizations->getChildren((int)$gCurrentOrgId));
    $cashRules = new CashRuleService($gDb, $gCurrentOrgId, $cashLabels);
    $cashStatements = $cashEntries === null ? null : new CashStatementService($gDb, $cashAccounts, $cashEntries, $cashRules);
    $cashFees = $cashEntries === null || !$settings[Module::Payments->value] ? null : new CashFeeService($gDb, $billing, $payments, $cashEntries, $cashAccounts, $cashLabels, $associations);
    if (str_starts_with($getMode, 'cash_fees') && $cashFees === null) {
        throw new Exception('PLG_FINANCE_MODULE_OFF', array($gL10n->get('PLG_FINANCE_PAYMENTS')));
    }
    $cashMatches = $cashFees !== null && $cashFees->isReady() ? new CashMatchService($gDb, $gCurrentOrgId, $cashStatements, $cashFees, $billing, $accounts) : null;
    if (str_starts_with($getMode, 'cash_statement_fee') && $cashMatches === null) {
        throw new Exception('PLG_FINANCE_CASH_FEES_NOT_READY');
    }
    $paymentPages = new PaymentPresenter($plugin, $billing, $payments, $years, $members, $cashFees);
    $assistant = new Assistant($gDb, $gCurrentOrgId, $settings, $migration, $service, $families, $comparison, $billing, $paid);
    $wizard = new WizardNavigation($plugin, $assistant, $migration, $settings);
    $url = static fn (array $parameters): string => SecurityUtils::encodeUrl($plugin->getUrl('index.php'), $parameters);

    $postText = static fn (string $name): string => is_string($_POST[$name] ?? null) ? $_POST[$name] : '';

    switch ($getMode) {
        case 'list':
            $audit = $settings[Module::CashAudit->value] ? $cashAudits->get(FinancialYear::containing(DATE_NOW, (int)$settings['finance_year_begin'])->year - 1) : null;
            $allSettlements = $cashSettlements?->getAll(array_keys($childNames)) ?? array();
            $isCashOnly = $organizationUse === OrganizationUse::Cash;
            $withSettlements = $isCashOnly || $allSettlements !== array() || in_array(OrganizationUse::Cash, array_column($organizations->getChildren((int)$gCurrentOrgId), 'use'), true);
            // the sub-organization only has to do something if the latest one was returned
            $openSettlements = count(array_filter($isCashOnly ? array_slice($allSettlements, 0, 1) : $allSettlements, static fn (Settlement $settlement): bool => $settlement->status === ($isCashOnly ? Settlement::RETURNED : Settlement::OPEN)));
            $page = (new OverviewPresenter($plugin, $settings))->create($billing, $service->getTariffs() !== array(), $associations->getAll() !== array(), $cashAccounts, $cashEntries, $cashStatements, $audit !== null && $audit->isOpen() ? $audit : null, $withSettlements, array(
                array('PLG_FINANCE_OVERVIEW_SETTLEMENTS', $openSettlements, 'cash_settlements'),
                array('PLG_FINANCE_OVERVIEW_ITEMS', $cashItems?->countOverdue() ?? 0, 'cash_items'),
                array('PLG_FINANCE_OVERVIEW_EXPENSES', $cashItems?->countSubmitted() ?? 0, 'cash_items'),
                array('PLG_FINANCE_OVERVIEW_RECURRING', $cashRecurring?->countDue() ?? 0, 'cash_recurring'),
                // during the change Mitgliedsbeitrag still assigns the numbers
                array('PLG_FINANCE_OVERVIEW_NUMBERS', $isCashOnly || $isLocked ? 0 : (new MemberNumberService($gDb, $gCurrentOrgId, $members, MemberNumberService::getRoleIds($settings, $service->getTariffs()), (string)$settings['finance_member_number_format'], false))->countMissing(), 'numbers')
            ));
            $page->assignSmartyVariable('urlMigration', !$isCashOnly && $gCurrentUser->isAdministrator() && $progress->isActive() ? $url(array('mode' => 'migration')) : '');
            $gNavigation->addStartUrl(CURRENT_URL, $page->getHeadline(), $plugin->icon);
            $page->show();
            break;

        case 'settings':
            $page = (new SettingsPresenter($plugin, $settings))->create($progress->isActive());
            $gNavigation->addUrl(CURRENT_URL, $page->getHeadline());
            $page->show();
            break;

        case 'tariffs':
            $page = (new TariffPresenter($plugin, $service))->createList();
            $gNavigation->addUrl(CURRENT_URL, $page->getHeadline());
            $page->show();
            break;

        case 'modules':
            $page = (new ModulePresenter($plugin, $settings))->create($getStatus === 'saved');
            $gNavigation->addUrl($url(array('mode' => 'modules')), $page->getHeadline());
            $page->show();
            break;

        case 'modules_save':
            $form = $gCurrentSession->getFormObject($_POST['adm_csrf_token'] ?? '');
            $gSettingsManager->setMulti(Module::select($form->validate($_POST)));

            // the menu of the start page depends on the modules, so the address before stays as it is
            echo json_encode(array('status' => 'success', 'url' => $url(array('mode' => 'modules', 'status' => 'saved'))));
            break;

        case 'organizations':
            $children = $organizations->getChildren((int)$gCurrentOrgId);
            $page = (new OrganizationPresenter($plugin))->create(
                $children,
                array_map(static fn (int $id): string => $organizations->getCenter($id, $cashLabels), array_combine(array_keys($children), array_keys($children))),
                $settings[Module::CashBook->value] ? array_map(static fn (CashLabel $label): string => $label->name, $cashLabels->getAll(CashLabel::CENTER, false)) : array(),
                $getStatus === 'saved'
            );
            $gNavigation->addUrl($url(array('mode' => 'organizations')), $page->getHeadline());
            $page->show();
            break;

        case 'organizations_save':
            $organizations->save((int)$gCurrentOrgId, $gCurrentSession->getFormObject($_POST['adm_csrf_token'] ?? '')->validate($_POST));
            // the menu entry of the sub-organizations depends on it
            $gCurrentSession->reloadAllSessions();
            echo json_encode(array('status' => 'success', 'url' => $url(array('mode' => 'organizations', 'status' => 'saved'))));
            break;

        case 'edit':
            $page = (new TariffPresenter($plugin, $service))->createForm($getUuid);
            $gNavigation->addUrl(CURRENT_URL, $page->getHeadline());
            $page->show();
            break;

        case 'save':
            // the form object checks the CSRF token and that only offered values were sent
            $form = $gCurrentSession->getFormObject($_POST['adm_csrf_token'] ?? '');
            $service->save($getUuid, $form->validate($_POST));

            $gNavigation->deleteLastUrl();
            echo json_encode(array('status' => 'success', 'url' => $gNavigation->getUrl()));
            break;

        case 'delete':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $service->delete($getUuid);
            echo json_encode(array('status' => 'success'));
            break;

        case 'preview':
            $page = (new PreviewPresenter($plugin, $fees, $members, $sources))->create($getYear);
            $wizard->apply($page, $getMode, $getYear, $gNavigation);
            $gNavigation->addUrl(CURRENT_URL, $page->getHeadline());
            $page->show();
            break;

        case 'run':
            $page = $billingPages->createRun($getYear);
            $wizard->apply($page, $getMode, $getYear, $gNavigation);
            $gNavigation->addUrl($url(array('mode' => 'run', 'year' => $getYear)), $page->getHeadline());
            $page->show();
            break;

        case 'run_save':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $postFingerprint = $_POST['fingerprint'] ?? '';
            $saved = $billing->save($getYear, is_string($postFingerprint) ? $postFingerprint : '');
            admRedirect($url(array('mode' => 'fees', 'year' => $getYear, 'saved' => $saved)));
            // => EXIT

        case 'fees':
            $getSaved = admFuncVariableIsValid($_GET, 'saved', 'int');
            $getPaid = admFuncVariableIsValid($_GET, 'paid', 'int');
            $expired = $gCurrentUser->isAdministrator() ? count($retention->getExpired()) : 0;
            $page = $billingPages->createList($getYear, $getSaved, $getStatus, $getPaid, $expired);
            $wizard->apply($page, $getMode, $getYear, $gNavigation);
            // without the message, so that "back" does not repeat it
            $gNavigation->addUrl($url(array('mode' => 'fees', 'year' => $getYear)), $page->getHeadline());
            $page->show();
            break;

        case 'analysis':
        case 'analysis_export':
            $analysis = new AnalysisPresenter($plugin, $billing, $settings[Module::DirectDebit->value] ? $accounts : null, $settings[Module::Payments->value]);
            if ($getMode === 'analysis_export') {
                ExportPresenter::send($analysis->createExport($getYear), admFuncVariableIsValid($_GET, 'format', 'string', array('defaultValue' => Table::XLSX, 'validValues' => array(Table::XLSX, Table::CSV))));
                break;
            }
            $page = $analysis->create($getYear);
            $gNavigation->addUrl(CURRENT_URL, $page->getHeadline());
            $page->show();
            break;

        case 'fee_edit':
            $page = $billingPages->createForm($getUuid);
            $gNavigation->addUrl(CURRENT_URL, $page->getHeadline());
            $page->show();
            break;

        case 'fee_save':
            $form = $gCurrentSession->getFormObject($_POST['adm_csrf_token'] ?? '');
            $fee = $billing->update($getUuid, $form->validate($_POST));

            $gNavigation->deleteLastUrl();
            echo json_encode(array('status' => 'success', 'url' => $url(array('mode' => 'fees', 'year' => $fee->year, 'status' => 'changed'))));
            break;

        case 'fee_reset':
        case 'fee_delete':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $postFee = admFuncVariableIsValid($_POST, 'fee', 'uuid', array('requireValue' => true));
            $fee = $getMode === 'fee_reset' ? $billing->reset($postFee) : $billing->delete($postFee);
            admRedirect($url(array('mode' => 'fees', 'year' => $fee->year, 'status' => $getMode === 'fee_reset' ? 'reset' : 'deleted')));
            // => EXIT

        case 'payment':
            $page = $paymentPages->createForm($getUuid, $getStatus === 'deleted');
            $gNavigation->addUrl($url(array('mode' => 'payment', 'uuid' => $getUuid)), $page->getHeadline());
            $page->show();
            break;

        case 'payment_save':
            $form = $gCurrentSession->getFormObject($_POST['adm_csrf_token'] ?? '');
            $values = $form->validate($_POST);
            $fee = $cashFees === null ? $payments->add($getUuid, $values) : $cashFees->add($getUuid, $values);

            $gNavigation->deleteLastUrl();
            echo json_encode(array('status' => 'success', 'url' => $url(array('mode' => 'fees', 'year' => $fee->year, 'status' => 'payment'))));
            break;

        case 'payment_delete':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $fee = $payments->delete(admFuncVariableIsValid($_POST, 'payment', 'uuid', array('requireValue' => true)));
            admRedirect($url(array('mode' => 'payment', 'uuid' => $fee->uuid, 'status' => 'deleted')));
            // => EXIT

        case 'payments':
            $page = $paymentPages->createSelection($getYear);
            $gNavigation->addUrl(CURRENT_URL, $page->getHeadline());
            $page->show();
            break;

        case 'payments_save':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $selection = $_POST['fee'] ?? array();
            $selection = is_array($selection) ? $selection : array();
            $paid = $cashFees === null ? $payments->addAll($selection, $postText('date')) : $cashFees->addAll($selection, $postText('date'), $postText('account'));
            $gNavigation->deleteLastUrl();
            admRedirect($url(array('mode' => 'fees', 'year' => $getYear, 'paid' => $paid)));
            // => EXIT

        case 'year_close':
        case 'year_open':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            if ($getMode === 'year_close') {
                $years->close($getYear);
            } else {
                $postReason = $_POST['reason'] ?? '';
                $years->open($getYear, is_string($postReason) ? $postReason : '');
            }
            admRedirect($url(array('mode' => 'fees', 'year' => $getYear, 'status' => $getMode === 'year_close' ? 'closed' : 'opened')));
            // => EXIT

        case 'retention':
            $page = $paymentPages->createRetention($retention, admFuncVariableIsValid($_GET, 'removed', 'int'));
            $gNavigation->addUrl($url(array('mode' => 'retention')), $page->getHeadline());
            $page->show();
            break;

        case 'retention_delete':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $postFingerprint = $_POST['fingerprint'] ?? '';
            admRedirect($url(array('mode' => 'retention', 'removed' => $retention->delete(is_string($postFingerprint) ? $postFingerprint : ''))));
            // => EXIT

        case 'accounts':
            $page = $accountPages->createList($getStatus, admFuncVariableIsValid($_GET, 'assigned', 'int'));
            $gNavigation->addUrl($url(array('mode' => 'accounts')), $page->getHeadline());
            $page->show();
            break;

        case 'account_edit':
            $page = $accountPages->createForm($getUuid);
            $gNavigation->addUrl(CURRENT_URL, $page->getHeadline());
            $page->show();
            break;

        case 'account_save':
            $form = $gCurrentSession->getFormObject($_POST['adm_csrf_token'] ?? '');
            $accounts->save($getUuid, $form->validate($_POST));

            $gNavigation->deleteLastUrl();
            $isNewcomer = str_contains($gNavigation->getUrl(), 'mode=newcomers');
            echo json_encode(array('status' => 'success', 'url' => $url(array('mode' => $isNewcomer ? 'newcomers' : 'accounts', 'status' => 'saved'))));
            break;

        case 'account_assign':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            admRedirect($url(array('mode' => 'accounts', 'assigned' => $accounts->assignReferences($accountPages->getPayerIds()))));
            // => EXIT

        case 'account_fields':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $accounts->createFields();
            admRedirect($url(array('mode' => 'accounts', 'status' => 'created')));
            // => EXIT

        case 'newcomers':
        case 'newcomer':
        case 'newcomer_save':
        case 'numbers':
        case 'number_assign':
        case 'number_field':
            $roleNames = $service->getRoles();
            $numberRoles = MemberNumberService::getRoleIds($settings, $service->getTariffs());
            // whoever may edit all profiles could enter the numbers there as well
            $numbers = new MemberNumberService($gDb, $gCurrentOrgId, $members, $numberRoles, (string)$settings['finance_member_number_format'], $gCurrentUser->isAdministratorUsers());
            if (str_starts_with($getMode, 'newcomer')) {
                $admissions = new AdmissionService($gDb, $gCurrentOrgId, $members, $numbers, $service->getTariffs(), $settings, $gCurrentUser->isAdministratorUsers(), $settings[Module::DirectDebit->value] ? $accounts : null);
                if ($getMode === 'newcomer_save') {
                    $values = $gCurrentSession->getFormObject($_POST['adm_csrf_token'] ?? '')->validate($_POST);
                    $fieldValues = array();
                    foreach ($values as $name => $value) {
                        if (str_starts_with((string)$name, AdmissionPresenter::FIELD_PREFIX) && is_scalar($value)) {
                            $fieldValues[substr($name, strlen(AdmissionPresenter::FIELD_PREFIX))] = (string)$value;
                        }
                    }
                    $admissions->complete($admissions->getByUuid($getUuid)->id, (int)($values['payer'] ?? 0) ?: null, (string)($values['entry'] ?? ''), (bool)($values['number'] ?? false), (string)($values['birthday'] ?? ''), $fieldValues);

                    $gNavigation->deleteLastUrl();
                    echo json_encode(array('status' => 'success', 'url' => $url(array('mode' => 'newcomers', 'status' => 'saved'))));
                    break;
                }
                $getMonths = admFuncVariableIsValid($_GET, 'months', 'int', array('defaultValue' => AdmissionPresenter::MONTHS[0], 'validValues' => AdmissionPresenter::MONTHS));
                $admissionPages = new AdmissionPresenter($plugin, $admissions, $numbers, $members, $isLocked);
                $page = $getMode === 'newcomer' ? $admissionPages->createForm($getUuid) : $admissionPages->createList($getMonths, $getStatus === 'saved');
                $gNavigation->addUrl($url($getMode === 'newcomer' ? array('mode' => 'newcomer', 'uuid' => $getUuid) : array('mode' => 'newcomers', 'months' => $getMonths)), $page->getHeadline());
                $page->show();
                break;
            }
            if ($getMode === 'number_assign') {
                SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

                $postFingerprint = $_POST['fingerprint'] ?? '';
                admRedirect($url(array('mode' => 'numbers', 'assigned' => $numbers->assign(is_string($postFingerprint) ? $postFingerprint : ''))));
                // => EXIT
            }
            if ($getMode === 'number_field') {
                SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

                $numbers->createField();
                admRedirect($url(array('mode' => 'numbers', 'status' => 'created')));
                // => EXIT
            }
            $names = array_column(array_intersect_key($roleNames, array_flip($numberRoles)), 1);
            $page = (new MemberNumberPresenter($plugin, $numbers, $names, (string)$settings['finance_member_number_format'], $isLocked))->create((new RegistrationHintService($gDb, $gCurrentOrgId, $settings))->describe(), !empty($settings['finance_number_registration']), $getStatus, admFuncVariableIsValid($_GET, 'assigned', 'int'));
            $gNavigation->addUrl($url(array('mode' => 'numbers')), $page->getHeadline());
            $page->show();
            break;

        case 'roles':
            $check = new RoleCheckService($members, $service->getTariffs(), array_map('intval', $settings['finance_roles_duty']), array_map('intval', $settings['finance_roles_exclusive']));
            $page = (new RoleCheckPresenter($plugin, $check, $service->getRoles()))->create();
            $gNavigation->addUrl($url(array('mode' => 'roles')), $page->getHeadline());
            $page->show();
            break;

        case 'cash_accounts':
        case 'cash_account_edit':
            $pages = new CashAccountPresenter($plugin, $cashAccounts, $service->getRoles() + $organizations->getJointRoles((int)$gCurrentOrgId));
            $page = $getMode === 'cash_accounts' ? $pages->createList() : $pages->createForm($getUuid);
            $gNavigation->addUrl(CURRENT_URL, $page->getHeadline());
            $page->show();
            break;

        case 'cash_account_save':
            $values = $gCurrentSession->getFormObject($_POST['adm_csrf_token'] ?? '')->validate($_POST);
            $cashAccounts->save($getUuid, $values, array_keys($service->getRoles() + $organizations->getJointRoles((int)$gCurrentOrgId)));

            $gNavigation->deleteLastUrl();
            echo json_encode(array('status' => 'success', 'url' => $url(array('mode' => 'cash_accounts'))));
            break;

        case 'cash_account_delete':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $cashAccounts->delete($getUuid);
            echo json_encode(array('status' => 'success'));
            break;

        case 'cash_labels':
        case 'cash_label_edit':
        case 'cash_numbers':
            $pages = new CashLabelPresenter($plugin, $cashLabels, new CashNumberService($gDb, $gCurrentOrgId, $cashLabels));
            $page = match ($getMode) {
                'cash_labels' => $pages->createList(FinancialYear::containing(DATE_NOW, (int)$settings['finance_year_begin'])->year),
                'cash_numbers' => $pages->createNumbersForm(),
                default => $pages->createForm($getUuid, admFuncVariableIsValid($_GET, 'type', 'string'))
            };
            $gNavigation->addUrl(CURRENT_URL, $page->getHeadline());
            $page->show();
            break;

        case 'cash_label_save':
            $values = $gCurrentSession->getFormObject($_POST['adm_csrf_token'] ?? '')->validate($_POST);
            $cashLabels->save($getUuid, admFuncVariableIsValid($_GET, 'type', 'string'), $values);

            $gNavigation->deleteLastUrl();
            echo json_encode(array('status' => 'success', 'url' => $url(array('mode' => 'cash_labels'))));
            break;

        case 'cash_numbers_save':
            (new CashNumberService($gDb, $gCurrentOrgId, $cashLabels))->save($gCurrentSession->getFormObject($_POST['adm_csrf_token'] ?? '')->validate($_POST));

            $gNavigation->deleteLastUrl();
            echo json_encode(array('status' => 'success', 'url' => $url(array('mode' => 'cash_labels'))));
            break;

        case 'cash_label_delete':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $cashLabels->delete($getUuid);
            echo json_encode(array('status' => 'success'));
            break;

        case 'cash_fees':
        case 'cash_fees_setup':
            $pages = new CashFeePresenter($plugin, $cashFees);
            $page = $getMode === 'cash_fees' ? $pages->createList(admFuncVariableIsValid($_GET, 'booked', 'int')) : $pages->createSetup();
            $gNavigation->addUrl($url(array('mode' => $getMode)), $page->getHeadline());
            $page->show();
            break;

        case 'cash_fees_setup_save':
            $cashFees->saveSetup($gCurrentSession->getFormObject($_POST['adm_csrf_token'] ?? '')->validate($_POST));

            $gNavigation->deleteLastUrl();
            echo json_encode(array('status' => 'success', 'url' => $url(array('mode' => 'cash_fees'))));
            break;

        case 'cash_fees_save':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $uuids = array_values(array_filter(explode(',', $postText('payments'))));
            if ($postText('action') === 'skip') {
                $cashFees->skip($uuids);
                admRedirect($url(array('mode' => 'cash_fees')));
                // => EXIT
            }
            $booked = count($cashFees->book($uuids, $postText('account'), AssociationMemberService::date($_POST, 'date', 'SYS_DATE'), $postText('action') === 'together'));
            admRedirect($url(array('mode' => 'cash_fees', 'booked' => $booked)));
            // => EXIT

        case 'cash_statements':
        case 'cash_statement':
        case 'cash_statement_book':
        case 'cash_statement_fee':
            $pages = new CashStatementPresenter($plugin, $cashAccounts, $cashStatements, $cashMatches);
            if ($getMode === 'cash_statement_book' || $getMode === 'cash_statement_fee') {
                $movement = $cashStatements->get($getUuid);
                if (!$movement->isOpen()) {
                    throw new Exception('PLG_FINANCE_BOOKING_CHANGED');
                }
                $page = $getMode === 'cash_statement_fee'
                    ? $pages->createFeeForm($movement, admFuncVariableIsValid($_GET, 'fee', 'uuid'))
                    : (new CashEntryPresenter($plugin, $cashAccounts, $cashLabels, $cashEntries, true))->createForm('', '', $pages->createTemplate($movement), $getUuid);
            } elseif ($getMode === 'cash_statement') {
                $page = $pages->createStatement($getUuid);
            } else {
                $result = array();
                foreach (array('new', 'known', 'before', 'skipped', 'matched') as $name) {
                    $result[$name] = admFuncVariableIsValid($_GET, $name, 'int');
                }
                $page = $pages->createList(isset($_GET['new']) ? $result : null, $gCurrentUser->isAdministrator() ? count($cashStatements->getExpired((int)$settings['finance_statement_months'])) : 0);
            }
            $gNavigation->addUrl($getMode === 'cash_statements' ? $url(array('mode' => $getMode)) : CURRENT_URL, $page->getHeadline());
            $page->show();
            break;

        case 'cash_statement_rules':
        case 'cash_statement_rule_edit':
            $pages = new CashRulePresenter($plugin, $cashRules);
            $page = $getMode === 'cash_statement_rules' ? $pages->createList() : $pages->createForm($getUuid);
            $gNavigation->addUrl(CURRENT_URL, $page->getHeadline());
            $page->show();
            break;

        case 'cash_statement_rule_save':
            $cashRules->save($getUuid, $gCurrentSession->getFormObject($_POST['adm_csrf_token'] ?? '')->validate($_POST));

            $gNavigation->deleteLastUrl();
            echo json_encode(array('status' => 'success', 'url' => $url(array('mode' => 'cash_statement_rules'))));
            break;

        case 'cash_statement_rule_delete':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $cashRules->delete($getUuid);
            echo json_encode(array('status' => 'success'));
            break;

        case 'cash_statement_clean':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $cashStatements->clean((int)$settings['finance_statement_months']);
            admRedirect($url(array('mode' => 'cash_statements')));
            // => EXIT

        case 'cash_statement_import':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $path = array_key_first(CashReceiptService::readUploads($_FILES['statements'] ?? null));
            if ($path === null) {
                throw new Exception('SYS_FIELD_EMPTY', array($gL10n->get('SYS_FILE')));
            }
            if (filesize($path) > CashReceiptService::getMaximumSize()) {
                throw CashReceiptService::tooLarge();
            }
            admRedirect($url(array('mode' => 'cash_statements') + $cashStatements->import($path, $postText('account'))));
            // => EXIT

        case 'cash_statement_book_save':
        case 'cash_statement_fee_save':
            $values = $gCurrentSession->getFormObject($_POST['adm_csrf_token'] ?? '')->validate($_POST);
            if ($getMode === 'cash_statement_fee_save') {
                $cashMatches->book($getUuid, $values);
            } else {
                $cashStatements->book($getUuid, $values, CashReceiptService::readUploads($_FILES['receipts'] ?? null));
            }

            $gNavigation->deleteLastUrl();
            echo json_encode(array('status' => 'success', 'url' => $gNavigation->getUrl()));
            break;

        case 'cash_statement_decide':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            if ($postText('entry') !== '') {
                $cashStatements->match($getUuid, $postText('entry'));
            } elseif ($postText('payments') !== '' && $cashMatches !== null) {
                $cashMatches->bookPayments($getUuid, explode(',', $postText('payments')));
            } elseif ($postText('action') === 'ignore') {
                $cashStatements->ignore($getUuid);
            } elseif ($postText('action') === 'release') {
                $cashStatements->release($getUuid);
            }
            admRedirect($gNavigation->getUrl());
            // => EXIT

        case 'cash_statement_delete':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $cashStatements->delete($getUuid);
            admRedirect($url(array('mode' => 'cash_statements')));
            // => EXIT

        case 'cash_entries':
        case 'cash_entry':
        case 'cash_entry_edit':
        case 'cash_entry_cancel':
        case 'cash_entry_transfer':
        case 'cash_entry_count':
        case 'cash_entries_export':
        case 'cash_months':
            $getAccount = admFuncVariableIsValid($_GET, 'account', 'uuid');
            $pages = new CashEntryPresenter($plugin, $cashAccounts, $cashLabels, $cashEntries, Extension::hasAccess());
            // the current financial year may have begun in the calendar year before
            $year = isset($_GET['year']) ? $financialYear : FinancialYear::containing(DATE_NOW, (int)$settings['finance_year_begin']);
            $getMonth = admFuncVariableIsValid($_GET, 'month', 'string');
            if ($getMode === 'cash_entries_export') {
                ExportPresenter::send($pages->createExport($year, $getAccount, $getMonth), admFuncVariableIsValid($_GET, 'format', 'string', array('defaultValue' => Table::XLSX, 'validValues' => array(Table::XLSX, Table::CSV))));
                break;
            }
            $page = match ($getMode) {
                'cash_entries' => $pages->createList($year, $getAccount, $getMonth, $cashDeputies->getActive(), Extension::isDeputy(), (int)$settings['finance_deputy_days']),
                'cash_entry' => $pages->createEntry($getUuid, $settings[Module::CashAudit->value] ? (new CashAuditPresenter($plugin, $cashEntries, $cashAudits, $pages))->describeEntry($cashEntries->get($getUuid)) : null),
                'cash_entry_edit' => $pages->createForm($getUuid, $getAccount, null, '', OrganizationContext::getChildId() === 0 ? '' : $organizations->getCenter(OrganizationContext::getChildId(), $cashLabels)),
                'cash_entry_cancel' => $pages->createCancellation($getUuid),
                'cash_entry_transfer' => $pages->createTransfer($getAccount),
                'cash_entry_count' => $pages->createCount($getAccount),
                'cash_months' => $pages->createMonths($year, $cashYears, $settings[Module::CashAudit->value] && $cashAudits->get($year->year)->getResult() !== array(), $cashReopening)
            };
            $page->assignSmartyVariable('urlExpenses', !Extension::hasAccess() && Extension::canSubmitExpenses() ? $url(array('mode' => 'cash_expenses')) : '');
            $gNavigation->addUrl(CURRENT_URL, $page->getHeadline());
            $page->show();
            break;

        case 'cash_entries_deputy':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            if ($postText('action') === 'end') {
                $cashDeputies->end($cashEntries, (int)$postText('user'), Extension::hasAccess());
            } else {
                $cashDeputies->start($cashEntries, Extension::isDeputy(), (int)$settings['finance_deputy_days'], $postText('reason'));
                if ($settings['finance_audit_mails']) {
                    (new CashMailer($mails, $members, $settings['finance_roles_audit'], $settings['finance_roles_manage']))->notify('deputy', $gL10n->get('PLG_FINANCE_DEPUTY'), $url(array('mode' => 'cash_entries')));
                }
            }
            admRedirect($url(array('mode' => 'cash_entries')));
            // => EXIT

        case 'cash_handover':
            $page = (new CashHandoverPresenter($plugin, $cashAccounts, $cashEntries, $cashStatements, $cashYears, $settings))->create(FinancialYear::containing(DATE_NOW, (int)$settings['finance_year_begin']), $getPrint);
            if (!$getPrint) {
                $gNavigation->addUrl(CURRENT_URL, $page->getHeadline());
            }
            $page->show();
            break;

        case 'cash_settlements':
            $isParent = $organizationUse !== OrganizationUse::Cash;
            $page = (new CashSettlementPresenter($plugin, $childNames))->createList($cashSettlements->getAll(array_keys($childNames)), $isParent ? null : $cashSettlements->getNextPeriod(), $isParent, !$isParent && $organizations->showsDetails((int)$gCurrentOrgId), !$isParent && $organizations->usesTax($organizations->getUse((int)$gCurrentOrgId)[1]));
            $gNavigation->addUrl($url(array('mode' => 'cash_settlements')), $page->getHeadline());
            $page->show();
            break;

        case 'cash_settlement_submit':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');
            if ($organizationUse !== OrganizationUse::Cash) {
                throw new Exception('SYS_NO_RIGHTS');
            }

            $cashSettlements->submit();
            admRedirect($url(array('mode' => 'cash_settlements')));
            // => EXIT

        case 'cash_settlement':
        case 'cash_settlement_save':
        case 'cash_settlement_return':
        case 'cash_settlement_receipt':
            $settlement = $cashSettlements->get($getUuid, array_keys($childNames));
            $isParent = $organizationUse !== OrganizationUse::Cash;
            // only the parent organization decides, and it sees single entries only if this was chosen
            $withDetails = !$isParent || $organizations->showsDetails($settlement->organizationId);
            if (!$isParent && $getMode !== 'cash_settlement' || $getMode === 'cash_settlement_receipt' && !$withDetails) {
                throw new Exception('SYS_NO_RIGHTS');
            }
            $childAccounts = new CashAccountService($gDb, $settlement->organizationId);
            $childLabels = new CashLabelService($gDb, $settlement->organizationId);
            $childReceipts = new CashReceiptService($gDb, ADMIDIO_PATH . FOLDER_DATA . '/finance/receipts/' . $settlement->organizationId);
            $childEntries = new CashEntryService($gDb, $childAccounts, $childLabels, $childReceipts, array_fill_keys(array_keys($childAccounts->getAll()), false), 1, false, '');
            if ($getMode === 'cash_settlement_receipt') {
                $entry = $childEntries->get(admFuncVariableIsValid($_GET, 'entry', 'uuid'));
                if ($entry->date < $settlement->begin || $entry->date > $settlement->end) {
                    throw new Exception('SYS_NO_RIGHTS');
                }
                $childReceipts->send($childEntries->getReceipt($entry, admFuncVariableIsValid($_GET, 'receipt', 'uuid')));
                // => EXIT
            }
            if ($getMode === 'cash_settlement_save') {
                $values = $gCurrentSession->getFormObject($_POST['adm_csrf_token'] ?? '')->validate($_POST);
                $cashSettlements->confirm($settlement, new CashSettlementService($gDb, $childAccounts, $childLabels, $childEntries, false), $childNames[$settlement->organizationId], $gL10n->get('PLG_FINANCE_SETTLEMENT') . ' ' . CashSettlementPresenter::getPeriod($settlement), $values);
                echo json_encode(array('status' => 'success', 'url' => $url(array('mode' => 'cash_settlements'))));
                break;
            }
            if ($getMode === 'cash_settlement_return') {
                SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');
                $cashSettlements->return($settlement, $postText('reason'));
                admRedirect($url(array('mode' => 'cash_settlements')));
                // => EXIT
            }
            $last = array_values(array_filter($cashSettlements->getAll(array($settlement->organizationId)), static fn (Settlement $other): bool => $other->accountId !== 0))[0] ?? null;
            $bookedEntries = $withDetails ? array_values(array_filter($childEntries->getEntries($settlement->begin, $settlement->end), static fn (CashEntry $entry): bool => $entry->status === CashEntry::BOOKED)) : null;
            $page = (new CashSettlementPresenter($plugin, $childNames))->createSettlement($settlement, $bookedEntries, $isParent && $settlement->status === Settlement::OPEN ? $cashAccounts : null, $cashLabels, $last->accountId ?? 0, $isParent ? $organizations->getCenter($settlement->organizationId, $cashLabels) : '');
            $gNavigation->addUrl(CURRENT_URL, $page->getHeadline());
            $page->show();
            break;

        case 'cash_items':
        case 'cash_item':
        case 'cash_item_edit':
        case 'cash_recurring':
        case 'cash_recurring_edit':
            $pages = new CashItemPresenter($plugin, $cashItems, $cashRecurring);
            $page = match ($getMode) {
                'cash_items' => $pages->createList($getStatus === 'done'),
                'cash_item' => $pages->createItem($cashItems->get($getUuid)),
                'cash_item_edit' => $pages->createForm($getUuid === '' ? null : $cashItems->get($getUuid)),
                'cash_recurring' => $pages->createRecurringList(),
                default => $pages->createRecurringForm($getUuid === '' ? null : $cashRecurring->get($getUuid))
            };
            $gNavigation->addUrl(in_array($getMode, array('cash_items', 'cash_recurring'), true) ? $url(array('mode' => $getMode)) : CURRENT_URL, $page->getHeadline());
            $page->show();
            break;

        case 'cash_expenses':
        case 'cash_expense_edit':
            $pages = new CashItemPresenter($plugin, $cashItems, $cashRecurring);
            $page = $getMode === 'cash_expenses' ? $pages->createExpenses() : $pages->createExpenseForm();
            $gNavigation->addUrl(CURRENT_URL, $page->getHeadline());
            $page->show();
            break;

        case 'cash_expense_save':
            $values = $gCurrentSession->getFormObject($_POST['adm_csrf_token'] ?? '')->validate($_POST);
            // people who submit expenses have no rights for an account, so only the draft of the refund is written with them
            $open = array_filter($cashAccounts->getAll(), static fn (CashAccount $account): bool => !$account->isHidden);
            usort($open, static fn (CashAccount $a, CashAccount $b): int => $b->isDefault <=> $a->isDefault);
            $account = $open[0] ?? throw new Exception('PLG_FINANCE_BOOKING_NO_ACCOUNT');
            $writer = new CashEntryService($gDb, $cashAccounts, $cashLabels, $cashReceipts, array($account->id => true), (int)$settings['finance_year_begin'], $settings['finance_cash_final'] !== 'month', $cashEntries->userName);
            (new CashItemService($gDb, $cashAccounts, $cashLabels, $writer))->submit($values, $account, CashReceiptService::readUploads($_FILES['receipts'] ?? null));

            $gNavigation->deleteLastUrl();
            echo json_encode(array('status' => 'success', 'url' => $url(array('mode' => 'cash_expenses'))));
            break;

        case 'cash_item_save':
        case 'cash_item_pay_save':
        case 'cash_recurring_save':
            $values = $gCurrentSession->getFormObject($_POST['adm_csrf_token'] ?? '')->validate($_POST);
            $target = match ($getMode) {
                'cash_item_save' => array('mode' => 'cash_item', 'uuid' => $cashItems->save($getUuid, $values)),
                'cash_item_pay_save' => array('mode' => 'cash_entry', 'uuid' => $cashItems->pay($cashItems->get($getUuid), $values)),
                default => array('mode' => 'cash_recurring')
            };
            if ($getMode === 'cash_recurring_save') {
                $cashRecurring->save($getUuid, $values);
            }

            // the item stays in the navigation when its payment is shown
            if ($getMode !== 'cash_item_pay_save') {
                $gNavigation->deleteLastUrl();
            }
            echo json_encode(array('status' => 'success', 'url' => $url($target)));
            break;

        case 'cash_recurring_delete':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $cashRecurring->delete($getUuid);
            echo json_encode(array('status' => 'success'));
            break;

        case 'cash_item_approve':
        case 'cash_item_decline':
        case 'cash_item_assign':
        case 'cash_item_release':
        case 'cash_item_close':
        case 'cash_recurring_run':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            if ($getMode === 'cash_recurring_run') {
                $cashRecurring->createDrafts();
                admRedirect($url(array('mode' => 'cash_entries')));
                // => EXIT
            }
            $item = $cashItems->get($getUuid);
            match ($getMode) {
                'cash_item_approve' => $cashItems->approve($item),
                'cash_item_decline' => $cashItems->decline($item, $postText('reason')),
                'cash_item_assign' => $cashItems->assign($item, $postText('entry')),
                'cash_item_release' => $cashItems->release($item, $postText('entry')),
                default => $cashItems->close($item, $postText('reason'))
            };
            admRedirect($url(array('mode' => 'cash_item', 'uuid' => $item->uuid)));
            // => EXIT

        case 'cash_tax':
            $page = (new CashTaxPresenter($plugin, $cashEntries, $cashLabels))->create(isset($_GET['year']) ? $financialYear->year : (int)substr(DATE_NOW, 0, 4), admFuncVariableIsValid($_GET, 'period', 'string'));
            $gNavigation->addUrl(CURRENT_URL, $page->getHeadline());
            $page->show();
            break;

        case 'cash_datev':
        case 'cash_datev_edit':
        case 'cash_datev_export':
            $year = isset($_GET['year']) ? $financialYear : FinancialYear::containing(DATE_NOW, (int)$settings['finance_year_begin']);
            $getMonth = admFuncVariableIsValid($_GET, 'month', 'string');
            if ($getMode === 'cash_datev_export') {
                [$name, $content] = $cashDatev->createFile($year, $getMonth, admFuncVariableIsValid($_GET, 'lock', 'bool'));
                header('Content-Type: text/csv; charset=windows-1252');
                header('Content-Disposition: attachment; filename="' . $name . '"');
                header('Content-Length: ' . strlen($content));
                header('Cache-Control: private, no-store');
                echo $content;
                break;
            }
            $pages = new CashDatevPresenter($plugin, $cashDatev);
            $page = $getMode === 'cash_datev' ? $pages->create($year, $getMonth) : $pages->createForm();
            $gNavigation->addUrl(CURRENT_URL, $page->getHeadline());
            $page->show();
            break;

        case 'cash_datev_save':
            $cashDatev->save($gCurrentSession->getFormObject($_POST['adm_csrf_token'] ?? '')->validate($_POST));

            $gNavigation->deleteLastUrl();
            echo json_encode(array('status' => 'success', 'url' => $url(array('mode' => 'cash_datev'))));
            break;

        case 'cash_donations':
        case 'cash_donation':
        case 'cash_donation_edit':
        case 'cash_donation_notice':
            // taxes are paid for calendar years
            $calendarYear = isset($_GET['year']) ? $financialYear->year : (int)substr(DATE_NOW, 0, 4);
            $pages = new CashDonationPresenter($plugin, $cashDonations);
            $page = match ($getMode) {
                'cash_donations' => $pages->createList($calendarYear),
                'cash_donation' => $pages->createCertificate($cashDonations->get($getUuid), $getPrint),
                'cash_donation_edit' => $pages->createForm($calendarYear, array_values(array_filter((array)($_GET['entries'] ?? array()), is_string(...)))),
                default => $pages->createNoticeForm()
            };
            if (!$getPrint) {
                $gNavigation->addUrl(CURRENT_URL, $page->getHeadline());
            }
            $page->show();
            break;

        case 'cash_donation_save':
        case 'cash_donation_notice_save':
            $values = $gCurrentSession->getFormObject($_POST['adm_csrf_token'] ?? '')->validate($_POST);
            if ($getMode === 'cash_donation_notice_save') {
                $cashDonations->saveNotice($values);
                $target = array('mode' => 'cash_donations');
            } else {
                $target = array('mode' => 'cash_donation', 'uuid' => $cashDonations->issue($financialYear->year, explode(',', (string)$values['entries']), $values));
            }

            $gNavigation->deleteLastUrl();
            echo json_encode(array('status' => 'success', 'url' => $url($target)));
            break;

        case 'cash_donation_revoke':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $cashDonations->revoke($cashDonations->get($getUuid), $postText('reason'));
            admRedirect($url(array('mode' => 'cash_donation', 'uuid' => $getUuid)));
            // => EXIT

        case 'cash_months_package':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            // the list and the files have to come from the same entries
            $yearEntries = $cashEntries->getEntriesOfYear($financialYear->year);
            $table = (new CashEntryPresenter($plugin, $cashAccounts, $cashLabels, $cashEntries, true))->createPackageList($financialYear, $yearEntries);
            $path = (string)tempnam(sys_get_temp_dir(), 'fin');
            try {
                (new CashPackageService($cashReceipts))->create($path, is_string($_POST['password'] ?? null) ? $_POST['password'] : '', array($table->name . '.xlsx' => $table->create(Table::XLSX, $gL10n->getLanguage(), $gSettingsManager->getString('system_date'))), $yearEntries, $gL10n->get('PLG_FINANCE_RECEIPTS'));
                header('Content-Type: application/zip');
                header('Content-Disposition: attachment; filename="' . $gL10n->get('PLG_FINANCE_PACKAGE_FILE') . '-' . $financialYear->getName() . '.zip"');
                header('Content-Length: ' . filesize($path));
                header('Cache-Control: private, no-store');
                readfile($path);
            } finally {
                unlink($path);
            }
            exit();

        case 'cash_report':
            $firstMonth = (int)$settings['finance_year_begin'];
            $year = isset($_GET['year']) ? $financialYear : FinancialYear::containing(DATE_NOW, $firstMonth);
            $page = (new CashReportPresenter($plugin, $cashAccounts, $cashLabels, $cashEntries, $cashYears))->create($year, new FinancialYear($year->year - 1, $firstMonth), admFuncVariableIsValid($_GET, 'until', 'date'), $settings[Module::CashAudit->value] ? $cashAudits->get($year->year) : null, $getPrint);
            if (!$getPrint) {
                $gNavigation->addUrl(CURRENT_URL, $page->getHeadline());
            }
            $page->show();
            break;

        case 'cash_entry_save':
            $values = $gCurrentSession->getFormObject($_POST['adm_csrf_token'] ?? '')->validate($_POST);
            $uuid = $cashEntries->save($getUuid, $values, CashReceiptService::readUploads($_FILES['receipts'] ?? null));

            $gNavigation->deleteLastUrl();
            echo json_encode(array('status' => 'success', 'url' => $url(array('mode' => 'cash_entry', 'uuid' => $uuid))));
            break;

        case 'cash_entry_cancel_save':
            $values = $gCurrentSession->getFormObject($_POST['adm_csrf_token'] ?? '')->validate($_POST);
            $uuid = $cashEntries->cancel($getUuid, (string)$values['reason'], !empty($values['copy']));

            $gNavigation->deleteLastUrl();
            echo json_encode(array('status' => 'success', 'url' => $url(array('mode' => empty($values['copy']) ? 'cash_entry' : 'cash_entry_edit', 'uuid' => $uuid))));
            break;

        case 'cash_entry_transfer_save':
        case 'cash_entry_count_save':
            $values = $gCurrentSession->getFormObject($_POST['adm_csrf_token'] ?? '')->validate($_POST);
            $uuid = $getMode === 'cash_entry_transfer_save' ? $cashEntries->transfer($values) : $cashEntries->count($getUuid, $values);

            $gNavigation->deleteLastUrl();
            echo json_encode(array('status' => 'success', 'url' => $url($uuid === '' ? array('mode' => 'cash_entry_count', 'account' => $getUuid) : array('mode' => 'cash_entry', 'uuid' => $uuid))));
            break;

        case 'cash_entry_book':
        case 'cash_entry_discard':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            if ($getMode === 'cash_entry_book') {
                $cashEntries->book($getUuid);
                admRedirect($url(array('mode' => 'cash_entry', 'uuid' => $getUuid)));
                // => EXIT
            }
            $cashEntries->discard($getUuid);
            admRedirect($url(array('mode' => 'cash_entries')));
            // => EXIT

        case 'cash_entry_attach':
        case 'cash_entry_detach':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            if ($getMode === 'cash_entry_attach') {
                $cashEntries->attach($getUuid, CashReceiptService::readUploads($_FILES['receipts'] ?? null));
            } else {
                $cashEntries->detach($getUuid, admFuncVariableIsValid($_GET, 'receipt', 'uuid'));
            }
            admRedirect($url(array('mode' => 'cash_entry', 'uuid' => $getUuid)));
            // => EXIT

        case 'cash_entry_receipt':
            $cashReceipts->send($cashEntries->getReceipt($cashEntries->get($getUuid), admFuncVariableIsValid($_GET, 'receipt', 'uuid')));
            // => EXIT

        case 'cash_audit':
        case 'cash_audit_report':
            $pages = new CashAuditPresenter($plugin, $cashEntries, $cashAudits, new CashEntryPresenter($plugin, $cashAccounts, $cashLabels, $cashEntries, Extension::hasAccess()));
            // the year before the current one is audited, unless another one was released
            $year = isset($_GET['year']) ? $financialYear : new FinancialYear(CashAuditService::getVisibleYears($gDb, $gCurrentOrgId)[0] ?? FinancialYear::containing(DATE_NOW, (int)$settings['finance_year_begin'])->year - 1, (int)$settings['finance_year_begin']);
            $page = $getMode === 'cash_audit_report'
                ? $pages->createReport($year, $getPrint)
                : $pages->createList($year, admFuncVariableIsValid($_GET, 'filter', 'string', array('validValues' => array_keys(CashAuditPresenter::FILTERS))));
            if (!$getPrint) {
                $gNavigation->addUrl(CURRENT_URL, $page->getHeadline());
            }
            $page->show();
            break;

        case 'cash_audit_save':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $next = $getUuid;
            match ($postText('action')) {
                'check' => $next = $cashAudits->check($getUuid, true),
                'uncheck' => $cashAudits->check($getUuid, false),
                'ask' => $cashAudits->ask($getUuid, $_POST),
                'answer' => $cashAudits->answer($getUuid, $_POST),
                'settle' => $cashAudits->settle($getUuid),
                default => throw new Exception('PLG_FINANCE_INVALID_SELECTION')
            };
            if ($settings['finance_audit_mails']) {
                $entry = $cashEntries->get($getUuid);
                (new CashMailer($mails, $members, $settings['finance_roles_audit'], $settings['finance_roles_manage']))->notify($postText('action'), $gL10n->get('PLG_FINANCE_BOOKING_NUMBER', array((string)$entry->number, (string)$entry->year)), $url(array('mode' => 'cash_entry', 'uuid' => $getUuid)));
            }
            admRedirect($url($next === '' ? array('mode' => 'cash_audit', 'year' => $cashEntries->get($getUuid)->year) : array('mode' => 'cash_entry', 'uuid' => $next)));
            // => EXIT

        case 'cash_audit_state':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            match ($postText('action')) {
                'release' => $cashAudits->release($financialYear),
                'withdraw' => $cashAudits->withdraw($getYear),
                'reopen' => $cashAudits->reopen($getYear),
                'complete' => $cashAudits->complete($getYear, $_POST),
                default => throw new Exception('PLG_FINANCE_INVALID_SELECTION')
            };
            if ($settings['finance_audit_mails']) {
                (new CashMailer($mails, $members, $settings['finance_roles_audit'], $settings['finance_roles_manage']))->notify($postText('action'), $financialYear->getName(), $url(array('mode' => 'cash_audit', 'year' => $getYear)));
            }
            admRedirect($url(array('mode' => 'cash_audit', 'year' => $getYear)));
            // => EXIT

        case 'cash_months_year':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $cashYears->close($financialYear, $settings[Module::CashAudit->value] ? $cashAudits->get($getYear) : null, $postText('confirm') === '1');
            admRedirect($url(array('mode' => 'cash_months', 'year' => $getYear)));
            // => EXIT

        case 'cash_months_close':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $cashEntries->close($postText('month'));
            admRedirect($url(array('mode' => 'cash_months')));
            // => EXIT

        case 'cash_months_reopen':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $cashReopening->open($postText('month'), $postText('reason'));
            admRedirect($url(array('mode' => 'cash_months')));
            // => EXIT

        case 'associations':
        case 'association_edit':
        case 'level_edit':
        case 'association_members':
        case 'association_member':
        case 'association_adopt':
            $getAssociation = admFuncVariableIsValid($_GET, 'association', 'uuid');
            $getPerson = admFuncVariableIsValid($_GET, 'person', 'uuid');
            $pages = new AssociationPresenter($plugin, $associations, $memberships, $members);
            $page = match ($getMode) {
                'associations' => $pages->createList(),
                'association_edit' => $pages->createForm($getUuid),
                'level_edit' => $getUuid === '' ? $pages->createLevelForm($associations->get($getAssociation), null) : $pages->createLevelForm(...$associations->getLevel($getUuid)),
                'association_members' => $pages->createMembers($associations->get($getUuid), admFuncVariableIsValid($_GET, 'level', 'string'), isset($_GET['assigned']) ? admFuncVariableIsValid($_GET, 'assigned', 'int') : null),
                'association_member' => $pages->createMemberForm($associations->get($getUuid), $getPerson),
                'association_adopt' => $pages->createAdoption($associations->get($getUuid), $service->getRoles())
            };
            // without the message, so that "back" does not repeat it
            $gNavigation->addUrl($getMode === 'association_members' ? $url(array('mode' => 'association_members', 'uuid' => $getUuid)) : CURRENT_URL, $page->getHeadline());
            $page->show();
            break;

        case 'association_save':
        case 'level_save':
        case 'association_member_save':
        case 'association_adopt_save':
            $values = $gCurrentSession->getFormObject($_POST['adm_csrf_token'] ?? '')->validate($_POST);
            $target = array('mode' => 'associations');
            if ($getMode === 'association_save') {
                $associations->save($getUuid, $values);
            } elseif ($getMode === 'level_save') {
                $associations->saveLevel($associations->get(admFuncVariableIsValid($_GET, 'association', 'uuid')), $getUuid, $values);
            } else {
                $association = $associations->get($getUuid);
                $target = array('mode' => 'association_members', 'uuid' => $getUuid);
                if ($getMode === 'association_adopt_save') {
                    $target['assigned'] = $memberships->adopt($association, (string)($values['level'] ?? ''), (int)($values['role'] ?? 0));
                } else {
                    $getPerson = admFuncVariableIsValid($_GET, 'person', 'uuid');
                    $userId = $getPerson === '' ? (int)($values['person'] ?? 0) : (int)array_search($getPerson, $members->getUuids(array_keys($memberships->getMemberships($association))), true);
                    $memberships->save($association, $userId, $values);
                }
            }

            $gNavigation->deleteLastUrl();
            echo json_encode(array('status' => 'success', 'url' => $url($target)));
            break;

        case 'association_delete':
        case 'level_delete':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            if ($getMode === 'association_delete') {
                $associations->delete($getUuid);
            } else {
                $associations->deleteLevel($getUuid);
            }
            echo json_encode(array('status' => 'success'));
            break;

        case 'association_member_delete':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $association = $associations->get($getUuid);
            $memberships->delete($association, (int)array_search(admFuncVariableIsValid($_GET, 'person', 'uuid', array('requireValue' => true)), $members->getUuids(array_keys($memberships->getMemberships($association))), true));
            $gNavigation->deleteLastUrl();
            admRedirect($url(array('mode' => 'association_members', 'uuid' => $getUuid)));
            // => EXIT

        case 'association_report':
        case 'association_export':
        case 'association_reported':
            $association = $associations->get($getUuid);
            $reports = new AssociationReportService($gDb, $memberships, $members);
            $getKind = admFuncVariableIsValid($_GET, 'kind', 'string', array('defaultValue' => AssociationReportService::OPEN, 'validValues' => AssociationReportService::KINDS));
            $getSince = admFuncVariableIsValid($_GET, 'since', 'date') ?: substr(DATE_NOW, 0, 4) . '-01-01';
            $getLevel = admFuncVariableIsValid($_GET, 'level', 'uuid');
            if ($getMode === 'association_export') {
                ExportPresenter::send($reports->createTable($association, $reports->getEntries($association, $getKind, $getSince, $getLevel), $getKind), admFuncVariableIsValid($_GET, 'format', 'string', array('defaultValue' => Table::XLSX, 'validValues' => array(Table::XLSX, Table::CSV))));
                break;
            }
            $parameters = array('uuid' => $getUuid, 'kind' => $getKind, 'since' => $getSince) + ($getLevel === '' ? array() : array('level' => $getLevel));
            if ($getMode === 'association_reported') {
                SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

                $people = array_intersect($members->getUuids(array_keys($memberships->getMemberships($association))), explode(',', (string)($_POST['people'] ?? '')));
                admRedirect($url(array('mode' => 'association_report', 'marked' => $reports->markReported($association, array_keys($people))) + $parameters));
                // => EXIT
            }
            $page = (new AssociationPresenter($plugin, $associations, $memberships, $members))->createReport($association, $reports, $getKind, $getSince, $getLevel, isset($_GET['marked']) ? admFuncVariableIsValid($_GET, 'marked', 'int') : null);
            $gNavigation->addUrl($url(array('mode' => 'association_report') + $parameters), $page->getHeadline());
            $page->show();
            break;

        case 'entries':
        case 'entries_save':
            $entries = new EntryDateService($gDb, $gCurrentOrgId, $members, $service->getTariffs(), $sources->getEntryField((string)$settings['finance_entry_field']), $gCurrentUser->isAdministratorUsers());
            if ($getMode === 'entries_save') {
                SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

                admRedirect($url(array('mode' => 'entries', 'assigned' => $entries->enter(is_array($_POST['entry'] ?? null) ? $_POST['entry'] : array()))));
                // => EXIT
            }
            $page = (new EntryDatePresenter($plugin, $entries))->create(admFuncVariableIsValid($_GET, 'assigned', 'int'));
            $gNavigation->addUrl($url(array('mode' => 'entries')), $page->getHeadline());
            $page->show();
            break;

        case 'collections':
            $page = $collectionPages->createList($getStatus);
            $gNavigation->addUrl($url(array('mode' => 'collections')), $page->getHeadline());
            $page->show();
            break;

        case 'collection_new':
            $page = $collectionPages->createPreparation($getYear, admFuncVariableIsValid($_GET, 'date', 'string'));
            $gNavigation->addUrl($url(array('mode' => 'collection_new', 'year' => $getYear)), $page->getHeadline());
            $page->show();
            break;

        case 'collection_save':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $postText = static fn (string $name): string => is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
            $uuid = $collections->prepare($getYear, $postText('date'), $postText('fingerprint'), is_array($_POST['skip'] ?? null) ? $_POST['skip'] : array());
            $gNavigation->deleteLastUrl();
            admRedirect($url(array('mode' => 'collection', 'uuid' => $uuid)));
            // => EXIT

        case 'collection':
            $page = $collectionPages->createDetails($getUuid);
            $gNavigation->addUrl(CURRENT_URL, $page->getHeadline());
            $page->show();
            break;

        case 'collection_file':
            $collection = $collections->getCollection($getUuid);
            $file = $collections->getFile($collection);
            header('Content-Type: application/xml; charset=utf-8');
            header('Content-Disposition: attachment; filename="sepa-' . $collection->dueDate . '-' . substr($collection->uuid, 0, 8) . '.xml"');
            header('Content-Length: ' . strlen($file));
            header('Cache-Control: private, no-store');
            echo $file;
            break;

        case 'fees_export':
        case 'payments_export':
        case 'received_export':
        case 'collection_export':
        case 'collection_letters':
        case 'request_letters':
            $getFormat = admFuncVariableIsValid($_GET, 'format', 'string', array('defaultValue' => Table::XLSX, 'validValues' => array(Table::XLSX, Table::CSV)));
            $exports = new ExportPresenter($billing, $payments, $members, $collections, $prenotifications);
            ExportPresenter::send(match ($getMode) {
                'fees_export' => $exports->createFees($getYear, $settings[Module::Payments->value]),
                'payments_export' => $exports->createPayments($getYear),
                'received_export' => $exports->createPayments($financialYear),
                'collection_export' => $exports->createCollection($getUuid),
                'collection_letters' => $exports->createLetters($getUuid),
                'request_letters' => $exports->createRequestLetters($requests, $getYear)
            }, $getFormat);
            break;

        case 'collection_notify':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $prenotifications->send($getUuid, ($_POST['retry'] ?? '') === '1');
            $gNavigation->deleteLastUrl();
            admRedirect($url(array('mode' => 'collection', 'uuid' => $getUuid)));
            // => EXIT

        case 'collection_text':
            $page = (new MailPresenter($plugin, $mails))->createText(MailKind::Prenotification, $url(array('mode' => 'collection_text_save', 'uuid' => $getUuid)));
            $gNavigation->addUrl(CURRENT_URL, $page->getHeadline());
            $page->show();
            break;

        case 'requests':
            $getNumber = static fn (string $name): int => max(0, admFuncVariableIsValid($_GET, $name, 'int'));
            $page = (new PaymentRequestPresenter($plugin, $requests, $billing, $members))->create($getYear, isset($_GET['sent']) ? array('sent' => $getNumber('sent'), 'failed' => $getNumber('failed'), 'left' => $getNumber('left')) : null);
            $gNavigation->addUrl(CURRENT_URL, $page->getHeadline());
            $page->show();
            break;

        case 'requests_send':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $selection = is_array($_POST['fee'] ?? null) ? $_POST['fee'] : array();
            $result = $requests->send($getYear, array_filter($selection, is_string(...)), $postText('pay_day'), $postText('since'));
            $gNavigation->deleteLastUrl();
            admRedirect($url(array('mode' => 'requests', 'year' => $getYear) + $result));
            // => EXIT

        case 'request_text':
            $page = (new MailPresenter($plugin, $mails))->createText(MailKind::PaymentRequest, $url(array('mode' => 'request_text_save', 'year' => $getYear)));
            $gNavigation->addUrl(CURRENT_URL, $page->getHeadline());
            $page->show();
            break;

        case 'request_text_save':
        case 'collection_text_save':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            // Admidio cuts texts at "<", except in "msg_body", so only that name lets the service report it
            $isStandard = $postText('standard') === '1';
            $newText = $isStandard ? array('', '') : array($postText('subject'), $postText('msg_body'));
            $gNavigation->deleteLastUrl();
            if ($getMode === 'request_text_save') {
                $mails->saveText(MailKind::PaymentRequest, ...$newText);
                admRedirect($url(array('mode' => 'requests', 'year' => $getYear)));
                // => EXIT
            }
            $prenotifications->saveText(...$newText);
            admRedirect($url($getUuid === '' ? array('mode' => 'collections') : array('mode' => 'collection', 'uuid' => $getUuid)));
            // => EXIT

        case 'collection_complete':
        case 'collection_discard':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            if ($getMode === 'collection_complete') {
                $collections->complete($getUuid);
            } else {
                $collections->discard($getUuid);
            }
            $gNavigation->deleteLastUrl();
            admRedirect($url(array('mode' => 'collections', 'status' => $getMode === 'collection_complete' ? 'completed' : 'discarded')));
            // => EXIT

        case 'sources':
            $page = (new SourcesPresenter($plugin, $sources))->create();
            $gNavigation->addUrl(CURRENT_URL, $page->getHeadline());
            $page->show();
            break;

        case 'migration':
        case 'migration_step_save':
        case 'migration_settings_save':
        case 'migration_tariffs':
        case 'migration_save':
        case 'migration_role':
        case 'migration_role_save':
        case 'migration_finish':
        case 'migration_finish_save':
            $controller = new AssistantController($gDb, $gCurrentOrgId, $plugin, $settings, $assistant, $migration, $service, $families, $members);
            if (str_ends_with($getMode, '_save')) {
                admRedirect($url($controller->save($getMode, $getYear, $_POST)));
                // => EXIT
            }
            $getKey = admFuncVariableIsValid($_GET, 'key', 'string');
            $page = $controller->createPage($getMode, $getYear, $getKey, admFuncVariableIsValid($_GET, 'added', 'int'));
            $wizard->apply($page, $getMode, $getYear, $gNavigation);
            $gNavigation->addUrl($url(array('mode' => $getMode) + ($getKey === '' ? array() : array('key' => $getKey))), $page->getHeadline());
            $page->show();
            break;

        case 'families':
            $getLinked = admFuncVariableIsValid($_GET, 'linked', 'int');
            $getRemoved = admFuncVariableIsValid($_GET, 'removed', 'int');
            $page = (new FamilyPresenter($plugin, $migration, $families, $members, $sources))->create($getStatus, $getLinked, $getRemoved);
            $wizard->apply($page, $getMode, $getYear, $gNavigation);
            // without the group, so that "back" leaves the list
            $gNavigation->addUrl($url(array('mode' => 'families')), $page->getHeadline());
            $page->show();
            break;

        case 'families_save':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');
            $source = $migration->getMembershipFee();
            if ($source === null) {
                throw new Exception('PLG_FINANCE_MIGRATION_NOT_FOUND');
            }

            $selection = $_POST['family'] ?? array();
            admRedirect($url(array('mode' => 'families', 'linked' => $families->link($source, is_array($selection) ? $selection : array()))));
            // => EXIT

        case 'families_undo':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $postRun = admFuncVariableIsValid($_POST, 'run', 'uuid', array('requireValue' => true));
            admRedirect($url(array('mode' => 'families', 'removed' => $families->undo($postRun))));
            // => EXIT

        case 'compare':
            $page = $comparison->create($getYear, $getStatus);
            $wizard->apply($page, $getMode, $getYear, $gNavigation);
            $gNavigation->addUrl($url(array('mode' => 'compare')), $page->getHeadline());
            $page->show();
            break;

        case 'compare_save':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $row = $comparison->getRows($getYear)['rows'][(int)($_POST['payer'] ?? 0)] ?? null;
            $text = $_POST['text'] ?? '';
            if ($row === null || !is_string($text)) {
                throw new Exception('PLG_FINANCE_COMPARE_CHANGED');
            }
            (new ComparisonService($gDb, $gCurrentOrgId))->explain($getYear, $row, $text);
            admRedirect($url(array('mode' => 'compare', 'year' => $getYear, 'status' => $getStatus)));
            // => EXIT

        case 'paid':
            $getAdded = admFuncVariableIsValid($_GET, 'added', 'int');
            $getRemoved = admFuncVariableIsValid($_GET, 'removed', 'int');
            $page = (new PaidFeePresenter($plugin, $paid, $payments, $members))->create($getYear, $getStatus, $getAdded, $getRemoved);
            $wizard->apply($page, $getMode, $getYear, $gNavigation);
            $gNavigation->addUrl($url(array('mode' => 'paid', 'year' => $getYear)), $page->getHeadline());
            $page->show();
            break;

        case 'paid_save':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $selection = $_POST['paid'] ?? array();
            admRedirect($url(array('mode' => 'paid', 'year' => $getYear, 'added' => $paid->transfer($getYear, is_array($selection) ? $selection : array()))));
            // => EXIT

        case 'paid_undo':
            SecurityUtils::validateCsrfToken($_POST['adm_csrf_token'] ?? '');

            $postRun = admFuncVariableIsValid($_POST, 'run', 'uuid', array('requireValue' => true));
            admRedirect($url(array('mode' => 'paid', 'year' => $getYear, 'removed' => $payments->undo($postRun))));
            // => EXIT

        case 'save_sources':
            $form = $gCurrentSession->getFormObject($_POST['adm_csrf_token'] ?? '');
            $sources->save($form->validate($_POST));

            $gNavigation->deleteLastUrl();
            echo json_encode(array('status' => 'success', 'url' => $gNavigation->getUrl()));
            break;
    }
} catch (Throwable $e) {
    handleException($e, in_array($getMode, array('modules_save', 'organizations_save', 'cash_settlement_save', 'cash_expense_save', 'cash_donation_save', 'cash_donation_notice_save', 'cash_datev_save', 'cash_item_save', 'cash_item_pay_save', 'cash_recurring_save', 'cash_recurring_delete', 'save', 'delete', 'fee_save', 'payment_save', 'account_save', 'newcomer_save', 'cash_account_save', 'cash_account_delete', 'cash_label_save', 'cash_label_delete', 'cash_numbers_save', 'cash_fees_setup_save', 'cash_entry_save', 'cash_entry_cancel_save', 'cash_entry_transfer_save', 'cash_entry_count_save', 'cash_statement_book_save', 'cash_statement_fee_save', 'cash_statement_rule_save', 'cash_statement_rule_delete', 'association_save', 'level_save', 'association_member_save', 'association_adopt_save', 'association_delete', 'level_delete', 'save_sources'), true));
}
