<?php

namespace Kestrel\Support;

/**
 * VSL: Image — image manipulation helpers (GD).
 * 
 *   Image::resize('in.jpg', 300, 200, 'out.jpg')
 *   Image::crop('in.jpg', 100, 100, 'out.jpg')
 *   Image::compress('in.jpg', 'out.jpg', 80)
 * 
 * Requires the GD extension. Throws if unavailable.
 */
class Image
{
    /**
     * Resize an image to the given dimensions (maintaining aspect ratio).
     */
    public static function resize(string $source, int $width, int $height, string $dest = null): ?string
    {
        $img = self::load($source);
        $srcW = imagesx($img);
        $srcH = imagesy($img);

        // Fit within width/height, preserving aspect
        $ratio = min($width / $srcW, $height / $srcH);
        $newW = max(1, (int)round($srcW * $ratio));
        $newH = max(1, (int)round($srcH * $ratio));

        $out = imagecreatetruecolor($newW, $newH);
        imagecopyresampled($out, $img, 0, 0, 0, 0, $newW, $newH, $srcW, $srcH);
        imagedestroy($img);

        return self::save($out, $dest, $source);
    }

    /**
     * Crop an image to exact dimensions (center crop).
     */
    public static function crop(string $source, int $width, int $height, string $dest = null): ?string
    {
        $img = self::load($source);
        $srcW = imagesx($img);
        $srcH = imagesy($img);

        $ratio = max($width / $srcW, $height / $srcH);
        $cropW = (int)round($width / $ratio);
        $cropH = (int)round($height / $ratio);
        $cropX = (int)(($srcW - $cropW) / 2);
        $cropY = (int)(($srcH - $cropH) / 2);

        $out = imagecreatetruecolor($width, $height);
        imagecopyresampled($out, $img, 0, 0, $cropX, $cropY, $width, $height, $cropW, $cropH);
        imagedestroy($img);

        return self::save($out, $dest, $source);
    }

    /**
     * Re-encode an image with a quality level (0-100).
     */
    public static function compress(string $source, string $dest = null, int $quality = 80): ?string
    {
        $img = self::load($source);
        return self::save($img, $dest, $source, $quality);
    }

    /**
     * Get image dimensions.
     * 
     * @return array{width: int, height: int, type: string}|null
     */
    public static function dimensions(string $source): ?array
    {
        $info = @getimagesize($source);
        if ($info === false) return null;
        return [
            'width' => $info[0],
            'height' => $info[1],
            'type' => image_type_to_mime_type($info[2]),
        ];
    }

    /**
     * Load an image resource from a file.
     */
    private static function load(string $source): \GdImage
    {
        self::requireGd();

        if (!file_exists($source)) {
            throw new \RuntimeException("Image not found: {$source}");
        }

        $info = @getimagesize($source);
        if ($info === false) {
            throw new \RuntimeException("Not a readable image: {$source}");
        }

        $img = match ($info[2]) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($source),
            IMAGETYPE_PNG => imagecreatefrompng($source),
            IMAGETYPE_GIF => imagecreatefromgif($source),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? imagecreatefromwebp($source) : null,
            default => null,
        };

        if ($img === false || $img === null) {
            throw new \RuntimeException("Unsupported image type for: {$source}");
        }

        return $img;
    }

    /**
     * Save an image resource to a destination file.
     */
    private static function save(\GdImage $img, ?string $dest, string $source, int $quality = 90): ?string
    {
        $dest = $dest ?? $source;
        $dir = dirname($dest);
        if (!is_dir($dir)) mkdir($dir, 0777, true);

        $ext = strtolower(pathinfo($dest, PATHINFO_EXTENSION));
        $ext = $ext === '' ? strtolower(pathinfo($source, PATHINFO_EXTENSION)) : $ext;

        $ok = match ($ext) {
            'png' => imagepng($img, $dest, (int)round((9 - ($quality / 100) * 9))),
            'gif' => imagegif($img, $dest),
            'webp' => function_exists('imagewebp') ? imagewebp($img, $dest, $quality) : false,
            default => imagejpeg($img, $dest, $quality),
        };

        imagedestroy($img);

        return $ok ? $dest : null;
    }

    private static function requireGd(): void
    {
        if (!extension_loaded('gd')) {
            throw new \RuntimeException('Image operations require the GD PHP extension.');
        }
    }
}
