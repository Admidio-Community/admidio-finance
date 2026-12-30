<?php
/**
 ***********************************************************************************************
 * Texts with the characters that all banks accept
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\DirectDebit;


/**
 * Banks only guarantee a small set of characters. Other letters are replaced by similar ones.
 */
final class SepaText
{
    private const LETTERS = array(
        'Ä' => 'Ae', 'Ö' => 'Oe', 'Ü' => 'Ue', 'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'ẞ' => 'SS', '&' => '+',
        'À' => 'A', 'Á' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Å' => 'A', 'Æ' => 'AE', 'Ç' => 'C', 'È' => 'E', 'É' => 'E', 'Ê' => 'E', 'Ë' => 'E',
        'Ì' => 'I', 'Í' => 'I', 'Î' => 'I', 'Ï' => 'I', 'Ñ' => 'N', 'Ò' => 'O', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ø' => 'O', 'Œ' => 'OE',
        'Ù' => 'U', 'Ú' => 'U', 'Û' => 'U', 'Ý' => 'Y', 'Þ' => 'TH', 'Ð' => 'D',
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'å' => 'a', 'æ' => 'ae', 'ç' => 'c', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
        'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ñ' => 'n', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ø' => 'o', 'œ' => 'oe',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ý' => 'y', 'ÿ' => 'y', 'þ' => 'th', 'ð' => 'd',
        'Ą' => 'A', 'Ć' => 'C', 'Č' => 'C', 'Ď' => 'D', 'Đ' => 'D', 'Ę' => 'E', 'Ě' => 'E', 'Ğ' => 'G', 'İ' => 'I', 'Ł' => 'L', 'Ń' => 'N',
        'Ň' => 'N', 'Ő' => 'O', 'Ř' => 'R', 'Ś' => 'S', 'Š' => 'S', 'Ş' => 'S', 'Ș' => 'S', 'Ť' => 'T', 'Ț' => 'T', 'Ů' => 'U', 'Ű' => 'U',
        'Ź' => 'Z', 'Ż' => 'Z', 'Ž' => 'Z', 'Ă' => 'A', 'Ā' => 'A', 'Ē' => 'E', 'Ī' => 'I', 'Ū' => 'U',
        'ą' => 'a', 'ć' => 'c', 'č' => 'c', 'ď' => 'd', 'đ' => 'd', 'ę' => 'e', 'ě' => 'e', 'ğ' => 'g', 'ı' => 'i', 'ł' => 'l', 'ń' => 'n',
        'ň' => 'n', 'ő' => 'o', 'ř' => 'r', 'ś' => 's', 'š' => 's', 'ş' => 's', 'ș' => 's', 'ť' => 't', 'ț' => 't', 'ů' => 'u', 'ű' => 'u',
        'ź' => 'z', 'ż' => 'z', 'ž' => 'z', 'ă' => 'a', 'ā' => 'a', 'ē' => 'e', 'ī' => 'i', 'ū' => 'u',
        '–' => '-', '—' => '-', '’' => "'", '‘' => "'", '´' => "'", '`' => "'"
    );

    /**
     * @param string $text Any text.
     * @param int $length Highest number of characters.
     * @return string Returns the text with allowed characters only. It is empty if nothing remains.
     */
    public static function clean(string $text, int $length): string
    {
        $text = (string)preg_replace('~[^A-Za-z0-9\'():,.?+/ -]+~', ' ', strtr($text, self::LETTERS));

        return trim(substr(trim((string)preg_replace('/ {2,}/', ' ', $text)), 0, $length));
    }
}
