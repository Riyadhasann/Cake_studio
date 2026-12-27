<?php

namespace App\Services\Images\DesignPhoto;

use GdImage;

/** Small pixel and number helpers shared by the design-photo readers. Pure functions: no state. */
final class Pixels
{
    /**
     * The largest 4-connected piece of solid pixels.
     *
     * @param  array<int, bool>  $solid
     * @return array<int, bool> its pixel indexes
     */
    public static function largestPiece(array $solid, int $width, int $height): array
    {
        $seen = [];
        $largest = [];
        foreach ($solid as $start => $isSolid) {
            if (! $isSolid || isset($seen[$start])) {
                continue;
            }
            $seen[$start] = true;
            $stack = [$start];
            $piece = [];
            while ($stack) {
                $p = array_pop($stack);
                $piece[$p] = true;
                $x = $p % $width;
                foreach ([$x > 0 ? $p - 1 : -1, $x < $width - 1 ? $p + 1 : -1, $p - $width, $p + $width] as $q) {
                    if ($q >= 0 && $q < $width * $height && ($solid[$q] ?? false) && ! isset($seen[$q])) {
                        $seen[$q] = true;
                        $stack[] = $q;
                    }
                }
            }
            if (count($piece) > count($largest)) {
                $largest = $piece;
            }
        }

        return $largest;
    }

    /**
     * The least-squares line y = a + b·u through [u, y] points, dropping points far off it; null with too few.
     *
     * @param  list<array{0: float, 1: int}>  $points
     * @return array{0: float, 1: float}|null
     */
    public static function line(array $points): ?array
    {
        $fit = null;
        for ($pass = 0; $pass < 3 && count($points) >= 3; $pass++) {
            $n = count($points);
            $su = $sy = $suu = $suy = 0.0;
            foreach ($points as [$u, $y]) {
                $su += $u;
                $sy += $y;
                $suu += $u * $u;
                $suy += $u * $y;
            }
            $d = $n * $suu - $su * $su;
            if (abs($d) < 1e-9) {
                break;
            }
            $slope = ($n * $suy - $su * $sy) / $d;
            $fit = [($sy - $slope * $su) / $n, $slope];

            $misses = array_map(fn (array $p) => abs($p[1] - ($fit[0] + $fit[1] * $p[0])), $points);
            $limit = max(1.5, 2.5 * self::median($misses));
            $points = array_values(array_filter($points, fn (array $p, int $i) => $misses[$i] <= $limit, ARRAY_FILTER_USE_BOTH));
        }

        return $fit;
    }

    /** @param  array<int, int|float>  $values */
    public static function median(array $values): float
    {
        sort($values);

        return (float) $values[intdiv(count($values), 2)];
    }

    /** How far apart two colors are: red + green + blue differences. */
    public static function distance(int $a, int $b): int
    {
        return abs((($a >> 16) & 255) - (($b >> 16) & 255)) + abs((($a >> 8) & 255) - (($b >> 8) & 255)) + abs(($a & 255) - ($b & 255));
    }

    /**
     * The middle of each channel, as one color.
     *
     * @param  array{0: list<int>, 1: list<int>, 2: list<int>}  $channels  red, green and blue values
     */
    public static function medianColor(array $channels): int
    {
        return ((int) self::median($channels[0]) << 16) | ((int) self::median($channels[1]) << 8) | (int) self::median($channels[2]);
    }

    /**
     * The 8 pixels round a pixel index that are inside the image.
     *
     * @return list<int>
     */
    public static function neighbours(int $p, int $width, int $height): array
    {
        $x = $p % $width;
        $y = intdiv($p, $width);
        $around = [];
        for ($dy = -1; $dy <= 1; $dy++) {
            for ($dx = -1; $dx <= 1; $dx++) {
                if (($dx || $dy) && $x + $dx >= 0 && $y + $dy >= 0 && $x + $dx < $width && $y + $dy < $height) {
                    $around[] = ($y + $dy) * $width + $x + $dx;
                }
            }
        }

        return $around;
    }

    /** A pixel's color with its alpha (0 = opaque … 127 = clear); clear black outside the image. */
    public static function pixel(GdImage $image, int $x, int $y): int
    {
        $color = @imagecolorat($image, $x, $y);

        return $color === false ? 127 << 24 : $color;
    }

    /** The image as WebP contents, or null when it can't be encoded. */
    public static function webp(GdImage $image, int $quality): ?string
    {
        ob_start();
        $written = imagewebp($image, null, $quality);
        $webp = (string) ob_get_clean();

        return $written && $webp !== '' ? $webp : null;
    }
}
