<?php
/**
 ***********************************************************************************************
 * Assignment of member numbers
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\Calculation\MemberNumberFormat;
use AdmidioPlugin\Finance\Calculation\Tariff;
use InvalidArgumentException;

/**
 * Gives a number to members who have none. Existing numbers are never changed. The numbers are stored in the
 * profile field that Mitgliedsbeitrag uses as well.
 */
final class MemberNumberService
{
    /** Setting without a label. It contains the last assigned number, so that it is not used again after its owner was deleted. */
    private const LAST = 'finance_member_number_last';

    private readonly ProfileFieldService $fields;

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The current organization.
     * @param MemberService $members For the members, their names and numbers.
     * @param array<int,int> $roleIds IDs of the roles whose members get a number.
     * @param string $format The format, see MemberNumberFormat.
     * @param bool $canAssign Whether the current user may assign numbers.
     */
    public function __construct(private readonly Database $db, private readonly int $organizationId, private readonly MemberService $members, private readonly array $roleIds, private readonly string $format, public readonly bool $canAssign)
    {
        $this->fields = new ProfileFieldService($db, $organizationId);
    }

    /**
     * Find the roles whose members get a number.
     * @param array<string,mixed> $settings The settings of the plugin.
     * @param array<int,Tariff> $tariffs The tariff list.
     * @return array<int,int> Returns the IDs of the chosen roles, without a choice those of the tariff list.
     */
    public static function getRoleIds(array $settings, array $tariffs): array
    {
        return array_map('intval', (array)($settings['finance_roles_numbers'] ?? array()))
            ?: array_values(array_unique(array_filter(array_map(static fn (Tariff $tariff): ?int => $tariff->roleId, $tariffs))));
    }

    /**
     * @return bool Returns true if the profile field exists.
     * @throws Exception
     */
    public function hasField(): bool
    {
        return $this->members->getMemberNumbers(array()) !== null;
    }

    /**
     * Create the profile field with the names that Mitgliedsbeitrag uses, if it is missing.
     * @return void
     * @throws Exception
     */
    public function createField(): void
    {
        global $gL10n, $gProfileFields;

        if ($this->hasField()) {
            return;
        }

        $this->db->startTransaction();
        $categoryId = $this->fields->getCategory('MEMBERSHIP' . $this->organizationId, $gL10n->get('PLG_FINANCE_FIELDS_MEMBERSHIP'), true);
        $this->fields->create($categoryId, $this->members->getMemberNumberField(), $gL10n->get('PLG_FINANCE_FIELD_MEMBERNUMBER'), 'TEXT', true);
        $this->db->endTransaction();
        $gProfileFields->readProfileFields($this->organizationId);
    }

    /**
     * @return bool Returns true if the format in the settings is allowed.
     */
    public function hasValidFormat(): bool
    {
        try {
            new MemberNumberFormat($this->format);
            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /**
     * @return bool Returns true if the profile field exists and the format is allowed.
     * @throws Exception
     */
    public function canCreateNumbers(): bool
    {
        return $this->hasField() && $this->hasValidFormat();
    }

    /**
     * @return array<int,string> Returns everybody who should have a number: user ID => begin of the membership.
     * @throws Exception
     */
    public function getOwners(): array
    {
        return $this->members->getCurrentMembers($this->roleIds);
    }

    /**
     * @return int Returns how many people should have a number and have none, 0 if no numbers can be assigned.
     * @throws Exception
     */
    public function countMissing(): int
    {
        if (!$this->canCreateNumbers()) {
            return 0;
        }

        return count(array_diff_key($this->getOwners(), array_filter($this->members->getMemberNumbers() ?? array(), static fn (string $number): bool => $number !== '')));
    }

    /**
     * Let everybody else who wants to assign numbers wait until the transaction of the caller ends.
     * @return void
     * @throws Exception
     */
    public function lock(): void
    {
        $this->db->queryPrepared('SELECT org_id FROM ' . TBL_ORGANIZATIONS . ' WHERE org_id = ? FOR UPDATE', array($this->organizationId))->fetch();
    }

    /**
     * @return string Returns the number that is next.
     * @throws Exception
     */
    public function getNext(): string
    {
        $used = array_filter($this->members->getMemberNumbers() ?? array(), static fn (string $number): bool => $number !== '');

        return (new MemberNumberFormat($this->format))->next(array_merge(array_values($used), array($this->getLast())), 1)[0];
    }

    /**
     * Use the next number for one person. The caller has to open the transaction, call lock() and store the number.
     * @return string Returns the number.
     * @throws Exception
     */
    public function takeNext(): string
    {
        global $gSettingsManager;

        $number = $this->getNext();
        $gSettingsManager->set(self::LAST, $number);

        return $number;
    }

    /**
     * Give the next number to one person who should have a number and has none. Otherwise nothing changes.
     * @param int $userId ID of the person.
     * @return void
     * @throws Exception if the user has no right to do it
     */
    public function assignNext(int $userId): void
    {
        if (!$this->canAssign) {
            throw new Exception('SYS_NO_RIGHTS');
        }
        if (!$this->canCreateNumbers() || !isset($this->getOwners()[$userId])) {
            return;
        }

        $this->db->startTransaction();
        $this->lock();
        // the person is read behind the lock, because somebody else may have assigned a number in the meantime
        $user = $this->fields->loadUser($userId);
        $field = $this->members->getMemberNumberField();
        if (trim((string)$user->getValue($field, 'database')) === '') {
            $user->setValue($field, $this->takeNext());
            $user->save();
        }
        $this->db->endTransaction();
    }

    /**
     * Find out who gets which number. Who has been a member for longer gets the lower number.
     * @return array<int,array{id:int,name:string,number:string}> Returns the new numbers in their order.
     * @throws Exception
     */
    public function getSuggestions(): array
    {
        $used = array_filter($this->members->getMemberNumbers() ?? array(), static fn (string $number): bool => $number !== '');
        $begins = array_diff_key($this->members->getCurrentMembers($this->roleIds), $used);
        $names = $this->members->getNames(array_keys($begins));
        $people = array();
        foreach ($begins as $userId => $begin) {
            $people[] = array('id' => $userId, 'name' => $names[$userId] ?? '', 'begin' => $begin);
        }
        usort($people, static fn (array $a, array $b): int => array($a['begin'], mb_strtolower($a['name']), $a['id']) <=> array($b['begin'], mb_strtolower($b['name']), $b['id']));

        $numbers = (new MemberNumberFormat($this->format))->next(array_merge(array_values($used), array($this->getLast())), count($people));

        return array_map(static fn (array $person, string $number): array => array('id' => $person['id'], 'name' => $person['name'], 'number' => $number), $people, $numbers);
    }

    /**
     * @param array<int,array{id:int,name:string,number:string}> $suggestions The numbers of getSuggestions().
     * @return string Returns a value that changes with every person and every number.
     */
    public static function getFingerprint(array $suggestions): string
    {
        return hash('sha256', (string)json_encode(array_column($suggestions, 'number', 'id')));
    }

    /**
     * Find numbers that more than one person has.
     * @return array<int,array{number:string,names:array<int,string>}> Returns the numbers and their owners.
     * @throws Exception
     */
    public function getDuplicates(): array
    {
        $owners = array();
        foreach ($this->members->getMemberNumbers() ?? array() as $userId => $number) {
            if ($number !== '') {
                $owners['#' . mb_strtoupper($number)][] = $userId;
            }
        }
        $owners = array_filter($owners, static fn (array $userIds): bool => count($userIds) > 1);
        $names = $owners === array() ? array() : $this->members->getNames(array_merge(...array_values($owners)));
        $duplicates = array();
        foreach ($owners as $number => $userIds) {
            $duplicates[] = array('number' => substr($number, 1), 'names' => array_map(static fn (int $userId): string => $names[$userId] ?? '', $userIds));
        }

        return $duplicates;
    }

    /**
     * Store the numbers that the user has seen.
     * @param string $fingerprint The value of getFingerprint() of the page.
     * @return int Returns how many numbers were assigned.
     * @throws Exception if the user has no right to do it or if something has changed in the meantime
     */
    public function assign(string $fingerprint): int
    {
        global $gSettingsManager;

        if (!$this->canAssign) {
            throw new Exception('SYS_NO_RIGHTS');
        }
        if (!$this->hasField() || !$this->hasValidFormat()) {
            throw new Exception('PLG_FINANCE_NUMBERS_CHANGED');
        }
        $suggestions = $this->getSuggestions();
        if ($suggestions === array() || !hash_equals(self::getFingerprint($suggestions), $fingerprint)) {
            throw new Exception('PLG_FINANCE_NUMBERS_CHANGED');
        }

        $this->db->startTransaction();
        $this->lock();
        // somebody else may have assigned numbers until the lock was free
        if (self::getFingerprint($this->getSuggestions()) !== $fingerprint) {
            $this->db->rollback();
            throw new Exception('PLG_FINANCE_NUMBERS_CHANGED');
        }
        foreach ($suggestions as $suggestion) {
            $user = $this->fields->loadUser($suggestion['id']);
            // the notification of the core would send one e-mail for every person
            $user->disableChangeNotification();
            $user->setValue($this->members->getMemberNumberField(), $suggestion['number']);
            $user->save();
        }
        $gSettingsManager->set(self::LAST, $suggestions[count($suggestions) - 1]['number']);
        $this->db->endTransaction();

        return count($suggestions);
    }

    /**
     * @return string Returns the last number that was assigned, empty if there is none.
     */
    private function getLast(): string
    {
        global $gSettingsManager;

        return $gSettingsManager->has(self::LAST) ? $gSettingsManager->getString(self::LAST) : '';
    }
}
