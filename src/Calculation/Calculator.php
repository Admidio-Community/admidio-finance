<?php
/**
 ***********************************************************************************************
 * Calculation of the fees
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Calculation;

use DateTimeImmutable;

/**
 * Calculates the fees of one calendar year from the tariff list.
 *
 * The class neither reads nor writes the database. The year is calculated month by month, because an
 * age, a role or a family tariff may change during the year. Order of the calculation:
 * 1. fixed amounts, amounts per unit and tiers, each with its share of the year,
 * 2. after a change between roles only the yearly tariff of the key date is kept,
 * 3. tariffs that a family tariff replaces are left out,
 * 4. percentages,
 * 5. maximum, rounding, rounding down and minimum, once per payer.
 *
 * Whatever is unclear is reported as a notice. The people concerned get no fee instead of a guessed one.
 */
final class Calculator
{
    /** @var array<int,Person> People who are calculated. */
    private array $people = array();
    /** @var array<string,int|null> Ages that were already calculated, by person and month. */
    private array $ages = array();
    /** @var array<int,Notice> */
    private array $notices = array();
    /** @var array<string,array<int,array<int,true>>> Code of the notice => person ID => tariff IDs. */
    private array $withoutBirthday = array();
    /** @var array<int,array<string,array<int,true>>> Person ID => group => IDs of tariffs that applied in the same month. */
    private array $conflicts = array();
    /** @var array<int,array<string,array<int,true>>> Person ID => group => IDs of yearly tariffs that do not count because of a change of the role. */
    private array $changed = array();

    /**
     * @param Options $options The rules of the calculation.
     */
    public function __construct(private readonly Options $options)
    {
    }

    /**
     * Calculate the fees.
     * @param array<int,Tariff> $tariffs The tariff list.
     * @param array<int,Person> $people All members, including the main members.
     * @return Result Returns the fees and notices.
     */
    public function calculate(array $tariffs, array $people): Result
    {
        $this->notices = array();
        $this->ages = array();
        $this->withoutBirthday = array();
        $this->conflicts = array();
        $this->changed = array();
        $this->people = $this->withoutUnclearFamilies($people);

        $tariffs = array_filter($tariffs, fn (Tariff $tariff): bool => $this->isUsable($tariff));
        $percentages = array_filter($tariffs, static fn (Tariff $tariff): bool => $tariff->type === Tariff::TYPE_PERCENT);
        $others = array_filter($tariffs, static fn (Tariff $tariff): bool => $tariff->type !== Tariff::TYPE_PERCENT);

        $passed = array_fill_keys(array_column(array_filter($others, static fn (Tariff $tariff): bool => $tariff->association !== ''), 'id'), true);
        /** @var array<int,float> $totals payer ID => amount */
        $totals = array();
        /** @var array<int,float> $passedTotals payer ID => part of the amount that belongs to associations */
        $passedTotals = array();
        /** @var array<int,array<string,array{tariff:int,person:int,place:int|null,amount:float,twelfths:int}>> $units */
        $units = array();
        /** @var array<int,array<int,float>> $changes payer ID => ID of the percentage => change */
        $changes = array();

        for ($month = 1; $month <= 12; ++$month) {
            /** @var array<int,array<int,float>> $amounts payer ID => tariff ID => amount of this month */
            $amounts = array();
            foreach ($this->unitsOfMonth($others, $month) as $unit) {
                $payerId = $unit['payer'];
                $key = $unit['tariff'] . '|' . $unit['person'] . '|' . $unit['place'];
                $units[$payerId][$key] ??= array('twelfths' => 0) + $unit;
                $units[$payerId][$key]['twelfths'] += $unit['twelfths'];
                $amounts[$payerId][$unit['tariff']] = ($amounts[$payerId][$unit['tariff']] ?? 0.0) + $unit['amount'] * $unit['twelfths'] / 12;
            }

            foreach ($percentages as $tariff) {
                foreach (array_keys($this->groups($tariff, $month)) as $payerId) {
                    foreach ($amounts[$payerId] ?? array() as $tariffId => $amount) {
                        if (!isset($passed[$tariffId]) && ($tariff->percentOf === array() || in_array($tariffId, $tariff->percentOf, true))) {
                            $amounts[$payerId][$tariffId] = $amount * $tariff->amount / 100;
                            $changes[$payerId][$tariff->id] = ($changes[$payerId][$tariff->id] ?? 0.0) + $amounts[$payerId][$tariffId] - $amount;
                        }
                    }
                }
            }

            foreach ($amounts as $payerId => $payerAmounts) {
                $totals[$payerId] = ($totals[$payerId] ?? 0.0) + array_sum($payerAmounts);
                $passedTotals[$payerId] = ($passedTotals[$payerId] ?? 0.0) + array_sum(array_intersect_key($payerAmounts, $passed));
            }
        }

        $order = array_flip(array_values(array_map(static fn (Tariff $tariff): int => $tariff->id, $others)));
        $this->reportCollected();
        $provisional = array();
        foreach ($this->notices as $notice) {
            foreach ($notice->isProvisional() ? $notice->personIds : array() as $id) {
                $provisional[isset($this->people[$id]) ? $this->people[$id]->payer() : $id] = true;
            }
        }

        $fees = array();
        foreach ($totals as $payerId => $total) {
            $calculated = Decimal::round($total);
            $passedAmount = Decimal::round($passedTotals[$payerId]);
            $clubAmount = Decimal::round($calculated - $passedAmount);
            if ($clubAmount < 0) {
                $this->notices[] = new Notice(Notice::NEGATIVE_TOTAL, array($payerId));
            }
            $items = array();
            usort($units[$payerId], static fn (array $a, array $b): int => array($order[$a['tariff']], $a['place']) <=> array($order[$b['tariff']], $b['place']));
            foreach ($units[$payerId] as $unit) {
                $share = $unit['twelfths'] / 12;
                $items[] = new LineItem($unit['tariff'], $unit['person'], $unit['amount'] * $share, $share, $unit['place']);
            }
            foreach ($changes[$payerId] ?? array() as $tariffId => $change) {
                $items[] = new LineItem($tariffId, $payerId, $change);
            }
            $fees[$payerId] = new Fee($payerId, Decimal::round($this->finish($clubAmount) + $passedAmount), $calculated, $items, isset($provisional[$payerId]));
        }
        ksort($fees);

        return new Result($fees, $this->uniqueNotices());
    }

    /**
     * Calculate what everybody owes for one month, without percentages.
     * @param array<int,Tariff> $tariffs The tariffs, but no percentages.
     * @param int $month The month from 1 to 12.
     * @return array<int,array{payer:int,tariff:int,person:int,place:int|null,amount:float,twelfths:int,isFamily:bool,people:array<int,int>}> Returns
     *         the yearly amounts and how many twelfths of them belong to this month.
     */
    private function unitsOfMonth(array $tariffs, int $month): array
    {
        $units = array();
        /** @var array<int,array<int|string,true>> $replaced replaced tariff ID => people and families who do not pay it */
        $replaced = array();
        $replacing = array_column(array_filter($tariffs, static fn (Tariff $tariff): bool => $tariff->replaces !== array()), 'id');

        $groups = array();
        foreach ($tariffs as $tariff) {
            $groups[$tariff->id] = $this->groups($tariff, $month);
        }
        $groups = $this->withoutChangedRoles($tariffs, $groups);

        foreach ($tariffs as $tariff) {
            foreach ($groups[$tariff->id] as $groupId => $group) {
                $isCharged = false;
                foreach ($this->units($tariff, $groupId, $group, $month) as $unit) {
                    if ($unit['twelfths'] > 0) {
                        $isCharged = true;
                        $units[] = $unit;
                    }
                }
                if ($isCharged) {
                    // a tariff that replaces others cannot be replaced itself, otherwise both could vanish
                    foreach (array_diff($tariff->replaces, $replacing) as $targetId) {
                        foreach ($group as $person) {
                            $replaced[$targetId][$person->id] = true;
                        }
                        $replaced[$targetId]['family ' . $groupId] = true;
                    }
                }
            }
        }

        $units = array_values(array_filter($units, static fn (array $unit): bool
            => !isset($replaced[$unit['tariff']][$unit['isFamily'] ? 'family ' . $unit['payer'] : $unit['person']])));
        $this->findConflicts($tariffs, $units);

        return $units;
    }

    /**
     * Whoever changes between roles with yearly tariffs of the same group pays only the tariff that applies on
     * the key date. If nobody has one of the roles on this day, the first or the last role of the year counts.
     * Roles that somebody has at the same time are no change, they stay and are reported as a conflict.
     * @param array<int,Tariff> $tariffs The tariffs, but no percentages.
     * @param array<int,array<int,array<int,Person>>> $groups Tariff ID => the result of groups() for one month.
     * @return array<int,array<int,array<int,Person>>> Returns the groups without the tariffs that do not count.
     */
    private function withoutChangedRoles(array $tariffs, array $groups): array
    {
        $byId = array_column(array_filter($tariffs, static fn (Tariff $tariff): bool => $tariff->period === 1 && $tariff->isExclusive()), null, 'id');
        /** @var array<int,array<string,array<int,array{string,string}>>> $periods person ID => group => tariff ID => first and last day */
        $periods = array();
        foreach ($byId as $id => $tariff) {
            foreach (array_merge(...array_values($groups[$id])) as $person) {
                $periods[$person->id][$tariff->groupKey()][$id] = $this->rolePeriod($person, $tariff);
            }
        }

        /** @var array<int,array<int,true>> $leftOut tariff ID => person IDs */
        $leftOut = array();
        foreach ($periods as $personId => $personGroups) {
            foreach ($personGroups as $tariffPeriods) {
                foreach ($this->beyondKeyDate($tariffPeriods) as $id) {
                    $leftOut[$id][$personId] = true;
                }
            }
        }

        foreach ($leftOut as $id => $personIds) {
            foreach ($groups[$id] as $groupId => $group) {
                $staying = array_values(array_filter($group, static fn (Person $person): bool => !isset($personIds[$person->id])));
                // one amount for the whole family is still due as long as it counts for somebody
                if (count($staying) === count($group) || ($staying !== array() && $byId[$id]->type !== Tariff::TYPE_TIERS)) {
                    continue;
                }
                foreach ($group as $person) {
                    if (isset($personIds[$person->id])) {
                        $this->changed[$person->id][$byId[$id]->groupKey()][$id] = true;
                    }
                }
                $groups[$id][$groupId] = $staying;
            }
            $groups[$id] = array_filter($groups[$id], static fn (array $group): bool => $group !== array());
        }

        return $groups;
    }

    /**
     * Find the tariffs of one person and group whose role does not count on the key date.
     * @param array<int,array{string,string}> $periods Tariff ID => first and last day of the role within the year.
     * @return array<int,int> Returns the IDs of the tariffs.
     */
    private function beyondKeyDate(array $periods): array
    {
        $isStart = $this->options->tariffKeyDate === Options::KEY_DATE_YEAR_START;
        $day = $isStart ? min(array_column($periods, 0)) : max(array_column($periods, 1));
        $counting = array_filter($periods, static fn (array $period): bool => $period[$isStart ? 0 : 1] === $day);

        return array_keys(array_filter($periods, static function (array $period) use ($counting): bool {
            foreach ($counting as $other) {
                // the last day of one role may be the first day of the next one
                if ($period === $other || ($period[0] < $other[1] && $other[0] < $period[1])) {
                    return false;
                }
            }
            return true;
        }));
    }

    /**
     * @param Person $person A person who has the role of the tariff in the year.
     * @param Tariff $tariff The tariff.
     * @return array{string,string} Returns the first and the last day of the role within the year. The date of
     *         accession does not matter, because it is the same for all roles.
     */
    private function rolePeriod(Person $person, Tariff $tariff): array
    {
        $end = $this->options->year . '-12-31';

        return array(
            max($person->roles[$tariff->roleId] ?? '', $this->options->year . '-01-01'),
            min($person->exit ?? $end, $person->roleEnds[$tariff->roleId] ?? $end, $end)
        );
    }

    /**
     * Within a group only one tariff should apply to a person. Nobody can know which one is meant, therefore
     * all of them stay in the calculation and are reported.
     * @param array<int,Tariff> $tariffs The tariffs.
     * @param array<int,array{tariff:int,people:array<int,int>}> $units What is charged in one month.
     * @return void
     */
    private function findConflicts(array $tariffs, array $units): void
    {
        $byId = array_column($tariffs, null, 'id');
        $applied = array();
        foreach ($units as $unit) {
            if ($byId[$unit['tariff']]->isExclusive()) {
                foreach ($unit['people'] as $personId) {
                    $applied[$personId][$byId[$unit['tariff']]->groupKey()][$unit['tariff']] = true;
                }
            }
        }
        foreach ($applied as $personId => $groups) {
            foreach ($groups as $group => $tariffIds) {
                if (count($tariffIds) > 1) {
                    $this->conflicts[$personId][$group] = ($this->conflicts[$personId][$group] ?? array()) + $tariffIds;
                }
            }
        }
    }

    /**
     * Turn what was collected during the months into one notice per person.
     * @return void
     */
    private function reportCollected(): void
    {
        foreach ($this->withoutBirthday as $code => $people) {
            ksort($people);
            foreach ($people as $personId => $tariffIds) {
                $this->notices[] = new Notice($code, array($personId), null, array(), array_keys($tariffIds));
            }
        }
        ksort($this->conflicts);
        foreach ($this->conflicts as $personId => $groups) {
            foreach ($groups as $tariffIds) {
                $this->notices[] = new Notice(Notice::TARIFF_CONFLICT, array($personId), null, array(), array_keys($tariffIds));
            }
        }
        ksort($this->changed);
        foreach ($this->changed as $personId => $groups) {
            foreach ($groups as $tariffIds) {
                $this->notices[] = new Notice(Notice::TARIFF_CHANGED, array($personId), null, array(), array_keys($tariffIds));
            }
        }
    }

    /**
     * Report every problem once, although it is found in every month.
     * @return array<int,Notice> Returns the notices.
     */
    private function uniqueNotices(): array
    {
        $notices = array();
        foreach ($this->notices as $notice) {
            $notices[$notice->code . '|' . implode(',', $notice->personIds) . '|' . $notice->tariffId . '|' . implode(',', $notice->tariffIds)] ??= $notice;
        }

        return array_values($notices);
    }
    /**
     * Apply maximum, rounding down and minimum.
     * @param float $amount The calculated amount without the part of associations.
     * @return float Returns the amount to be charged.
     */
    private function finish(float $amount): float
    {
        if ($this->options->maximum !== null) {
            $amount = min($amount, $this->options->maximum);
        }
        if ($this->options->roundDown) {
            $amount = floor($amount);
        }

        return $amount > $this->options->minimum ? $amount : 0.0;
    }

    /**
     * Keep only the members of the year whose payer is clear.
     * @param array<int,Person> $people All members.
     * @return array<int,Person> Returns the people by ID.
     */
    private function withoutUnclearFamilies(array $people): array
    {
        $all = array();
        foreach ($people as $person) {
            $all[$person->id] = $person;
        }
        $active = array_filter($all, fn (Person $person): bool => $this->isMemberInYear($person));

        $clear = array();
        foreach ($this->families($active, $all) as $ids) {
            $family = array_intersect_key($active, array_flip($ids));
            $problem = $this->problemOf($family, $active, $all);
            if ($problem === null) {
                $clear += $family;
                $this->reportLeavingPayer($family);
            } else {
                $payers = array();
                foreach (array_intersect_key($all, array_flip($ids)) as $person) {
                    $payers[$person->id] = $person->payerIds();
                }
                ksort($payers);
                ksort($family);
                $this->notices[] = new Notice($problem, array_keys($family), null, $payers);
            }
        }
        ksort($clear);

        return $clear;
    }

    /**
     * Find out who belongs together. Everybody who is connected through a payer is one family, also through
     * a second payer.
     * @param array<int,Person> $active The members of the year.
     * @param array<int,Person> $all All members.
     * @return array<int,array<int,int>> Returns the IDs of the people, also of payers who are no members any more.
     */
    private function families(array $active, array $all): array
    {
        /** @var array<int,int> $familyOf person ID => number of the family */
        $familyOf = array();
        $families = array();
        foreach ($active as $person) {
            $ids = array($person->id);
            for ($index = 0; $index < count($ids); ++$index) {
                $payerIds = isset($all[$ids[$index]]) ? $all[$ids[$index]]->payerIds() : array();
                array_push($ids, ...array_diff($payerIds, $ids));
            }
            // join all families that were found before and contain one of these people
            $found = array_unique(array_values(array_intersect_key($familyOf, array_flip($ids))));
            foreach ($found as $number) {
                $ids = array_merge($ids, $families[$number]);
                unset($families[$number]);
            }
            $families[$person->id] = array_values(array_unique($ids));
            foreach ($families[$person->id] as $id) {
                $familyOf[$id] = $person->id;
            }
        }

        return $families;
    }

    /**
     * Find out why it is not clear who pays for a family. If there are several reasons, the one that has to be
     * corrected first counts.
     * @param array<int,Person> $family The members of the family.
     * @param array<int,Person> $active The members of the year.
     * @param array<int,Person> $all All members.
     * @return string|null Returns a constant of Notice, null if the payer is clear.
     */
    private function problemOf(array $family, array $active, array $all): ?string
    {
        $problems = array();
        foreach ($family as $person) {
            $payerIds = $person->payerIds();
            if (count($payerIds) > 1) {
                $problems[Notice::PAYER_AMBIGUOUS] = true;
            }
            foreach ($payerIds as $payerId) {
                $payer = $all[$payerId] ?? null;
                if ($payer === null) {
                    $problems[Notice::PAYER_MISSING] = true;
                } elseif (in_array($person->id, $payer->payerIds(), true)) {
                    $problems[Notice::PAYER_MUTUAL] = true;
                } elseif ($payer->payerIds() !== array()) {
                    $problems[Notice::PAYER_CHAIN] = true;
                } elseif (!isset($active[$payerId])) {
                    $problems[Notice::PAYER_INACTIVE] = true;
                }
            }
        }

        foreach (array(Notice::PAYER_MUTUAL, Notice::PAYER_AMBIGUOUS, Notice::PAYER_CHAIN, Notice::PAYER_MISSING, Notice::PAYER_INACTIVE) as $problem) {
            if (isset($problems[$problem])) {
                return $problem;
            }
        }

        return null;
    }

    /**
     * @param Person $person A person.
     * @return bool Returns true if the person was a member on at least one day of the year.
     */
    private function isMemberInYear(Person $person): bool
    {
        return ($person->entry === null || $person->entry <= $this->options->year . '-12-31')
            && ($person->exit === null || $person->exit >= $this->options->year . '-01-01')
            && ($person->entry === null || $person->exit === null || $person->entry <= $person->exit);
    }

    /**
     * Report a main member who leaves during the year while others of the family stay. The family is
     * calculated, but nobody pays for the rest of the year what depends on the main member.
     * @param array<int,Person> $family The people of one family.
     * @return void
     */
    private function reportLeavingPayer(array $family): void
    {
        foreach ($family as $payer) {
            if ($payer->payer() !== $payer->id || $payer->exit === null || $payer->exit >= $this->options->year . '-12-31') {
                continue;
            }
            $staying = array_filter($family, static fn (Person $person): bool => $person->exit === null || $person->exit > $payer->exit);
            if ($staying !== array()) {
                $ids = array_keys($staying);
                sort($ids);
                $this->notices[] = new Notice(Notice::PAYER_LEAVES, array($payer->id, ...$ids));
            }
        }
    }

    /**
     * Calculate the age that counts in a month.
     * @param Person $person A person.
     * @param Tariff $tariff The tariff, because its role may start the membership.
     * @param int $month The month from 1 to 12.
     * @return int|null Returns the age, null if the date of birth is unknown.
     */
    private function age(Person $person, Tariff $tariff, int $month): ?int
    {
        if ($person->birthday === null || $person->birthday === '') {
            return null;
        }
        if ($this->options->keyDate === Options::KEY_DATE_BIRTHDAY) {
            // months before the entry and after the exit count with the age of the first and last month
            list($begin, $end) = $this->dates($person, $tariff);
            $month = max($this->firstMonth($begin), min($month, $this->lastMonth($end)));
        } else {
            $month = 1;
        }

        $key = $person->id . '|' . $month;
        if (!array_key_exists($key, $this->ages)) {
            $difference = (new DateTimeImmutable($person->birthday))->diff($this->options->ageDate($month));
            $this->ages[$key] = $difference->invert === 1 ? 0 : $difference->y;
        }

        return $this->ages[$key];
    }

    /**
     * Find out when somebody belongs to a tariff.
     * @param Person $person A person.
     * @param Tariff $tariff The tariff.
     * @return array{string|null,string|null} Returns the first day, which is the date of accession or else
     *         the begin of the role, and the last day. Null means before or after the year. For an
     *         association only its own first day counts, not the accession to the club.
     */
    private function dates(Person $person, Tariff $tariff): array
    {
        $ends = array_filter(array($person->exit, $person->roleEnds[$tariff->roleId] ?? null), static fn (?string $end): bool => $end !== null);

        $entry = $tariff->association === '' ? $person->entry : null;

        return array($entry ?? $person->roles[$tariff->roleId] ?? null, $ends === array() ? null : min($ends));
    }

    /**
     * Find out when a family belongs to a tariff.
     * @param Tariff $tariff The tariff.
     * @param Person $payer The main member.
     * @param array<int,Person> $group The people the tariff applies to.
     * @return array{string|null,string|null} Returns the dates of the main member, or the first and the last
     *         day of the others if the main member does not have the role.
     */
    private function familyDates(Tariff $tariff, Person $payer, array $group): array
    {
        if (array_key_exists($tariff->roleId, $payer->roles)) {
            return $this->dates($payer, $tariff);
        }

        $dates = array_map(fn (Person $person): array => $this->dates($person, $tariff), $group);
        $begins = array_column($dates, 0);
        $ends = array_column($dates, 1);
        $end = in_array(null, $ends, true) ? null : max($ends);
        if ($payer->exit !== null && ($end === null || $payer->exit < $end)) {
            $end = $payer->exit;
        }

        return array($payer->entry ?? (in_array(null, $begins, true) ? null : min($begins)), $end);
    }

    /**
     * @param string|null $begin First day, null if it is before the year.
     * @return int Returns the first month of the year, 13 if the begin is after the year.
     */
    private function firstMonth(?string $begin): int
    {
        return match (true) {
            $begin === null || $begin < $this->options->year . '-01-01' => 1,
            $begin > $this->options->year . '-12-31' => 13,
            default => (int)substr($begin, 5, 2)
        };
    }

    /**
     * @param string|null $end Last day, null if it is after the year.
     * @return int Returns the last month of the year, 0 if the end is before the year.
     */
    private function lastMonth(?string $end): int
    {
        return match (true) {
            $end === null || $end > $this->options->year . '-12-31' => 12,
            $end < $this->options->year . '-01-01' => 0,
            default => (int)substr($end, 5, 2)
        };
    }
    /**
     * @param Tariff $tariff A tariff.
     * @return bool Returns true if the tariff applies in the year and is complete.
     */
    private function isUsable(Tariff $tariff): bool
    {
        if (!$tariff->isValidIn($this->options->year)) {
            return false;
        }
        if ($tariff->roleId === null || ($tariff->type === Tariff::TYPE_FIELD && $tariff->fieldId === null)) {
            $this->notices[] = new Notice(Notice::TARIFF_INCOMPLETE, array(), $tariff->id);
            return false;
        }

        return true;
    }

    /**
     * Find the people a tariff applies to in a month.
     * @param Tariff $tariff The tariff.
     * @param int $month The month from 1 to 12.
     * @return array<int,array<int,Person>> Returns the people by member, or by payer for a family tariff.
     */
    private function groups(Tariff $tariff, int $month): array
    {
        $groups = array();
        $unknownAge = array();
        /** @var array<int,int> $ages */
        $ages = array();

        foreach ($this->people as $person) {
            if (!array_key_exists($tariff->roleId, $person->roles)) {
                continue;
            }
            $first = $this->firstMonth($person->roles[$tariff->roleId]);
            $last = $this->lastMonth($person->roleEnds[$tariff->roleId] ?? null);
            // a percentage counts only as long as somebody has the role, for other tariffs the share decides
            if ($first > 12 || $last < 1 || ($tariff->type === Tariff::TYPE_PERCENT && ($month < $first || $month > $last))) {
                continue;
            }
            $groupId = $tariff->per === Tariff::PER_FAMILY ? $person->payer() : $person->id;
            $age = $this->age($person, $tariff, $month);
            if ($age === null && ($tariff->hasAgeLimit() || $tariff->composition !== null)) {
                $this->withoutBirthday[Notice::BIRTHDAY_MISSING][$person->id][$tariff->id] = true;
                $unknownAge[$groupId] = true;
                continue;
            }
            if ($age === null || $tariff->allowsAge($age)) {
                $groups[$groupId][] = $person;
                $ages[$person->id] = (int)$age;
            }
        }

        // the places and the composition of a family are only known if every age is known
        if ($tariff->per === Tariff::PER_FAMILY) {
            $groups = array_diff_key($groups, $unknownAge);
        }
        if ($tariff->minPeople > 1) {
            $groups = array_filter($groups, static fn (array $group): bool => count($group) >= $tariff->minPeople);
        }
        if ($tariff->composition !== null) {
            $groups = array_filter($groups, static fn (array $group): bool => $tariff->composition->matches(
                array_map(static fn (Person $person): int => $ages[$person->id], $group)
            ));
        }

        return $groups;
    }

    /**
     * Calculate the amounts of one member or family.
     * @param Tariff $tariff The tariff, but no percentage.
     * @param int $groupId The member, or the payer of the family.
     * @param array<int,Person> $group The people the tariff applies to.
     * @param int $month The month from 1 to 12.
     * @return array<int,array{payer:int,tariff:int,person:int,place:int|null,amount:float,twelfths:int,isFamily:bool,people:array<int,int>}>
     */
    private function units(Tariff $tariff, int $groupId, array $group, int $month): array
    {
        $payer = $this->people[$groupId];
        $isFamily = $tariff->per === Tariff::PER_FAMILY && $tariff->type !== Tariff::TYPE_TIERS;
        $unit = fn (int $personId, float $amount, array $dates, ?int $place = null): array => array(
            'payer' => $payer->payer(),
            'tariff' => $tariff->id,
            'person' => $personId,
            'place' => $place,
            'amount' => $amount,
            'twelfths' => $this->twelfths($tariff, $dates, $month),
            'isFamily' => $isFamily,
            'people' => $isFamily ? array_map(static fn (Person $person): int => $person->id, $group) : array($personId)
        );

        if ($tariff->type === Tariff::TYPE_TIERS) {
            $units = array();
            foreach ($this->inOrder($tariff, $group) as $index => $person) {
                $units[] = $unit($person->id, $tariff->tiers[min($index, count($tariff->tiers) - 1)], $this->dates($person, $tariff), $index + 1);
            }
            return $units;
        }
        if ($tariff->type === Tariff::TYPE_FIELD) {
            // consumption is charged as it was recorded and not by the share of the year
            return array($unit($groupId, Decimal::round($tariff->amount * $this->fieldValue($payer, $tariff)), array(null, null)));
        }

        // the dates of the main member count for a family, not those of the others
        return array($unit(
            $groupId,
            $tariff->amount,
            $tariff->per === Tariff::PER_FAMILY ? $this->familyDates($tariff, $payer, $group) : $this->dates($payer, $tariff)
        ));
    }

    /**
     * Calculate how much of the yearly amount belongs to a month. Every period that has begun counts in full.
     * @param Tariff $tariff The tariff.
     * @param array{string|null,string|null} $dates First and last day of the membership.
     * @param int $month The month from 1 to 12.
     * @return int Returns the number of twelfths.
     */
    private function twelfths(Tariff $tariff, array $dates, int $month): int
    {
        list($begin, $end) = $dates;
        if ($tariff->period === -1) {
            // a one-time fee is charged in the year of the entry only
            $isEntry = $begin !== null && str_starts_with($begin, $this->options->year . '-') && $month === $this->firstMonth($begin);
            return $isEntry ? 12 : 0;
        }
        if ($tariff->period === 1) {
            return 1;
        }

        $length = 12 / $tariff->period;
        $periodOf = static fn (int $month): int => (int)ceil($month / $length);

        return $periodOf($month) >= $periodOf($this->firstMonth($begin)) && $periodOf($month) <= $periodOf($this->lastMonth($end)) ? 1 : 0;
    }
    /**
     * Put a family in order: the main member first, then the older before the younger.
     * @param Tariff $tariff The tariff, for the notice.
     * @param array<int,Person> $group The people the tariff applies to.
     * @return array<int,Person> Returns the people in the order of their places.
     */
    private function inOrder(Tariff $tariff, array $group): array
    {
        // the place only matters if the amounts of the places after the main member differ
        $others = array_filter($group, static fn (Person $person): bool => $person->payer() !== $person->id);
        $amounts = array();
        for ($place = count($group) - count($others); $place < count($group); ++$place) {
            $amounts[] = $tariff->tiers[min($place, count($tariff->tiers) - 1)];
        }
        if (count(array_unique($amounts)) > 1) {
            foreach ($others as $person) {
                if ((string)$person->birthday === '') {
                    $this->withoutBirthday[Notice::BIRTHDAY_PLACE][$person->id][$tariff->id] = true;
                }
            }
        }

        // an unknown date of birth sorts last, the same date of birth by ID so that the order is always the same
        $key = static fn (Person $person): array => array(
            $person->payer() === $person->id ? 0 : 1,
            (string)$person->birthday === '' ? '9999-12-31' : $person->birthday,
            $person->id
        );
        usort($group, static fn (Person $a, Person $b): int => $key($a) <=> $key($b));

        return $group;
    }

    /**
     * Read the number in the profile field of a tariff.
     * @param Person $person The member.
     * @param Tariff $tariff The tariff.
     * @return float Returns the number, 0 if the field is empty or not a number.
     */
    private function fieldValue(Person $person, Tariff $tariff): float
    {
        $value = trim((string)($person->fields[$tariff->fieldId] ?? ''));
        if ($value === '') {
            return 0.0;
        }
        try {
            return Decimal::parse($value, 6);
        } catch (\InvalidArgumentException) {
            $this->notices[] = new Notice(Notice::FIELD_INVALID, array($person->id), $tariff->id);
            return 0.0;
        }
    }
}
