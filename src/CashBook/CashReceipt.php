<?php
/**
 ***********************************************************************************************
 * Receipt of an entry of the cash book
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\CashBook;

/**
 * A file that proves an entry.
 */
final class CashReceipt
{
    /**
     * @param string $uuid UUID of the receipt, also the name of its file.
     * @param int $entryId ID of its entry.
     * @param string $name Name under which it was uploaded.
     * @param string $type MIME type, found out from the content.
     * @param int $size Size in bytes.
     * @param string $hash SHA-256 of the content.
     * @param bool $isLate True if it was added after the entry was final. Then the checksum of the entry does not contain it.
     * @param string $addedBy Name of the person who added it.
     * @param string $addedAt When it was added.
     */
    public function __construct(
        public readonly string $uuid,
        public readonly int $entryId,
        public readonly string $name,
        public readonly string $type,
        public readonly int $size,
        public readonly string $hash,
        public readonly bool $isLate,
        public readonly string $addedBy,
        public readonly string $addedAt
    ) {
    }
}
