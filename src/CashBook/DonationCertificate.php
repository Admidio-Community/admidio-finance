<?php
/**
 ***********************************************************************************************
 * A certificate about donations as it was issued
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\CashBook;

/**
 * Contains everything that was printed, so it can be printed again in the same way even if the club has changed since.
 */
final class DonationCertificate
{
    /**
     * @param int $id ID of the certificate.
     * @param string $uuid UUID of the certificate.
     * @param int $year Calendar year of the donations.
     * @param int $number Number within the year.
     * @param string $name Name of the donor.
     * @param string $address Address of the donor, one line each.
     * @param int $cents The sum in cents.
     * @param string $date Day on which it was issued (Y-m-d).
     * @param array<int,array{date:string,cents:int,waiver:bool}> $gifts The donations. A waiver means that the donor has renounced a refund.
     * @param DonationNotice $notice The notice that it names.
     * @param string $reason Why it is not valid anymore, empty if it is valid.
     * @param string $revokedBy Who revoked it.
     */
    public function __construct(
        public readonly int $id,
        public readonly string $uuid,
        public readonly int $year,
        public readonly int $number,
        public readonly string $name,
        public readonly string $address,
        public readonly int $cents,
        public readonly string $date,
        public readonly array $gifts,
        public readonly DonationNotice $notice,
        public readonly string $reason = '',
        public readonly string $revokedBy = ''
    ) {
    }
}
