<?php
/**
 ***********************************************************************************************
 * Audit of a financial year
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\CashBook;

/**
 * What happened in the audit of a year. Nothing is ever changed, there are only further events, and the last one counts.
 */
final class CashAudit
{
    public const RELEASED = 'audit_released';
    public const WITHDRAWN = 'audit_withdrawn';
    public const COMPLETED = 'audit_completed';
    public const CHECKED = 'audit_checked';
    public const UNCHECKED = 'audit_unchecked';
    public const QUESTION = 'audit_question';
    public const ANSWER = 'audit_answer';
    public const SETTLED = 'audit_settled';
    /** What the treasurer can still do with a final entry. It has to be checked again then. */
    public const ATTACHED = 'attached';
    public const CANCELLED = 'cancelled';

    /** RELEASED, WITHDRAWN or COMPLETED, empty if the year was never released. */
    public readonly string $status;
    /** @var array<string,string> The last event that is about the check mark by UUID of the entry. */
    private array $checks = array();
    /** @var array<string,string> QUESTION, ANSWER or SETTLED by UUID of the entry. */
    private array $questions = array();

    /**
     * @param int $year The calendar year in which the financial year begins.
     * @param array<int,array{action:string,entry:string,text:string,user:string,time:string}> $events The events, the first one first.
     */
    public function __construct(public readonly int $year, public readonly array $events)
    {
        $status = '';
        foreach ($events as $event) {
            match ($event['action']) {
                self::RELEASED, self::WITHDRAWN, self::COMPLETED => $status = $event['action'],
                self::CHECKED, self::UNCHECKED, self::ATTACHED, self::CANCELLED => $this->checks[$event['entry']] = $event['action'],
                default => $this->questions[$event['entry']] = $event['action']
            };
        }
        $this->status = $status;
    }

    /**
     * @return bool Returns true if the auditors can work.
     */
    public function isOpen(): bool
    {
        return $this->status === self::RELEASED;
    }

    /**
     * @return bool Returns true if the auditors may see the entries of the year.
     */
    public function isVisible(): bool
    {
        return $this->isOpen() || $this->status === self::COMPLETED;
    }

    /**
     * @param string $uuid UUID of an entry.
     * @return bool Returns true if an auditor has checked it.
     */
    public function isChecked(string $uuid): bool
    {
        return ($this->checks[$uuid] ?? '') === self::CHECKED;
    }

    /**
     * @param string $uuid UUID of an entry.
     * @return bool Returns true if it was changed after an auditor had checked it.
     */
    public function isChanged(string $uuid): bool
    {
        return in_array($this->checks[$uuid] ?? '', array(self::ATTACHED, self::CANCELLED), true) && in_array(self::CHECKED, array_column($this->getEvents($uuid), 'action'), true);
    }

    /**
     * @param string $uuid UUID of an entry.
     * @return string Returns QUESTION if an answer is missing, ANSWER if an auditor has to decide about it, otherwise nothing.
     */
    public function getQuestion(string $uuid): string
    {
        $last = $this->questions[$uuid] ?? '';

        return $last === self::SETTLED ? '' : $last;
    }

    /**
     * @return int Returns the number of entries with a question that is not settled.
     */
    public function countQuestions(): int
    {
        return count(array_filter(array_keys($this->questions), fn (string $uuid): bool => $this->getQuestion($uuid) !== ''));
    }

    /**
     * @param string $uuid UUID of an entry, empty for the events of the year.
     * @return array<int,array{action:string,entry:string,text:string,user:string,time:string}> Returns its events.
     */
    public function getEvents(string $uuid): array
    {
        return array_values(array_filter($this->events, static fn (array $event): bool => $event['entry'] === $uuid));
    }

    /**
     * @return array<string,mixed> Returns auditors, notes, checked, total and hash of a completed audit, otherwise nothing.
     */
    public function getResult(): array
    {
        $events = $this->getEvents('');

        return $this->status === self::COMPLETED ? (array)json_decode($events[count($events) - 1]['text'], true) : array();
    }
}
