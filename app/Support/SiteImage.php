<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Smaller copies of pictures uploaded in the admin. A copy is made the first time it is asked for
 * and saved under storage/app/public/thumbs, where the web server then serves it as a normal file.
 */
class SiteImage
{
    public const WIDTHS = [160, 400, 800, 1200, 1600];

    private const RESIZABLE = ['jpg', 'jpeg', 'png', 'webp'];

    public static function url(string $path, int $width, string $format = 'webp'): string
    {
        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        $encoded = implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/'))));

        return self::resizable($path)
            ? asset("storage/thumbs/{$width}/{$encoded}.{$format}")
            : asset("storage/{$encoded}");
    }

    public static function srcset(string $path, array $widths): ?string
    {
        if (Str::startsWith($path, ['http://', 'https://']) || ! self::resizable($path)) {
            return null;
        }

        return implode(', ', array_map(fn ($width) => self::url($path, $width) . " {$width}w", $widths));
    }

    /** Makes the smaller copy and returns its path on the disk, or null when the picture can't be resized. */
    public static function make(string $path, int $width, string $format): ?string
    {
        $disk = Storage::disk('public');
        $target = "thumbs/{$width}/{$path}.{$format}";

        if ($disk->exists($target)) {
            return $target;
        }

        // One picture at a time: a large photo needs a lot of memory while it is open.
        $lock = @fopen(storage_path('framework/cache/site-image.lock'), 'c');
        $lock && flock($lock, LOCK_EX);

        // Another visitor may have made it while this one waited.
        if ($disk->exists($target)) {
            return $target;
        }

        if (($limit = self::bytes(ini_get('memory_limit') ?: '-1')) > 0 && $limit < 512 * 1024 * 1024) {
            @ini_set('memory_limit', '512M');
        }

        $file = $disk->path($path);
        $size = self::resizable($path) && function_exists('imagewebp') ? @getimagesize($file) : false;

        if (! $size || ! self::fitsInMemory($size[0], $size[1])) {
            return null;
        }

        $image = @imagecreatefromstring($disk->get($path));

        if (! $image) {
            return null;
        }

        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        // Phones save the rotation next to the picture, and the copy does not keep it.
        $orientation = $size[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')
            ? (@exif_read_data($file)['Orientation'] ?? 1)
            : 1;
        $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
        $sourceWidth = abs($angle) === 90 ? $size[1] : $size[0];
        $scale = min(1, $width / $sourceWidth);

        $copy = imagecreatetruecolor(max(1, (int) round($size[0] * $scale)), max(1, (int) round($size[1] * $scale)));

        if ($format === 'webp') {
            imagealphablending($copy, false);
            imagesavealpha($copy, true);
        }

        imagecopyresampled($copy, $image, 0, 0, 0, 0, imagesx($copy), imagesy($copy), $size[0], $size[1]);

        if ($angle) {
            $copy = imagerotate($copy, $angle, 0);
        }

        ob_start();
        $format === 'webp' ? imagewebp($copy, null, 78) : imagejpeg($copy, null, 80);
        $data = ob_get_clean();

        // Written under another name first, so a second visitor never gets half a picture.
        $temporary = 'thumbs/' . Str::random(20) . '.tmp';

        if (! $data || ! $disk->put($temporary, $data) || ! $disk->move($temporary, $target)) {
            return null;
        }

        return $target;
    }

    private static function resizable(string $path): bool
    {
        return in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::RESIZABLE, true);
    }

    private static function fitsInMemory(int $width, int $height): bool
    {
        $limit = self::bytes(ini_get('memory_limit') ?: '-1');

        return $limit <= 0 || $width * $height * 5 + 20 * 1024 * 1024 < $limit - memory_get_usage();
    }

    private static function bytes(string $value): int
    {
        return (int) $value * match (strtolower(substr(trim($value), -1))) {
            'g' => 1024 ** 3,
            'm' => 1024 ** 2,
            'k' => 1024,
            default => 1,
        };
    }
}
