<?php

namespace App\Services\Images\DesignPhoto;

use GdImage;

/**
 * Finds the toppings standing up from a cake's top and cuts each out of the photo (CakeDesign::$toppings).
 *
 * @phpstan-import-type Cake from Silhouette
 * @phpstan-import-type FitPixels from CakeFitter
 */
class ToppingFinder
{
    /**
     * A pixel on the top is a topping when its tint (red − green and green − blue) differs from the top's by more
     * than TINT, or its lightness by more than LIGHTNESS: shine, shade and a glaze's reflections change only how
     * light the top looks (they stay on the top), a topping's own color changes its tint, or is far lighter or darker.
     */
    private const TOPPING_TINT = 20;

    private const TOPPING_LIGHTNESS = 110;

    /** At most this many toppings are cut out, largest first. */
    private const MAX_TOPPINGS = 4;

    /** How much of a cut-out the 3D cake sinks into the top (TOPPING_SINK in resources/js/cake-3d/viewer.js). */
    private const TOPPING_SINK = 0.08;

    public function __construct(private ToppingCutter $cutter) {}

    /**
     * Toppings: what stands up above the back of the top's ellipse, with what lies on the top in another color than
     * the top's, joined to it. Each group of them is cut out of the full photo and stood where its foot is.
     *
     * @param  Cake  $cake
     * @param  FitPixels  $fit
     * @return array{toppings: list<array{webp: string, count: int, ring: float, size: float, angle: float}>, pixels: array<int, bool>}
     */
    public function find(GdImage $photo, GdImage $small, float $scale, array $cake, array $fit): array
    {
        ['width' => $width, 'height' => $height, 'mask' => $mask] = $cake;
        ['x' => $cx, 'r' => $r, 'center' => $cy, 'curve' => $b] = $fit;
        if ($b < 1) {
            return ['toppings' => [], 'pixels' => []];
        }

        $onTop = fn (int $x, int $y, float $share = 1.0): bool => (($x - $cx) / ($r * $share)) ** 2 + (($y - $cy) / ($b * $share)) ** 2 <= 1;
        // Above the back of the top, in a column where something rises well above it (not just a rounded rim).
        $highest = [];
        foreach (array_keys($mask) as $p) {
            $highest[$p % $width] = min($highest[$p % $width] ?? $height, intdiv($p, $width));
        }
        $standsUp = function (int $x, int $y) use ($cx, $cy, $r, $b, $highest): bool {
            $across = ($x - $cx) / $r;
            $rim = abs($across) < 1 ? $cy - $b * sqrt(1 - $across * $across) : null;

            return $rim !== null && ($highest[$x] ?? $y) < $rim - max(3, 0.3 * $b) && $y < $rim - max(1, 0.1 * $b);
        };
        // On the top or above it (not the side).
        $overTop = function (int $x, int $y) use ($cx, $cy, $r, $b): bool {
            $across = ($x - $cx) / $r;

            return abs($across) < 1 && $y <= $cy + $b * sqrt(1 - $across * $across);
        };

        // The top's own color: the middle of what its ellipse shows (toppings cover less than half of it).
        $all = [[], [], []];
        for ($y = max(0, (int) ($cy - $b)); $y <= min($height - 1, $cy + $b); $y++) {
            for ($x = max(0, (int) ($cx - $r)); $x <= min($width - 1, $cx + $r); $x++) {
                if ($onTop($x, $y, 0.95)) {
                    $color = Pixels::pixel($small, $x, $y);
                    foreach ([16, 8, 0] as $c => $shift) {
                        $all[$c][] = ($color >> $shift) & 255;
                    }
                }
            }
        }
        if (! $all[0]) {
            return ['toppings' => [], 'pixels' => []];
        }
        $topColor = Pixels::medianColor($all);
        $isTop = fn (int $x, int $y): bool => ! $this->differsFromTop(Pixels::pixel($small, $x, $y), $topColor);

        // Grow from what stands up into touching pixels on the top that aren't the top's color (the part of a
        // topping lying on the top, and where it meets it).
        $reach = max(3, (int) round($b));
        $topping = [];
        $queue = [];
        $standing = [];
        foreach (array_keys($mask) as $p) {
            $x = $p % $width;
            $y = intdiv($p, $width);
            if ($standsUp($x, $y)) {
                $topping[$p] = 0;
                $queue[] = $p;
                $standing[$p] = true;
            } elseif ($onTop($x, $y) && $this->differsFromTop(Pixels::pixel($small, $x, $y), $topColor, 3)) {
                // A vivid color on the top (a cherry below its stalk) starts a topping too, kept only if it is one
                // piece with something standing up (writing or a pattern on the top stays on the top).
                $topping[$p] = 0;
                $queue[] = $p;
            }
        }
        for ($i = 0; $i < count($queue); $i++) {
            $p = $queue[$i];
            if ($topping[$p] >= $reach) {
                continue;
            }
            foreach (Pixels::neighbours($p, $width, $height) as $q) {
                if (! isset($topping[$q]) && isset($mask[$q]) && $overTop($q % $width, intdiv($q, $width)) && ! $isTop($q % $width, intdiv($q, $width))) {
                    $topping[$q] = $topping[$p] + 1;
                    $queue[] = $q;
                }
            }
        }

        // Thin lines that grew (a shine along the rim, the edge of a reflection) are opened away: what grew is worn
        // down and built back up by a pixel or two, and only what still touches a standing topping is kept.
        $seeds = array_filter($topping, fn (int $depth) => $depth === 0);
        $grown = array_diff_key($topping, $seeds);
        $steps = max(1, (int) round(0.004 * $width));
        $opened = $grown;
        for ($step = 0; $step < $steps; $step++) {
            $opened = array_filter($opened, function (int $depth, int $p) use ($opened, $seeds, $width, $height) {
                foreach (Pixels::neighbours($p, $width, $height) as $q) {
                    if (! isset($opened[$q]) && ! isset($seeds[$q])) {
                        return false;
                    }
                }

                return true;
            }, ARRAY_FILTER_USE_BOTH);
        }
        for ($step = 0; $step < $steps; $step++) {
            foreach (array_keys($opened) as $p) {
                foreach (Pixels::neighbours($p, $width, $height) as $q) {
                    if (isset($grown[$q])) {
                        $opened[$q] = 1;
                    }
                }
            }
        }
        // What grew right next to a standing topping stays (a thin stalk may join a cherry), and each opened piece
        // reaching that far.
        $near = $seeds;
        for ($step = 0; $step <= $steps; $step++) {
            foreach (array_keys($near) as $p) {
                foreach (Pixels::neighbours($p, $width, $height) as $q) {
                    if (isset($grown[$q])) {
                        $near[$q] = 1;
                    }
                }
            }
        }
        $topping = $near;
        $queue = array_keys(array_intersect_key($opened, $near));
        $reached = array_fill_keys($queue, true);
        for ($i = 0; $i < count($queue); $i++) {
            foreach (Pixels::neighbours($queue[$i], $width, $height) as $q) {
                if (isset($opened[$q]) && ! isset($reached[$q])) {
                    $topping[$q] = 1;
                    $reached[$q] = true;
                    $queue[] = $q;
                }
            }
        }

        // Pieces close together are one topping (a cherry and its stalk): group them on a coarse grid.
        $cell = max(2, (int) round(0.02 * $width));
        $cells = [];
        foreach (array_keys($topping) as $p) {
            $cells[intdiv($p % $width, $cell).','.intdiv(intdiv($p, $width), $cell)][] = $p;
        }
        $groups = [];
        $seen = [];
        foreach (array_keys($cells) as $start) {
            if (isset($seen[$start])) {
                continue;
            }
            $seen[$start] = true;
            $queue = [$start];
            $pixels = [];
            while ($queue) {
                $key = array_pop($queue);
                array_push($pixels, ...$cells[$key]);
                [$gx, $gy] = array_map(intval(...), explode(',', $key));
                for ($dy = -1; $dy <= 1; $dy++) {
                    for ($dx = -1; $dx <= 1; $dx++) {
                        $next = ($gx + $dx).','.($gy + $dy);
                        if (isset($cells[$next]) && ! isset($seen[$next])) {
                            $seen[$next] = true;
                            $queue[] = $next;
                        }
                    }
                }
            }
            $groups[] = $pixels;
        }
        usort($groups, fn (array $one, array $other) => count($other) <=> count($one));

        $toppings = [];
        $kept = [];
        foreach ($groups as $pixels) {
            $xs = array_map(fn (int $p) => $p % $width, $pixels);
            $ys = array_map(fn (int $p) => intdiv($p, $width), $pixels);
            [$left, $right, $top, $bottom] = [min($xs), max($xs), min($ys), max($ys)];

            // Specks are noise, and a band right round the rim (piping) is part of the cake's look, not a topping.
            $stands = false;
            foreach ($pixels as $p) {
                if (isset($standing[$p])) {
                    $stands = true;
                    break;
                }
            }
            if (! $stands || count($pixels) < 0.0015 * $width * $height || $right - $left > 1.6 * $r || count($toppings) === self::MAX_TOPPINGS) {
                continue;
            }

            // Its foot: the middle of its lowest rows, as a point on the top (z towards the camera). The 3D cake sinks
            // the bottom TOPPING_SINK of a cut-out into the top, so the foot is that far up: seen from the front, the
            // cut-out then lands exactly where it is in the photo.
            $footX = [];
            foreach ($pixels as $i => $p) {
                if ($ys[$i] >= $bottom - max(1, 0.1 * ($bottom - $top))) {
                    $footX[] = $xs[$i];
                }
            }
            $foot = $bottom + 1 - self::TOPPING_SINK * ($bottom - $top + 1);
            $across = max(-0.95, min(0.95, (array_sum($footX) / count($footX) - $cx) / $r));
            $toward = max(-1, min(1, ($foot - $cy) / $b));
            $ring = hypot($across, $toward);
            if ($ring > 0.95) {
                // Beyond the rim (it stands on the back edge): pulled in onto the top, keeping its direction.
                [$across, $toward, $ring] = [$across * 0.95 / $ring, $toward * 0.95 / $ring, 0.95];
            }

            $webp = $this->cutter->cut($photo, $scale, array_fill_keys($pixels, true), $width, [$left, $right, $top, $bottom]);
            if ($webp === null) {
                continue;
            }

            $kept += array_fill_keys($pixels, true);
            $toppings[] = [
                'webp' => $webp,
                'count' => 1,
                'ring' => round($ring, 2),
                'size' => round(min(1, max(0.05, ($right - $left + 1) / $r)), 2),
                'angle' => $ring < 0.05 ? 0.0 : round(fmod(rad2deg(atan2($across, $toward)) + 360, 360), 1),
            ];
        }

        return ['toppings' => $toppings, 'pixels' => $kept];
    }

    /** Whether a color on the top belongs to a topping rather than the top (see TOPPING_TINT), or `times` as clearly. */
    private function differsFromTop(int $color, int $top, float $times = 1): bool
    {
        [$r, $g, $b] = [($color >> 16) & 255, ($color >> 8) & 255, $color & 255];
        [$tr, $tg, $tb] = [($top >> 16) & 255, ($top >> 8) & 255, $top & 255];
        $tint = abs(($r - $g) - ($tr - $tg)) + abs(($g - $b) - ($tg - $tb));

        return $tint > $times * self::TOPPING_TINT || abs(($r + $g + $b) - ($tr + $tg + $tb)) / 3 > min(200, $times * self::TOPPING_LIGHTNESS);
    }
}
