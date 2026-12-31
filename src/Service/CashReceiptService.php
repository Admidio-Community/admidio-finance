<?php
/**
 ***********************************************************************************************
 * Files of the receipts of the cash book
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Utils\FileSystemUtils;
use Admidio\Infrastructure\Utils\PhpIniUtils;
use AdmidioPlugin\Finance\CashBook\CashReceipt;
use AdmidioPlugin\Finance\CashBook\ReceiptImage;
use finfo;
use Ramsey\Uuid\Uuid;

/**
 * Keeps the files under random names in a folder that the web server does not deliver. Who may do what is decided by
 * CashEntryService.
 */
final class CashReceiptService
{
    public const TABLE = TABLE_PREFIX . '_finance_cash_receipts';
    /** Allowed types. None of them can contain a script that runs in the browser with the rights of Admidio. */
    public const TYPES = array('application/pdf', 'image/jpeg', 'image/png', 'image/webp');
    /** Most receipts of an entry. */
    public const MAXIMUM_FILES = 10;
    /** Highest size of a file in bytes, if the server does not set a lower one. */
    private const MAXIMUM_SIZE = 10485760;

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param string $directory Folder for the files of the organization. It is created when it is needed.
     */
    public function __construct(private readonly Database $db, private readonly string $directory)
    {
    }

    /**
     * @return int Returns the highest size of a file in bytes.
     */
    public static function getMaximumSize(): int
    {
        return min(self::MAXIMUM_SIZE, PhpIniUtils::getUploadMaxSize());
    }

    /**
     * Bring the files of a form into a simple order.
     * @param array<string,mixed>|null $files The entry of $_FILES for a field that accepts several files.
     * @return array<string,string> Returns the names of the uploaded files by their temporary paths.
     * @throws Exception if an upload failed
     */
    public static function readUploads(?array $files): array
    {
        $uploads = array();
        foreach ((array)($files['error'] ?? array()) as $index => $error) {
            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
                throw self::tooLarge();
            }
            $path = (string)($files['tmp_name'][$index] ?? '');
            if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($path)) {
                throw new Exception('PLG_FINANCE_RECEIPT_FAILED');
            }
            $uploads[$path] = (string)($files['name'][$index] ?? '');
        }

        return $uploads;
    }

    /**
     * @return Exception Returns the message that a file is too large.
     */
    public static function tooLarge(): Exception
    {
        return new Exception('PLG_FINANCE_RECEIPT_TOO_LARGE', array(FileSystemUtils::getHumanReadableBytes(self::getMaximumSize())));
    }

    /**
     * @param array<int,int> $entryIds IDs of entries.
     * @return array<int,array<int,CashReceipt>> Returns their receipts by the ID of the entry, the first one first.
     * @throws Exception
     */
    public function getAll(array $entryIds): array
    {
        $receipts = array();
        // databases limit the number of parameters
        foreach (array_chunk($entryIds, 500) as $ids) {
            $statement = $this->db->queryPrepared('SELECT * FROM ' . self::TABLE . ' WHERE fcv_fce_id IN (' . Database::getQmForValues($ids) . ') ORDER BY fcv_id', $ids);
            while ($row = $statement->fetch()) {
                $receipts[(int)$row['fcv_fce_id']][] = new CashReceipt((string)$row['fcv_uuid'], (int)$row['fcv_fce_id'], (string)$row['fcv_name'], (string)$row['fcv_type'], (int)$row['fcv_size'], (string)$row['fcv_hash'], (bool)$row['fcv_is_late'], (string)$row['fcv_user_name'], substr((string)$row['fcv_timestamp_create'], 0, 19));
            }
        }

        return $receipts;
    }

    /**
     * Copy a file into the folder and add it to an entry. Metadata of images is removed before, for example the place where a
     * photo was taken. A PDF is stored as it is.
     * @param int $entryId ID of the entry.
     * @param string $path Path of the file.
     * @param string $name Name of the file.
     * @param bool $isLate True if the entry is final.
     * @param string $userName Name of the current user.
     * @param bool $isStored True if the file belongs to another receipt. Then its content is never changed.
     * @return CashReceipt Returns the receipt.
     * @throws Exception if the file is not allowed or its metadata can not be removed
     */
    public function add(int $entryId, string $path, string $name, bool $isLate, string $userName, bool $isStored = false): CashReceipt
    {
        $content = is_file($path) && filesize($path) <= self::getMaximumSize() ? file_get_contents($path) : false;
        if ($content === false) {
            throw self::tooLarge();
        }
        // neither the name nor the browser is trusted
        $type = (string)(new finfo(FILEINFO_MIME_TYPE))->buffer($content);
        if (!in_array($type, self::TYPES, true) || str_starts_with($type, 'image/') && getimagesizefromstring($content) === false) {
            throw new Exception('PLG_FINANCE_RECEIPT_TYPE');
        }
        if (!$isStored && str_starts_with($type, 'image/')) {
            $content = ReceiptImage::removeMetadata($content, $type) ?? throw new Exception('PLG_FINANCE_RECEIPT_METADATA', array(implode(', ', array('PDF', ...ReceiptImage::getFormats()))));
            if (strlen($content) > self::getMaximumSize()) {
                throw self::tooLarge();
            }
        }
        $name = mb_substr(trim(preg_replace('/[\x00-\x1F\x7F\/\\\\<>"]/', '', mb_scrub($name))), -150);
        $receipt = new CashReceipt((string)Uuid::uuid4(), $entryId, $name === '' ? 'receipt' : $name, $type, strlen($content), hash('sha256', $content), $isLate, $userName, DATETIME_NOW);

        FileSystemUtils::createDirectoryIfNotExists($this->directory);
        if (file_put_contents($this->getPath($receipt), $content, LOCK_EX) !== $receipt->size) {
            throw new Exception('PLG_FINANCE_RECEIPT_FAILED');
        }
        $this->db->queryPrepared(
            'INSERT INTO ' . self::TABLE . ' (fcv_uuid, fcv_fce_id, fcv_name, fcv_type, fcv_size, fcv_hash, fcv_is_late, fcv_user_name, fcv_usr_id_create, fcv_timestamp_create) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            array($receipt->uuid, $entryId, $receipt->name, $type, $receipt->size, $receipt->hash, $isLate, $userName, BillingService::userId(), DATETIME_NOW)
        );

        return $receipt;
    }

    /**
     * Remove a receipt together with its file.
     * @param CashReceipt $receipt The receipt.
     * @return void
     * @throws Exception
     */
    public function remove(CashReceipt $receipt): void
    {
        $this->db->queryPrepared('DELETE FROM ' . self::TABLE . ' WHERE fcv_uuid = ?', array($receipt->uuid));
        FileSystemUtils::deleteFileIfExists($this->getPath($receipt));
    }

    /**
     * @param CashReceipt $receipt A receipt.
     * @return bool Returns true if its file is still the one that was added.
     */
    public function isUnchanged(CashReceipt $receipt): bool
    {
        $path = $this->getPath($receipt);

        return is_file($path) && hash_equals($receipt->hash, (string)hash_file('sha256', $path));
    }

    /**
     * @param CashReceipt $receipt A receipt.
     * @return string Returns the path of its file.
     */
    public function getPath(CashReceipt $receipt): string
    {
        return $this->directory . '/' . $receipt->uuid . '.bin';
    }

    /**
     * Send the file of a receipt to the browser and end the request.
     * @param CashReceipt $receipt The receipt. The caller has checked that the user may see it.
     * @return never
     * @throws Exception if the file is missing or was changed
     */
    public function send(CashReceipt $receipt): never
    {
        if (!$this->isUnchanged($receipt)) {
            throw new Exception('PLG_FINANCE_RECEIPT_CHANGED');
        }

        header('Content-Type: ' . $receipt->type);
        header('Content-Disposition: ' . FileSystemUtils::getContentDisposition('inline', $receipt->name));
        header('Content-Length: ' . $receipt->size);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($this->getPath($receipt));
        exit();
    }
}
