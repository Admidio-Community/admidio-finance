<?php
/**
 ***********************************************************************************************
 * Suggests tariffs for clubs that use the plugin Mitgliedsbeitrag
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Migration;

use AdmidioPlugin\Finance\Calculation\Decimal;
use AdmidioPlugin\Finance\Calculation\Tariff;
use InvalidArgumentException;

/**
 * Reads the preferences of the plugin Mitgliedsbeitrag and the roles with a fee. It knows nothing about
 * the database and changes nothing.
 *
 * Mitgliedsbeitrag recognizes the kind of a role by its name: a family role begins with a prefix, an age
 * role contains two ages between separators. Every other role with a fee is a fixed one.
 */
final class MembershipFee
{
    /** Separates the entries of a list in the stored preferences. */
    private const LIST_SEPARATOR = '#_#';

    /**
     * @param array<string,string> $preferences Stored values by name, e.g. "Altersrollen__altersrollen_token".
     */
    public function __construct(private readonly array $preferences)
    {
    }

    /**
     * Suggest the tariffs.
     * @param array<int,array{name:string,cost:float,period:int}> $roles Active roles that have a fee and a period, by ID.
     * @param array<int,string> $roleNames Names of all roles by ID, for the individual fees.
     * @param array<int,string> $fieldNames Names of the profile fields by ID.
     * @return array<int,Suggestion> Returns the suggestions: age, fixed, family, percentages, individual.
     */
    public function getSuggestions(array $roles, array $roleNames, array $fieldNames): array
    {
        $multipliers = array_map('intval', $this->list('multiplier__roles'));
        $ages = array();
        $fixed = array();
        $families = array();

        foreach ($roles as $id => $role) {
            $oneTime = $role['period'] === -1 ? array(Suggestion::NOTE_ONE_TIME) : array();
            $prefix = $this->familyPrefix($role['name']);
            if ($prefix !== null) {
                // one role per family becomes one tariff for all families with the same conditions
                $key = implode('|', array(in_array($id, $multipliers, true) ? 1 : 0, $prefix, $role['cost'], $role['period']));
                $families[$key][$id] = $role;
            } elseif (($age = $this->ages($role['name'])) !== null) {
                $ages[] = new Suggestion(Suggestion::FROM_AGE, $role['name'], Tariff::TYPE_FIXED, $role['cost'], Tariff::PER_MEMBER, $role['period'], array($id), $age[0], $age[1], null, array_merge(array(Suggestion::NOTE_AGE), $oneTime));
            } else {
                $fixed[] = new Suggestion(Suggestion::FROM_FIXED, $role['name'], Tariff::TYPE_FIXED, $role['cost'], Tariff::PER_MEMBER, $role['period'], array($id), null, null, null, $oneTime);
            }
        }

        return array_merge($ages, $fixed, $this->families($families, $multipliers), $this->individual($roleNames, $fieldNames));
    }

    /**
     * @param string $name Name of a role with a fee.
     * @return bool Returns true if Mitgliedsbeitrag treats it as a family.
     */
    public function isFamily(string $name): bool
    {
        return $this->familyPrefix($name) !== null;
    }

    /**
     * An empty prefix makes Mitgliedsbeitrag treat every role as a family.
     * @return bool Returns true if there is a prefix and none is empty.
     */
    public function hasValidPrefixes(): bool
    {
        $prefixes = $this->list('Familienrollen__familienrollen_prefix');

        return $prefixes !== array() && !in_array('', $prefixes, true);
    }

    /**
     * Translate the key date. Mitgliedsbeitrag counts the age on the day before 1 January of the current
     * year and can move this day by months. In this plugin that is 31 December, moved by 12 months less.
     * @return int|null Returns the offset for the key date "31 December", null if it is out of its range.
     */
    public function getKeyDateOffset(): ?int
    {
        $offset = (int)($this->preferences['Altersrollen__altersrollen_offset'] ?? 0) - 12;

        return $offset >= -12 && $offset <= 12 ? $offset : null;
    }

    /**
     * @return bool Returns true if the fee begins with the role, false if it begins with the date of accession.
     */
    public function beginsWithRole(): bool
    {
        return (bool)($this->preferences['Beitrag__beitrag_anteilig'] ?? '');
    }

    /**
     * @return bool Returns true if fees are rounded down to whole units.
     */
    public function isRoundedDown(): bool
    {
        return (bool)($this->preferences['Beitrag__beitrag_abrunden'] ?? '');
    }

    /**
     * @return float|null Returns the minimum amount, null if it is no number.
     */
    public function getMinimum(): ?float
    {
        $minimum = trim($this->preferences['Beitrag__beitrag_mindestbetrag'] ?? '');

        return $minimum === '' ? 0.0 : self::number($minimum, 2);
    }

    /**
     * @return string Returns the format of new member numbers. Without a format Mitgliedsbeitrag simply counts.
     */
    public function getNumberFormat(): string
    {
        $format = $this->preferences['membernumber__format'] ?? '';

        return $format === '' ? '#' : $format;
    }

    /**
     * Describe the family roles.
     * @param array<string,array<int,array{name:string,cost:float,period:int}>> $families Roles with the same conditions.
     * @param array<int,int> $multipliers IDs of the roles whose fee is a percentage.
     * @return array<int,Suggestion> Returns the fees first and then the percentages.
     */
    private function families(array $families, array $multipliers): array
    {
        $fees = array();
        $percentages = array();
        foreach ($families as $roles) {
            $ids = array_keys($roles);
            $role = reset($roles);
            $notes = count($ids) > 1 ? array(Suggestion::NOTE_COMMON_ROLE) : array();
            $name = count($ids) > 1 ? (string)$this->familyPrefix($role['name']) : $role['name'];
            if (in_array($ids[0], $multipliers, true)) {
                $notes[] = Suggestion::NOTE_PERCENT;
                $percentages[] = new Suggestion(Suggestion::FROM_MULTIPLIER, $name, Tariff::TYPE_PERCENT, $role['cost'], Tariff::PER_FAMILY, 1, $ids, null, null, null, $notes);
            } else {
                $notes[] = Suggestion::NOTE_ADDED;
                if ($role['period'] === -1) {
                    $notes[] = Suggestion::NOTE_ONE_TIME;
                }
                $fees[] = new Suggestion(Suggestion::FROM_FAMILY, $name, Tariff::TYPE_FIXED, $role['cost'], Tariff::PER_FAMILY, $role['period'], $ids, null, null, null, $notes);
            }
        }

        return array_merge($fees, $percentages);
    }

    /**
     * Describe the individual fees. They are defined in the preferences and need no fee at the role.
     * @param array<int,string> $roleNames Names of all roles by ID.
     * @param array<int,string> $fieldNames Names of the profile fields by ID.
     * @return array<int,Suggestion> Returns the suggestions.
     */
    private function individual(array $roleNames, array $fieldNames): array
    {
        $names = $this->list('individual_contributions__desc');
        $roles = $this->list('individual_contributions__role');
        $amounts = $this->list('individual_contributions__amount');
        $fields = $this->list('individual_contributions__profilefield');

        $suggestions = array();
        foreach ($names as $index => $name) {
            $roleId = (int)($roles[$index] ?? 0);
            $amount = trim($amounts[$index] ?? '');
            // an installation without individual fees contains one empty entry
            if (trim($name) === '' && $roleId === 0 && $amount === '') {
                continue;
            }
            $fieldId = (int)($fields[$index] ?? 0);
            $number = self::number($amount, 4);
            $notes = array(Suggestion::NOTE_INDIVIDUAL);
            if (!isset($roleNames[$roleId])) {
                $notes[] = Suggestion::NOTE_ROLE_MISSING;
            }
            if ($fieldId > 0 && !isset($fieldNames[$fieldId])) {
                $notes[] = Suggestion::NOTE_FIELD_MISSING;
            }
            if ($number === null) {
                $notes[] = Suggestion::NOTE_AMOUNT_INVALID;
            }
            $suggestions[] = new Suggestion(
                Suggestion::FROM_INDIVIDUAL,
                trim($name),
                $fieldId > 0 ? Tariff::TYPE_FIELD : Tariff::TYPE_FIXED,
                $number,
                Tariff::PER_MEMBER,
                1,
                isset($roleNames[$roleId]) ? array($roleId) : array(),
                null,
                null,
                isset($fieldNames[$fieldId]) ? $fieldId : null,
                $notes
            );
        }

        return $suggestions;
    }

    /**
     * Find the prefix of a family role. If several match, the last one counts, as in Mitgliedsbeitrag.
     * @param string $name Name of the role.
     * @return string|null Returns the prefix, null if it is no family role.
     */
    private function familyPrefix(string $name): ?string
    {
        $found = null;
        foreach ($this->list('Familienrollen__familienrollen_prefix') as $prefix) {
            if (str_starts_with($name, $prefix)) {
                $found = $prefix;
            }
        }

        return $found;
    }

    /**
     * Read the ages from the name of a role, e.g. "Members *0* to *14*".
     * @param string $name Name of the role.
     * @return array{int,int}|null Returns the youngest and the oldest age, null if it is no age role.
     */
    private function ages(string $name): ?array
    {
        $found = null;
        foreach ($this->list('Altersrollen__altersrollen_token') as $separator) {
            $parts = $separator === '' ? array() : explode($separator, $name);
            if (count($parts) !== 5) {
                continue;
            }
            $from = str_replace(' ', '', $parts[1]);
            $to = str_replace(' ', '', $parts[3]);
            if (ctype_digit($from) && ctype_digit($to)) {
                $found = array(min((int)$from, (int)$to), max((int)$from, (int)$to));
            }
        }

        return $found;
    }

    /**
     * Read a preference that contains a list. Lists are stored in double brackets.
     * @param string $name Name of the preference.
     * @return array<int,string> Returns the entries, an empty array if the preference is missing.
     */
    private function list(string $name): array
    {
        $value = $this->preferences[$name] ?? '';
        if (!str_starts_with($value, '((') || !str_ends_with($value, '))')) {
            return array();
        }
        $value = substr($value, 2, -2);

        return $value === '' && $name === 'multiplier__roles' ? array() : explode(self::LIST_SEPARATOR, $value);
    }

    /**
     * @param string $text A number.
     * @param int $decimals Highest number of decimals.
     * @return float|null Returns the number, null if it is not clear.
     */
    private static function number(string $text, int $decimals): ?float
    {
        try {
            return Decimal::parse($text, $decimals);
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
