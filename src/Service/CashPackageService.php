<?php
/**
 ***********************************************************************************************
 * Package for the auditors
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\CashBook\CashEntry;
use AdmidioPlugin\Finance\CashBook\CashReceipt;
use ZipArchive;

/**
 * Puts the list of the entries and all receipts of a year into an encrypted ZIP file, for auditors who work offline and for the archive.
 */
final class CashPackageService
{
    /** Fewest characters of the password. */
    public const PASSWORD_LENGTH = 10;

    /** The end of the name does not come from the file that was uploaded. */
    private const EXTENSIONS = array('application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp');

    /**
     * @param CashReceiptService $receipts The receipts.
     */
    public function __construct(private readonly CashReceiptService $receipts)
    {
    }

    /**
     * The names of the files in a ZIP file can be read without the password. Therefore they contain nothing of the original name.
     * @param CashEntry $entry The entry.
     * @param int $index Position of the receipt, beginning with 1.
     * @param CashReceipt $receipt The receipt.
     * @return string Returns the name in the package, e.g. "2026-0033-1.pdf".
     */
    public static function getName(CashEntry $entry, int $index, CashReceipt $receipt): string
    {
        return sprintf('%d-%04d-%d.%s', $entry->year, $entry->number, $index, self::EXTENSIONS[$receipt->type] ?? 'bin');
    }

    /**
     * @param CashEntry $entry An entry that is no draft.
     * @return string Returns the names of its receipts in the package, each with the original name, e.g. "2026-0033-1.pdf: Invoice.pdf". Only for the encrypted list.
     */
    public static function describeReceipts(CashEntry $entry): string
    {
        return implode(' | ', array_map(static fn (int $index, CashReceipt $receipt): string => self::getName($entry, $index + 1, $receipt) . ': ' . $receipt->name, array_keys($entry->receipts), $entry->receipts));
    }

    /**
     * Create the package.
     * @param string $path Path of the new file.
     * @param string $password The password.
     * @param array<string,string> $files Content by name of further files.
     * @param array<int,CashEntry> $entries The entries of the year. Drafts are left out.
     * @param string $folder Name of the folder for the receipts.
     * @return array<int,string> Returns the names of the receipts that are missing because their file is gone or was changed.
     * @throws Exception if the password is too short or the server cannot encrypt
     */
    public function create(string $path, #[\SensitiveParameter] string $password, array $files, array $entries, string $folder): array
    {
        if (mb_strlen($password) < self::PASSWORD_LENGTH) {
            throw new Exception('PLG_FINANCE_PACKAGE_PASSWORD_SHORT', array((string)self::PASSWORD_LENGTH));
        }
        if (!class_exists(ZipArchive::class) || !ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256)) {
            throw new Exception('PLG_FINANCE_PACKAGE_UNSUPPORTED');
        }
        $zip = new ZipArchive();
        $isDone = $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true && $zip->setPassword($password);
        $missing = array();
        $hashes = '';
        foreach ($entries as $entry) {
            foreach ($entry->status === CashEntry::DRAFT ? array() : $entry->receipts as $index => $receipt) {
                $name = self::getName($entry, $index + 1, $receipt);
                if (!$this->receipts->isUnchanged($receipt)) {
                    $missing[] = $name;
                    continue;
                }
                $isDone = $isDone && $zip->addFile($this->receipts->getPath($receipt), $folder . '/' . $name) && $zip->setEncryptionName($folder . '/' . $name, ZipArchive::EM_AES_256);
                $hashes .= $receipt->hash . '  ' . $folder . '/' . $name . "\n";
            }
        }
        foreach ($files + array('SHA256.txt' => $hashes) + ($missing === array() ? array() : array('MISSING.txt' => implode("\n", $missing) . "\n")) as $name => $content) {
            $isDone = $isDone && $zip->addFromString($name, $content) && $zip->setEncryptionName($name, ZipArchive::EM_AES_256);
        }
        // a file that is only partly encrypted must never leave the server
        if (!$isDone || !$zip->close()) {
            throw new Exception('PLG_FINANCE_PACKAGE_FAILED');
        }

        return $missing;
    }
}
