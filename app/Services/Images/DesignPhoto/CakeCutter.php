<?php

namespace App\Services\Images\DesignPhoto;

use GdImage;

/**
 * Cuts the whole cake (what stands on it included, its stand and background left out) out of a design photo, for the
 * front of the 3D cake: seen from where the photo was taken it then shows the photo itself (CakeDesign::$front_image).
 *
 * The outline found when the photo was measured is a drum with what stands on it. Round its edges, where piping bulges
 * out of the drum or background shows inside it, each pixel goes to whichever it looks like most close by: what is
 * surely cake or what surely isn't.
 *
 * @phpstan-import-type Cake from Silhouette
 * @phpstan-import-type FitPixels from CakeFitter
 */
class CakeCutter
{
    /** How far inside and outside the drum's outline its edge is looked for, in radii. */
    private const INSIDE = 0.07;

    private const OUTSIDE = 0.13;

    /** Piping behind the top's back edge is looked for this far above it. */
    private const BEHIND = 0.2;

    /** Colors are compared with those this far round, in radii. */
    private const NEAR = 0.24;

    /** A rim this white (each channel) along this share of the outline is no cream: see halo(). */
    private const WHITE = 247;

    private const SHADOW = 195;

    private const HALO = 0.35;

    /** Two samples of the cake together no further off than this: a pixel could be the cake. */
    private const LIKELY = 40;

    /** The cut-out is at most this wide or tall. */
    private const SIZE = 1600;

    /**
     * The cut-out, as large as the photo (up to SIZE) and transparent round the cake, as WebP; null when nothing is left.
     *
     * @param  Cake  $cake
     * @param  FitPixels  $fit
     * @param  float  $bottom  the row of the cake's foot straight in front, and how far it curves up to the sides
     */
    public function cut(GdImage $photo, GdImage $small, array $cake, array $fit, float $bottom, float $bottomCurve, bool $plain): ?string
    {
        $mask = $this->outline($small, $cake, $fit, $bottom, $bottomCurve, $plain);

        return $mask !== '' ? $this->cutOut($photo, $mask, $cake['width'], $cake['height']) : null;
    }

    /**
     * The cake's own pixels: a character for each, '1' where the cake is; '' when nothing is.
     *
     * @param  Cake  $cake
     * @param  FitPixels  $fit
     * @param  bool  $plain  whether the background is plain: then what isn't in the mask surely isn't the cake
     */
    public function outline(GdImage $small, array $cake, array $fit, float $bottom, float $bottomCurve, bool $plain): string
    {
        ['width' => $width, 'height' => $height, 'mask' => $mask] = $cake;
        ['x' => $cx, 'r' => $r, 'center' => $cy, 'curve' => $b] = $fit;

        $halo = $plain ? $this->halo($small, $mask, $width, $height, $r) : [];

        // 1: surely the cake, 0: surely not, 2: to be told by its color. One byte a pixel: arrays this long fill the memory.
        $kinds = str_repeat('0', $width * $height);
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $p = $y * $width + $x;
                $u = abs($x - $cx) / $r;
                $round = sqrt(max(0, 1 - min(1, $u) ** 2));
                $back = $cy - $b * $round;
                $foot = $bottom - $bottomCurve * (1 - $round);
                $in = isset($mask[$p]);
                $kinds[$p] = (string) match (true) {
                    $plain && ! $in, isset($halo[$p]), $u > 1 + self::OUTSIDE, $y > $foot + 0.09 * $r => 0,
                    // A cake that nearly fills the photo leaves only its border to know the background by.
                    ! $in && ($y < 0.02 * $height || ($u > 1.02 && min($x, $width - 1 - $x) < 0.02 * $width)) => 0,
                    // What stands on the cake was told from the background already.
                    $y < $back - 0.02 * $r && $in => $u < 1 ? 1 : 2,
                    $y < $back => $u < 1.05 && $y > $back - self::BEHIND * $r ? 2 : 0,
                    // Between the toppings along the back edge the wall shows.
                    ! $plain && $y < $back + 0.12 * $r => 2,
                    $u < 1 - self::INSIDE && $y < $foot - 0.05 * $r => 1,
                    default => 2,
                };
            }
        }

        // Samples of both on a coarse grid.
        $step = max(2, (int) round(0.027 * $r));
        $reach = (int) ceil(self::NEAR * $r / $step);
        $samples = [];
        for ($gy = 0; $gy * $step < $height; $gy++) {
            for ($gx = 0; $gx * $step < $width; $gx++) {
                $kind = (int) $kinds[$gy * $step * $width + $gx * $step];
                if ($kind < 2) {
                    $color = Pixels::pixel($small, $gx * $step, $gy * $step);
                    // A see-through background is unlike any color.
                    $samples[$gy][$gx] = [$kind, ($color >> 24) > 100 ? 0xFF00FF : $color];
                }
            }
        }
        $solid = $kinds;
        $likely = $kinds;
        $near = [];
        $row = -1;
        foreach ($this->unsure($kinds) as $p) {
            [$x, $y] = [$p % $width, intdiv($p, $width)];
            [$gx, $gy] = [intdiv($x, $step), intdiv($y, $step)];
            if ($gy !== $row) {
                // Only this row's samples are kept: all of them together don't fit in memory.
                [$row, $near] = [$gy, []];
            }
            $near[$gx] ??= $this->samplesNear($samples, $gx, $gy, $reach);
            $color = Pixels::pixel($small, $x, $y);
            // The two nearest colors of each: one alone can be a stray.
            $best = [[999, 999], [999, 999]];
            foreach ($near[$gx] as [$side, $other, $away]) {
                if ($away >= $best[$side][1]) {
                    continue;
                }
                $off = Pixels::distance($color, $other) + $away;
                if ($off < $best[$side][0]) {
                    $best[$side] = [$off, $best[$side][0]];
                } elseif ($off < $best[$side][1]) {
                    $best[$side][1] = $off;
                }
            }
            $solid[$p] = array_sum($best[1]) < array_sum($best[0]) ? '1' : '0';
            $likely[$p] = array_sum($best[1]) < self::LIKELY ? '1' : '0';
        }
        $solid = $this->fillHoles($this->joinRim($solid, $likely, $width, $height, $fit), $width, $height);

        // Evened out: a pixel goes with most of those round it.
        for ($pass = 0; $pass < 3; $pass++) {
            $next = $solid;
            foreach ($this->unsure($kinds) as $p) {
                $around = 0;
                foreach (Pixels::neighbours($p, $width, $height) as $q) {
                    $around += (int) $solid[$q];
                }
                if ($around >= 5) {
                    $next[$p] = '1';
                } elseif ($around <= 3) {
                    $next[$p] = '0';
                }
            }
            $solid = $next;
        }

        return $this->largestPiece($solid, $width, $height);
    }

    /**
     * A pale top in front of a pale wall: what lies between parts of the back rim, and has the cake's colors too, is the cake.
     *
     * @param  string  $likely  '1' for each pixel that could well be the cake by its color
     * @param  FitPixels  $fit
     */
    private function joinRim(string $solid, string $likely, int $width, int $height, array $fit): string
    {
        ['r' => $r, 'center' => $cy, 'curve' => $b] = $fit;
        $from = (int) max(0, $cy - $b - self::BEHIND * $r);
        for ($y = $from; $y < min($height, $cy); $y++) {
            $row = substr($solid, $y * $width, $width);
            $left = strpos($row, '1');
            $right = strrpos($row, '1');
            for ($x = $left === false ? $width : $left; $x < (int) $right; $x++) {
                if ($likely[$y * $width + $x] === '1') {
                    $solid[$y * $width + $x] = '1';
                }
            }
        }

        return $solid;
    }

    /** What the cake encloses is the cake: only what can be reached from the photo's border is behind it. */
    private function fillHoles(string $solid, int $width, int $height): string
    {
        $filled = str_repeat('1', $width * $height);
        $queue = [];
        for ($p = 0; $p < $width * $height; $p++) {
            $x = $p % $width;
            if (($x === 0 || $x === $width - 1 || $p < $width || $p >= $width * ($height - 1)) && $solid[$p] !== '1') {
                $filled[$p] = '0';
                $queue[] = $p;
            }
        }
        while ($queue) {
            $p = array_pop($queue);
            // Through corners too: a line of single pixels touching there encloses nothing.
            foreach (Pixels::neighbours($p, $width, $height) as $q) {
                if ($filled[$q] === '1' && $solid[$q] !== '1') {
                    $filled[$q] = '0';
                    $queue[] = $q;
                }
            }
        }

        return $filled;
    }

    /**
     * The white rim left round a cake that was cut out of a white photo carelessly: white, or its grey shadow, from the
     * outline in, not deep.
     * Only when much of the outline is that white, so white cream is left alone.
     *
     * @param  array<int, bool>  $mask
     * @return array<int, int>
     */
    private function halo(GdImage $small, array $mask, int $width, int $height, float $r): array
    {
        $isWhite = function (int $p, int $white) use ($small, $width): bool {
            $color = Pixels::pixel($small, $p % $width, intdiv($p, $width));

            $channels = [($color >> 16) & 255, ($color >> 8) & 255, $color & 255];

            return min($channels) >= $white && max($channels) - min($channels) < 14;
        };
        $edge = 0;
        $queue = [];
        foreach (array_keys($mask) as $p) {
            foreach (Pixels::neighbours($p, $width, $height) as $q) {
                if (! isset($mask[$q])) {
                    $edge++;
                    if ($isWhite($p, self::WHITE)) {
                        $queue[] = $p;
                    }
                    break;
                }
            }
        }
        if (count($queue) < self::HALO * $edge) {
            return [];
        }
        $halo = array_fill_keys($queue, 0); // how deep each lies
        for ($k = 0; $k < count($queue); $k++) {
            if ($halo[$queue[$k]] > 0.1 * $r) {
                break;
            }
            foreach (Pixels::neighbours($queue[$k], $width, $height) as $q) {
                if (isset($mask[$q]) && ! isset($halo[$q]) && $isWhite($q, self::SHADOW)) {
                    $halo[$q] = $halo[$queue[$k]] + 1;
                    $queue[] = $q;
                }
            }
        }

        return $halo;
    }

    /** @return \Generator<int, int> the pixels still to be told by their color */
    private function unsure(string $kinds): \Generator
    {
        for ($p = strpos($kinds, '2'); $p !== false; $p = strpos($kinds, '2', $p + 1)) {
            yield $p;
        }
    }

    /** Pixels::largestPiece() for a mask of one character a pixel ('1': solid); '' when nothing is. */
    private function largestPiece(string $solid, int $width, int $height): string
    {
        $largest = [];
        for ($start = strpos($solid, '1'); $start !== false; $start = strpos($solid, '1', $start + 1)) {
            // The piece is its own queue: pixels are taken off the mask as they are found.
            $piece = [$start];
            $solid[$start] = '0';
            for ($k = 0; $k < count($piece); $k++) {
                $p = $piece[$k];
                $x = $p % $width;
                foreach ([$x > 0 ? $p - 1 : -1, $x < $width - 1 ? $p + 1 : -1, $p - $width, $p + $width] as $q) {
                    if ($q >= 0 && $q < $width * $height && $solid[$q] === '1') {
                        $solid[$q] = '0';
                        $piece[] = $q;
                    }
                }
            }
            if (count($piece) > count($largest)) {
                $largest = $piece;
            }
        }
        if (! $largest) {
            return '';
        }
        $mask = str_repeat('0', $width * $height);
        foreach ($largest as $p) {
            $mask[$p] = '1';
        }

        return $mask;
    }

    /**
     * The samples round a grid cell, each with a little added to its difference the further away it is. Of colors much
     * the same only the two nearest are kept: hundreds of them would be compared with every pixel.
     *
     * @param  array<int, array<int, array{int, int}>>  $samples
     * @return list<array{int, int, int}>
     */
    private function samplesNear(array $samples, int $gx, int $gy, int $reach): array
    {
        $near = [];
        for ($y = $gy - $reach; $y <= $gy + $reach; $y++) {
            for ($x = $gx - $reach; $x <= $gx + $reach; $x++) {
                if (! isset($samples[$y][$x])) {
                    continue;
                }
                [$side, $color] = $samples[$y][$x];
                $away = (int) (12 * hypot($x - $gx, $y - $gy) / $reach);
                $like = ($color & 0xF0F0F0) | $side;
                if (! isset($near[$like][0]) || $away < $near[$like][0][2]) {
                    $near[$like] = isset($near[$like][0]) ? [[$side, $color, $away], $near[$like][0]] : [[$side, $color, $away]];
                } elseif (! isset($near[$like][1]) || $away < $near[$like][1][2]) {
                    $near[$like][1] = [$side, $color, $away];
                }
            }
        }

        return array_merge(...array_values($near));
    }

    private function cutOut(GdImage $photo, string $mask, int $smallWidth, int $smallHeight): ?string
    {
        $scale = min(1, self::SIZE / max(imagesx($photo), imagesy($photo)));
        [$width, $height] = [max(1, (int) round(imagesx($photo) * $scale)), max(1, (int) round(imagesy($photo) * $scale))];
        // The mask's edge, softened and enlarged smoothly: a stepped outline becomes a clean one.
        $soft = imagecreatetruecolor(max(1, $smallWidth), max(1, $smallHeight));
        if ($soft === false) {
            return null;
        }
        for ($p = strpos($mask, '1'); $p !== false; $p = strpos($mask, '1', $p + 1)) {
            imagesetpixel($soft, $p % $smallWidth, intdiv($p, $smallWidth), 0xFFFFFF);
        }
        imagefilter($soft, IMG_FILTER_GAUSSIAN_BLUR);
        $soft = imagescale($soft, $width, $height, IMG_BICUBIC);
        $cut = imagecreatetruecolor($width, $height);
        if ($soft === false || $cut === false) {
            return null;
        }
        imagealphablending($cut, false);
        imagesavealpha($cut, true);
        imagecopyresampled($cut, $photo, 0, 0, 0, 0, $width, $height, imagesx($photo), imagesy($photo));
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $inside = imagecolorat($soft, $x, $y) & 255;
                if ($inside > 210) {
                    continue;
                }
                $color = Pixels::pixel($cut, $x, $y);
                // Drawn in by half a pixel: the outermost ones are mixed with what was behind.
                $share = max(0, min(1, ($inside / 255 - 0.5) / 0.3));
                $clear = max(($color >> 24) & 127, (int) round(127 * (1 - $share)));
                imagesetpixel($cut, $x, $y, ($clear << 24) | ($color & 0xFFFFFF));
            }
        }

        return Pixels::webp($cut, 92);
    }
}
