<?php
/**
 ***********************************************************************************************
 * Photos for the tests of the receipts
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests;

/**
 * Creates small photos with four colors, so that a turned photo can be recognized.
 */
trait ReceiptPhotos
{
    /** Invented coordinates as three fractions. The bytes are the same in both byte orders. */
    private const PLACE = "\x0C\x0C\x0C\x0C\x01\x01\x01\x01\x22\x22\x22\x22\x01\x01\x01\x01\x38\x38\x38\x38\x01\x01\x01\x01";

    /**
     * @return string Returns the Exif data of a phone with an orientation and a place.
     */
    private static function exif(int $orientation, bool $isBigEndian = false): string
    {
        [$short, $long] = $isBigEndian ? array('n', 'N') : array('v', 'V');
        $entry = static fn (int $tag, int $type, int $count, string $value): string => pack($short, $tag) . pack($short, $type) . pack($long, $count) . str_pad($value, 4, "\0");

        return ($isBigEndian ? 'MM' : 'II') . pack($short, 42) . pack($long, 8)
            // the first directory with the orientation and the position of the second one
            . pack($short, 2) . $entry(0x0112, 3, 1, pack($short, $orientation)) . $entry(0x8825, 4, 1, pack($long, 38)) . pack($long, 0)
            // the directory with the latitude
            . pack($short, 2) . $entry(1, 2, 2, "N\0") . $entry(2, 5, 3, pack($long, 68)) . pack($long, 0)
            . self::PLACE;
    }

    private static function chunk(string $name, string $data): string
    {
        return pack('N', strlen($data)) . $name . $data . pack('N', crc32($name . $data));
    }

    /**
     * @return string Returns a photo of 60 x 40 pixels: red and green at the top, blue and white at the bottom.
     */
    private static function photo(string $type, string $exif = ''): string
    {
        $image = imagecreatetruecolor(60, 40);
        foreach (array(array(0, 0, 0xFF0000), array(30, 0, 0x00FF00), array(0, 20, 0x0000FF), array(30, 20, 0xFFFFFF)) as [$x, $y, $color]) {
            imagefilledrectangle($image, $x, $y, $x + 29, $y + 19, $color);
        }
        ob_start();
        match ($type) {
            'image/jpeg' => imagejpeg($image, null, 95),
            'image/png' => imagepng($image),
            'image/webp' => imagewebp($image, null, 95)
        };
        $content = (string)ob_get_clean();
        if ($exif === '') {
            return $content;
        }

        return match ($type) {
            'image/jpeg' => substr($content, 0, 2) . "\xFF\xE1" . pack('n', strlen($exif) + 8) . "Exif\0\0" . $exif . substr($content, 2),
            'image/png' => substr($content, 0, 33) . self::chunk('eXIf', $exif) . substr($content, 33),
            // the extended format says that there is Exif data (8) and the size of the image
            'image/webp' => 'RIFF' . pack('V', strlen($content) - 8 + 18 + 8 + strlen($exif)) . 'WEBP'
                . 'VP8X' . pack('V', 10) . pack('V', 8) . substr(pack('V', 59), 0, 3) . substr(pack('V', 39), 0, 3)
                . substr($content, 12) . 'EXIF' . pack('V', strlen($exif)) . $exif
        };
    }

    /**
     * @return string Returns a photo with a place that has a correct header, but nothing that can be shown.
     */
    private static function brokenPhoto(): string
    {
        $photo = self::photo('image/jpeg', self::exif(1));

        return substr($photo, 0, (int)strpos($photo, "\xFF\xC4")) . "\xFF\xD9";
    }

    /**
     * @return array<int,int|string> Returns the width, the height and the colors at the top left, top right, bottom left and bottom right.
     */
    private static function describe(string $content): array
    {
        $image = imagecreatefromstring($content);
        $width = imagesx($image);
        $height = imagesy($image);
        $colors = array();
        foreach (array(array(0.2, 0.2), array(0.8, 0.2), array(0.2, 0.8), array(0.8, 0.8)) as [$x, $y]) {
            $color = imagecolorsforindex($image, (int)imagecolorat($image, (int)($width * $x), (int)($height * $y)));
            $colors[] = array(4 => 'red', 2 => 'green', 1 => 'blue', 7 => 'white')[($color['red'] > 128 ? 4 : 0) + ($color['green'] > 128 ? 2 : 0) + ($color['blue'] > 128 ? 1 : 0)] ?? 'other';
        }

        return array($width, $height, ...$colors);
    }
}
