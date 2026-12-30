<?php
/**
 ***********************************************************************************************
 * Movement of a bank account
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\CashBook;

/**
 * What the bank tells about an amount that was added to an account or taken from it. It is a copy of the statement and never
 * changed. The entry in the cash book is a thing of its own.
 */
final class Movement
{
    public readonly string $partner;
    public readonly string $iban;
    public readonly string $purpose;
    public readonly string $text;
    public readonly string $reference;
    public readonly string $mandate;

    /**
     * @param string $date Day of the booking (Y-m-d).
     * @param int $cents The amount in cents, negative for money that is spent.
     * @param string $partner Who paid or received the money.
     * @param string $iban Account of the partner.
     * @param string $purpose What the partner has written.
     * @param string $text What the bank calls it.
     * @param string $reference End-to-end reference of a direct debit or a transfer.
     * @param string $mandate Reference of the mandate of a direct debit.
     * @param int|null $balance Balance of the account afterwards in cents, null if it is unknown.
     * @param int $id ID of a stored movement.
     * @param string $uuid UUID of a stored movement.
     * @param int $accountId ID of the account it belongs to.
     * @param string $entryUuid UUID of the entry in the cash book, empty as long as there is none.
     * @param bool $isIgnored True if it needs no entry, for example because the bank has listed it twice.
     * @param string $key The stored key if the texts were removed after some time, otherwise empty.
     */
    public function __construct(
        public readonly string $date,
        public readonly int $cents,
        string $partner = '',
        string $iban = '',
        string $purpose = '',
        string $text = '',
        string $reference = '',
        string $mandate = '',
        public readonly ?int $balance = null,
        public readonly int $id = 0,
        public readonly string $uuid = '',
        public readonly int $accountId = 0,
        public readonly string $entryUuid = '',
        public readonly bool $isIgnored = false,
        private readonly string $key = ''
    ) {
        $this->partner = self::clean($partner, 200);
        $this->iban = mb_substr(strtoupper(str_replace(' ', '', self::clean($iban, 60))), 0, 34);
        $this->purpose = self::clean($purpose, 500);
        $this->text = self::clean($text, 200);
        $this->reference = strtoupper($reference) === 'NOTPROVIDED' ? '' : self::clean($reference, 60);
        $this->mandate = self::clean($mandate, 60);
    }

    /**
     * @return bool Returns true if somebody still has to decide what it is.
     */
    public function isOpen(): bool
    {
        return $this->entryUuid === '' && !$this->isIgnored;
    }

    /**
     * Statements can overlap, and the bank gives most movements no number of their own.
     * @return string Returns a text that is the same for the same movement in another file.
     */
    public function getKey(): string
    {
        return $this->key !== '' ? $this->key : hash('sha256', implode('|', array($this->date, $this->cents, $this->iban, mb_substr(self::normalize($this->purpose), 0, 60))));
    }

    /**
     * @param string $text A text of the bank.
     * @return string Returns it without everything that differs between two kinds of files.
     */
    public static function normalize(string $text): string
    {
        return trim((string)preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($text)));
    }

    /**
     * @param string $text A text of a file.
     * @param int $length Highest number of characters.
     * @return string Returns it in one line and with valid characters. Admidio would remove everything that looks like a tag,
     *         and then the movement could not be recognized in the next file.
     */
    private static function clean(string $text, int $length): string
    {
        return mb_substr(trim((string)preg_replace('/[\s\p{C}<>]+/u', ' ', mb_scrub($text, 'UTF-8'))), 0, $length);
    }
}
