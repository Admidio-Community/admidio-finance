<?php
/**
 ***********************************************************************************************
 * Completes people whose application for membership was accepted by another plugin
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\Calculation\Tariff;
use AdmidioPlugin\Finance\Module;
use Throwable;

/**
 * The other side of the hooks "declarationofmembership_payers" and "declarationofmembership_accepted". Whoever may
 * accept an application may enter payer, member number and date of accession of exactly this person. The plugin that
 * calls the hooks has checked this right. The same applies to Admidio and an accepted registration.
 */
final class AcceptanceService
{
    /** Values of the setting finance_entry_date. */
    public const ENTRY_ACCEPTANCE = 'acceptance';
    public const ENTRY_RESOLUTION = 'resolution';

    private readonly MemberService $members;

    private readonly ApplicationOfferService $offers;

    /** @var array<int,Tariff> */
    private readonly array $tariffs;

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The organization that accepts the person.
     * @param array<string,mixed> $settings The settings of the plugin.
     * @param bool $withNumbers False if another plugin assigns the member numbers.
     * @throws Exception
     */
    public function __construct(private readonly Database $db, private readonly int $organizationId, private readonly array $settings, private readonly bool $withNumbers)
    {
        $this->members = new MemberService($db, $organizationId);
        $this->offers = new ApplicationOfferService($db, $organizationId, (bool)($settings[Module::Associations->value] ?? true));
        $this->tariffs = (new TariffService($db, $organizationId))->getTariffs();
    }

    /**
     * Find everybody who can pay for a new member.
     * @param int $roleId ID of the role that accepted people get.
     * @return array<string,string>|null Returns the names by UUID in alphabetical order. Null if there is nothing to
     *                                   choose, because the role has no tariff or the club uses no payers.
     * @throws Exception
     */
    public function getPayers(int $roleId): ?array
    {
        $admissions = $this->createAdmissions();
        if ((!$this->hasTariff($roleId) && !$this->offers->hasTariffs()) || !$admissions->hasFamilies()) {
            return null;
        }

        $names = $admissions->getCandidates(0);
        $uuids = $this->members->getUuids(array_keys($names));
        $payers = array();
        foreach ($names as $id => $name) {
            if (isset($uuids[$id])) {
                $payers[$uuids[$id]] = $name;
            }
        }

        return $payers;
    }

    /**
     * Look for the person who pays according to an application. The club only gets a hint and decides itself.
     * @param string $number The member number in the application.
     * @param string $lastName The last name in the application.
     * @param string $firstName The first name in the application.
     * @return string Returns the hint as plain text.
     * @throws Exception
     */
    public function describePayer(string $number, string $lastName, string $firstName): string
    {
        global $gL10n;

        $names = $this->createAdmissions()->getCandidates(0);
        $same = array();
        foreach ($names as $id => $name) {
            $current = $this->getMemberNumber($id);
            $isName = mb_strtolower($name) === mb_strtolower(trim($lastName) . ', ' . trim($firstName));
            $isNumber = $number !== '' && $current === trim($number);
            if ($isName && ($isNumber || $number === '')) {
                return $gL10n->get('PLG_FINANCE_OFFER_FOUND', array($name . ($current === '' ? '' : ' (' . $current . ')')));
            }
            if ($isName || $isNumber) {
                $same[] = $name . ($current === '' ? '' : ' (' . $current . ')');
            }
        }

        return $same === array() ? $gL10n->get('PLG_FINANCE_OFFER_NOT_FOUND') : $gL10n->get('PLG_FINANCE_OFFER_SIMILAR', array(implode('; ', $same)));
    }

    /**
     * Enter payer, member number and date of accession. Existing values stay as they are, so a second call changes nothing.
     * Without a tariff only the member number is entered, and the associations that the club has confirmed.
     * @param int $userId ID of the accepted person, who already is a member of the role.
     * @param int $roleId ID of the role the person got.
     * @param string $accepted The day of the acceptance (Y-m-d).
     * @param string $resolution The day of the board resolution (Y-m-d), empty if there is none.
     * @param string $payerUuid UUID of the selected payer, empty if the person pays.
     * @param array<string,array<string,mixed>> $choices What the club has confirmed, see ApplicationOfferService.
     * @return void
     * @throws Exception if something can not be entered. Then nothing is stored.
     */
    public function complete(int $userId, int $roleId, string $accepted, string $resolution = '', string $payerUuid = '', array $choices = array()): void
    {
        $offer = (string)($choices[ApplicationOfferService::CLUB]['option'] ?? '');
        $hasFee = $offer !== '' || $this->hasTariff($roleId);
        $payerId = null;
        if ($payerUuid !== '') {
            $payerId = (int)$this->db->queryPrepared('SELECT usr_id FROM ' . TBL_USERS . ' WHERE usr_uuid = ? AND usr_valid = true', array($payerUuid))->fetchColumn();
            if ($payerId === 0) {
                throw new Exception('PLG_FINANCE_INVALID_SELECTION');
            }
        }
        $entry = ($this->settings['finance_entry_date'] ?? '') === self::ENTRY_RESOLUTION && $resolution !== '' ? $resolution : $accepted;

        $isNested = $this->db->isInTransaction();
        try {
            $this->db->startTransaction();
            if ($offer !== '') {
                $this->offers->applyTariff($userId, $roleId, $offer, $payerId !== null);
            }
            if ($hasFee) {
                $this->createAdmissions()->complete($userId, $payerId, $entry, $this->withNumbers);
            }
            $this->offers->applyAssociations($userId, $entry, $choices);
            if (!$hasFee && $this->withNumbers) {
                $this->createNumbers(array($roleId))->assignNext($userId);
            }
            $this->db->endTransaction();
        } catch (Throwable $exception) {
            // the acceptance itself is already stored, the caller goes on after the error
            if (!$isNested) {
                $this->db->rollback();
            }
            throw $exception;
        }
    }

    /**
     * Give the next member number to somebody whose registration was accepted, if the club has turned this on.
     * Only the roles count that the person already has. Roles that somebody chooses afterwards are not known yet.
     * @param int $userId ID of the accepted person.
     * @return void
     * @throws Exception if the number can not be stored
     */
    public function completeRegistration(int $userId): void
    {
        if (!$this->withNumbers || empty($this->settings['finance_number_registration'])) {
            return;
        }

        $isNested = $this->db->isInTransaction();
        try {
            $this->createNumbers(MemberNumberService::getRoleIds($this->settings, $this->tariffs))->assignNext($userId);
        } catch (Throwable $exception) {
            // Admidio only logs the error and goes on, so no transaction may stay open
            if (!$isNested && $this->db->isInTransaction()) {
                $this->db->rollback();
            }
            throw $exception;
        }
    }

    /**
     * @param int $userId ID of a person.
     * @return string Returns the member number, empty if there is none.
     * @throws Exception
     */
    public function getMemberNumber(int $userId): string
    {
        $sql = 'SELECT usd_value FROM ' . TBL_USER_DATA . ' INNER JOIN ' . TBL_USER_FIELDS . ' ON usf_id = usd_usf_id WHERE usd_usr_id = ? AND usf_name_intern = ?';

        return (string)$this->db->queryPrepared($sql, array($userId, $this->members->getMemberNumberField()))->fetchColumn();
    }

    /**
     * @param int $roleId ID of a role.
     * @return bool Returns true if there is a tariff for the role.
     */
    private function hasTariff(int $roleId): bool
    {
        return in_array($roleId, array_map(static fn (Tariff $tariff): ?int => $tariff->roleId, $this->tariffs), true);
    }

    /**
     * @return AdmissionService Returns the service that the page for new members uses as well.
     */
    private function createAdmissions(): AdmissionService
    {
        $numbers = $this->createNumbers(array_values(array_unique(array_filter(array_map(static fn (Tariff $tariff): ?int => $tariff->roleId, $this->tariffs)))));

        return new AdmissionService($this->db, $this->organizationId, $this->members, $numbers, $this->tariffs, $this->settings, true);
    }

    /**
     * @param array<int,int> $defaultRoleIds IDs of the roles whose members get a number if the club has not selected any.
     * @return MemberNumberService Returns the service for the member numbers.
     */
    private function createNumbers(array $defaultRoleIds): MemberNumberService
    {
        $roleIds = array_map('intval', (array)($this->settings['finance_roles_numbers'] ?? array())) ?: $defaultRoleIds;

        return new MemberNumberService($this->db, $this->organizationId, $this->members, $roleIds, (string)($this->settings['finance_member_number_format'] ?? '#'), true);
    }
}
