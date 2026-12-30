<?php
/**
 ***********************************************************************************************
 * Pages for associations
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Presenter;

use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Language;
use Admidio\Infrastructure\Plugins\Plugin;
use Admidio\Infrastructure\Utils\SecurityUtils;
use Admidio\UI\Presenter\FormPresenter;
use Admidio\UI\Presenter\PagePresenter;
use AdmidioPlugin\Finance\Association\Association;
use AdmidioPlugin\Finance\Association\Level;
use AdmidioPlugin\Finance\Association\Membership;
use AdmidioPlugin\Finance\Calculation\Decimal;
use AdmidioPlugin\Finance\Service\AssociationMemberService;
use AdmidioPlugin\Finance\Export\Table;
use AdmidioPlugin\Finance\Service\AssociationReportService;
use AdmidioPlugin\Finance\Service\AssociationService;
use AdmidioPlugin\Finance\Service\MemberService;

/**
 * Sets up associations and shows who belongs to them.
 */
final class AssociationPresenter
{
    use PluginPages;

    /** Value of the filter for ended memberships. */
    public const ENDED = 'ended';

    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param AssociationService $associations The associations.
     * @param AssociationMemberService $memberships Who belongs to them.
     * @param MemberService $members For names and UUIDs.
     */
    public function __construct(private readonly Plugin $plugin, private readonly AssociationService $associations, private readonly AssociationMemberService $memberships, private readonly MemberService $members)
    {
    }

    /**
     * Create the page with all associations and their levels.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createList(): PagePresenter
    {
        global $gL10n;

        $page = $this->createPage('adm_finance_associations', $gL10n->get('PLG_FINANCE_ASSOCIATIONS'));
        $cards = array();
        foreach ($this->associations->getAll() as $association) {
            $memberships = array_filter($this->memberships->getMemberships($association), static fn (Membership $membership): bool => $membership->isCurrent(DATE_NOW));
            $levels = array();
            foreach ($association->levels as $level) {
                $levels[] = array(
                    'id' => 'adm_finance_level_' . $level->uuid,
                    'uuid' => $level->uuid,
                    'name' => $level->name,
                    'amount' => $level->amount === null || !$association->isCollected ? '' : Money::format($level->amount),
                    'details' => self::describeLevel($level),
                    'count' => count(array_filter($memberships, static fn (Membership $membership): bool => $membership->levelId === $level->id)),
                    'actions' => $this->getActions('level', $level->uuid, $level->name)
                );
            }
            $cards[] = array(
                'id' => 'adm_finance_association_' . $association->uuid,
                'uuid' => $association->uuid,
                'name' => $association->name,
                'short' => $association->short,
                'kind' => $gL10n->get($association->isCollected ? 'PLG_FINANCE_ASSOCIATION_KIND_COLLECT' : 'PLG_FINANCE_ASSOCIATION_KIND_REPORT')
                    . ($association->isCollected && $association->period === Association::PERIOD_MONTH ? ' ' . $gL10n->get('PLG_FINANCE_ASSOCIATION_KIND_MONTH') : ''),
                'count' => count($memberships),
                'levels' => $levels,
                'actions' => $this->getActions('association', $association->uuid, $association->name),
                'urlMembers' => $this->url('association_members', array('uuid' => $association->uuid)),
                'urlLevel' => $this->url('level_edit', array('association' => $association->uuid))
            );
        }
        $page->assignSmartyVariable('associations', $cards);
        $page->assignSmartyVariable('urlAdd', $this->url('association_edit'));
        $page->addTemplateFile('finance.associations.tpl');

        return $page;
    }

    /**
     * Create the page with the form of an association.
     * @param string $uuid UUID of the association, empty for a new one.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createForm(string $uuid): PagePresenter
    {
        global $gL10n, $gProfileFields;

        $association = $uuid === '' ? null : $this->associations->get($uuid);
        $page = $this->createPage('adm_finance_association_edit', $gL10n->get($association === null ? 'PLG_FINANCE_ASSOCIATION_ADD' : 'PLG_FINANCE_ASSOCIATION_EDIT'));
        $form = new FormPresenter('adm_finance_association_form', 'finance.simple.form.tpl', $this->url('association_save', array('uuid' => $uuid)), $page);
        $form->addInput('name', $gL10n->get('SYS_NAME'), SecurityUtils::encodeHTML($association->name ?? ''), array('maxLength' => 100, 'property' => FormPresenter::FIELD_REQUIRED));
        $form->addInput('short', $gL10n->get('PLG_FINANCE_ASSOCIATION_SHORT'), SecurityUtils::encodeHTML($association->short ?? ''), array('maxLength' => 20, 'helpTextId' => 'PLG_FINANCE_ASSOCIATION_SHORT_DESC'));
        $form->addCheckbox('collected', $gL10n->get('PLG_FINANCE_ASSOCIATION_COLLECTED'), $association->isCollected ?? false, array('helpTextId' => 'PLG_FINANCE_ASSOCIATION_COLLECTED_DESC'));
        $form->addSelectBox('period', $gL10n->get('PLG_FINANCE_ASSOCIATION_PERIOD'), array(
            Association::PERIOD_YEAR => $gL10n->get('PLG_FINANCE_ASSOCIATION_PERIOD_YEAR'),
            Association::PERIOD_MONTH => $gL10n->get('PLG_FINANCE_ASSOCIATION_PERIOD_MONTH')
        ), array('defaultValue' => $association->period ?? Association::PERIOD_YEAR, 'showContextDependentFirstEntry' => false, 'helpTextId' => 'PLG_FINANCE_ASSOCIATION_PERIOD_DESC'));
        $page->addJavascript('
            function financeShowPeriod() {
                $("#period_group").toggle($("#collected").is(":checked"));
            }
            $("#collected").on("change", financeShowPeriod);
            financeShowPeriod();', true);
        $form->addMultilineTextInput('text', $gL10n->get('PLG_FINANCE_ASSOCIATION_TEXT'), SecurityUtils::encodeHTML($association->text ?? ''), 3, array('maxLength' => 500, 'helpTextId' => 'PLG_FINANCE_ASSOCIATION_TEXT_DESC'));
        $fields = array(Association::FIELD_BEGIN => $gL10n->get('PLG_FINANCE_MEMBER_BEGIN'), Association::FIELD_MEMBERNUMBER => $gL10n->get('PLG_FINANCE_FIELD_MEMBERNUMBER'));
        foreach (Association::PROFILE_FIELDS as $name) {
            if ((int)$gProfileFields->getProperty($name, 'usf_id') > 0) {
                $fields[$name] = SecurityUtils::encodeHTML(Language::translateIfTranslationStrId((string)$gProfileFields->getProperty($name, 'usf_name')));
            }
        }
        $form->addSelectBox('fields', $gL10n->get('PLG_FINANCE_ASSOCIATION_FIELDS'), $fields, array('defaultValue' => $association->fields ?? array(), 'multiselect' => true, 'helpTextId' => 'PLG_FINANCE_ASSOCIATION_FIELDS_DESC'));

        return $this->finishForm($page, $form, array('name' => 'input', 'short' => 'input', 'collected' => 'checkbox', 'period' => 'select', 'text' => 'multiline', 'fields' => 'select'), $gL10n->get('PLG_FINANCE_ASSOCIATION'));
    }

    /**
     * Create the page with the form of a level.
     * @param Association $association The association.
     * @param Level|null $level The level, null for a new one.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createLevelForm(Association $association, ?Level $level): PagePresenter
    {
        global $gL10n, $gSettingsManager;

        $page = $this->createPage('adm_finance_level_edit', $gL10n->get($level === null ? 'PLG_FINANCE_LEVEL_ADD' : 'PLG_FINANCE_LEVEL_EDIT'));
        $form = new FormPresenter('adm_finance_level_form', 'finance.simple.form.tpl', $this->url('level_save', array('association' => $association->uuid, 'uuid' => $level->uuid ?? '')), $page);
        $elements = array('name' => 'input', 'amount' => 'input', 'text' => 'multiline', 'age_from' => 'input', 'age_to' => 'input', 'main' => 'checkbox', 'proof' => 'checkbox', 'offered' => 'checkbox');
        $form->addInput('name', $gL10n->get('PLG_FINANCE_LEVEL'), SecurityUtils::encodeHTML($level->name ?? ''), array('maxLength' => 100, 'property' => FormPresenter::FIELD_REQUIRED, 'helpTextId' => 'PLG_FINANCE_LEVEL_DESC'));
        $amount = ($level->amount ?? null) === null ? '' : Decimal::format($level->amount, $gL10n->getLanguage());
        if ($association->isCollected) {
            $form->addInput('amount', $gL10n->get('PLG_FINANCE_LEVEL_AMOUNT'), $amount, array('maxLength' => 20, 'helpTextId' => array('PLG_FINANCE_LEVEL_AMOUNT_DESC', array(SecurityUtils::encodeHTML($gSettingsManager->getString('system_currency'))))));
        } else {
            unset($elements['amount']);
        }
        $form->addMultilineTextInput('text', $gL10n->get('PLG_FINANCE_LEVEL_TEXT'), SecurityUtils::encodeHTML($level->text ?? ''), 2, array('maxLength' => 250, 'helpTextId' => 'PLG_FINANCE_LEVEL_TEXT_DESC'));
        $age = array('type' => 'number', 'minNumber' => 0, 'maxNumber' => 150, 'step' => 1);
        $form->addInput('age_from', $gL10n->get('PLG_FINANCE_AGE_FROM'), (string)($level->ageFrom ?? ''), $age);
        $form->addInput('age_to', $gL10n->get('PLG_FINANCE_AGE_TO'), (string)($level->ageTo ?? ''), $age + array('helpTextId' => 'PLG_FINANCE_LEVEL_AGE_DESC'));
        $form->addCheckbox('main', $gL10n->get('PLG_FINANCE_LEVEL_MAIN'), $level->isMainRequired ?? false, array('helpTextId' => 'PLG_FINANCE_LEVEL_MAIN_DESC'));
        $form->addCheckbox('proof', $gL10n->get('PLG_FINANCE_LEVEL_PROOF'), $level->isProofRequired ?? false, array('helpTextId' => 'PLG_FINANCE_LEVEL_PROOF_DESC'));
        $form->addCheckbox('offered', $gL10n->get('PLG_FINANCE_LEVEL_OFFERED'), $level->isOffered ?? true, array('helpTextId' => 'PLG_FINANCE_LEVEL_OFFERED_DESC'));

        return $this->finishForm($page, $form, $elements, $association->name);
    }

    /**
     * Create the page that shows who belongs to an association.
     * @param Association $association The association.
     * @param string $filter UUID of a level, ENDED, or empty for all current memberships.
     * @param int|null $adopted Number of people that have just been entered from a role.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createMembers(Association $association, string $filter = '', ?int $adopted = null): PagePresenter
    {
        global $gL10n;

        $memberships = $this->memberships->getMemberships($association);
        $names = $this->members->getNames(array_keys($memberships));
        $uuids = $this->members->getUuids(array_keys($memberships));
        $club = $this->memberships->getClubMembers();
        $current = array_filter($memberships, static fn (Membership $membership): bool => $membership->isCurrent(DATE_NOW));
        $ended = array_diff_key($memberships, $current);
        $shown = $filter === self::ENDED ? $ended : array_filter($current, static fn (Membership $membership): bool => $filter === '' || $association->levels[$membership->levelId]->uuid === $filter);
        uksort($shown, static fn (int $a, int $b): int => strcoll(mb_strtolower($names[$a] ?? '?'), mb_strtolower($names[$b] ?? '?')));

        $people = array();
        foreach ($shown as $userId => $membership) {
            $people[] = array(
                'name' => $names[$userId] ?? '?',
                'level' => $association->levels[$membership->levelId]->name,
                'number' => $membership->number,
                'reported' => $membership->reported === '' ? '' : PaymentPresenter::formatDate(substr($membership->reported, 0, 10)),
                'main' => $membership->getMain(),
                'begin' => PaymentPresenter::formatDate($membership->begin),
                'end' => $membership->end === '' ? '' : PaymentPresenter::formatDate($membership->end),
                'issues' => $filter === self::ENDED ? array() : array_map(static fn (string $code): string => self::describeIssue($code, $association), $membership->getIssues($association, isset($club[$userId]))),
                'urlEdit' => $this->memberships->canEdit ? $this->url('association_member', array('uuid' => $association->uuid, 'person' => $uuids[$userId] ?? '')) : ''
            );
        }
        $filters = array('' => array($gL10n->get('SYS_ALL'), count($current)));
        foreach ($association->levels as $level) {
            $filters[$level->uuid] = array($level->name, count(array_filter($current, static fn (Membership $membership): bool => $membership->levelId === $level->id)));
        }
        if ($ended !== array()) {
            $filters[self::ENDED] = array($gL10n->get('PLG_FINANCE_MEMBER_ENDED'), count($ended));
        }

        $page = $this->createPage('adm_finance_association_members', SecurityUtils::encodeHTML($association->name));
        $page->assignSmartyVariable('people', $people);
        $page->assignSmartyVariable('adopted', $adopted);
        $page->assignSmartyVariable('label', $association->getLabel());
        $page->assignSmartyVariable('hasLevels', $association->levels !== array());
        $page->assignSmartyVariable('canEdit', $this->memberships->canEdit);
        $page->assignSmartyVariable('filters', array_map(fn (string|int $key, array $entry): array => array(
            'title' => $entry[0], 'count' => $entry[1], 'isCurrent' => (string)$key === $filter, 'url' => $this->url('association_members', array('uuid' => $association->uuid) + ((string)$key === '' ? array() : array('level' => $key)))
        ), array_keys($filters), $filters));
        $page->assignSmartyVariable('urlSetup', $this->url('associations'));
        $page->assignSmartyVariable('urlReport', $this->url('association_report', array('uuid' => $association->uuid)));
        $page->assignSmartyVariable('urlAdd', $this->url('association_member', array('uuid' => $association->uuid)));
        $page->assignSmartyVariable('urlAdopt', $this->url('association_adopt', array('uuid' => $association->uuid)));
        $page->addTemplateFile('finance.association.members.tpl');

        return $page;
    }

    /**
     * Create the page with the list for the association.
     * @param Association $association The association.
     * @param AssociationReportService $reports Creates the list.
     * @param string $kind One of AssociationReportService::KINDS.
     * @param string $since The first day of the list as YYYY-MM-DD.
     * @param string $level UUID of a level, empty for all.
     * @param int|null $marked Number of people who have just been marked as reported.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createReport(Association $association, AssociationReportService $reports, string $kind, string $since, string $level, ?int $marked): PagePresenter
    {
        global $gL10n, $gCurrentSession;

        $entries = $reports->getEntries($association, $kind, $since, $level);
        $names = $this->members->getNames(array_keys($entries));
        $club = $this->memberships->getClubMembers();
        $isOpen = $kind === AssociationReportService::OPEN;
        $types = $isOpen ? $reports->getTypes($association, $entries) : array();
        $rows = array();
        foreach ($entries as $userId => $entry) {
            $type = $types[$userId]['type'] ?? '';
            $isLeaving = $type === AssociationReportService::LEAVE || $kind === AssociationReportService::LEFT_SINCE;
            $issues = $entry->getIssues($association, $isLeaving || isset($club[$userId]));
            $reported = $isLeaving ? $entry->endReported : $entry->reported;
            $rows[] = array(
                'name' => $names[$userId] ?? '?',
                'level' => $association->levels[$entry->levelId]->name,
                'number' => $entry->number,
                'main' => $entry->getMain(),
                'type' => $type === '' ? '' : AssociationReportService::describeType($type),
                'changes' => implode(', ', $types[$userId]['changes'] ?? array()),
                'end' => $entry->end === '' ? '' : PaymentPresenter::formatDate($entry->end),
                'reported' => $reported === '' ? '' : PaymentPresenter::formatDate(substr($reported, 0, 10)),
                // whoever leaves needs no proof or consent any more
                'issues' => array_map(static fn (string $code): string => self::describeIssue($code, $association), $isLeaving ? array_intersect($issues, array(Membership::NUMBER)) : $issues)
            );
        }
        $parameters = array('uuid' => $association->uuid, 'kind' => $kind, 'since' => $since) + ($level === '' ? array() : array('level' => $level));

        $page = $this->createPage('adm_finance_association_report', $gL10n->get('PLG_FINANCE_REPORT'));
        $page->assignSmartyVariable('association', $association->name);
        $page->assignSmartyVariable('label', $association->getLabel());
        $page->assignSmartyVariable('rows', $rows);
        $page->assignSmartyVariable('marked', $marked);
        $page->assignSmartyVariable('kinds', array(
            AssociationReportService::OPEN => $gL10n->get('PLG_FINANCE_REPORT_OPEN'),
            AssociationReportService::SINCE => $gL10n->get('PLG_FINANCE_REPORT_SINCE'),
            AssociationReportService::LEFT_SINCE => $gL10n->get('PLG_FINANCE_REPORT_LEFT_SINCE'),
            AssociationReportService::ALL => $gL10n->get('PLG_FINANCE_REPORT_ALL')
        ));
        $page->assignSmartyVariable('kind', $kind);
        $page->assignSmartyVariable('missingEnds', $isOpen || $kind === AssociationReportService::LEFT_SINCE ? implode('; ', $reports->getMissingEnds($association)) : '');
        $page->assignSmartyVariable('urlMembers', $this->url('association_members', array('uuid' => $association->uuid)));
        $page->assignSmartyVariable('since', $since);
        $page->assignSmartyVariable('level', $level);
        $page->assignSmartyVariable('levels', array_column(array_map(static fn (Level $entry): array => array($entry->uuid, $entry->name), $association->levels), 1, 0));
        $page->assignSmartyVariable('uuid', $association->uuid);
        $page->assignSmartyVariable('urlPage', $this->plugin->getUrl('index.php'));
        $page->assignSmartyVariable('exports', array(array(
            'title' => $gL10n->get('PLG_FINANCE_MEMBER_COUNT', array((string)count($rows))),
            'xlsx' => $this->url('association_export', $parameters + array('format' => Table::XLSX)),
            'csv' => $this->url('association_export', $parameters + array('format' => Table::CSV))
        )));
        $page->assignSmartyVariable('urlMark', $this->url('association_reported', $parameters));
        $page->assignSmartyVariable('openPeople', $isOpen ? implode(',', $this->members->getUuids(array_keys($entries))) : '');
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->addTemplateFile('finance.association.report.tpl');

        return $page;
    }

    /**
     * Create the page with the form for the membership of one person.
     * @param Association $association The association.
     * @param string $personUuid UUID of the person, empty to choose one.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createMemberForm(Association $association, string $personUuid): PagePresenter
    {
        global $gL10n, $gCurrentSession;

        $this->requireEdit($association);
        $memberships = $this->memberships->getMemberships($association);
        $userId = (int)array_search($personUuid, $this->members->getUuids(array_keys($memberships)), true);
        $membership = $memberships[$userId] ?? null;
        if ($personUuid !== '' && $membership === null) {
            throw new Exception('PLG_FINANCE_ASSOCIATION_GONE');
        }

        $name = $membership === null ? '' : ($this->members->getNames(array($userId))[$userId] ?? '?');
        $label = $association->getLabel();
        $page = $this->createPage('adm_finance_association_member', $gL10n->get($membership === null ? 'PLG_FINANCE_MEMBER_ADD' : 'PLG_FINANCE_MEMBER_EDIT'));
        $form = new FormPresenter('adm_finance_member_form', 'finance.association.member.tpl', $this->url('association_member_save', array('uuid' => $association->uuid, 'person' => $personUuid)), $page);
        if ($membership === null) {
            $candidates = array_map(SecurityUtils::encodeHTML(...), array_diff_key($this->memberships->getClubMembers(), $memberships));
            $form->addSelectBox('person', $gL10n->get('PLG_FINANCE_MEMBER_PERSON'), $candidates, array('property' => FormPresenter::FIELD_REQUIRED, 'search' => true));
        }
        $levels = $main = $proof = array();
        foreach ($association->levels as $level) {
            $levels[$level->uuid] = SecurityUtils::encodeHTML($level->name);
            $main[$level->uuid] = $level->isMainRequired;
            $proof[$level->uuid] = $level->isProofRequired;
        }
        $form->addSelectBox('level', $gL10n->get('PLG_FINANCE_LEVEL'), $levels, array('property' => FormPresenter::FIELD_REQUIRED, 'showContextDependentFirstEntry' => $membership === null && count($levels) > 1, 'defaultValue' => $membership === null ? (count($levels) === 1 ? array_key_first($levels) : '') : $association->levels[$membership->levelId]->uuid));
        $form->addInput('number', $gL10n->get('PLG_FINANCE_MEMBER_NUMBER', array(SecurityUtils::encodeHTML($label))), SecurityUtils::encodeHTML($membership->number ?? ''), array('maxLength' => 50, 'helpTextId' => 'PLG_FINANCE_MEMBER_NUMBER_DESC'));
        $form->addInput('begin', $gL10n->get('PLG_FINANCE_MEMBER_BEGIN'), $membership->begin ?? DATE_NOW, array('type' => 'date', 'property' => FormPresenter::FIELD_REQUIRED));
        $form->addInput('end', $gL10n->get('PLG_FINANCE_MEMBER_END'), $membership->end ?? '', array('type' => 'date', 'helpTextId' => 'PLG_FINANCE_MEMBER_END_DESC'));
        $form->addInput('main_last_name', $gL10n->get('SYS_LASTNAME'), SecurityUtils::encodeHTML($membership->mainLastName ?? ''), array('maxLength' => 100, 'autocomplete' => 'off'));
        $form->addInput('main_first_name', $gL10n->get('SYS_FIRSTNAME'), SecurityUtils::encodeHTML($membership->mainFirstName ?? ''), array('maxLength' => 100, 'autocomplete' => 'off'));
        $form->addInput('main_number', $gL10n->get('PLG_FINANCE_MEMBER_NUMBER', array(SecurityUtils::encodeHTML($label))), SecurityUtils::encodeHTML($membership->mainNumber ?? ''), array('maxLength' => 50));
        $form->addCheckbox('proven', $gL10n->get('PLG_FINANCE_MEMBER_PROVEN'), $membership->isProven ?? false);
        if (!$association->isCollected) {
            $form->addInput('consent', $gL10n->get('PLG_FINANCE_MEMBER_CONSENT'), $membership->consentDate ?? '', array('type' => 'date', 'helpTextId' => 'PLG_FINANCE_MEMBER_CONSENT_DESC'));
        }
        $form->addSubmitButton('adm_button_save', $gL10n->get('SYS_SAVE'), array('icon' => 'bi-check-lg', 'class' => 'offset-sm-3'));

        // only what the selected level needs is visible
        $page->addJavascript('
            (function (parts) {
                var level = document.getElementById("level");
                var update = function () {
                    Object.keys(parts).forEach(function (id) { document.getElementById(id).hidden = !parts[id][level.value]; });
                };
                level.addEventListener("change", update);
                update();
            })(' . json_encode(array('adm_finance_member_main' => $main, 'adm_finance_member_proof' => $proof)) . ');', true);
        $page->assignSmartyVariable('title', $name === '' ? $association->name : $name . ' · ' . $label);
        $page->assignSmartyVariable('isNew', $membership === null);
        $page->assignSmartyVariable('urlDelete', $this->url('association_member_delete', array('uuid' => $association->uuid, 'person' => $personUuid)));
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $form->addToHtmlPage();
        $gCurrentSession->addFormObject($form);

        return $page;
    }

    /**
     * Create the page to enter all members of a role.
     * @param Association $association The association.
     * @param array<int,array{int,string,string}> $roles The entries of TariffService::getRoles().
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createAdoption(Association $association, array $roles): PagePresenter
    {
        global $gL10n;

        $this->requireEdit($association);
        $page = $this->createPage('adm_finance_association_adopt', $gL10n->get('PLG_FINANCE_ADOPT'));
        $form = new FormPresenter('adm_finance_adopt_form', 'finance.simple.form.tpl', $this->url('association_adopt_save', array('uuid' => $association->uuid)), $page);
        $entries = array_map(static fn (array $role): array => array($role[0], SecurityUtils::encodeHTML(Language::translateIfTranslationStrId($role[1])), Language::translateIfTranslationStrId($role[2])), $roles);
        $form->addSelectBox('role', $gL10n->get('SYS_ROLE'), $entries, array('property' => FormPresenter::FIELD_REQUIRED, 'search' => true, 'helpTextId' => 'PLG_FINANCE_ADOPT_ROLE_DESC'));
        $levels = array();
        foreach ($association->levels as $level) {
            $levels[$level->uuid] = SecurityUtils::encodeHTML($level->name);
        }
        $form->addSelectBox('level', $gL10n->get('PLG_FINANCE_LEVEL'), $levels, array('property' => FormPresenter::FIELD_REQUIRED));

        return $this->finishForm($page, $form, array('role' => 'select', 'level' => 'select'), $association->name, $association->isCollected ? $gL10n->get('PLG_FINANCE_ADOPT_WARNING') : '');
    }

    /**
     * @param string $code A constant of Membership.
     * @param Association $association The association, which is named in the text.
     * @return string Returns the text.
     */
    public static function describeIssue(string $code, Association $association): string
    {
        global $gL10n;

        return $gL10n->get(match ($code) {
            Membership::NUMBER => 'PLG_FINANCE_ISSUE_NUMBER',
            Membership::MAIN => 'PLG_FINANCE_ISSUE_MAIN',
            Membership::PROOF => 'PLG_FINANCE_ISSUE_PROOF',
            Membership::CONSENT => 'PLG_FINANCE_ISSUE_CONSENT',
            default => 'PLG_FINANCE_ISSUE_LEFT'
        }, array($association->getLabel()));
    }

    /**
     * @param Level $level A level.
     * @return array<int,string> Returns what is special about it.
     */
    private static function describeLevel(Level $level): array
    {
        global $gL10n;

        $details = array();
        if ($level->ageFrom !== null || $level->ageTo !== null) {
            $details[] = $gL10n->get('PLG_FINANCE_AGE') . ': ' . ($level->ageFrom ?? 0) . '–' . ($level->ageTo ?? '');
        }
        if ($level->isMainRequired) {
            $details[] = $gL10n->get('PLG_FINANCE_LEVEL_MAIN');
        }
        if ($level->isProofRequired) {
            $details[] = $gL10n->get('PLG_FINANCE_LEVEL_PROOF');
        }
        if (!$level->isOffered) {
            $details[] = $gL10n->get('PLG_FINANCE_LEVEL_HIDDEN');
        }

        return $details;
    }

    /**
     * @param Association $association The association.
     * @return void
     * @throws Exception if the user must not enter anything or there is no level to choose
     */
    private function requireEdit(Association $association): void
    {
        if (!$this->memberships->canEdit) {
            throw new Exception('SYS_NO_RIGHTS');
        }
        if ($association->levels === array()) {
            throw new Exception('PLG_FINANCE_LEVEL_NONE');
        }
    }
}
