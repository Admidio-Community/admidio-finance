<?php
/**
 ***********************************************************************************************
 * Subject and text of an e-mail
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Mail;

/**
 * Subject and text of an e-mail with placeholders. They have the same names as in Mitgliedsbeitrag, so an
 * existing text can be copied.
 */
final class MailText
{
    /**
     * @param string $subject The subject.
     * @param string $text The text.
     */
    public function __construct(public readonly string $subject, public readonly string $text)
    {
    }

    /**
     * Read a stored text with the marks "#subject#" and "#content#".
     * @param string $stored The stored text.
     * @return self Returns subject and text.
     */
    public static function fromText(string $stored): self
    {
        $parts = explode('#content#', str_replace("\r\n", "\n", $stored), 2);

        return new self(trim(str_replace('#subject#', '', $parts[0])), trim($parts[1] ?? ''));
    }

    /**
     * @return string Returns the text as it is stored.
     */
    public function toText(): string
    {
        return "#subject# " . $this->subject . "\n#content# " . $this->text;
    }

    /**
     * @param MailKind $kind The kind of the e-mail.
     * @return array<int,string> Returns the required placeholders that are missing in the text.
     */
    public function getMissing(MailKind $kind): array
    {
        return array_values(array_filter($kind->getRequired(), fn (string $name): bool => !str_contains($this->text, $name)));
    }

    /**
     * @param MailKind $kind The kind of the e-mail.
     * @return array<int,string> Returns placeholders that do not exist.
     */
    public function getUnknown(MailKind $kind): array
    {
        preg_match_all('/#[a-z][a-z0-9_]*#/', $this->subject . "\n" . $this->text, $matches);

        return array_values(array_unique(array_diff($matches[0], $kind->getRequired(), $kind->getOptional())));
    }

    /**
     * @param array<string,string> $values The values by placeholder.
     * @return self Returns subject and text for one person. Values are never searched for placeholders again,
     * and they lose "<" and ">", because Admidio removes everything from an e-mail that looks like HTML.
     */
    public function fill(array $values): self
    {
        $values = str_replace(array('<', '>'), '', $values);

        return new self(trim((string)preg_replace('/\s+/', ' ', strtr($this->subject, $values))), strtr($this->text, $values));
    }
}
