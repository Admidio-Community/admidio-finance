<?php
/**
 ***********************************************************************************************
 * Fees on the statements of the bank
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\Billing\StoredFee;
use AdmidioPlugin\Finance\Calculation\Decimal;
use AdmidioPlugin\Finance\CashBook\CashLabel;
use AdmidioPlugin\Finance\CashBook\CashLine;
use AdmidioPlugin\Finance\CashBook\Movement;
use AdmidioPlugin\Finance\DirectDebit\MandateReference;
use InvalidArgumentException;

/**
 * Finds out which fee a movement of the bank belongs to. It only makes suggestions, a person decides.
 */
final class CashMatchService
{
    /** Most suggestions for a movement. */
    private const MAXIMUM = 5;

    /** @var array<int,StoredFee>|null All fees by ID. */
    private ?array $all = null;
    /** @var array<int,array<int,string>> The words of the names by ID of the fee. */
    private array $words = array();
    /** @var array<int,array{uuids:array<int,string>,cents:int,date:string,name:string}>|null */
    private ?array $groups = null;
    /** @var array<string,array{fee:int,amount:float}|null> Direct debits by their reference. */
    private array $collected = array();

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId ID of the organization.
     * @param CashStatementService $statements The statements.
     * @param CashFeeService $fees The connection of payments and entries.
     * @param BillingService $billing The stored fees.
     * @param AccountService $accounts The accounts of the members.
     */
    public function __construct(
        private readonly Database $db,
        private readonly int $organizationId,
        private readonly CashStatementService $statements,
        public readonly CashFeeService $fees,
        private readonly BillingService $billing,
        private readonly AccountService $accounts
    ) {
    }

    /**
     * Find payments that were recorded before and are not in the cash book yet. The bank lists a collection as one sum.
     * @param Movement $movement A movement.
     * @return array<int,array{uuids:array<int,string>,cents:int,date:string,name:string}> Returns the payments that make up exactly
     *         its amount, the closest day first. The name is that of the only payer or the note of all payments.
     * @throws Exception
     */
    public function getPayments(Movement $movement): array
    {
        if ($this->groups === null) {
            $sums = $this->groups = array();
            foreach ($this->fees->getUnbooked() as $uuid => $row) {
                $this->groups[] = array('uuids' => array($uuid), 'cents' => $row['cents'], 'date' => $row['date'], 'name' => $row['fee']->name);
                $key = $row['date'] . $row['note'];
                $sums[$key] ??= array('uuids' => array(), 'cents' => 0, 'date' => $row['date'], 'name' => $row['note']);
                $sums[$key]['uuids'][] = $uuid;
                $sums[$key]['cents'] += $row['cents'];
            }
            $this->groups = array_merge(array_values(array_filter($sums, static fn (array $sum): bool => count($sum['uuids']) > 1)), $this->groups);
        }
        $found = array_filter($this->groups, static fn (array $group): bool => $group['cents'] === $movement->cents);
        usort($found, static fn (array $first, array $second): int => abs(strtotime($first['date']) - strtotime($movement->date)) <=> abs(strtotime($second['date']) - strtotime($movement->date)));

        return array_slice($found, 0, self::MAXIMUM);
    }

    /**
     * Find fees that were probably paid with a movement or, if money was taken back, returned.
     * @param Movement $movement A movement.
     * @return array<int,StoredFee> Returns the fees, the best one first.
     * @throws Exception
     */
    public function suggest(Movement $movement): array
    {
        $accounts = $this->accounts->getAccounts();
        $collected = $this->findCollected($movement);
        $text = ' ' . Movement::normalize($movement->partner . ' ' . $movement->purpose) . ' ';
        $points = array();
        $choices = $this->getChoices($movement);
        foreach ($choices as $id => $fee) {
            $account = $accounts[$fee->payerId ?? 0] ?? null;
            $score = match (true) {
                $id === ($collected['fee'] ?? 0) => 100,
                $movement->mandate !== '' && $account !== null && $account->reference !== '' && MandateReference::key($account->reference) === MandateReference::key($movement->mandate) => 50,
                $movement->iban !== '' && $account?->iban === $movement->iban => 40,
                $this->contains($text, $fee) => 20,
                default => 0
            };
            if ($score > 0) {
                // the right amount decides between several years
                $points[$id] = $score + ($this->getAmount($movement, $fee) === abs($movement->cents) && Decimal::cents($movement->cents < 0 ? $fee->paid : $fee->getOpen()) === abs($movement->cents) ? 5 : 0);
            }
        }
        arsort($points);

        return array_values(array_intersect_key(array_replace($points, $choices), array_slice($points, 0, self::MAXIMUM, true)));
    }

    /**
     * @param Movement $movement A movement.
     * @return array<int,StoredFee> Returns all fees that it can belong to by ID: open ones for a payment, paid ones for a return.
     * @throws Exception
     */
    public function getChoices(Movement $movement): array
    {
        $this->all ??= $this->billing->getFeesUntil(9999);

        return array_filter($this->all, static fn (StoredFee $fee): bool => !$fee->isReserved && ($movement->cents < 0 ? $fee->paid > 0 : $fee->isOpen()));
    }

    /**
     * @param Movement $movement A movement.
     * @param StoredFee $fee A fee.
     * @return int Returns how many cents of the movement probably belong to the fee.
     * @throws Exception
     */
    public function getAmount(Movement $movement, StoredFee $fee): int
    {
        $collected = $this->findCollected($movement);
        $limit = $movement->cents >= 0 ? $fee->getOpen() : ($fee->id === ($collected['fee'] ?? 0) ? $collected['amount'] : $fee->paid);

        return min(abs($movement->cents), Decimal::cents($limit));
    }

    /**
     * Record the payment or the return of a fee and book it.
     * @param string $uuid UUID of the movement.
     * @param array<string,mixed> $values The values fee (UUID), amount and category (UUID) for the rest of the movement.
     * @return void
     * @throws Exception if a value is wrong
     */
    public function book(string $uuid, array $values): void
    {
        global $gL10n;

        try {
            $cents = Decimal::cents(Decimal::parse((string)($values['amount'] ?? '')));
        } catch (InvalidArgumentException) {
            throw new Exception('PLG_FINANCE_INVALID_AMOUNT', array($gL10n->get('PLG_FINANCE_FEE_AMOUNT')));
        }
        $this->statements->bookWith($uuid, function (Movement $movement) use ($values, $cents) {
            // somebody may have recorded the payment by hand
            $fee = array_column($this->getChoices($movement), null, 'uuid')[(string)($values['fee'] ?? '')] ?? throw new Exception('PLG_FINANCE_PAYMENT_OUTDATED');
            $rest = abs($movement->cents) - $cents;
            if ($cents <= 0 || $rest < 0) {
                throw new Exception('PLG_FINANCE_MATCH_TOO_HIGH');
            }
            $others = array();
            if ($rest > 0) {
                $category = $this->fees->labels->getAll(CashLabel::CATEGORY)[(string)($values['category'] ?? '')] ?? throw new Exception('PLG_FINANCE_MATCH_REST');
                $others[] = new CashLine($movement->cents < 0 ? -$rest : $rest, $this->fees->labels->getDefault(CashLabel::CENTER)->uuid ?? '', $category->uuid);
            }

            return $this->fees->addListed($fee, $movement->cents < 0 ? -$cents : $cents, $this->statements->getAccounts()[$movement->accountId]->uuid, $movement->date, $others);
        });
    }

    /**
     * Book payments that were recorded before as one entry.
     * @param string $uuid UUID of the movement.
     * @param array<int,string> $payments UUIDs of payments.
     * @return void
     * @throws Exception if they do not make up its amount
     */
    public function bookPayments(string $uuid, array $payments): void
    {
        $this->statements->bookWith($uuid, fn (Movement $movement) => $this->fees->book($payments, $this->statements->getAccounts()[$movement->accountId]->uuid, $movement->date, true)[0]);
    }

    /**
     * The reference of a direct debit contains the beginning of the UUID of the collection and the ID of the item, see SepaFile.
     * @param Movement $movement A movement.
     * @return array{fee:int,amount:float}|null Returns ID of the fee and amount of the direct debit, null if it is none of this club.
     * @throws Exception
     */
    private function findCollected(Movement $movement): ?array
    {
        if (preg_match('/^([0-9a-f]{20})-(\d{1,9})$/Di', $movement->reference, $match) !== 1) {
            return null;
        }
        if (array_key_exists($movement->reference, $this->collected)) {
            return $this->collected[$movement->reference];
        }
        $row = $this->db->queryPrepared('SELECT fci_ffe_id, fci_amount, fco_uuid FROM ' . CollectionService::itemTable() . ' INNER JOIN ' . CollectionService::table() . ' ON fco_id = fci_fco_id WHERE fco_org_id = ? AND fci_id = ?', array($this->organizationId, (int)$match[2]))->fetch();

        return $this->collected[$movement->reference] = $row === false || !str_starts_with(str_replace('-', '', (string)$row['fco_uuid']), strtolower($match[1])) ? null : array('fee' => (int)$row['fci_ffe_id'], 'amount' => (float)$row['fci_amount']);
    }

    /**
     * @param string $text Normalized text between spaces.
     * @param StoredFee $fee A fee.
     * @return bool Returns true if all parts of the name of the payer are in the text.
     */
    private function contains(string $text, StoredFee $fee): bool
    {
        $this->words[$fee->id] ??= array_filter(explode(' ', Movement::normalize($fee->name)));
        foreach ($this->words[$fee->id] as $word) {
            if (!str_contains($text, ' ' . $word . ' ')) {
                return false;
            }
        }

        return count($this->words[$fee->id]) > 1;
    }
}
