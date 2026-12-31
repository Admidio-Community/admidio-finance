<?php
/**
 ***********************************************************************************************
 * Image of a receipt without metadata
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\CashBook;

use GdImage;

/**
 * Photos of phones contain the place where they were taken, the device and more. Only the parts that are needed to show an
 * image are known here. Everything else counts as metadata, so nothing is overlooked because its format is unknown.
 */
final class ReceiptImage
{
    /** MIME types with the name of the format and the constant of GD. */
    private const FORMATS = array('image/jpeg' => array('JPEG', IMG_JPG), 'image/png' => array('PNG', IMG_PNG), 'image/webp' => array('WebP', IMG_WEBP));
    /** Parts of a PNG or WebP file that are needed to show the image. */
    private const PARTS = array(
        'image/png' => array('IHDR', 'PLTE', 'IDAT', 'IEND', 'tRNS', 'gAMA', 'cHRM', 'sRGB', 'iCCP', 'sBIT', 'bKGD', 'pHYs', 'hIST', 'cICP', 'acTL', 'fcTL', 'fdAT'),
        'image/webp' => array('VP8 ', 'VP8L', 'VP8X', 'ALPH', 'ICCP', 'ANIM', 'ANMF')
    );
    /** Name of a part that can not be read or that follows after the end of the image. */
    private const UNKNOWN = '?';
    /** Quality of a new JPEG or WebP file. Small print has to stay readable. */
    private const QUALITY = 90;

    /**
     * @return array<int,string> Returns the names of the image formats that this server can clean.
     */
    public static function getFormats(): array
    {
        return array_column(array_filter(self::FORMATS, static fn (array $format): bool => (imagetypes() & $format[1]) !== 0), 0);
    }

    /**
     * Remove the metadata of an image. The image is turned first, because the metadata also says which side is up.
     * @param string $content Content of the file.
     * @param string $type Its MIME type: image/jpeg, image/png or image/webp.
     * @return string|null Returns the content without metadata. It is the same as before if there was none, and null if the
     *         metadata can not be removed.
     */
    public static function removeMetadata(string $content, string $type): ?string
    {
        $parts = self::getParts($content, $type);
        if (!self::hasMetadata($parts, $type)) {
            return $content;
        }
        $orientation = self::getOrientation($parts);
        $size = getimagesizefromstring($content);
        if ($size === false || (imagetypes() & self::FORMATS[$type][1]) === 0 || !self::fitsIntoMemory($size[0] * $size[1], $orientation >= 5 || $type === 'image/webp')) {
            return null;
        }
        // a broken file only causes a warning
        $image = @imagecreatefromstring($content);
        if ($image === false || !imagepalettetotruecolor($image)) {
            return null;
        }
        $image = self::turn($image, $orientation);
        if ($image === null) {
            return null;
        }
        imagealphablending($image, false);
        imagesavealpha($image, true);

        ob_start();
        $isWritten = match ($type) {
            'image/jpeg' => imagejpeg($image, null, self::QUALITY),
            'image/png' => imagepng($image),
            default => imagewebp($image, null, self::QUALITY)
        };
        $result = (string)ob_get_clean();

        return $isWritten && $result !== '' && !self::hasMetadata(self::getParts($result, $type), $type) ? $result : null;
    }

    /**
     * @param array<int,array{0:string,1:string}> $parts Names and contents of the parts of a file.
     * @param string $type MIME type of the file.
     * @return bool Returns true if there is anything that is not needed to show the image.
     */
    private static function hasMetadata(array $parts, string $type): bool
    {
        foreach ($parts as [$name, $data]) {
            $isNeeded = $type !== 'image/jpeg' ? in_array($name, self::PARTS[$type], true) : match ($name) {
                // without a preview image
                'E0' => str_starts_with($data, "JFIF\0") && strlen($data) === 14,
                'E2' => str_starts_with($data, "ICC_PROFILE\0"),
                'EE' => str_starts_with($data, 'Adobe') && strlen($data) === 12,
                // GD always writes this comment
                'FE' => preg_match('/^CREATOR: gd-jpeg v[\d.]+ \(using IJG JPEG v\d+\), (default quality|quality = \d+)\n\0?$/D', $data) === 1,
                'DA', 'DB', 'DC', 'DD' => true,
                default => $name[0] === 'C'
            };
            if (!$isNeeded) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param string $content Content of a file.
     * @param string $type Its MIME type.
     * @return array<int,array{0:string,1:string}> Returns the names and the contents of its parts. The name of a part of a JPEG
     *         file is its marker.
     */
    private static function getParts(string $content, string $type): array
    {
        return match ($type) {
            'image/jpeg' => self::getJpegParts($content),
            'image/png' => self::getChunks($content, 8, 'N', 4, 0, 4),
            default => self::getChunks($content, 12, 'V', 0, 4, 0)
        };
    }

    /**
     * @param string $content Content of a JPEG file.
     * @return array<int,array{0:string,1:string}> Returns the names and the contents of its parts.
     */
    private static function getJpegParts(string $content): array
    {
        $parts = array();
        $end = strlen($content);
        $position = 2;
        while (preg_match('/\G\xFF+([^\x00\xFF])/s', $content, $match, 0, $position) === 1) {
            $position += strlen($match[0]);
            $name = strtoupper(bin2hex($match[1]));
            if ($name === 'D9') {
                if ($position < $end) {
                    $parts[] = array(self::UNKNOWN, '');
                }
                return $parts;
            }
            $length = self::readNumber('n', $content, $position);
            if ($length < 2 || $position + $length > $end) {
                break;
            }
            $parts[] = array($name, substr($content, $position + 2, $length - 2));
            $position += $length;
            // the pixels follow without a length, up to the next marker
            if ($name === 'DA') {
                if (preg_match('/\xFF[^\x00\xFF\xD0-\xD7]/s', $content, $match, PREG_OFFSET_CAPTURE, $position) !== 1) {
                    break;
                }
                $position = $match[0][1];
            }
        }
        $parts[] = array(self::UNKNOWN, '');

        return $parts;
    }

    /**
     * @param string $content Content of a PNG or WebP file.
     * @param int $position Where the first chunk begins.
     * @param string $format Format of the length for unpack().
     * @param int $nameOffset Where the name is in the header of a chunk.
     * @param int $lengthOffset Where the length is in the header of a chunk.
     * @param int $checksum Length of the checksum after a chunk. WebP has none, but fills up to an even length.
     * @return array<int,array{0:string,1:string}> Returns the names and the contents of the chunks.
     */
    private static function getChunks(string $content, int $position, string $format, int $nameOffset, int $lengthOffset, int $checksum): array
    {
        $parts = array();
        $end = strlen($content);
        while ($position < $end) {
            $length = self::readNumber($format, $content, $position + $lengthOffset);
            if ($position + 8 + $length + $checksum > $end) {
                $parts[] = array(self::UNKNOWN, '');
                break;
            }
            $name = substr($content, $position + $nameOffset, 4);
            $parts[] = array($name, substr($content, $position + 8, $length));
            $position += 8 + $length + ($checksum > 0 ? $checksum : $length % 2);
            if ($name === 'IEND' && $position < $end) {
                $parts[] = array(self::UNKNOWN, '');
                break;
            }
        }

        return $parts;
    }

    /**
     * @param array<int,array{0:string,1:string}> $parts Names and contents of the parts of a file.
     * @return int Returns the orientation from 1 to 8 as defined by Exif, 1 if the image is upright or nothing is known.
     */
    private static function getOrientation(array $parts): int
    {
        foreach ($parts as [$name, $data]) {
            $hasPrefix = str_starts_with($data, "Exif\0\0");
            if ($name === 'E1' && $hasPrefix || $name === 'eXIf' || $name === 'EXIF') {
                $data = $hasPrefix ? substr($data, 6) : $data;
                [$short, $long] = str_starts_with($data, 'II') ? array('v', 'V') : array('n', 'N');
                $directory = self::readNumber($long, $data, 4);
                $count = self::readNumber($short, $data, $directory);
                for ($entry = $directory + 2; $entry < $directory + 2 + 12 * $count; $entry += 12) {
                    if (self::readNumber($short, $data, $entry) === 0x0112) {
                        $orientation = self::readNumber($short, $data, $entry + 8);
                        return $orientation >= 1 && $orientation <= 8 ? $orientation : 1;
                    }
                }
            }
        }

        return 1;
    }

    /**
     * @param string $format Format of the number for unpack(): n or v for two bytes, N or V for four bytes.
     * @param string $data Any data.
     * @param int $position Where the number begins.
     * @return int Returns the number, 0 if the data ends before.
     */
    private static function readNumber(string $format, string $data, int $position): int
    {
        $length = strtolower($format) === $format ? 2 : 4;

        return $position + $length <= strlen($data) ? (int)unpack($format, $data, $position)[1] : 0;
    }

    /**
     * PHP ends without a message when the memory is used up. Therefore this is checked before.
     * @param int $pixels Number of pixels.
     * @param bool $isTwice True if a second copy of the image is needed.
     * @return bool Returns true if there is enough memory for the image.
     */
    private static function fitsIntoMemory(int $pixels, bool $isTwice): bool
    {
        $limit = ini_parse_quantity((string)ini_get('memory_limit'));
        // four bytes for each pixel and some reserve
        return $limit <= 0 || memory_get_usage() + $pixels * 4.5 * ($isTwice ? 2 : 1) + 8388608 < $limit;
    }

    /**
     * @param GdImage $image An image.
     * @param int $orientation Its orientation from 1 to 8 as defined by Exif.
     * @return GdImage|null Returns the upright image, null if it can not be turned.
     */
    private static function turn(GdImage $image, int $orientation): ?GdImage
    {
        $flip = array(2 => IMG_FLIP_HORIZONTAL, 3 => IMG_FLIP_BOTH, 4 => IMG_FLIP_VERTICAL, 5 => IMG_FLIP_HORIZONTAL, 7 => IMG_FLIP_HORIZONTAL)[$orientation] ?? null;
        if ($flip !== null) {
            imageflip($image, $flip);
        }
        if ($orientation < 5) {
            return $image;
        }
        // GD turns to the left
        $turned = imagerotate($image, $orientation === 5 || $orientation === 8 ? 90 : 270, 0);

        return $turned === false ? null : $turned;
    }
}
