<?php

namespace App\Services\Images\DesignPhoto;

use GdImage;

/**
 * Paints the cut-out toppings away from the cake's top, for the 3D cake's top texture (CakeDesign::$top_image).
 *
 * @phpstan-import-type FitPixels from CakeFitter
 */
class TopPainter
{
    /**
     * The photo with the toppings painted out of the top's ellipse, for the 3D cake's top (the cut-outs stand on it
     * instead, so nothing is left behind or doubled as it turns): each cut pixel is blended from the nearest kept
     * pixels left and right and above and below it, the nearer counting more. WebP contents, or null.
     *
     * @param  array<int, bool>  $pixels  the cut-out pixels in the read (small) photo
     * @param  FitPixels  $fit  in the read photo
     * @param  array<int, bool>|null  $cake  the cake's pixels in the read photo: what was cut above the top's back edge is then taken off too, clear unless the cake shows on both sides of it
     */
    public function paint(GdImage $photo, float $scale, array $pixels, int $smallWidth, array $fit, ?array $cake = null): ?string
    {
        $width = imagesx($photo);
        $height = imagesy($photo);
        [$cx, $r, $cy, $b] = [$fit['x'] / $scale, $fit['r'] / $scale, $fit['center'] / $scale, $fit['curve'] / $scale];

        // Cut pixels of the full photo on the top, with a pixel of the read photo round them (soft edges).
        $cut = function (int $x, int $y) use ($pixels, $scale, $smallWidth, $cx, $cy, $r, $b): bool {
            if ((($x - $cx) / $r) ** 2 + (($y - $cy) / $b) ** 2 > 1) {
                return false;
            }
            $sx = (int) ($x * $scale);
            $sy = (int) ($y * $scale);
            foreach ([[0, 0], [1, 0], [-1, 0], [0, 1], [0, -1]] as [$dx, $dy]) {
                if (isset($pixels[($sy + $dy) * $smallWidth + $sx + $dx])) {
                    return true;
                }
            }

            return false;
        };

        $holes = [];
        for ($y = max(0, (int) floor($cy - $b)); $y <= min($height - 1, $cy + $b); $y++) {
            for ($x = max(0, (int) floor($cx - $r)); $x <= min($width - 1, $cx + $r); $x++) {
                if ($cut($x, $y)) {
                    $holes[$y * $width + $x] = true;
                }
            }
        }
        if (! $holes) {
            return null;
        }

        // The nearest kept pixel along the row and the column, either way: [color, distance].
        $nearest = function (int $x, int $y, int $dx, int $dy) use ($photo, $holes, $width, $height, $cx, $cy, $r, $b): ?array {
            for ($step = 1; ; $step++) {
                $nx = $x + $dx * $step;
                $ny = $y + $dy * $step;
                if ($nx < 0 || $ny < 0 || $nx >= $width || $ny >= $height || (($nx - $cx) / $r) ** 2 + (($ny - $cy) / $b) ** 2 > 1) {
                    return null;
                }
                if (! isset($holes[$ny * $width + $nx])) {
                    return [Pixels::pixel($photo, $nx, $ny), $step];
                }
            }
        };

        $clean = imagecreatetruecolor($width, $height);
        if ($clean === false) {
            return null;
        }
        imagealphablending($clean, false);
        imagesavealpha($clean, true);
        imagecopy($clean, $photo, 0, 0, 0, 0, $width, $height);

        foreach (array_keys($holes) as $p) {
            $x = $p % $width;
            $y = intdiv($p, $width);
            $sum = [0.0, 0.0, 0.0];
            $weights = 0.0;
            foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$dx, $dy]) {
                $found = $nearest($x, $y, $dx, $dy);
                if ($found) {
                    [$color, $distance] = $found;
                    // Rows of a top look alike; columns change from back to front, so they count for less.
                    $weight = ($dy === 0 ? 1.0 : 0.5) / $distance;
                    $sum[0] += (($color >> 16) & 255) * $weight;
                    $sum[1] += (($color >> 8) & 255) * $weight;
                    $sum[2] += ($color & 255) * $weight;
                    $weights += $weight;
                }
            }
            if ($weights > 0) {
                imagesetpixel($clean, $x, $y, ((int) round($sum[0] / $weights) << 16) | ((int) round($sum[1] / $weights) << 8) | (int) round($sum[2] / $weights));
            }
        }

        if ($cake !== null) {
            $this->clearAbove($clean, $photo, $scale, $pixels, $smallWidth, $cake, $fit);
        }

        $webp = Pixels::webp($clean, 90);
        imagedestroy($clean);

        return $webp;
    }

    /**
     * Takes the cut-out pixels above the top's back edge off the photo (in place): where the cake shows close by on both
     * sides (piping behind a candle) its colors run together, else nothing is left.
     *
     * @param  array<int, bool>  $pixels
     * @param  array<int, bool>  $cake
     * @param  FitPixels  $fit
     */
    private function clearAbove(GdImage $clean, GdImage $photo, float $scale, array $pixels, int $smallWidth, array $cake, array $fit): void
    {
        // With the pixels round them: soft edges.
        $gone = [];
        foreach (array_keys($pixels) as $p) {
            $gone[$p] = true;
            foreach ([-1, 1, -$smallWidth, $smallWidth] as $by) {
                $gone[$p + $by] = true;
            }
        }
        $reach = (int) (0.12 * $fit['r']);
        $beside = function (int $p, int $by) use ($gone, $cake, $reach): ?int {
            for ($step = 1; $step <= $reach; $step++) {
                if (! isset($gone[$p + $by * $step])) {
                    return isset($cake[$p + $by * $step]) ? $step : null;
                }
            }

            return null;
        };
        $size = (int) ceil(1 / $scale);
        foreach (array_keys($gone) as $p) {
            [$x, $y] = [$p % $smallWidth, intdiv($p, $smallWidth)];
            if ($y >= $fit['center'] || (($x - $fit['x']) / $fit['r']) ** 2 + (($y - $fit['center']) / $fit['curve']) ** 2 <= 1) {
                continue;
            }
            [$left, $right] = [$beside($p, -1), $beside($p, 1)];
            $color = 127 << 24;
            if ($left !== null && $right !== null) {
                $colors = [Pixels::pixel($photo, (int) (($x - $left) / $scale), (int) ($y / $scale)), Pixels::pixel($photo, (int) (($x + $right) / $scale), (int) ($y / $scale))];
                $color = 0;
                foreach ([16, 8, 0] as $shift) {
                    $color |= (int) (((($colors[0] >> $shift) & 255) * $right + (($colors[1] >> $shift) & 255) * $left) / ($left + $right)) << $shift;
                }
            }
            imagefilledrectangle($clean, (int) ($x / $scale), (int) ($y / $scale), (int) ($x / $scale) + $size - 1, (int) ($y / $scale) + $size - 1, $color);
        }
    }
}
