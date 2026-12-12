<?php

namespace App\Services;

use App\Exceptions\InvalidPropertyImageException;
use GdImage;

/**
 * پردازش تصاویر ملک با GD بومی (بدون پکیج خارجی).
 *
 * - چرخش بر اساس EXIF Orientation اعمال می‌شود.
 * - یک نسخهٔ اصلی و یک بندانگشتی WebP ساخته می‌شود.
 * - کدگذاری دوباره متادیتا (از جمله GPS) را حذف می‌کند.
 */
class PropertyImageProcessor
{
    public const MAX_PER_PROPERTY = 10;

    public const MAX_BYTES = 3 * 1024 * 1024;

    public const MIN_SOURCE_SIDE = 200;

    public const MAX_SOURCE_SIDE = 12000;

    public const MAIN_SIDE = 1600;

    public const THUMB_SIDE = 400;

    public const QUALITY = 82;

    /**
     * @return array{main: string, thumb: string, width: int, height: int, size: int}
     */
    public function variants(string $sourcePath): array
    {
        $binary = @file_get_contents($sourcePath);

        if ($binary === false || $binary === '') {
            throw new InvalidPropertyImageException('فایل تصویر خوانده نشد.');
        }

        $source = @imagecreatefromstring($binary);

        if (! $source instanceof GdImage) {
            throw new InvalidPropertyImageException('فایل ارسالی تصویر معتبری نیست.');
        }

        $source = $this->applyOrientation($source, $this->readOrientation($sourcePath));

        $width = imagesx($source);
        $height = imagesy($source);

        if ($width < self::MIN_SOURCE_SIDE || $height < self::MIN_SOURCE_SIDE) {
            imagedestroy($source);

            throw new InvalidPropertyImageException('ابعاد تصویر باید حداقل ۲۰۰×۲۰۰ پیکسل باشد.');
        }

        if ($width > self::MAX_SOURCE_SIDE || $height > self::MAX_SOURCE_SIDE) {
            imagedestroy($source);

            throw new InvalidPropertyImageException('ابعاد تصویر بیش از حد بزرگ است.');
        }

        $main = $this->resize($source, self::MAIN_SIDE);
        $thumb = $this->resize($source, self::THUMB_SIDE);

        $mainWidth = imagesx($main);
        $mainHeight = imagesy($main);
        $mainWebp = $this->encode($main);
        $thumbWebp = $this->encode($thumb);

        imagedestroy($source);
        imagedestroy($main);
        imagedestroy($thumb);

        return [
            'main' => $mainWebp,
            'thumb' => $thumbWebp,
            'width' => $mainWidth,
            'height' => $mainHeight,
            'size' => strlen($mainWebp),
        ];
    }

    /**
     * زاویهٔ چرخش لازم برای Orientation شش‌گانهٔ EXIF.
     */
    public static function rotationForOrientation(int $orientation): int
    {
        return match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
    }

    private function readOrientation(string $path): int
    {
        if (! function_exists('exif_read_data')) {
            return 1;
        }

        $exif = @exif_read_data($path);

        return is_array($exif) && isset($exif['Orientation']) ? (int) $exif['Orientation'] : 1;
    }

    private function applyOrientation(GdImage $image, int $orientation): GdImage
    {
        $angle = self::rotationForOrientation($orientation);

        if ($angle === 0) {
            return $image;
        }

        $rotated = @imagerotate($image, $angle, 0);

        if (! $rotated instanceof GdImage) {
            return $image;
        }

        imagedestroy($image);

        return $rotated;
    }

    private function resize(GdImage $source, int $maxSide): GdImage
    {
        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, $maxSide / max($width, $height));

        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $transparent);
        imagealphablending($canvas, true);

        if (function_exists('imagepalettetotruecolor')) {
            imagepalettetotruecolor($source);
        }

        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        return $canvas;
    }

    private function encode(GdImage $image): string
    {
        ob_start();
        $encoded = imagewebp($image, null, self::QUALITY);
        $binary = (string) ob_get_clean();

        if ($encoded === false || $binary === '') {
            throw new InvalidPropertyImageException('تبدیل تصویر به WebP ناموفق بود.');
        }

        return $binary;
    }
}
