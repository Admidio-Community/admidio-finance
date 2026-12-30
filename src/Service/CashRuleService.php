<?php
/**
 ***********************************************************************************************
 * Rules for suggestions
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
use AdmidioPlugin\Finance\CashBook\CashLabel;
use AdmidioPlugin\Finance\CashBook\CashLine;
use AdmidioPlugin\Finance\CashBook\CashRule;
use AdmidioPlugin\Finance\CashBook\Movement;

/**
 * Stores the rules of an organization.
 */
final class CashRuleService
{
    public const TABLE = TABLE_PREFIX . '_finance_cash_rules';
    /** A shorter text would fit to almost everything. */
    private const MINIMUM_LENGTH = 3;

    /** @var array<string,CashRule>|null */
    private ?array $rules = null;

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId ID of the organization.
     * @param CashLabelService $labels The cost centers and categories.
     */
    public function __construct(private readonly Database $db, private readonly int $organizationId, public readonly CashLabelService $labels)
    {
    }

    /**
     * @return array<string,CashRule> Returns the rules by UUID in the order of their texts.
     * @throws Exception
     */
    public function getAll(): array
    {
        if ($this->rules === null) {
            $this->rules = array();
            $statement = $this->db->queryPrepared('SELECT fcx.*, category.fcb_uuid AS category, center.fcb_uuid AS center FROM ' . self::TABLE . ' AS fcx INNER JOIN ' . CashLabelService::TABLE . ' AS category ON category.fcb_id = fcx_fcb_id_category LEFT JOIN ' . CashLabelService::TABLE . ' AS center ON center.fcb_id = fcx_fcb_id_center WHERE fcx_org_id = ? ORDER BY fcx_text, fcx_id', array($this->organizationId));
            while ($row = $statement->fetch()) {
                $this->rules[(string)$row['fcx_uuid']] = new CashRule((string)$row['fcx_uuid'], (string)$row['fcx_text'], (bool)$row['fcx_is_expense'], (string)$row['category'], (string)$row['center']);
            }
        }

        return $this->rules;
    }

    /**
     * @param string $uuid UUID of a rule.
     * @return CashRule Returns the rule.
     * @throws Exception if it does not exist in this organization
     */
    public function get(string $uuid): CashRule
    {
        return $this->getAll()[$uuid] ?? throw new Exception('PLG_FINANCE_RULE_GONE');
    }

    /**
     * Create or change a rule.
     * @param string $uuid UUID of the rule, empty for a new one.
     * @param array<string,mixed> $values The values text, direction (in or out), category and center (UUIDs).
     * @return void
     * @throws Exception if a value is wrong
     */
    public function save(string $uuid, array $values): void
    {
        global $gL10n;

        if ($uuid !== '') {
            $this->get($uuid);
        }
        $text = AssociationService::text($values, 'text', 100, 'PLG_FINANCE_RULE_TEXT');
        if (mb_strlen(str_replace(' ', '', Movement::normalize($text))) < self::MINIMUM_LENGTH) {
            throw new Exception('PLG_FINANCE_RULE_TOO_SHORT', array((string)self::MINIMUM_LENGTH));
        }
        $category = $this->labels->getAll(CashLabel::CATEGORY)[(string)($values['category'] ?? '')] ?? throw new Exception('SYS_FIELD_EMPTY', array($gL10n->get('PLG_FINANCE_CATEGORY')));
        $center = $this->labels->find($values, 'center', CashLabel::CENTER);

        $record = new Entity($this->db, self::TABLE, 'fcx');
        if ($uuid !== '') {
            $record->readDataByUuid($uuid);
        }
        $record->setValue('fcx_org_id', $this->organizationId);
        $record->setValue('fcx_text', $text);
        $record->setValue('fcx_is_expense', ($values['direction'] ?? '') === 'out' ? 1 : 0);
        $record->setValue('fcx_fcb_id_category', $category->id);
        $record->setValue('fcx_fcb_id_center', $center?->id);
        $record->save();
        $this->rules = null;
    }

    /**
     * @param string $uuid UUID of a rule.
     * @return void
     * @throws Exception if it does not exist in this organization
     */
    public function delete(string $uuid): void
    {
        $this->db->queryPrepared('DELETE FROM ' . self::TABLE . ' WHERE fcx_org_id = ? AND fcx_uuid = ?', array($this->organizationId, $this->get($uuid)->uuid));
        $this->rules = null;
    }

    /**
     * Use the rule with the longest text, because it is the most precise one.
     * @param Movement $movement A movement.
     * @return array<int,CashLine> Returns the only part of its entry, nothing if no rule applies.
     * @throws Exception
     */
    public function suggest(Movement $movement): array
    {
        $labels = $this->labels->getAll('', false);
        $rules = array_filter($this->getAll(), static fn (CashRule $rule): bool => isset($labels[$rule->category]) && $rule->matches($movement));
        usort($rules, static fn (CashRule $first, CashRule $second): int => mb_strlen($second->text) <=> mb_strlen($first->text));

        return $rules === array() ? array() : array(new CashLine($movement->cents, isset($labels[$rules[0]->center]) ? $rules[0]->center : '', $rules[0]->category));
    }
}
