<?php
/**
 ***********************************************************************************************
 * One direct debit of a collection
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\DirectDebit;


/**
 * The values of one direct debit as they were when the collection was prepared.
 */
final class CollectionItem
{
    /**
     * @param int $id ID of the item.
     * @param int $feeId ID of the fee.
     * @param int|null $userId ID of the payer, null if the person was deleted.
     * @param float $amount The amount.
     * @param string $name Holder of the account.
     * @param string $iban The IBAN, only its last four characters after the collection was completed.
     * @param string $bic The BIC, may be empty.
     * @param string $reference The mandate reference.
     * @param string $mandateDate Date of the signature.
     * @param string $originalReference The reference the bank still knows, empty if it has not changed.
     * @param bool $isNewAccount True if the account has changed since the last collection.
     * @param string $text The purpose.
     * @param string $street Street, only if the bank needs the address.
     * @param string $postcode Postcode.
     * @param string $city City.
     * @param string $country Country with two letters.
     * @param string $notified Time at which the payer was informed by e-mail, empty if not.
     * @param bool $isNotifyFailed True if the e-mail could not be sent.
     */
    public function __construct(
        public readonly int $id,
        public readonly int $feeId,
        public readonly ?int $userId,
        public readonly float $amount,
        public readonly string $name,
        public readonly string $iban,
        public readonly string $bic,
        public readonly string $reference,
        public readonly string $mandateDate,
        public readonly string $originalReference = '',
        public readonly bool $isNewAccount = false,
        public readonly string $text = '',
        public readonly string $street = '',
        public readonly string $postcode = '',
        public readonly string $city = '',
        public readonly string $country = '',
        public readonly string $notified = '',
        public readonly bool $isNotifyFailed = false
    ) {
    }
}
