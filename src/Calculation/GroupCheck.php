<?php
/**
 ***********************************************************************************************
 * Checks the tariffs of a group for overlaps and gaps
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Calculation;

/**
 * Within a group only one tariff should apply to a person. This class finds tariffs of one role that apply
 * to the same ages, and ages without a tariff. It only knows the tariff list. What depends on the members,
 * for example two roles or the composition of a family, is found by the calculation.
 */
final class GroupCheck
{
    public const OVERLAP = 'overlap';
    public const GAP = 'gap';
    private const OLDEST = 150;

    /**
     * Check the tariff list for a year and all later changes.
     * @param array<int,Tariff> $tariffs The tariff list.
     * @param int $year The first year that matters.
     * @return array<int,array{type:string,tariffs:array<int,Tariff>,from:int|null,to:int|null,year:int|null}> Returns
     *         the findings. The ages are null without a limit, the year is null if the finding applies at once.
     */
    public static function check(array $tariffs, int $year): array
    {
        /** @var array<string,array<int,Tariff>> $groups */
        $groups = array();
        $years = array($year);
        foreach ($tariffs as $tariff) {
            if ($tariff->isExclusive() && $tariff->roleId !== null) {
                $groups[$tariff->groupKey() . '|' . $tariff->roleId][] = $tariff;
                array_push($years, $tariff->yearFrom ?? $year, $tariff->yearTo === null ? $year : $tariff->yearTo + 1);
            }
        }
        $years = array_unique(array_filter($years, static fn (int $start): bool => $start >= $year));
        sort($years);

        $findings = array();
        foreach ($years as $start) {
            foreach ($groups as $group) {
                $valid = array_values(array_filter($group, static fn (Tariff $tariff): bool => $tariff->isValidIn($start)));
                foreach (array_merge(self::overlaps($valid), self::gaps($valid)) as $finding) {
                    $ids = array_map(static fn (Tariff $tariff): int => $tariff->id, $finding['tariffs']);
                    // a gap belongs to the group, therefore it is reported once, even if the prices change
                    $key = $finding['type'] === self::GAP ? $valid[0]->groupKey() . '|' . $valid[0]->roleId : implode(',', $ids);
                    $findings[$finding['type'] . '|' . $key . '|' . $finding['from'] . '|' . $finding['to']]
                        ??= $finding + array('year' => $start === $year ? null : $start);
                }
            }
        }

        return array_values($findings);
    }

    /**
     * Find pairs that apply to the same people.
     * @param array<int,Tariff> $tariffs The tariffs of one group and role in one year.
     * @return array<int,array{type:string,tariffs:array<int,Tariff>,from:int|null,to:int|null}> Returns the findings.
     */
    private static function overlaps(array $tariffs): array
    {
        $findings = array();
        foreach ($tariffs as $index => $first) {
            foreach (array_slice($tariffs, $index + 1) as $second) {
                $from = max($first->ageFrom ?? 0, $second->ageFrom ?? 0);
                $to = min($first->ageTo ?? self::OLDEST, $second->ageTo ?? self::OLDEST);
                // two compositions may exclude each other, only the calculation can tell
                if ($from <= $to && $first->composition === null && $second->composition === null
                    && !in_array($second->id, $first->replaces, true) && !in_array($first->id, $second->replaces, true)) {
                    $findings[] = self::finding(self::OVERLAP, array($first, $second), $from, $to);
                }
            }
        }

        return $findings;
    }

    /**
     * Find ages without a tariff. One tariff with an age limit is no scale, so at least two are needed.
     * @param array<int,Tariff> $tariffs The tariffs of one group and role in one year.
     * @return array<int,array{type:string,tariffs:array<int,Tariff>,from:int|null,to:int|null}> Returns the findings.
     */
    private static function gaps(array $tariffs): array
    {
        // whoever is alone or has another family must also find a tariff
        $tariffs = array_values(array_filter($tariffs, static fn (Tariff $tariff): bool => $tariff->composition === null && $tariff->minPeople === 1));
        if (count(array_filter($tariffs, static fn (Tariff $tariff): bool => $tariff->hasAgeLimit())) < 2) {
            return array();
        }

        $findings = array();
        $start = null;
        for ($age = 0; $age <= self::OLDEST + 1; ++$age) {
            $isCovered = $age > self::OLDEST || array_filter($tariffs, static fn (Tariff $tariff): bool => $tariff->allowsAge($age)) !== array();
            if ($isCovered && $start !== null) {
                $findings[] = self::finding(self::GAP, array($tariffs[0]), $start, $age - 1);
                $start = null;
            } elseif (!$isCovered) {
                $start ??= $age;
            }
        }

        return $findings;
    }

    /**
     * @param string $type OVERLAP or GAP.
     * @param array<int,Tariff> $tariffs The tariffs concerned, for a gap one of the group.
     * @param int $from Youngest age.
     * @param int $to Oldest age.
     * @return array{type:string,tariffs:array<int,Tariff>,from:int|null,to:int|null} Returns the finding.
     */
    private static function finding(string $type, array $tariffs, int $from, int $to): array
    {
        return array('type' => $type, 'tariffs' => $tariffs, 'from' => $from === 0 ? null : $from, 'to' => $to === self::OLDEST ? null : $to);
    }
}
