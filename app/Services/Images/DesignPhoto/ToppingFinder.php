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

    /** A row of toppings as wide as the cake is taken apart into at most this many. */
    private const MAX_PARTS = 14;

    /** A stick (a candle, a pick) is at most this wide, and what stands beside others at least this tall, as shares of the cake's radius. */
    private const STICK = 0.2;

    private const TALL = 0.25;

    /** How far (red + green + blue) a stick's color, evened out over its stripes, may change on its way down. */
    private const STICK_COLOR = 130;

    /** The widest a topping can be, as a share of the cake's radius. */
    public const MAX_SIZE = 1.5;

    /** How much of a cut-out the 3D cake sinks into the top (TOPPING_SINK in resources/js/cake-3d/viewer.js). */
    private const TOPPING_SINK = 0.08;

    public function __construct(private ToppingCutter $cutter) {}

    /**
     * Toppings: what stands up above the back of the top's ellipse, with what lies on the top in another color than
     * the top's, joined to it. Each group of them is cut out of the full photo and stood where its foot is.
     *
     * @param  Cake  $cake
     * @param  FitPixels  $fit
     * @return array{toppings: list<array{webp: string, count: int, ring: float, size: float, angle: float, kind?: string}>, pixels: array<int, bool>, apart: bool} apart: whether a row of toppings was taken apart
     */
    public function find(GdImage $photo, GdImage $small, float $scale, array $cake, array $fit): array
    {
        ['width' => $width, 'height' => $height, 'mask' => $mask] = $cake;
        ['x' => $cx, 'r' => $r, 'center' => $cy, 'curve' => $b] = $fit;
        if ($b < 1) {
            return ['toppings' => [], 'pixels' => [], 'apart' => false];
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
            return ['toppings' => [], 'pixels' => [], 'apart' => false];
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
        $apart = false;
        foreach ($groups as $pixels) {
            // Toppings standing side by side right across the cake (candles, figures) are one piece in the photo, like
            // piping round the rim: what stands tall in it is cut out one by one.
            $columns = array_map(fn (int $p) => $p % $width, $pixels);
            if (max($columns) - min($columns) > 1.6 * $r) {
                foreach ($this->parts($small, $pixels, $width, $height, $fit) as $part) {
                    $xs = array_map(fn (int $p) => $p % $width, $part);
                    $ys = array_map(fn (int $p) => intdiv($p, $width), $part);
                    $webp = count($toppings) < self::MAX_PARTS ? $this->cutter->cut($photo, $scale, array_fill_keys($part, true), $width, [min($xs), max($xs), min($ys), max($ys)]) : null;
                    if ($webp !== null) {
                        $kept += array_fill_keys($part, true);
                        $toppings[] = ['webp' => $webp, ...$this->place($part, $width, $fit, true), 'kind' => 'cutout'];
                        $apart = true;
                    }
                }

                continue;
            }
            $pixels = $this->tidy($small, $mask, $pixels, $width, $height);
            if (! $pixels) {
                continue;
            }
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
            if (! $stands || count($pixels) < 0.0015 * $width * $height || $right - $left > 1.6 * $r || count($toppings) >= self::MAX_TOPPINGS) {
                continue;
            }

            $webp = $this->cutter->cut($photo, $scale, array_fill_keys($pixels, true), $width, [$left, $right, $top, $bottom]);
            if ($webp === null) {
                continue;
            }

            $kept += array_fill_keys($pixels, true);
            $toppings[] = [
                'webp' => $webp,
                ...$this->place($pixels, $width, $fit),
            ];
        }

        if ($apart) {
            // Painted off with their soft edges, so no sliver of them is left on the top.
            foreach (array_keys($kept) as $p) {
                for ($by = -3; $by <= 3; $by++) {
                    $kept[$p + $by] = true;
                }
            }
        }

        return ['toppings' => $toppings, 'pixels' => $kept, 'apart' => $apart];
    }

    /**
     * The single toppings in a row of them: sticks (candles) first, then what else stands tall, parted where its
     * outline dips. Low piping between them is left on the cake.
     *
     * @param  list<int>  $pixels
     * @param  FitPixels  $fit
     * @return list<non-empty-list<int>>
     */
    private function parts(GdImage $small, array $pixels, int $width, int $height, array $fit): array
    {
        ['x' => $cx, 'r' => $r, 'center' => $cy, 'curve' => $b] = $fit;
        $parts = $this->sticks($small, $pixels, $width, $fit);
        $in = array_fill_keys($pixels, true);
        foreach ($parts as $part) {
            foreach ($part as $p) {
                for ($by = -2; $by <= 2; $by++) {
                    unset($in[$p + $by]);
                }
            }
        }

        // How far the rest rises above the top's back edge, column by column, evened out a little.
        $rise = [];
        foreach (array_keys($in) as $p) {
            $u = ($p % $width - $cx) / $r;
            if (abs($u) < 1) {
                $rise[$p % $width] = max($rise[$p % $width] ?? 0.0, $cy - $b * sqrt(1 - $u * $u) - intdiv($p, $width));
            }
        }
        if (! $rise) {
            return $parts;
        }
        ksort($rise);
        $reach = max(1, (int) round(0.02 * $r));
        $even = [];
        for ($x = array_key_first($rise); $x <= array_key_last($rise); $x++) {
            $near = [];
            for ($k = $x - $reach; $k <= $x + $reach; $k++) {
                $near[] = $rise[$k] ?? 0.0;
            }
            $even[$x] = array_sum($near) / count($near);
        }

        // Cut at each dip clearly lower than what stands on both its sides.
        $cuts = [array_key_first($even)];
        $peak = $dip = reset($even);
        $at = array_key_first($even);
        foreach ($even as $x => $up) {
            if ($up < $dip) {
                [$dip, $at] = [$up, $x];
            }
            if ($up > $dip + 0.08 * $r && $peak > $dip + 0.08 * $r) {
                $cuts[] = $at;
                $peak = $dip = $up;
                $at = $x;
            } elseif ($up > $peak) {
                [$peak, $dip, $at] = [$up, $up, $x];
            }
        }
        $cuts[] = array_key_last($even) + 1;

        for ($k = 0; $k + 1 < count($cuts); $k++) {
            $across = $cuts[$k + 1] - $cuts[$k];
            if ($across > 1.4 * $r) {
                continue;
            }
            $own = array_fill_keys(array_filter(array_keys($in), fn (int $p) => $p % $width >= $cuts[$k] && $p % $width < $cuts[$k + 1]), true);
            $piece = $own ? array_keys(Pixels::largestPiece($own, $width, $height)) : [];
            // Near the cake's sides the top's edge falls away, so piping seems to stand tall there: that doesn't count.
            $tall = [];
            foreach ($piece as $p) {
                $u = ($p % $width - $cx) / $r;
                if (abs($u) < 0.85 && $cy - $b * sqrt(1 - $u * $u) - intdiv($p, $width) >= self::TALL * $r) {
                    $tall[$p % $width] = true;
                }
            }
            if ($piece && count($tall) >= 0.15 * $r) {
                $parts[] = $piece;
            }
        }

        return $parts;
    }

    /**
     * The sticks standing in a row of toppings: narrow all the way down from their tips to where the others hide the
     * outline, then followed over what is behind them, along their two straight edges, to their foot.
     *
     * @param  list<int>  $pixels
     * @param  FitPixels  $fit
     * @return list<non-empty-list<int>>
     */
    private function sticks(GdImage $small, array $pixels, int $width, array $fit): array
    {
        ['x' => $cx, 'r' => $r, 'center' => $cy, 'curve' => $b] = $fit;
        // How clearly both edges of one show round a row, if its middle line and half width are these: the colors just
        // inside and just outside.
        $clear = function (int $y, float $middle, float $lean, float $half) use ($small): float {
            $least = 765.0;
            foreach ([-1, 1] as $side) {
                $change = [0, 0, 0];
                for ($row = $y - 2; $row <= $y + 2; $row += 2) {
                    $edge = $middle + $lean * $row + $side * $half;
                    foreach ([1, 2.5] as $by) {
                        $in = Pixels::pixel($small, (int) round($edge - $side * $by), $row);
                        $out = Pixels::pixel($small, (int) round($edge + $side * $by), $row);
                        foreach ([16, 8, 0] as $c => $shift) {
                            $change[$c] += (($in >> $shift) & 255) - (($out >> $shift) & 255);
                        }
                    }
                }
                $least = min($least, array_sum(array_map(abs(...), $change)) / 6);
            }

            return $least;
        };
        // The lean, place and width that show its edges clearest, near where the others begin to hide it.
        $fitted = function (array $stick, int $tip, int $bottom, float $wide, ?float $known) use ($clear, $r, $cy, $b): array {
            $rows = range((int) max($tip, $bottom - 0.4 * $r), (int) min($cy + $b, $bottom + 0.25 * $r), 4);
            $lower = array_slice($stick, intdiv(count($stick), 2), null, true);
            $x = Pixels::median(array_map(fn (array $run) => ($run[0] + $run[1]) / 2, $lower));
            $at = array_sum(array_keys($lower)) / count($lower);
            $most = min(0.5 * self::STICK * $r, $wide);
            $halves = $known !== null ? [$known] : range(max(2, 0.4 * $wide), max(2.5, $most), max(0.75, ($most - 0.4 * $wide) / 6));
            $best = [-1.0, 0.0, 0.0, $wide / 2];
            $try = function (float $half, float $lean, float $by) use (&$best, $rows, $clear, $x, $at): void {
                $sum = 0.0;
                foreach ($rows as $y) {
                    $sum += min(150, $clear($y, $x + $by - $lean * $at, $lean, $half));
                }
                if ($sum > $best[0]) {
                    $best = [$sum, $by, $lean, $half];
                }
            };
            // Roughly first, then finely round the best.
            foreach ($halves as $half) {
                for ($lean = -0.24; $lean <= 0.25; $lean += 0.06) {
                    for ($by = -0.4 * $wide; $by <= 0.4 * $wide; $by += 1.5) {
                        $try($half, $lean, $by);
                    }
                }
            }
            [, $nearBy, $nearLean, $half] = $best;
            foreach ([-0.04, -0.02, 0, 0.02, 0.04] as $lean) {
                foreach ([-1, -0.5, 0, 0.5, 1] as $by) {
                    $try($half, $nearLean + $lean, $nearBy + $by);
                }
            }
            $best[1] = $x + $best[1] - $best[2] * $at;

            return $best;
        };

        $found = [];
        foreach ($this->narrow($pixels, $width, self::STICK * $r, max(2, (int) round(0.05 * $r))) as $stick) {
            // Its last rows may already run into what is beside it.
            $usual = Pixels::median(array_map(fn (array $run) => $run[1] - $run[0] + 1, $stick));
            $good = array_filter($stick, fn (array $run) => 1.4 * $usual >= $run[1] - $run[0] + 1);
            $end = $good ? max(array_keys($good)) : 0;
            $stick = array_filter($stick, fn (int $y) => $y <= $end, ARRAY_FILTER_USE_KEY);
            if (! $stick) {
                continue;
            }
            $widths = array_map(fn (array $run) => $run[1] - $run[0] + 1, $stick);
            sort($widths);
            $wide = $widths[(int) (0.75 * (count($widths) - 1))];
            // Standing up, not the cake's own rounded edge.
            $tip = array_key_first($stick);
            $u = (($stick[$tip][0] + $stick[$tip][1]) / 2 - $cx) / $r;
            $rise = $cy - $b * sqrt(max(0, 1 - $u * $u)) - $tip;
            if (count($stick) >= max(2 * $wide, 0.15 * $r) && $rise >= self::TALL * $r) {
                $found[] = [$stick, $wide, $fitted($stick, $tip, array_key_last($stick), $wide, null)];
            }
        }
        if (! $found) {
            return [];
        }
        // Those on one cake are alike: one width for all that nearly have it.
        $usual = Pixels::median(array_map(fn (array $one) => $one[2][3], $found));

        $sticks = [];
        foreach ($found as [$stick, $wide, $fit]) {
            [$tip, $bottom] = [array_key_first($stick), array_key_last($stick)];
            if (count($found) > 2 && abs($fit[3] - $usual) < 0.6 * $usual) {
                $fit = $fitted($stick, $tip, $bottom, $wide, $usual);
            }
            [, $middle, $lean, $half] = $fit;
            // Its color round a row, over a few stripes.
            $color = function (int $y) use ($small, $middle, $lean, $half, $r): array {
                $sum = [0, 0, 0];
                $count = 0;
                for ($row = $y - (int) (0.04 * $r); $row <= $y + 0.04 * $r; $row++) {
                    for ($by = -0.7 * $half; $by <= 0.7 * $half; $by++) {
                        $pixel = Pixels::pixel($small, (int) round($middle + $lean * $row + $by), $row);
                        foreach ([16, 8, 0] as $c => $shift) {
                            $sum[$c] += ($pixel >> $shift) & 255;
                        }
                        $count++;
                    }
                }

                return array_map(fn (int $value): float => $value / max(1, $count), $sum);
            };
            $apart = fn (array $one, array $other): float => abs($one[0] - $other[0]) + abs($one[1] - $other[1]) + abs($one[2] - $other[2]);

            // It begins below its tip (a flame), where it gets its full width or its edges show; its own color is what
            // is seen there, on a stretch that is surely it.
            $begins = $bottom;
            for ($y = $bottom; $y >= $tip && $begins - $y <= max(2, 0.025 * $r); $y--) {
                [$from, $to] = $stick[$y] ?? [0, 0];
                $begins = $to - $from + 1 >= 0.75 * 2 * $half ? $y : $begins;
            }
            $sure = (int) ($begins + min(0.1 * $r, max(0.04 * $r, ($bottom - $begins) / 2)));
            if ($bottom - $begins < 0.12 * $r || $begins <= $tip + 0.03 * $r) {
                // Only its tip stands clear of the others: it is what goes on below, up to where that color begins.
                $sure = (int) ($bottom + 0.1 * $r);
                $own = $color($sure);
                $begins = $sure;
                while ($begins > $tip && $apart($color($begins - 1), $own) < 0.7 * self::STICK_COLOR) {
                    $begins--;
                }
            }
            $own = $color($sure);
            // Down to where its color ends.
            $foot = $sure;
            while ($foot + 1 < $cy + $b && $apart($color($foot + 1), $own) < self::STICK_COLOR) {
                $foot++;
            }

            $pixels = [];
            for ($y = $tip; $y <= $foot; $y++) {
                $at = $middle + $lean * $y;
                [$from, $to] = $y < $begins ? ($stick[$y] ?? [1, 0]) : [(int) round($at - $half + 0.5), (int) round($at + $half - 0.5)];
                for ($x = $from; $x <= $to; $x++) {
                    $pixels[] = $y * $width + $x;
                }
            }
            $sticks[] = $pixels;
        }

        return array_values(array_filter($sticks));
    }

    /**
     * What stays narrow from its tip down: each as its runs of pixels, row by row (row => first and last column), up to
     * where it meets another or gets wider than most. A gap in a run up to gap wide (a stripe of the background's color)
     * is part of it.
     *
     * @param  list<int>  $pixels
     * @return list<non-empty-array<int, array{int, int}>>
     */
    private function narrow(array $pixels, int $width, float $most, int $gap): array
    {
        $rows = [];
        foreach ($pixels as $p) {
            $rows[intdiv($p, $width)][] = $p % $width;
        }
        ksort($rows);
        $all = [];
        $open = []; // those the row above belongs to, as keys of all
        foreach ($rows as $y => $columns) {
            $next = [];
            foreach ($this->runs($columns, $gap) as [$from, $to]) {
                $above = $this->touching($all, $open, $y - 1, $from, $to);
                if ($to - $from + 1 > $most || count($above) > 1) {
                    continue;
                }
                $key = $above[0] ?? count($all);
                if (isset($all[$key][$y])) {
                    continue; // it parts in two: followed along the first
                }
                $all[$key][$y] = [$from, $to];
                $next[] = $key;
            }
            $open = $next;
        }

        return array_values($all);
    }

    /**
     * Which of the open sticks (keys of all) have a run in this row that touches the columns from..to.
     *
     * @param  array<int, array<int, array{int, int}>>  $all
     * @param  list<int>  $open
     * @return list<int>
     */
    private function touching(array $all, array $open, int $row, int $from, int $to): array
    {
        return array_values(array_filter($open, function (int $key) use ($all, $row, $from, $to): bool {
            $run = $all[$key][$row] ?? null;

            return $run !== null && $run[0] <= $to + 1 && $run[1] >= $from - 1;
        }));
    }

    /**
     * A row's pixels as runs (first and last column), over gaps up to gap wide.
     *
     * @param  non-empty-list<int>  $columns
     * @return non-empty-list<array{int, int}>
     */
    private function runs(array $columns, int $gap): array
    {
        sort($columns);
        $runs = [];
        $from = $to = $columns[0];
        foreach ($columns as $x) {
            if ($x > $to + $gap) {
                $runs[] = [$from, $to];
                $from = $x;
            }
            $to = $x;
        }
        $runs[] = [$from, $to];

        return $runs;
    }

    /**
     * Where a cut-out stands on the 3D cake's top, from its pixels in the photo (CakeDesign::toppingList()).
     *
     * @param  non-empty-list<int>  $pixels
     * @param  FitPixels  $fit
     * @param  bool  $inRow  one of several side by side: its picture's middle stays exactly where it is across the photo, so they keep their distances
     * @return array{count: int, ring: float, size: float, angle: float}
     */
    public function place(array $pixels, int $width, array $fit, bool $inRow = false): array
    {
        ['x' => $cx, 'r' => $r, 'center' => $cy, 'curve' => $b] = $fit;
        $xs = array_map(fn (int $p) => $p % $width, $pixels);
        $ys = array_map(fn (int $p) => intdiv($p, $width), $pixels);
        [$left, $right, $top, $bottom] = [min($xs), max($xs), min($ys), max($ys)];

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
        if ($inRow) {
            $across = max(-0.95, min(0.95, (($left + $right + 1) / 2 - $cx) / $r));
            $back = sqrt(0.95 ** 2 - $across ** 2);
            $toward = max(-$back, min($back, $toward));
            $ring = hypot($across, $toward);
        } elseif ($ring > 0.95) {
            // Beyond the rim (it stands on the back edge): pulled in onto the top, keeping its direction.
            [$across, $toward, $ring] = [$across * 0.95 / $ring, $toward * 0.95 / $ring, 0.95];
        }

        return [
            'count' => 1,
            'ring' => round($ring, $inRow ? 3 : 2),
            'size' => round(min(self::MAX_SIZE, max(0.05, ($right - $left + 1) / $r)), $inRow ? 3 : 2),
            'angle' => $ring < 0.05 ? 0.0 : round(fmod(rad2deg(atan2($across, $toward)) + 360, 360), 1),
        ];
    }

    /**
     * A topping's pixels made ready to cut: specks beside it dropped, small gaps and holes in it filled, and the pale
     * fringe the photo's background left round its dark parts (a stalk) taken off.
     *
     * @param  array<int, bool>  $mask
     * @param  list<int>  $pixels
     * @return list<int>
     */
    private function tidy(GdImage $small, array $mask, array $pixels, int $width, int $height): array
    {
        $in = array_fill_keys($pixels, true);

        // A pale pixel at the cake's outline with something much darker beside it is the background showing through.
        $light = fn (int $p): float => array_sum([($c = Pixels::pixel($small, $p % $width, intdiv($p, $width))) >> 16 & 255, $c >> 8 & 255, $c & 255]) / 3;
        $fringe = [];
        foreach ($pixels as $p) {
            $outline = false;
            $darkest = 255.0;
            foreach ([-2, -1, 0, 1, 2] as $dy) {
                foreach ([-2, -1, 0, 1, 2] as $dx) {
                    $q = $p + $dy * $width + $dx;
                    if (! isset($mask[$q])) {
                        $outline = true;
                    } elseif (isset($in[$q])) {
                        $darkest = min($darkest, $light($q));
                    }
                }
            }
            if ($outline && $light($p) > 150 && $light($p) - $darkest > 70) {
                $fringe[] = $p;
            }
        }
        foreach ($fringe as $p) {
            unset($in[$p]);
        }

        // Gaps closed: grown by a few pixels (over the cake only) and worn back down.
        $steps = max(1, (int) round(0.006 * $width));
        $grown = $in;
        for ($step = 0; $step < $steps; $step++) {
            foreach (array_keys($grown) as $p) {
                foreach (Pixels::neighbours($p, $width, $height) as $q) {
                    $grown[$q] = true;
                }
            }
        }
        for ($step = 0; $step < $steps; $step++) {
            $grown = array_filter($grown, function (bool $_, int $p) use ($grown, $width, $height) {
                foreach (Pixels::neighbours($p, $width, $height) as $q) {
                    if (! isset($grown[$q])) {
                        return false;
                    }
                }

                return true;
            }, ARRAY_FILTER_USE_BOTH);
        }
        $fringe = array_fill_keys($fringe, true);
        foreach (array_keys($grown) as $p) {
            if (isset($mask[$p]) && ! isset($fringe[$p])) {
                $in[$p] = true;
            }
        }

        // Pieces much smaller than the topping are specks.
        $pieces = [];
        $seen = [];
        foreach (array_keys($in) as $start) {
            if (isset($seen[$start])) {
                continue;
            }
            $seen[$start] = true;
            $piece = [$start];
            for ($i = 0; $i < count($piece); $i++) {
                foreach (Pixels::neighbours($piece[$i], $width, $height) as $q) {
                    if (isset($in[$q]) && ! isset($seen[$q])) {
                        $seen[$q] = true;
                        $piece[] = $q;
                    }
                }
            }
            $pieces[] = $piece;
        }
        $least = 0.01 * count($in);

        return array_merge(...array_values(array_filter($pieces, fn (array $piece) => count($piece) >= $least)), ...[[]]);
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
