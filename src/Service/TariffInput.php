<?php
/**
 ***********************************************************************************************
 * Checks the form of a tariff
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\Calculation\Composition;
use AdmidioPlugin\Finance\Calculation\Decimal;
use AdmidioPlugin\Finance\Calculation\Tariff;
use InvalidArgumentException;

/**
 * Turns what a person entered into the columns of the table. Fields that do not belong to the
 * chosen type are emptied, so that nothing invisible is left behind.
 */
final class TariffInput
{
    private const COLUMN_LENGTH = 500;
    public const GROUP_LENGTH = 50;

    /**
     * Check the values of the form.
     * @param array<string,mixed> $values The values that FormPresenter::validate() returned.
     * @return array<string,mixed> Returns column => value.
     * @throws Exception if a value is missing or wrong
     */
    public static function toColumns(array $values): array
    {
        $type = (string)($values['ftr_type'] ?? '');
        $per = (string)($values['ftr_per'] ?? '');

        $columns = array(
            'ftr_name' => trim((string)($values['ftr_name'] ?? '')),
            'ftr_rol_id' => (int)($values['ftr_rol_id'] ?? 0),
            'ftr_type' => $type,
            'ftr_per' => $per,
            'ftr_period' => (int)($values['ftr_period'] ?? 1),
            'ftr_amount' => 0.0,
            'ftr_tiers' => null,
            'ftr_usf_id' => null,
            'ftr_percent_of' => null,
            'ftr_age_from' => self::integer($values, 'ftr_age_from', 0, 150, 'PLG_FINANCE_AGE_FROM'),
            'ftr_age_to' => self::integer($values, 'ftr_age_to', 0, 150, 'PLG_FINANCE_AGE_TO'),
            'ftr_composition' => null,
            'ftr_min_people' => 1,
            'ftr_group' => '',
            'ftr_replaces' => null,
            'ftr_year_from' => self::integer($values, 'ftr_year_from', 1900, 9999, 'PLG_FINANCE_YEAR_FROM'),
            'ftr_year_to' => self::integer($values, 'ftr_year_to', 1900, 9999, 'PLG_FINANCE_YEAR_TO'),
            'ftr_offer' => trim((string)($values['ftr_offer'] ?? '')),
            'ftr_text' => trim((string)($values['ftr_text'] ?? ''))
        );

        if ($columns['ftr_name'] === '') {
            throw self::error('SYS_FIELD_EMPTY', 'SYS_NAME');
        }
        if ($columns['ftr_rol_id'] < 1) {
            throw self::error('SYS_FIELD_EMPTY', 'SYS_ROLE');
        }
        if (!in_array($type, Tariff::TYPES, true)) {
            throw self::error('SYS_FIELD_INVALID_INPUT', 'PLG_FINANCE_TYPE');
        }
        if (!in_array($columns['ftr_offer'], array('', ...Tariff::OFFERS), true)) {
            throw self::error('SYS_FIELD_INVALID_INPUT', 'PLG_FINANCE_OFFER');
        }
        if (!in_array($columns['ftr_period'], Tariff::PERIODS, true)) {
            throw self::error('SYS_FIELD_INVALID_INPUT', 'SYS_CONTRIBUTION_PERIOD');
        }
        if (self::isReversed($columns['ftr_age_from'], $columns['ftr_age_to'])) {
            throw self::error('SYS_FIELD_INVALID_INPUT', 'PLG_FINANCE_AGE_TO');
        }
        if (self::isReversed($columns['ftr_year_from'], $columns['ftr_year_to'])) {
            throw self::error('SYS_FIELD_INVALID_INPUT', 'PLG_FINANCE_YEAR_TO');
        }

        switch ($type) {
            case Tariff::TYPE_FIXED:
                if (!in_array($per, array(Tariff::PER_MEMBER, Tariff::PER_FAMILY), true)) {
                    throw self::error('SYS_FIELD_INVALID_INPUT', 'PLG_FINANCE_PER');
                }
                $columns['ftr_amount'] = self::amount($values, 2);
                break;

            case Tariff::TYPE_PERCENT:
                $columns['ftr_per'] = Tariff::PER_FAMILY;
                $columns['ftr_period'] = 1;
                $columns['ftr_amount'] = self::amount($values, 4);
                if ($columns['ftr_amount'] < 0) {
                    throw self::error('PLG_FINANCE_INVALID_AMOUNT', 'PLG_FINANCE_AMOUNT');
                }
                $columns['ftr_percent_of'] = self::text(self::ids($values, 'ftr_percent_of'), 'PLG_FINANCE_PERCENT_OF');
                break;

            case Tariff::TYPE_FIELD:
                $columns['ftr_per'] = Tariff::PER_MEMBER;
                $columns['ftr_period'] = 1;
                $columns['ftr_amount'] = self::amount($values, 4);
                $columns['ftr_usf_id'] = (int)($values['ftr_usf_id'] ?? 0);
                if ($columns['ftr_usf_id'] < 1) {
                    throw self::error('SYS_FIELD_EMPTY', 'PLG_FINANCE_FIELD');
                }
                break;

            case Tariff::TYPE_TIERS:
                $columns['ftr_per'] = Tariff::PER_FAMILY;
                $columns['ftr_tiers'] = self::tiers((string)($values['ftr_tiers'] ?? ''));
                break;
        }

        if ($columns['ftr_per'] === Tariff::PER_FAMILY) {
            try {
                $composition = Composition::parse((string)($values['ftr_composition'] ?? ''));
            } catch (InvalidArgumentException) {
                throw self::error('PLG_FINANCE_INVALID_COMPOSITION', 'PLG_FINANCE_COMPOSITION');
            }
            $columns['ftr_composition'] = self::text($composition?->toText() ?? '', 'PLG_FINANCE_COMPOSITION');
            $columns['ftr_min_people'] = (string)($values['ftr_from_two'] ?? '') === '1' ? 2 : 1;
            if ($type !== Tariff::TYPE_PERCENT && $columns['ftr_period'] !== -1) {
                $columns['ftr_replaces'] = self::text(self::ids($values, 'ftr_replaces'), 'PLG_FINANCE_REPLACES');
            }
        }

        // one-time fees, percentages and amounts per unit are always added
        if (in_array($type, array(Tariff::TYPE_FIXED, Tariff::TYPE_TIERS), true) && $columns['ftr_period'] !== -1) {
            $columns['ftr_group'] = trim((string)($values['ftr_group'] ?? ''));
            if (mb_strlen($columns['ftr_group']) > self::GROUP_LENGTH) {
                throw self::error('SYS_FIELD_INVALID_INPUT', 'PLG_FINANCE_GROUP');
            }
        }

        return $columns;
    }

    /**
     * Read the amount.
     * @param array<string,mixed> $values The values of the form.
     * @param int $decimals Highest number of decimals.
     * @return float Returns the amount.
     * @throws Exception if the amount is missing or wrong
     */
    private static function amount(array $values, int $decimals): float
    {
        $text = trim((string)($values['ftr_amount'] ?? ''));
        if ($text === '') {
            throw self::error('SYS_FIELD_EMPTY', 'PLG_FINANCE_AMOUNT');
        }
        try {
            return Decimal::parse($text, $decimals);
        } catch (InvalidArgumentException) {
            throw self::error('PLG_FINANCE_INVALID_AMOUNT', 'PLG_FINANCE_AMOUNT');
        }
    }

    /**
     * Read a selection of tariffs.
     * @param array<string,mixed> $values The values of the form.
     * @param string $name Name of the field.
     * @return string Returns the IDs separated by commas.
     */
    private static function ids(array $values, string $name): string
    {
        return implode(',', array_filter(array_map('intval', (array)($values[$name] ?? array()))));
    }

    /**
     * Read the tiers, one amount per line.
     * @param string $text The text of the form.
     * @return string Returns the amounts separated by semicolons.
     * @throws Exception if there is no amount or a wrong one
     */
    private static function tiers(string $text): string
    {
        $lines = array_filter(array_map('trim', preg_split('/[\r\n;]+/', $text)), static fn (string $line): bool => $line !== '');
        if ($lines === array()) {
            throw self::error('SYS_FIELD_EMPTY', 'PLG_FINANCE_TIERS');
        }
        try {
            $amounts = array_map(static fn (string $line): string => Decimal::format(Decimal::parse($line)), $lines);
        } catch (InvalidArgumentException) {
            throw self::error('PLG_FINANCE_INVALID_AMOUNT', 'PLG_FINANCE_TIERS');
        }

        return (string)self::text(implode(';', $amounts), 'PLG_FINANCE_TIERS');
    }

    /**
     * Read an optional whole number.
     * @param array<string,mixed> $values The values of the form.
     * @param string $name Name of the field.
     * @param int $minimum Smallest allowed value.
     * @param int $maximum Largest allowed value.
     * @param string $label Language key of the field.
     * @return int|null Returns the number, null if the field is empty.
     * @throws Exception if the value is no whole number within the limits
     */
    private static function integer(array $values, string $name, int $minimum, int $maximum, string $label): ?int
    {
        $text = trim((string)($values[$name] ?? ''));
        if ($text === '') {
            return null;
        }
        if (!ctype_digit($text) || (int)$text < $minimum || (int)$text > $maximum) {
            throw self::error('SYS_FIELD_INVALID_INPUT', $label);
        }

        return (int)$text;
    }

    /**
     * @param string $text A text for a column.
     * @param string $label Language key of the field.
     * @return string|null Returns the text, null if it is empty.
     * @throws Exception if the text does not fit into the column
     */
    private static function text(string $text, string $label): ?string
    {
        if (strlen($text) > self::COLUMN_LENGTH) {
            throw self::error('SYS_FIELD_INVALID_INPUT', $label);
        }

        return $text === '' ? null : $text;
    }

    /**
     * @param int|null $from Lower limit.
     * @param int|null $to Upper limit.
     * @return bool Returns true if both limits are given in the wrong order.
     */
    private static function isReversed(?int $from, ?int $to): bool
    {
        return $from !== null && $to !== null && $from > $to;
    }

    /**
     * @param string $message Language key of the message.
     * @param string $label Language key of the field.
     * @return Exception Returns the exception that names the field.
     */
    private static function error(string $message, string $label): Exception
    {
        global $gL10n;

        return new Exception($message, array($gL10n->get($label)));
    }
}
