<?php

namespace App\Support;

use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;

/**
 * Makes an uploaded photo safe to publish.
 *
 * Phones hide details inside photos (EXIF): often the GPS position where it
 * was taken, the time and the phone model. Rather than trying to find and
 * delete every kind of hidden data, this reads only the picture itself and
 * writes a new file from it, so nothing else can come along.
 */
class PhotoCleaner
{
    // Photos are unpacked in memory at about 4 bytes per pixel, however
    // small the file is. 25 MP covers normal phone photos.
    public const MAX_PIXELS = 25_000_000;

    // Longest side of the stored photo: sharp on a large screen.
    private const MAX_SIDE = 2560;

    /**
     * Replace the file at $path with a clean copy in the same format.
     * Throws if the file can't be read as a photo.
     */
    public static function clean(string $path): void
    {
        self::allowMemory(256);

        $format = match (getimagesize($path)['mime'] ?? null) {
            'image/png' => Format::PNG,
            'image/webp' => Format::WEBP,
            default => Format::JPEG,
        };

        // The orientation (how the phone was held) is hidden data too, so the
        // photo has to be turned upright before it's lost. Shrinking first
        // makes the turning need far less memory.
        $photo = ImageManager::usingDriver(Driver::class, autoOrientation: false)
            ->decodePath($path)
            ->scaleDown(self::MAX_SIDE, self::MAX_SIDE)
            ->orient();

        $clean = $format === Format::PNG
            ? $photo->encodeUsingFormat($format)
            : $photo->encodeUsingFormat($format, quality: 88);

        file_put_contents($path, $clean->toString());
    }

    public static function isTooLarge(string $path): bool
    {
        // Reads only the file's header, not the whole picture.
        [$width, $height] = @getimagesize($path) ?: [0, 0];

        return $width * $height > self::MAX_PIXELS;
    }

    // Raise PHP's memory limit for this request if it is lower (often 128 MB).
    private static function allowMemory(int $megabytes): void
    {
        $limit = ini_parse_quantity(ini_get('memory_limit'));

        if ($limit !== -1 && $limit < $megabytes * 1024 * 1024) {
            ini_set('memory_limit', $megabytes.'M');
        }
    }
}
