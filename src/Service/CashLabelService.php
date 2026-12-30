<?php
/**
 ***********************************************************************************************
 * The cost centers and categories in the database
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
use AdmidioPlugin\Finance\Calculation\Decimal;
use AdmidioPlugin\Finance\CashBook\CashLabel;
use InvalidArgumentException;

/**
 * Reads, checks and stores the cost centers and categories of an organization.
 */
final class CashLabelService
{
    public const TABLE = TABLE_PREFIX . '_finance_cash_labels';

    /** @var array<string,CashLabel>|null */
    private ?array $labels = null;

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The organization whose labels are managed.
     */
    public function __construct(private readonly Database $db, private readonly int $organizationId)
    {
    }

    /**
     * @param string $type CashLabel::CENTER or CashLabel::CATEGORY, empty for both.
     * @param bool $withHidden True to get the hidden ones as well.
     * @return array<string,CashLabel> Returns the labels by UUID, hidden ones last.
     * @throws Exception
     */
    public function getAll(string $type = '', bool $withHidden = true): array
    {
        if ($this->labels === null) {
            $this->labels = array();
            $statement = $this->db->queryPrepared('SELECT * FROM ' . self::TABLE . ' WHERE fcb_org_id = ? ORDER BY fcb_is_hidden, fcb_name, fcb_id', array($this->organizationId));
            while ($row = $statement->fetch()) {
                $this->labels[(string)$row['fcb_uuid']] = new CashLabel((int)$row['fcb_id'], (string)$row['fcb_uuid'], (string)$row['fcb_type'], (string)$row['fcb_name'], (string)$row['fcb_kind'], (bool)$row['fcb_is_hidden'], (bool)$row['fcb_is_default'], (string)$row['fcb_code'], (bool)$row['fcb_is_donation'], (float)$row['fcb_tax']);
            }
        }

        return array_filter($this->labels, static fn (CashLabel $label): bool => ($type === '' || $label->type === $type) && ($withHidden || !$label->isHidden));
    }

    /**
     * @param string $uuid UUID of a label.
     * @return CashLabel Returns the label.
     * @throws Exception if it does not exist in this organization
     */
    public function get(string $uuid): CashLabel
    {
        return $this->getAll()[$uuid] ?? throw new Exception('PLG_FINANCE_LABEL_GONE');
    }

    /**
     * @param string $type CashLabel::CENTER or CashLabel::CATEGORY.
     * @return CashLabel|null Returns the label for the payments of the fees, null if none is selected.
     * @throws Exception
     */
    public function getDefault(string $type): ?CashLabel
    {
        return array_values(array_filter($this->getAll($type, false), static fn (CashLabel $label): bool => $label->isDefault))[0] ?? null;
    }

    /**
     * @param array<int,CashLabel> $labels The labels for the payments of the fees, at most one of each type.
     * @return void
     * @throws Exception
     */
    public function saveDefaults(array $labels): void
    {
        $this->db->queryPrepared('UPDATE ' . self::TABLE . ' SET fcb_is_default = false WHERE fcb_org_id = ?', array($this->organizationId));
        foreach ($labels as $label) {
            $this->db->queryPrepared('UPDATE ' . self::TABLE . ' SET fcb_is_default = true WHERE fcb_id = ?', array($label->id));
        }
        $this->labels = null;
    }

    /**
     * Create or change a label.
     * @param string $uuid UUID of the label, empty for a new one.
     * @param string $type Type of a new label.
     * @param array<string,mixed> $values The values name, kind, hidden and code for a cost center or donation and tax for a category.
     * @return void
     * @throws Exception if a value is wrong or the kind of a used label shall change
     */
    public function save(string $uuid, string $type, array $values): void
    {
        global $gL10n;

        $label = $uuid === '' ? null : $this->get($uuid);
        $type = $label->type ?? $type;
        $name = AssociationService::text($values, 'name', 60, 'SYS_NAME');
        if ($name === '') {
            throw new Exception('SYS_FIELD_EMPTY', array($gL10n->get('SYS_NAME')));
        }
        $kind = (string)($values['kind'] ?? '');
        if (!isset(CashLabel::KINDS[$type][$kind])) {
            throw new Exception('SYS_FIELD_INVALID_INPUT', array($gL10n->get('PLG_FINANCE_LABEL_KIND')));
        }
        foreach ($this->getAll($type) as $other) {
            if ($other->uuid !== $uuid && mb_strtolower($other->name) === mb_strtolower($name)) {
                throw new Exception('PLG_FINANCE_LABEL_EXISTS');
            }
        }
        $code = $type === CashLabel::CENTER ? mb_strtoupper(AssociationService::text($values, 'code', 10, 'PLG_FINANCE_CENTER_CODE')) : '';
        $codes = array_map(static fn (CashLabel $other): string => $other->uuid === $uuid ? '' : $other->code, $this->getAll($type));
        if ($code !== '' && (preg_match('/^[A-Z0-9]+$/D', $code) !== 1 || $code === CashNumberService::TRANSFER || in_array($code, $codes, true))) {
            throw new Exception('PLG_FINANCE_CENTER_CODE_INVALID');
        }
        // a form without the field must not remove the rate, and money that only passes through has none
        $tax = $label->tax ?? 0.0;
        if (isset($values['tax'])) {
            try {
                $tax = $values['tax'] === '' ? 0.0 : Decimal::parse((string)$values['tax']);
            } catch (InvalidArgumentException) {
                $tax = -1.0;
            }
        }
        if ($tax < 0 || $tax >= 100) {
            throw new Exception('SYS_FIELD_INVALID_INPUT', array($gL10n->get('PLG_FINANCE_LABEL_TAX')));
        }
        if ($type !== CashLabel::CATEGORY || $kind === CashLabel::TRANSIT) {
            $tax = 0.0;
        }
        // the kind decides how old entries are counted
        if ($label !== null && $kind !== $label->kind && $this->isUsed($label)) {
            throw new Exception('PLG_FINANCE_LABEL_USED');
        }

        $record = new Entity($this->db, self::TABLE, 'fcb', $label->id ?? 0);
        $record->setValue('fcb_name', $name);
        $record->setValue('fcb_kind', $kind);
        $record->setValue('fcb_code', $code);
        $record->setValue('fcb_tax', (string)$tax);
        $record->setValue('fcb_is_donation', $type === CashLabel::CATEGORY && $kind === 'income' && ($values['donation'] ?? $label->isDonation ?? false) ? 1 : 0);
        $record->setValue('fcb_is_hidden', empty($values['hidden']) ? 0 : 1);
        if ($label === null) {
            $record->setValue('fcb_org_id', $this->organizationId);
            $record->setValue('fcb_type', $type);
        }
        $record->save();
        $this->labels = null;
    }

    /**
     * Delete a label that was never used.
     * @param string $uuid UUID of the label.
     * @return void
     * @throws Exception if entries use it
     */
    public function delete(string $uuid): void
    {
        $label = $this->get($uuid);
        if ($this->isUsed($label)) {
            throw new Exception('PLG_FINANCE_LABEL_USED');
        }
        (new Entity($this->db, self::TABLE, 'fcb', $label->id))->delete();
        $this->labels = null;
    }

    /**
     * @param CashLabel $label A label.
     * @return bool Returns true if an entry uses it.
     * @throws Exception
     */
    private function isUsed(CashLabel $label): bool
    {
        return (int)$this->db->queryPrepared('SELECT COUNT(*) FROM ' . CashEntryService::TABLE_LINES . ' WHERE fcn_fcb_id_center = ? OR fcn_fcb_id_category = ?', array($label->id, $label->id))->fetchColumn() > 0;
    }

    /**
     * Read a cost center or a category that is not required.
     * @param array<string,mixed> $values The values of a form.
     * @param string $key Name of the value with the UUID.
     * @param string $type CashLabel::CENTER or CashLabel::CATEGORY.
     * @return CashLabel|null Returns the label, null for none.
     * @throws Exception if there is no such label
     */
    public function find(array $values, string $key, string $type): ?CashLabel
    {
        $uuid = AssociationService::text($values, $key, 36, 'PLG_FINANCE_LABEL_KIND');

        return $uuid === '' ? null : $this->getAll($type)[$uuid] ?? throw new Exception('PLG_FINANCE_LABEL_GONE');
    }
}
