<?php
/**
 ***********************************************************************************************
 * Kinds of e-mails
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Mail;

/**
 * The e-mails of the plugin. Each kind has its own text per organization. The value is its name in the table of Admidio.
 */
enum MailKind: string
{
    /** Tells a payer amount and day of a direct debit. */
    case Prenotification = 'FINANCE_PRENOTIFICATION';
    /** Asks a payer to transfer the open amount. */
    case PaymentRequest = 'FINANCE_PAYMENT_REQUEST';

    /**
     * @return array<int,string> Returns the placeholders without which the e-mail is of no use.
     */
    public function getRequired(): array
    {
        return match ($this) {
            self::Prenotification => array('#fee#', '#due_day#', '#mandate_id#', '#creditor_id#'),
            self::PaymentRequest => array('#fee#', '#pay_day#', '#creditor_iban#')
        };
    }

    /**
     * @return array<int,string> Returns the placeholders that may be used as well. The IBAN of a payer is always shortened.
     */
    public function getOptional(): array
    {
        return match ($this) {
            self::Prenotification => array('#user_first_name#', '#user_last_name#', '#debtor#', '#iban_obfuscated#', '#iban#', '#mandate_date#', '#membership_fee_text#', '#organization_long_name#'),
            self::PaymentRequest => array('#user_first_name#', '#user_last_name#', '#membership_fee_text#', '#year#', '#total#', '#paid#', '#member_number#', '#creditor_name#', '#creditor_bic#', '#organization_long_name#')
        };
    }

    /**
     * @return array{string,string} Returns the text IDs of the standard subject and the standard text.
     */
    public function getStandard(): array
    {
        return match ($this) {
            self::Prenotification => array('PLG_FINANCE_NOTIFY_DEFAULT_SUBJECT', 'PLG_FINANCE_NOTIFY_DEFAULT_TEXT'),
            self::PaymentRequest => array('PLG_FINANCE_REQUEST_DEFAULT_SUBJECT', 'PLG_FINANCE_REQUEST_DEFAULT_TEXT')
        };
    }
}
