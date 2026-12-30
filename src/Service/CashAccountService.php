<?php
/**
 ***********************************************************************************************
 * The accounts of the club in the database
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
use AdmidioPlugin\Finance\Calculation\Decimal;
use AdmidioPlugin\Finance\CashBook\CashAccount;
use AdmidioPlugin\Finance\DirectDebit\Iban;
use InvalidArgumentException;

/**
 * Reads, checks and stores the bank accounts, cash boxes and reserves of an organization.
 */
final class CashAccountService
{
    public const TABLE = TABLE_PREFIX . '_finance_cash_accounts';
    public const TABLE_ROLES = TABLE_PREFIX . '_finance_cash_account_roles';
    /** Larger amounts do not fit into the column. */
    private const HIGHEST_AMOUNT = 9999999999.99;

    /** @var array<int,CashAccount>|null */
    private ?array $accounts = null;

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The organization whose accounts are managed.
     * @param bool $isCashOnly True if the organization may only have cash boxes.
     */
    public function __construct(private readonly Database $db, public readonly int $organizationId, private readonly bool $isCashOnly = false)
    {
    }

    /**
     * @return array<string,array{string,string}> Returns the possible kinds of accounts like CashAccount::KINDS.
     */
    public function getKinds(): array
    {
        return $this->isCashOnly ? array_intersect_key(CashAccount::KINDS, array(CashAccount::CASH => true)) : CashAccount::KINDS;
    }

    /**
     * Read all accounts.
     * @return array<int,CashAccount> Returns the accounts by ID. The one for the fees comes first, hidden ones come last.
     * @throws Exception
     */
    public function getAll(): array
    {
        if ($this->accounts !== null) {
            return $this->accounts;
        }

        $roles = array();
        $statement = $this->db->queryPrepared('SELECT fcr.* FROM ' . self::TABLE_ROLES . ' AS fcr INNER JOIN ' . self::TABLE . ' ON fca_id = fcr_fca_id WHERE fca_org_id = ? ORDER BY fcr_rol_id', array($this->organizationId));
        while ($row = $statement->fetch()) {
            $roles[(int)$row['fcr_fca_id']][(int)$row['fcr_rol_id']] = (bool)$row['fcr_can_book'];
        }

        $this->accounts = array();
        $statement = $this->db->queryPrepared('SELECT * FROM ' . self::TABLE . ' WHERE fca_org_id = ? ORDER BY fca_is_hidden, fca_is_default DESC, fca_name, fca_id', array($this->organizationId));
        while ($row = $statement->fetch()) {
            $id = (int)$row['fca_id'];
            $this->accounts[$id] = new CashAccount(
                $id,
                (string)$row['fca_uuid'],
                (string)$row['fca_name'],
                (string)$row['fca_kind'],
                (string)$row['fca_iban'],
                (float)$row['fca_opening'],
                substr((string)$row['fca_opening_date'], 0, 10),
                (string)$row['fca_purpose'],
                (string)$row['fca_limit'] === '' ? null : (float)$row['fca_limit'],
                (bool)$row['fca_is_default'],
                (bool)$row['fca_is_hidden'],
                $roles[$id] ?? array()
            );
        }

        return $this->accounts;
    }

    /**
     * @param string $uuid UUID of an account.
     * @return CashAccount Returns the account.
     * @throws Exception if it does not exist in this organization
     */
    public function get(string $uuid): CashAccount
    {
        foreach ($this->getAll() as $account) {
            if ($account->uuid === $uuid) {
                return $account;
            }
        }

        throw new Exception('PLG_FINANCE_CASH_ACCOUNT_GONE');
    }

    /**
     * Create or change an account.
     * @param string $uuid UUID of the account, empty for a new one.
     * @param array<string,mixed> $values The values name, kind, iban, opening, opening_date, purpose, limit, default, hidden, viewers and bookers.
     * @param array<int,int> $roleIds The roles that may be selected. Others are ignored.
     * @return void
     * @throws Exception if a value is wrong
     */
    public function save(string $uuid, array $values, array $roleIds): void
    {
        $id = $uuid === '' ? 0 : $this->get($uuid)->id;
        $name = AssociationService::text($values, 'name', 60, 'SYS_NAME');
        if ($name === '') {
            throw self::error('SYS_FIELD_EMPTY', 'SYS_NAME');
        }
        foreach ($this->getAll() as $other) {
            if ($other->id !== $id && mb_strtolower($other->name) === mb_strtolower($name)) {
                throw new Exception('PLG_FINANCE_CASH_ACCOUNT_EXISTS');
            }
        }
        $kind = (string)($values['kind'] ?? '');
        if (!isset($this->getKinds()[$kind])) {
            throw self::error('SYS_FIELD_INVALID_INPUT', 'PLG_FINANCE_CASH_KIND');
        }
        $isCash = $kind === CashAccount::CASH;
        $iban = $isCash ? '' : Iban::normalize((string)($values['iban'] ?? ''));
        if ($iban !== '' && !Iban::isValid($iban)) {
            throw new Exception('PLG_FINANCE_ACCOUNT_IBAN_INVALID');
        }
        $opening = self::amount($values, 'opening', 'PLG_FINANCE_CASH_OPENING') ?? 0.0;
        if ($isCash && $opening < 0) {
            throw new Exception('PLG_FINANCE_CASH_NEGATIVE');
        }
        $date = AssociationMemberService::date($values, 'opening_date', 'PLG_FINANCE_CASH_OPENING_DATE');
        if ($date === '') {
            throw self::error('SYS_FIELD_EMPTY', 'PLG_FINANCE_CASH_OPENING_DATE');
        }
        $limit = $isCash ? self::amount($values, 'limit', 'PLG_FINANCE_CASH_LIMIT') : null;
        if ($limit !== null && $limit <= 0) {
            throw self::error('PLG_FINANCE_INVALID_AMOUNT', 'PLG_FINANCE_CASH_LIMIT');
        }
        // entries were checked against these values
        if ($id !== 0 && ($kind !== $this->accounts[$id]->kind || Decimal::cents($opening) !== Decimal::cents($this->accounts[$id]->opening) || $date !== $this->accounts[$id]->openingDate) && $this->isUsed($id)) {
            throw new Exception('PLG_FINANCE_CASH_ACCOUNT_USED');
        }
        $isDefault = !empty($values['default']);
        $isHidden = !empty($values['hidden']);
        if ($isDefault && $isHidden) {
            throw new Exception('PLG_FINANCE_CASH_DEFAULT_HIDDEN');
        }

        $record = new Entity($this->db, self::TABLE, 'fca', $id);
        $record->setValue('fca_name', $name);
        $record->setValue('fca_kind', $kind);
        $record->setValue('fca_iban', $iban);
        $record->setValue('fca_opening', number_format($opening, 2, '.', ''));
        $record->setValue('fca_opening_date', $date);
        $record->setValue('fca_purpose', AssociationService::text($values, 'purpose', 250, 'PLG_FINANCE_CASH_PURPOSE'));
        $record->setValue('fca_limit', $limit === null ? null : number_format($limit, 2, '.', ''));
        $record->setValue('fca_is_default', $isDefault ? 1 : 0);
        $record->setValue('fca_is_hidden', $isHidden ? 1 : 0);
        if ($id === 0) {
            $record->setValue('fca_org_id', $this->organizationId);
        }

        $bookers = array_intersect($roleIds, array_map('intval', (array)($values['bookers'] ?? array())));
        $viewers = array_intersect($roleIds, array_map('intval', (array)($values['viewers'] ?? array())));
        $this->db->startTransaction();
        if ($isDefault) {
            $this->db->queryPrepared('UPDATE ' . self::TABLE . ' SET fca_is_default = false WHERE fca_org_id = ? AND fca_id <> ?', array($this->organizationId, $id));
        }
        $record->save();
        $id = (int)$record->getValue('fca_id');
        $this->db->queryPrepared('DELETE FROM ' . self::TABLE_ROLES . ' WHERE fcr_fca_id = ?', array($id));
        // whoever may book may also see the account
        foreach (array_unique(array_merge($bookers, $viewers)) as $roleId) {
            $this->db->queryPrepared('INSERT INTO ' . self::TABLE_ROLES . ' (fcr_fca_id, fcr_rol_id, fcr_can_book) VALUES (?, ?, ' . (in_array($roleId, $bookers, true) ? 'true' : 'false') . ')', array($id, $roleId));
        }
        $this->db->endTransaction();
        $this->accounts = null;
    }

    /**
     * Delete an account. Its rights go with it.
     * @param string $uuid UUID of the account.
     * @return void
     * @throws Exception if it does not exist in this organization or contains entries
     */
    public function delete(string $uuid): void
    {
        $id = $this->get($uuid)->id;
        if ($this->isUsed($id)) {
            throw new Exception('PLG_FINANCE_CASH_ACCOUNT_USED');
        }
        (new Entity($this->db, self::TABLE, 'fca', $id))->delete();
        $this->accounts = null;
    }

    /**
     * Find out which accounts a user may see.
     * @param User $user The user.
     * @param bool $isManager True if the user may manage the finances, and with them every account.
     * @return array<int,bool> Returns the IDs of the accounts, true if the user may also book.
     * @throws Exception
     */
    public function getRights(User $user, bool $isManager): array
    {
        $rights = array();
        foreach ($this->getAll() as $account) {
            $roles = array_filter($account->roles, static fn (int $roleId): bool => $user->isMemberOfRole($roleId), ARRAY_FILTER_USE_KEY);
            if ($isManager || $roles !== array()) {
                $rights[$account->id] = $isManager || in_array(true, $roles, true);
            }
        }

        return $rights;
    }

    /**
     * @param int $id ID of an account.
     * @return bool Returns true if there are entries in it.
     * @throws Exception
     */
    private function isUsed(int $id): bool
    {
        return (int)$this->db->queryPrepared('SELECT COUNT(*) FROM ' . CashEntryService::TABLE . ' WHERE fce_fca_id = ?', array($id))->fetchColumn() > 0;
    }

    /**
     * @param array<string,mixed> $values The values of the form.
     * @param string $key Name of the value.
     * @param string $label ID of the text that names the value.
     * @return float|null Returns the amount, null if the field is empty.
     * @throws Exception if the text is no amount
     */
    private static function amount(array $values, string $key, string $label): ?float
    {
        $text = trim((string)($values[$key] ?? ''));
        if ($text === '') {
            return null;
        }
        try {
            $amount = Decimal::parse($text);
        } catch (InvalidArgumentException) {
            throw self::error('PLG_FINANCE_INVALID_AMOUNT', $label);
        }
        if (abs($amount) > self::HIGHEST_AMOUNT) {
            throw self::error('PLG_FINANCE_INVALID_AMOUNT', $label);
        }

        return $amount;
    }

    /**
     * @param string $id ID of the message.
     * @param string $label ID of the text that names the value.
     * @return Exception Returns the error.
     */
    private static function error(string $id, string $label): Exception
    {
        global $gL10n;

        return new Exception($id, array($gL10n->get($label)));
    }
}
