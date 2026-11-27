<?php

declare(strict_types=1);

namespace App\Modules\Homework;

use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * A kid's own background picture (instead of the drawn theme), kept on the data
 * volume like the kid photos (never in git): storage/app/private/kid-backgrounds/<kid>.webp.
 * make() turns a picture into an 1800 × 1170 WebP (the kid panel's shape): scaled to
 * cover it, centred, with a light softening so the cards on top stay easy to read.
 * It needs PHP's GD with WebP (the Mac has it; the hub only serves the result).
 */
final class KidBackground
{
    public const WIDTH = 1800;

    public const HEIGHT = 1170;

    public static function path(string $kid): string
    {
        return 'kid-backgrounds/'.$kid.'.webp';
    }

    public static function exists(string $kid): bool
    {
        return Storage::disk('local')->exists(self::path($kid));
    }

    public static function make(string $source, string $target): void
    {
        if (! function_exists('imagewebp')) {
            throw new RuntimeException('PHP GD with WebP is needed to make a background.');
        }
        $src = @imagecreatefromstring((string) file_get_contents($source));
        if ($src === false) {
            throw new RuntimeException('That file is not a picture PHP can read.');
        }
        [$w, $h] = [imagesx($src), imagesy($src)];

        // Scaled (smoothly) to cover the whole panel, centred.
        $scale = max(self::WIDTH / $w, self::HEIGHT / $h);
        [$cw, $ch] = [(int) round(self::WIDTH / $scale), (int) round(self::HEIGHT / $scale)];
        $canvas = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagecopyresampled($canvas, $src, 0, 0, (int) (($w - $cw) / 2), (int) (($h - $ch) / 2), self::WIDTH, self::HEIGHT, $cw, $ch);

        // Light softening.
        imagefilter($canvas, IMG_FILTER_GAUSSIAN_BLUR);

        if (! is_dir(dirname($target))) {
            mkdir(dirname($target), 0775, true);
        }
        imagewebp($canvas, $target, 82);
    }
}
