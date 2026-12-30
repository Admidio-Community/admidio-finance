<?php
/**
 ***********************************************************************************************
 * What has to be entered for new members
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use Admidio\Users\Entity\UserRelation;
use Admidio\Users\Entity\UserRelationType;
use AdmidioPlugin\Finance\Calculation\Newcomer;
use AdmidioPlugin\Finance\Calculation\Person;
use AdmidioPlugin\Finance\Calculation\Tariff;
use DateTimeImmutable;

/**
 * Enters everything a new member needs for the first fee in one step. Existing values are never
 * changed. The class does not depend on the page, so that another plugin can report an admission later on.
 */
final class AdmissionService
{
    /** Internal names of the profile fields for letters. */
    private const ADDRESS = array('STREET', 'POSTCODE', 'CITY');

    /** @var array<int,int> IDs of the roles with a tariff. */
    private readonly array $roleIds;

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The current organization.
     * @param MemberService $members For the members and their names.
     * @param MemberNumberService $numbers The member numbers.
     * @param array<int,Tariff> $tariffs The tariff list. Its roles decide who is a member.
     * @param array<string,mixed> $settings The values of Plugin::getSettingValues().
     * @param bool $canEdit Whether the current user may enter the values.
     * @param AccountService|null $accounts The accounts, null if the club does not use direct debits.
     */
    public function __construct(
        private readonly Database $db,
        private readonly int $organizationId,
        private readonly MemberService $members,
        private readonly MemberNumberService $numbers,
        private readonly array $tariffs,
        private readonly array $settings,
        public readonly bool $canEdit,
        private readonly ?AccountService $accounts = null
    ) {
        $this->roleIds = array_values(array_unique(array_filter(array_map(static fn (Tariff $tariff): ?int => $tariff->roleId, $tariffs))));
    }

    /**
     * Find the current members who joined recently. Whoever only changes from one tariff to another is not new.
     * @param string $since The first day that counts as recent.
     * @return array<int,Newcomer> Returns the new members by ID, the latest one first.
     * @throws Exception
     */
    public function getNewcomers(string $since): array
    {
        $begins = array_filter($this->members->getContinuousMembers($this->roleIds), static fn (string $begin): bool => $begin >= $since);
        if ($begins === array()) {
            return array();
        }

        $people = $this->getPeople();
        $numbers = $this->numbers->canCreateNumbers() ? $this->members->getMemberNumbers(array_keys($begins)) : null;
        $withNumber = $this->numbers->getOwners();
        $payers = array();
        foreach ($people as $person) {
            $payers += array_fill_keys($person->payerIds(), true);
        }
        $hasEntry = $this->getEntryField() !== null;
        $hasFamilies = $this->getRelationType() !== null;
        $contactFields = $this->getContactFields();
        $contacts = $this->members->getAddresses(array_keys($begins));
        $numberFields = $this->getNumberFieldNames();
        $hasAccounts = $this->accounts !== null && $this->accounts->hasFields();

        $newcomers = array();
        foreach ($begins as $userId => $begin) {
            $person = $people[$userId] ?? new Person($userId);
            $account = $hasAccounts ? $this->accounts->getAccount($userId) : null;
            $newcomers[$userId] = new Newcomer(
                $userId,
                $begin,
                $person->birthday,
                $numbers === null || !isset($withNumber[$userId]) ? null : ($numbers[$userId] ?? ''),
                $hasEntry ? (string)$person->entry : null,
                $hasFamilies ? $person->payerIds() : null,
                isset($payers[$userId]),
                array_values(array_filter($contactFields, static fn (string $name): bool => trim($contacts[$userId][$name] ?? '') === '')),
                $this->getEmptyNumbers($person, $numberFields),
                $account === null ? null : !$account->isEmpty(),
                $account !== null && $account->getIssues(DATE_NOW) === array()
            );
        }
        uasort($newcomers, static fn (Newcomer $a, Newcomer $b): int => array($b->begin, $b->id) <=> array($a->begin, $a->id));

        return $newcomers;
    }

    /**
     * @param string $uuid UUID of a person.
     * @return Newcomer Returns the current member with a tariff, no matter how long the membership lasts.
     * @throws Exception if there is no such member
     */
    public function getByUuid(string $uuid): Newcomer
    {
        $userId = (int)$this->db->queryPrepared('SELECT usr_id FROM ' . TBL_USERS . ' WHERE usr_uuid = ?', array($uuid))->fetchColumn();

        return $this->getNewcomers('')[$userId] ?? throw new Exception('PLG_FINANCE_NEW_GONE');
    }

    /**
     * @return bool Returns true if the club has selected a profile field for the date of accession.
     * @throws Exception
     */
    public function hasEntryField(): bool
    {
        return $this->getEntryField() !== null;
    }

    /**
     * @return bool Returns true if the club uses relationships to payers.
     * @throws Exception
     */
    public function hasFamilies(): bool
    {
        return $this->getRelationType() !== null;
    }

    /**
     * Find everybody who can pay for a person: current members who have no payer themselves and are not known to be minors.
     * @param int $userId ID of the person.
     * @return array<int,string> Returns the names by ID in alphabetical order. The date of birth is added to equal names.
     * @throws Exception
     */
    public function getCandidates(int $userId): array
    {
        $adult = (new DateTimeImmutable(DATE_NOW))->modify('-18 years')->format('Y-m-d');
        $people = array_filter($this->getPeople(), static fn (Person $person): bool => $person->id !== $userId && (string)$person->birthday <= $adult && $person->payerIds() === array() && ($person->exit === null || $person->exit >= DATE_NOW));
        $names = $this->members->getNames(array_keys($people));
        $counts = array_count_values($names);
        foreach ($names as $id => $name) {
            if ($counts[$name] > 1 && $people[$id]->birthday !== null) {
                $names[$id] = $name . ' (' . $people[$id]->birthday . ')';
            }
        }
        uasort($names, static fn (string $a, string $b): int => strcoll(mb_strtolower($a), mb_strtolower($b)));

        return $names;
    }

    /**
     * Enter what is missing. A value that exists already stays as it is, so a second call changes nothing.
     * @param int $userId ID of a current member with a tariff.
     * @param int|null $payerId Who pays for the person, null if nobody is to be entered.
     * @param string $entry The date of accession, empty if none is to be entered.
     * @param bool $withNumber True if the person gets the next member number.
     * @param string $birthday The date of birth, empty if none is to be entered.
     * @param array<string,string> $fields Values of Newcomer::getEmptyFields() by internal name. Empty ones are ignored.
     * @return void
     * @throws Exception if the user has no right to do it or a value is wrong. Then nothing is stored.
     */
    public function complete(int $userId, ?int $payerId, string $entry, bool $withNumber, string $birthday = '', array $fields = array()): void
    {
        if (!$this->canEdit) {
            throw new Exception('SYS_NO_RIGHTS');
        }
        $newcomer = $this->getNewcomers('')[$userId] ?? null;
        if ($newcomer === null) {
            throw new Exception('PLG_FINANCE_NEW_GONE');
        }
        if (!self::isPastDate($entry)) {
            throw new Exception('PLG_FINANCE_NEW_ENTRY_INVALID');
        }
        if (!self::isPastDate($birthday)) {
            throw new Exception('PLG_FINANCE_NEW_BIRTHDAY_INVALID');
        }
        if ($payerId !== null && $newcomer->canHavePayer() && !isset($this->getCandidates($userId)[$payerId])) {
            throw new Exception('PLG_FINANCE_INVALID_SELECTION');
        }
        $fields = array_filter(array_map(trim(...), array_intersect_key($fields, array_flip($newcomer->getEmptyFields(DATE_NOW)))), static fn (string $value): bool => $value !== '');
        $profiles = new ProfileFieldService($this->db, $this->organizationId);
        // Admidio checks the values. This has to happen before the transaction, so that nothing is half stored.
        $user = $profiles->loadUser($userId);
        foreach ($fields as $name => $value) {
            $user->setValue($name, $value);
        }

        $entryField = $this->getEntryField();
        $type = $this->getRelationType();
        $this->db->startTransaction();
        // everything is read again behind the lock, because somebody else may have entered it in the meantime
        $this->numbers->lock();
        $user = $profiles->loadUser($userId);
        foreach ($fields as $name => $value) {
            if (trim((string)$user->getValue($name, 'database')) === '') {
                $user->setValue($name, $value);
            }
        }
        if ($birthday !== '' && (string)$user->getValue('BIRTHDAY', 'database') === '') {
            $user->setValue('BIRTHDAY', $birthday);
        }
        if ($entry !== '' && $entryField !== null && (string)$user->getValue($entryField, 'database') === '') {
            $user->setValue($entryField, $entry);
        }
        if ($withNumber && $newcomer->number !== null && trim((string)$user->getValue($this->members->getMemberNumberField(), 'database')) === '') {
            $user->setValue($this->members->getMemberNumberField(), $this->numbers->takeNext());
        }
        $user->save();
        if ($payerId !== null && $type !== null && $newcomer->canHavePayer()) {
            $payers = $this->members->getPayers((string)$type->getValue('urt_uuid'));
            // neither a second payer nor a chain
            if (!isset($payers[$userId]) && !isset($payers[$payerId]) && !in_array($userId, array_merge(...array_values($payers)), true)) {
                self::connect($this->db, $type, $userId, $payerId);
            }
        }
        $this->db->endTransaction();
    }

    /**
     * Create the relationship to a payer in both directions, as Admidio does.
     * @param Database $db The database.
     * @param UserRelationType $type The type that leads to the payer.
     * @param int $memberId The person somebody else pays for.
     * @param int $payerId The payer.
     * @return int Returns the ID of the relationship that leads to the payer.
     * @throws Exception
     */
    public static function connect(Database $db, UserRelationType $type, int $memberId, int $payerId): int
    {
        $ids = array();
        foreach (array(array('urt_id', $memberId, $payerId), array('urt_id_inverse', $payerId, $memberId)) as $direction) {
            $relation = new UserRelation($db);
            $relation->setValue('ure_urt_id', (int)$type->getValue($direction[0]));
            $relation->setValue('ure_usr_id1', $direction[1]);
            $relation->setValue('ure_usr_id2', $direction[2]);
            $relation->save();
            $ids[] = (int)$relation->getValue('ure_id');
        }

        return $ids[0];
    }

    /**
     * @param string $value A date as YYYY-MM-DD or an empty text.
     * @return bool Returns true if the text is empty or a day that is not in the future.
     */
    private static function isPastDate(string $value): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $value === '' || ($date !== false && $date->format('Y-m-d') === $value && $value >= '1901-01-01' && $value <= DATE_NOW);
    }

    /**
     * @return array<int,Person> Returns everybody with a role this year by ID.
     * @throws Exception
     */
    private function getPeople(): array
    {
        return $this->members->getPeople((int)substr(DATE_NOW, 0, 4), $this->tariffs, $this->settings);
    }

    /**
     * @return bool Returns true if the club uses direct debits, but the profile fields for accounts are missing.
     * @throws Exception
     */
    public function isMissingAccountFields(): bool
    {
        return $this->accounts !== null && !$this->accounts->hasFields();
    }

    /**
     * An e-mail address is needed for the notification of direct debits and for payment requests, an address for letters.
     * @return array<int,string> Returns the internal names of the existing profile fields.
     */
    private function getContactFields(): array
    {
        global $gProfileFields;

        $names = self::ADDRESS;
        if ($this->accounts !== null || !empty($this->settings['finance_payment_requests'])) {
            array_unshift($names, 'EMAIL');
        }

        return array_values(array_filter($names, static fn (string $name): bool => (int)$gProfileFields->getProperty($name, 'usf_id') > 0));
    }

    /**
     * @return array<int,string> Returns the internal names of the profile fields that tariffs multiply with an amount by ID.
     * @throws Exception
     */
    private function getNumberFieldNames(): array
    {
        $ids = array_values(array_unique(array_filter(array_map(static fn (Tariff $tariff): ?int => $tariff->type === Tariff::TYPE_FIELD ? $tariff->fieldId : null, $this->tariffs))));
        if ($ids === array()) {
            return array();
        }
        $statement = $this->db->queryPrepared('SELECT usf_id, usf_name_intern FROM ' . TBL_USER_FIELDS . ' WHERE usf_id IN (' . Database::getQmForValues($ids) . ')', $ids);
        $names = array();
        while ($row = $statement->fetch()) {
            $names[(int)$row['usf_id']] = (string)$row['usf_name_intern'];
        }

        return $names;
    }

    /**
     * Find the empty numbers for the tariffs that apply to a person this year.
     * @param Person $person The person.
     * @param array<int,string> $names The names of getNumberFieldNames().
     * @return array<int,string> Returns the internal names of the profile fields.
     */
    private function getEmptyNumbers(Person $person, array $names): array
    {
        $year = (int)substr(DATE_NOW, 0, 4);
        // the age at the end of the year, the youngest one is a year less
        $age = $person->birthday === null ? null : $year - (int)substr($person->birthday, 0, 4);
        $empty = array();
        foreach ($this->tariffs as $tariff) {
            if ($tariff->type === Tariff::TYPE_FIELD && isset($names[$tariff->fieldId]) && $tariff->isValidIn($year)
                && array_key_exists((int)$tariff->roleId, $person->roles) && ($person->roleEnds[$tariff->roleId] ?? DATE_NOW) >= DATE_NOW
                && ($age === null || $tariff->allowsAge($age) || $tariff->allowsAge(max(0, $age - 1)))
                && trim((string)($person->fields[$tariff->fieldId] ?? '')) === '') {
                $empty[$tariff->fieldId] = $names[$tariff->fieldId];
            }
        }

        return array_values($empty);
    }

    /**
     * @return string|null Returns the internal name of the profile field with the date of accession, null if none is selected.
     * @throws Exception
     */
    private function getEntryField(): ?string
    {
        return (new SourceService($this->db, $this->organizationId))->getEntryField((string)($this->settings['finance_entry_field'] ?? ''));
    }

    /**
     * @return UserRelationType|null Returns the relationship type that leads to the payer, null if families are not used.
     * @throws Exception
     */
    private function getRelationType(): ?UserRelationType
    {
        $uuid = (string)($this->settings['finance_payer_relation_type'] ?? '');
        $type = new UserRelationType($this->db);

        return isset((new SourceService($this->db, $this->organizationId))->getRelationTypes()[$uuid]) && $type->readDataByUuid($uuid) ? $type : null;
    }
}
