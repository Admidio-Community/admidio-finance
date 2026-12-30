<?php
/**
 ***********************************************************************************************
 * Database record of a tariff
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Entity;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Entity\Entity;
use AdmidioPlugin\Finance\Calculation\Composition;
use AdmidioPlugin\Finance\Calculation\Tariff;

/**
 * One row of the table adm_finance_tariffs.
 */
final class TariffRecord extends Entity
{
    /**
     * @param Database $database The database, normally the global $gDb.
     * @param int $id ID of the tariff, 0 for a new one.
     */
    public function __construct(Database $database, int $id = 0)
    {
        parent::__construct($database, self::table(), 'ftr', $id);
    }

    /**
     * @return string Returns the name of the table with the prefix of this installation.
     */
    public static function table(): string
    {
        return TABLE_PREFIX . '_finance_tariffs';
    }

    /**
     * Turn a row of the table into the object the calculation works with.
     * @param array<string,mixed> $row The columns of the table.
     * @return Tariff Returns the tariff.
     */
    public static function toTariff(array $row): Tariff
    {
        $number = static fn (string $column): ?int => ($row[$column] ?? '') === '' ? null : (int)$row[$column];
        $list = static fn (string $column, string $separator): array
            => (string)($row[$column] ?? '') === '' ? array() : explode($separator, (string)$row[$column]);

        return new Tariff(
            (int)$row['ftr_id'],
            (string)$row['ftr_name'],
            $number('ftr_rol_id'),
            (string)$row['ftr_type'],
            (float)$row['ftr_amount'],
            (string)$row['ftr_per'],
            (int)$row['ftr_period'],
            $number('ftr_age_from'),
            $number('ftr_age_to'),
            array_map('floatval', $list('ftr_tiers', ';')),
            $number('ftr_usf_id'),
            array_map('intval', $list('ftr_percent_of', ',')),
            Composition::parse((string)($row['ftr_composition'] ?? '')),
            $number('ftr_year_from'),
            $number('ftr_year_to'),
            (string)($row['ftr_text'] ?? ''),
            array_map('intval', $list('ftr_replaces', ',')),
            $number('ftr_min_people') ?? 1,
            (string)($row['ftr_group'] ?? ''),
            '',
            (string)($row['ftr_offer'] ?? '')
        );
    }
}
