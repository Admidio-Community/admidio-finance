<?php
/**
 ***********************************************************************************************
 * A person of the calculation
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Calculation;

/**
 * The data of one member that the calculation needs. All dates are written as YYYY-MM-DD.
 */
final class Person
{
    /**
     * @param int $id ID of the person.
     * @param string|null $birthday Date of birth, null if it is unknown.
     * @param array<int,string|null> $roles Roles of the year: role ID => begin of the membership in the role.
     * @param int|null $payerId Main member who pays for this person. Null if the person pays itself.
     * @param string|null $entry Date of accession, null if it is unknown. Then the begin of the role counts.
     * @param string|null $exit Last day of the membership, null without end.
     * @param array<int,string|null> $fields Values of profile fields: field ID => value.
     * @param array<int,string|null> $roleEnds Last day in a role: role ID => date, null without end.
     * @param array<int,int> $otherPayerIds Further main members if there is more than one. The family is then unclear.
     */
    public function __construct(
        public readonly int $id,
        public readonly ?string $birthday = null,
        public readonly array $roles = array(),
        public readonly ?int $payerId = null,
        public readonly ?string $entry = null,
        public readonly ?string $exit = null,
        public readonly array $fields = array(),
        public readonly array $roleEnds = array(),
        public readonly array $otherPayerIds = array()
    ) {
    }

    /**
     * @param array<int,array{string|null,string|null}> $roles Further roles: role ID => first and last day.
     * @return self Returns the person with these roles in addition.
     */
    public function withRoles(array $roles): self
    {
        return new self(
            $this->id,
            $this->birthday,
            array_map(static fn (array $dates): ?string => $dates[0], $roles) + $this->roles,
            $this->payerId,
            $this->entry,
            $this->exit,
            $this->fields,
            array_map(static fn (array $dates): ?string => $dates[1], $roles) + $this->roleEnds,
            $this->otherPayerIds
        );
    }

    /**
     * @return array<int,int> Returns the IDs of all entered payers, empty if the person pays itself.
     */
    public function payerIds(): array
    {
        $ids = $this->payerId === null ? $this->otherPayerIds : array($this->payerId, ...$this->otherPayerIds);

        return array_values(array_unique(array_filter($ids, fn (int $id): bool => $id !== $this->id)));
    }

    /**
     * @return int Returns the ID of the person who pays.
     */
    public function payer(): int
    {
        return $this->payerId ?? $this->id;
    }
}
