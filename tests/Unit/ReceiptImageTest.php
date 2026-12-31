<?php
/**
 ***********************************************************************************************
 * Test of the images of receipts
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Tests\Unit;

use AdmidioPlugin\Finance\CashBook\ReceiptImage;
use AdmidioPlugin\Finance\Tests\ReceiptPhotos;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__) . '/ReceiptPhotos.php';

/**
 * No photo keeps the place where it was taken, and no other image is changed.
 */
final class ReceiptImageTest extends TestCase
{
    use ReceiptPhotos;

    /**
     * @return array<string,array{0:string}>
     */
    public static function getTypes(): array
    {
        return array('JPEG' => array('image/jpeg'), 'PNG' => array('image/png'), 'WebP' => array('image/webp'));
    }

    /**
     * @dataProvider getTypes
     */
    public function testImageWithoutMetadataIsNotChanged(string $type): void
    {
        $photo = self::photo($type);

        $this->assertSame($photo, ReceiptImage::removeMetadata($photo, $type));
    }

    /**
     * @dataProvider getTypes
     */
    public function testPlaceIsRemoved(string $type): void
    {
        $photo = self::photo($type, self::exif(1));
        $this->assertStringContainsString(self::PLACE, $photo);

        $result = ReceiptImage::removeMetadata($photo, $type);

        $this->assertIsString($result);
        $this->assertStringNotContainsString(self::PLACE, $result);
        $this->assertStringNotContainsStringIgnoringCase('exif', $result);
        $this->assertSame($type, getimagesizefromstring($result)['mime']);
        $this->assertSame(array(60, 40, 'red', 'green', 'blue', 'white'), self::describe($result));
        // a second time there is nothing left to remove
        $this->assertSame($result, ReceiptImage::removeMetadata($result, $type));
    }

    /**
     * @return array<string,array{0:string,1:int,2:array<int,int|string>}>
     */
    public static function getOrientations(): array
    {
        // width, height and the colors at the top left, top right, bottom left and bottom right
        $expected = array(
            1 => array(60, 40, 'red', 'green', 'blue', 'white'),
            2 => array(60, 40, 'green', 'red', 'white', 'blue'),
            3 => array(60, 40, 'white', 'blue', 'green', 'red'),
            4 => array(60, 40, 'blue', 'white', 'red', 'green'),
            5 => array(40, 60, 'red', 'blue', 'green', 'white'),
            6 => array(40, 60, 'blue', 'red', 'white', 'green'),
            7 => array(40, 60, 'white', 'green', 'blue', 'red'),
            8 => array(40, 60, 'green', 'white', 'red', 'blue')
        );
        $cases = array();
        foreach (self::getTypes() as $name => [$type]) {
            foreach ($expected as $orientation => $image) {
                $cases[$name . ' ' . $orientation] = array($type, $orientation, $image);
            }
        }

        return $cases;
    }

    /**
     * @param array<int,int|string> $expected
     * @dataProvider getOrientations
     */
    public function testPhotoIsUpright(string $type, int $orientation, array $expected): void
    {
        foreach (array(false, true) as $isBigEndian) {
            $this->assertSame($expected, self::describe((string)ReceiptImage::removeMetadata(self::photo($type, self::exif($orientation, $isBigEndian)), $type)));
        }
    }

    public function testOtherMetadataIsRemoved(): void
    {
        $jpeg = self::photo('image/jpeg');
        $segment = static fn (string $marker, string $data): string => "\xFF" . $marker . pack('n', strlen($data) + 2) . $data;
        $insert = static fn (string $part): string => substr($jpeg, 0, 2) . $part . substr($jpeg, 2);
        $photos = array(
            'XMP' => $insert($segment("\xE1", "http://ns.adobe.com/xap/1.0/\0" . self::PLACE)),
            'IPTC' => $insert($segment("\xED", "Photoshop 3.0\0" . self::PLACE)),
            'comment' => $insert($segment("\xFE", self::PLACE)),
            'second image' => $jpeg . self::photo('image/jpeg', self::exif(1)),
            'data after the end' => $jpeg . self::PLACE,
            'preview' => $insert($segment("\xE0", "JFXX\0\x10" . self::PLACE))
        );
        foreach ($photos as $name => $photo) {
            $result = ReceiptImage::removeMetadata($photo, 'image/jpeg');
            $this->assertIsString($result, $name);
            $this->assertStringNotContainsString(self::PLACE, $result, $name);
            $this->assertSame(array(60, 40, 'red', 'green', 'blue', 'white'), self::describe($result), $name);
        }

        $png = self::photo('image/png');
        $result = ReceiptImage::removeMetadata(substr($png, 0, -12) . self::chunk('tEXt', "Comment\0" . self::PLACE) . substr($png, -12) . self::PLACE, 'image/png');
        $this->assertIsString($result);
        $this->assertStringNotContainsString(self::PLACE, $result);
    }

    public function testColorProfileIsNoMetadata(): void
    {
        $jpeg = self::photo('image/jpeg');
        $data = "ICC_PROFILE\0\x01\x01profile";
        $jpeg = substr($jpeg, 0, 2) . "\xFF\xE2" . pack('n', strlen($data) + 2) . $data . substr($jpeg, 2);

        $this->assertSame($jpeg, ReceiptImage::removeMetadata($jpeg, 'image/jpeg'));
    }

    public function testTransparencyIsKept(): void
    {
        $image = imagecreatetruecolor(4, 8);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, (int)imagecolorallocatealpha($image, 0, 0, 0, 127));
        ob_start();
        imagepng($image);
        $png = (string)ob_get_clean();

        $result = imagecreatefromstring((string)ReceiptImage::removeMetadata(substr($png, 0, 33) . self::chunk('eXIf', self::exif(6)) . substr($png, 33), 'image/png'));

        $this->assertSame(array(8, 4), array(imagesx($result), imagesy($result)));
        $this->assertSame(127, imagecolorsforindex($result, (int)imagecolorat($result, 1, 1))['alpha']);
    }

    public function testWhatCannotBeCleanedIsNotReturned(): void
    {
        $this->assertNull(ReceiptImage::removeMetadata(self::brokenPhoto(), 'image/jpeg'));
    }

    public function testImageThatNeedsTooMuchMemoryIsNotReturned(): void
    {
        $limit = (string)ini_get('memory_limit');
        // the header alone promises 400 million pixels
        $photo = preg_replace('/(\xFF\xC0..\x08)..../s', "$1\x4E\x20\x4E\x20", self::photo('image/jpeg', self::exif(6)), 1);
        ini_set('memory_limit', '512M');
        try {
            $this->assertNull(ReceiptImage::removeMetadata((string)$photo, 'image/jpeg'));
        } finally {
            ini_set('memory_limit', $limit);
        }
    }

    public function testFormatsAreNamed(): void
    {
        $this->assertSame(array('JPEG', 'PNG', 'WebP'), ReceiptImage::getFormats());
    }
}
