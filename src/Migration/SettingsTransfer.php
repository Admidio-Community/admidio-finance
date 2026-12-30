<?php
/**
 ***********************************************************************************************
 * Takes over the settings of Mitgliedsbeitrag
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Migration;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\Calculation\Decimal;
use AdmidioPlugin\Finance\Calculation\MemberNumberFormat;
use AdmidioPlugin\Finance\Service\MemberService;
use AdmidioPlugin\Finance\Service\SourceService;
use InvalidArgumentException;

/**
 * Translates the settings that decide about the amounts and the member numbers. A value that is not clear is reported
 * and never guessed.
 */
final class SettingsTransfer
{
    /** The previous value does not fit. */
    public const UNCLEAR = 'unclear';
    /** No existing number has this format, so the numbers would begin with 1 again. */
    public const RESTART = 'restart';

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The current organization.
     * @param array<string,mixed> $settings The values of Plugin::getSettingValues().
     */
    public function __construct(private readonly Database $db, private readonly int $organizationId, private readonly array $settings)
    {
    }

    /**
     * Compare the settings.
     * @param MembershipFee $source The preferences of Mitgliedsbeitrag.
     * @return array<string,array{old:string,new:string|null,problem:string,isSame:bool}> Returns by the name of the setting what is stored in
     *         Finance, what belongs there, and one of the constants if this is not clear.
     * @throws Exception
     */
    public function plan(MembershipFee $source): array
    {
        $offset = $source->getKeyDateOffset();
        $minimum = $source->getMinimum();
        $entry = $source->beginsWithRole() ? '' : $this->getEntryField();
        if ($entry === '' && !$source->beginsWithRole()) {
            // there is nothing to take over, so a field that has been chosen in Finance stays
            $entry = trim((string)($this->settings['finance_entry_field'] ?? ''));
        }
        $values = array(
            'finance_age_key_date' => $offset === null ? null : 'year_end',
            'finance_age_key_date_offset' => $offset === null ? null : (string)$offset,
            'finance_minimum_amount' => $minimum === null || $minimum < 0 ? null : number_format($minimum, 2, ',', ''),
            'finance_round_down' => $source->isRoundedDown() ? '1' : '0',
            'finance_entry_field' => $entry
        );

        $plan = array();
        foreach ($values as $name => $value) {
            $old = $name === 'finance_round_down' ? (empty($this->settings[$name]) ? '0' : '1') : trim((string)($this->settings[$name] ?? ''));
            $plan[$name] = array('old' => $old, 'new' => $value, 'problem' => $value === null ? self::UNCLEAR : '', 'isSame' => $value !== null && self::isSame($name, $old, $value));
        }

        $format = $source->getNumberFormat();
        $numbers = array_values(array_filter((new MemberService($this->db, $this->organizationId))->getMemberNumbers() ?? array(), static fn (string $number): bool => $number !== ''));
        $problem = self::checkFormat($format, $numbers);
        $old = (string)($this->settings['finance_member_number_format'] ?? '');
        $plan['finance_member_number_format'] = array('old' => $old, 'new' => $problem === '' ? $format : null, 'problem' => $problem, 'isSame' => $problem === '' && $old === $format);

        return $plan;
    }

    /**
     * Store everything that is clear.
     * @param MembershipFee $source The preferences of Mitgliedsbeitrag.
     * @return bool Returns true if everything was clear.
     * @throws Exception
     */
    public function apply(MembershipFee $source): bool
    {
        global $gSettingsManager;

        $plan = $this->plan($source);
        $gSettingsManager->setMulti(array_map(static fn (array $row): string => (string)$row['new'], array_filter($plan, static fn (array $row): bool => $row['new'] !== null && !$row['isSame'])));

        return array_filter(array_column($plan, 'problem')) === array();
    }

    /**
     * @param string $format A format of member numbers.
     * @param array<int,string> $numbers The existing numbers.
     * @return string Returns one of the constants, empty if the numbers can be continued.
     */
    public static function checkFormat(string $format, array $numbers): string
    {
        try {
            $next = new MemberNumberFormat($format);
        } catch (InvalidArgumentException) {
            return self::UNCLEAR;
        }

        return $numbers !== array() && $next->next($numbers, 1) === $next->next(array(), 1) ? self::RESTART : '';
    }

    /**
     * @param string $name Name of the setting.
     * @param string $old The stored value.
     * @param string $new The other one.
     * @return bool Returns true if both mean the same.
     */
    private static function isSame(string $name, string $old, string $new): bool
    {
        if ($name !== 'finance_minimum_amount') {
            return $old === $new;
        }
        try {
            return abs(($old === '' ? 0.0 : Decimal::parse($old)) - Decimal::parse($new)) < 0.005;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /**
     * Without a date of accession Mitgliedsbeitrag charges the whole year.
     * @return string Returns the UUID of the profile field with the date of accession, empty if there is none.
     * @throws Exception
     */
    private function getEntryField(): string
    {
        $uuid = (string)$this->db->queryPrepared('SELECT usf_uuid FROM ' . TBL_USER_FIELDS . ' WHERE usf_name_intern = ?', array('ACCESSION' . $this->organizationId))->fetchColumn();

        return isset((new SourceService($this->db, $this->organizationId))->getDateFields()[$uuid]) ? $uuid : '';
    }
}
