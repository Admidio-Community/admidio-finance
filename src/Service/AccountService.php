<?php
/**
 ***********************************************************************************************
 * Accounts and mandates in the profile fields
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use Admidio\Users\Entity\User;
use AdmidioPlugin\Finance\DirectDebit\Account;
use AdmidioPlugin\Finance\DirectDebit\Iban;
use AdmidioPlugin\Finance\DirectDebit\MandateReference;
use InvalidArgumentException;

/**
 * Reads and changes accounts and mandates. They are stored in the profile fields that the plugin Mitgliedsbeitrag
 * uses as well, so nobody has to copy them. The account belongs to the person, the mandate to one organization.
 */
final class AccountService
{
    /** Internal names of the fields, in the order of the parameters of Account. True: one field per organization. */
    private const FIELDS = array(
        'IBAN' => false, 'BIC' => false, 'BANK' => false, 'DEBTOR' => false, 'MANDATEID' => true, 'MANDATEDATE' => true,
        'ORIG_MANDATEID' => true, 'ORIG_IBAN' => false, 'ORIG_DEBTOR_AGENT' => false
    );

    /** Longest value of the free texts. */
    public const TEXT_LENGTH = 70;

    private readonly ProfileFieldService $fields;

    /** @var array<int,Account>|null */
    private ?array $accounts = null;

    /** @var array<string,int>|null */
    private ?array $references = null;

    /** @var array<string,int>|null */
    private ?array $collected = null;

    /** @var array<int,string>|null */
    private ?array $memberNumbers = null;

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The organization whose mandates are managed.
     * @param string $prefix Beginning of new mandate references.
     * @param bool $canEdit Whether the current user may see and change accounts, see Extension::canManageAccounts().
     * @param MemberService|null $numbers Reads the member numbers for new mandate references, null to use the ID of the person.
     */
    public function __construct(private readonly Database $db, private readonly int $organizationId, private readonly string $prefix, public readonly bool $canEdit, private readonly ?MemberService $numbers = null)
    {
        $this->fields = new ProfileFieldService($db, $organizationId);
    }

    /**
     * @return bool Returns true if all profile fields exist.
     * @throws Exception
     */
    public function hasFields(): bool
    {
        return $this->getMissingFields() === array();
    }

    /**
     * Create the missing profile fields with the names that Mitgliedsbeitrag uses. Only people who may edit a
     * profile can see them. They stay when this plugin is removed.
     * @return void
     * @throws Exception
     */
    public function createFields(): void
    {
        global $gL10n, $gProfileFields;

        $missing = $this->getMissingFields();
        if ($missing === array()) {
            return;
        }

        $this->db->startTransaction();
        foreach ($missing as $name) {
            $perOrganization = self::FIELDS[$name];
            $categoryId = $this->fields->getCategory(
                $perOrganization ? 'MANDATE' . $this->organizationId : 'ACCOUNT_DATA',
                $gL10n->get($perOrganization ? 'PLG_FINANCE_FIELDS_MANDATE' : 'PLG_FINANCE_FIELDS_ACCOUNT'),
                $perOrganization
            );
            $this->fields->create($categoryId, $this->fieldName($name), $gL10n->get('PLG_FINANCE_FIELD_' . $name), $name === 'MANDATEDATE' ? 'DATE' : 'TEXT', $perOrganization || str_starts_with($name, 'ORIG_'));
        }
        $this->db->endTransaction();
        $gProfileFields->readProfileFields($this->organizationId);
    }

    /**
     * Read all accounts and mandates.
     * @return array<int,Account> Returns the accounts by user ID, only of people with at least one value.
     * @throws Exception
     */
    public function getAccounts(): array
    {
        if ($this->accounts !== null) {
            return $this->accounts;
        }

        $names = array_map($this->fieldName(...), array_keys(self::FIELDS));
        $statement = $this->db->queryPrepared(
            'SELECT usd_usr_id, usf_name_intern, usd_value
               FROM ' . TBL_USER_DATA . '
         INNER JOIN ' . TBL_USER_FIELDS . ' ON usf_id = usd_usf_id
         INNER JOIN ' . TBL_USERS . ' ON usr_id = usd_usr_id
              WHERE usf_name_intern IN (' . Database::getQmForValues($names) . ')
                AND usr_valid = true',
            $names
        );
        $values = array();
        while ($row = $statement->fetch()) {
            $values[(int)$row['usd_usr_id']][(string)$row['usf_name_intern']] = trim((string)$row['usd_value']);
        }

        return $this->accounts = array_map(
            static fn (array $user): Account => new Account(...array_map(static fn (string $name): string => $user[$name] ?? '', $names)),
            $values
        );
    }

    /**
     * @param int $userId ID of a person.
     * @return Account Returns the account, an empty one if there is none.
     * @throws Exception
     */
    public function getAccount(int $userId): Account
    {
        return $this->getAccounts()[$userId] ?? new Account();
    }

    /**
     * Count who uses a reference. It should never be more than one person.
     * @return array<string,int> Returns the number of people by MandateReference::key().
     * @throws Exception
     */
    public function getReferences(): array
    {
        if ($this->references !== null) {
            return $this->references;
        }

        $references = array();
        foreach ($this->getAccounts() as $account) {
            $keys = array_unique(array_map(MandateReference::key(...), array_filter(array($account->reference, $account->originalReference), static fn (string $reference): bool => $reference !== '')));
            foreach ($keys as $key) {
                $references[$key] = ($references[$key] ?? 0) + 1;
            }
        }

        return $this->references = $references;
    }

    /**
     * Suggest a reference that nobody uses.
     * @param int $userId ID of the person.
     * @param array<int,string> $reserved References that were suggested for others at the same time.
     * @return string Returns the reference.
     * @throws Exception if the prefix in the preferences is not allowed
     */
    public function suggestReference(int $userId, array $reserved = array()): string
    {
        $account = $this->getAccount($userId);
        try {
            $this->memberNumbers ??= $this->numbers?->getMemberNumbers() ?? array();
            $used = $this->getReferences() + $this->getCollectedReferences() + array_fill_keys(array_map(MandateReference::key(...), $reserved), 1);

            return MandateReference::next($this->prefix, $userId, array($account->reference, $account->originalReference), $used, $this->memberNumbers[$userId] ?? '');
        } catch (InvalidArgumentException) {
            throw new Exception('PLG_FINANCE_MANDATE_PREFIX_INVALID', array(MandateReference::PREFIX_LENGTH));
        }
    }

    /**
     * Save a changed account.
     * @param string $userUuid UUID of the person.
     * @param array<string,mixed> $values The values that FormPresenter::validate() returned.
     * @return void
     * @throws Exception if the change is not possible or somebody else was faster
     */
    public function save(string $userUuid, array $values): void
    {
        $user = $this->getUser($userUuid);
        $userId = (int)$user->getValue('usr_id');
        $text = static fn (string $name): string => trim((string)($values[$name] ?? ''));
        $old = $this->getAccount($userId);
        if (!hash_equals(self::getFingerprint($old), $text('fingerprint'))) {
            throw new Exception('PLG_FINANCE_ACCOUNT_OUTDATED');
        }
        foreach (array('bank', 'holder') as $name) {
            if (mb_strlen($text($name)) > self::TEXT_LENGTH) {
                throw new Exception('PLG_FINANCE_INVALID_SELECTION');
            }
        }

        try {
            $new = $old->change($text('kind'), new Account($text('iban'), $text('bic'), $text('bank'), $text('holder'), $text('reference'), $text('date')), DATE_NOW);
        } catch (InvalidArgumentException $exception) {
            throw new Exception('PLG_FINANCE_' . $exception->getMessage());
        }

        if (MandateReference::key($new->reference) !== MandateReference::key($old->reference)) {
            foreach ($this->getAccounts() as $otherId => $other) {
                if ($otherId !== $userId && $new->reference !== '' && in_array(MandateReference::key($new->reference), array(MandateReference::key($other->reference), MandateReference::key($other->originalReference)), true)) {
                    throw new Exception('PLG_FINANCE_ACCOUNT_REFERENCE_USED');
                }
            }
        }

        $this->store($user, $new);
        $this->accounts = $this->references = null;
    }

    /**
     * Give a mandate reference to everybody who has a correct account but no reference. Nothing is overwritten.
     * @param array<int,int> $userIds IDs of the payers.
     * @return int Returns the number of new references.
     * @throws Exception
     */
    public function assignReferences(array $userIds): int
    {
        $this->checkRights();
        $references = $this->suggestReferences($userIds);

        $this->db->startTransaction();
        foreach ($references as $userId => $reference) {
            $user = $this->fields->loadUser($userId);
            // the notification of the core would send one e-mail for every person
            $user->disableChangeNotification();
            $user->setValue($this->fieldName('MANDATEID'), $reference);
            $user->save();
        }
        $this->db->endTransaction();
        $this->accounts = $this->references = null;

        return count($references);
    }

    /**
     * Forget the changes that a collection has reported to the bank.
     * @param array<int,array{0:string,1:string}> $collected IBAN and mandate reference of the collection by user ID.
     * @return void
     * @throws Exception
     */
    public function reportCollected(array $collected): void
    {
        $this->checkRights();
        foreach ($collected as $userId => [$iban, $reference]) {
            $old = $this->getAccount($userId);
            $new = $old->afterCollection($iban, $reference);
            if (self::getFingerprint($old) !== self::getFingerprint($new)) {
                $user = $this->fields->loadUser($userId);
                $user->disableChangeNotification();
                $this->store($user, $new);
            }
        }
        $this->accounts = $this->references = null;
    }

    /**
     * @param array<int,int> $userIds IDs of the payers.
     * @return array<int,string> Returns the new references of all payers who have a correct account but none.
     * @throws Exception
     */
    public function suggestReferences(array $userIds): array
    {
        $references = array();
        foreach (array_unique($userIds) as $userId) {
            $account = $this->getAccount($userId);
            if ($account->reference === '' && Iban::isValid($account->iban) && Iban::isSepa($account->iban)) {
                $references[$userId] = $this->suggestReference($userId, $references);
            }
        }

        return $references;
    }

    /**
     * Find the references of former collections. They must not be used again, even if they are in no profile any more.
     * @return array<string,int> Returns 1 for each MandateReference::key().
     * @throws Exception
     */
    private function getCollectedReferences(): array
    {
        if ($this->collected === null) {
            $this->collected = array();
            $statement = $this->db->queryPrepared('SELECT DISTINCT fci_reference FROM ' . TABLE_PREFIX . '_finance_collection_items INNER JOIN ' . TABLE_PREFIX . '_finance_collections ON fco_id = fci_fco_id WHERE fco_org_id = ?', array($this->organizationId));
            while ($row = $statement->fetch()) {
                $this->collected[MandateReference::key((string)$row['fci_reference'])] = 1;
            }
        }

        return $this->collected;
    }

    /**
     * Load a person.
     * @param string $userUuid UUID of the person.
     * @return User Returns the person.
     * @throws Exception if the person does not exist or may not be edited
     */
    public function getUser(string $userUuid): User
    {
        $this->checkRights();
        $id = $userUuid === '' ? false : $this->db->queryPrepared('SELECT usr_id FROM ' . TBL_USERS . ' WHERE usr_uuid = ? AND usr_valid = true', array($userUuid))->fetchColumn();
        if ($id === false) {
            throw new Exception('SYS_NO_ENTRY');
        }

        return $this->fields->loadUser((int)$id);
    }

    /**
     * @param Account $account An account.
     * @return string Returns a value that changes with every value of the account.
     */
    public static function getFingerprint(Account $account): string
    {
        return hash('sha256', (string)json_encode(get_object_vars($account)));
    }

    /**
     * @return void
     * @throws Exception if the current user may not manage accounts
     */
    private function checkRights(): void
    {
        if (!$this->canEdit) {
            throw new Exception('SYS_NO_RIGHTS');
        }
    }

    /**
     * @param User $user The person.
     * @param Account $account The values to store.
     * @return void
     * @throws Exception
     */
    private function store(User $user, Account $account): void
    {
        $values = array(
            'IBAN' => $account->iban, 'BIC' => $account->bic, 'BANK' => $account->bank, 'DEBTOR' => $account->holder,
            'MANDATEID' => $account->reference, 'MANDATEDATE' => $account->date, 'ORIG_MANDATEID' => $account->originalReference,
            'ORIG_IBAN' => $account->originalIban, 'ORIG_DEBTOR_AGENT' => $account->originalBank
        );
        foreach ($values as $name => $value) {
            // a value that differs only in its spaces is not touched
            if ($name !== 'IBAN' || Iban::normalize((string)$user->getValue('IBAN', 'database')) !== $value) {
                $user->setValue($this->fieldName($name), $value);
            }
        }
        $user->save();
    }

    /**
     * @return array<int,string> Returns the names of FIELDS that do not exist.
     * @throws Exception
     */
    private function getMissingFields(): array
    {
        $names = array_map($this->fieldName(...), array_keys(self::FIELDS));
        $statement = $this->db->queryPrepared('SELECT usf_name_intern FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern IN (' . Database::getQmForValues($names) . ')', $names);
        $existing = array();
        while ($row = $statement->fetch()) {
            $existing[] = (string)$row['usf_name_intern'];
        }

        return array_values(array_filter(array_keys(self::FIELDS), fn (string $name): bool => !in_array($this->fieldName($name), $existing, true)));
    }

    /**
     * @param string $name A name of FIELDS.
     * @return string Returns the internal name of the profile field.
     */
    private function fieldName(string $name): string
    {
        return $name . (self::FIELDS[$name] ? $this->organizationId : '');
    }
}
