<?php

namespace App\Services\Images\DesignPhoto;

use GdImage;

/**
 * Finds a cake photographed in a real place (a kitchen, a table with flowers), where no plain background tells it
 * apart. The photo's edges show what is behind the cake; the cake is the drum (two upright sides, a round foot in
 * front, a round back edge) that best holds everything unlike it, with its outline on the photo's own edges.
 *
 * @phpstan-type Drum array{x: float, r: float, start: float, end: float, curve: float, bottom_curve: float}
 *
 * @phpstan-import-type Cake from Silhouette
 * @phpstan-import-type FitPixels from CakeFitter
 */
class SceneOutline
{
    /** The drum is searched in the photo scaled to this width. */
    private const WIDTH = 160;

    /** A color step this strong (0 to 255) is a full edge: a stronger one counts no more, so one sharp line can't win alone. */
    private const EDGE = 30;

    /** A color this far (red + green + blue) from the background near it is surely not background. */
    private const UNLIKE = 75;

    /** How well a drum must fit (0 to 1) to be believed. */
    private const SURE = 0.5;

    /** The foot curves at most this much (of the half width): a photo taken from higher up shows no side to speak of, and a stand's round plate and foot would pass for such a cake. */
    private const STEEPEST = 0.7;

    /** Points along each curve of the drum, in parts that each add up on their own. */
    private const PARTS = [-9, -4, 1, 6];

    /** How far (in half widths) above the top's back edge something may stand and still be the cake's. */
    private const ABOVE = 1.3;

    /**
     * The drum, in pixels of the image: middle, half width, the rows its sides start and end at, and how far its top's
     * back edge and its foot curve away from those rows. Null when nothing fits well enough.
     *
     * @return Drum|null
     */
    public function find(GdImage $image): ?array
    {
        $w = self::WIDTH;
        $scale = $w / imagesx($image);
        $h = (int) round(imagesy($image) * $scale);
        $small = $h >= 60 && $h <= 3 * $w ? imagescale($image, $w, $h, IMG_BICUBIC) : false;
        if ($small === false) {
            return null;
        }
        $rgb = $this->colors($small, $w, $h);
        $unlike = $this->unlikeBackground($rgb, $w, $h);
        // Each row's added up from the left, so any stretch of it is read at once.
        $rows = [];
        for ($y = 0; $y < $h; $y++) {
            $rows[$y] = [0.0];
            for ($x = 0; $x < $w; $x++) {
                $rows[$y][] = $rows[$y][$x] + $unlike[$y * $w + $x];
            }
        }

        // From several rough guesses, each moved bit by bit to where it fits better; the best ones once more, finer.
        $tried = [];
        foreach ([0.27, 0.35, 0.43] as $r) {
            foreach ([0.44, 0.56] as $x) {
                foreach ([0.3, 0.45] as $start) {
                    foreach ([0.5, 0.9] as $tall) {
                        $drum = [$x * $w, $r * $w, $start * $h, min(0.85 * $h, $start * $h + $tall * $r * $w), 0.3 * $r * $w, 0.4 * $r * $w, 0];
                        $tried[] = $this->improve($drum, [8, 4], $rgb, $rows, $w, $h);
                    }
                }
            }
        }
        usort($tried, fn (array $a, array $b) => $b[0] <=> $a[0]);
        $best = [0.0, []];
        foreach (array_slice($tried, 0, 5) as [, $drum]) {
            $finer = $this->improve($drum, [3, 1.5, 0.75], $rgb, $rows, $w, $h);
            $best = $finer[0] > $best[0] ? $finer : $best;
        }
        if ($best[0] < self::SURE) {
            return null;
        }

        $best[1] = $this->foot($best[1], $rgb, $w, $h);
        [$x, $r, $start, $end, $curve, $bottomCurve] = array_map(fn (float $v) => $v / $scale, $best[1]);
        [$front, $curve] = $this->frontEdge($image, $x, $r, $start, $curve, $end + $bottomCurve, $bottomCurve);

        return ['x' => $x, 'r' => $r, 'start' => $front - $curve, 'end' => $end, 'curve' => $curve, 'bottom_curve' => $bottomCurve];
    }

    /**
     * The cake as a mask, like Silhouette::find()'s: the drum, and what stands on it above its back edge and isn't the
     * background's color there.
     *
     * @param  Drum  $drum
     * @return Cake
     */
    public function mask(GdImage $image, array $drum): array
    {
        [$width, $height] = [imagesx($image), imagesy($image)];
        ['x' => $x, 'r' => $r, 'start' => $start, 'end' => $end, 'curve' => $curve, 'bottom_curve' => $foot] = $drum;

        // What the photo shows behind the cake: its sides at about each height, and its upper edge.
        $above = (int) max(0, $start - $curve - self::ABOVE * $r);
        $behind = [];
        for ($k = 0; $k <= 20; $k++) {
            $row = (int) min($height - 1, $above + ($start - $above) * $k / 20);
            foreach ([0.01, 0.03] as $in) {
                $behind[0][] = Pixels::pixel($image, (int) ($in * $width), $row);
                $behind[1][] = Pixels::pixel($image, (int) ((1 - $in) * $width) - 1, $row);
            }
        }
        for ($k = 0; $k <= 20; $k++) {
            $behind[$k < 10 ? 0 : 1][] = Pixels::pixel($image, (int) min($width - 1, $k / 20 * $width), (int) (0.01 * $height));
        }

        $solid = [];
        for ($y = 0; $y < $height; $y++) {
            for ($column = 0; $column < $width; $column++) {
                $p = $y * $width + $column;
                $solid[$p] = false;
                $u = ($column - $x) / $r;
                if (abs($u) >= 1 || $y < $above) {
                    continue;
                }
                $round = sqrt(1 - $u * $u);
                if ($y >= $start - $curve * $round) {
                    $solid[$p] = $y <= $end + $foot * $round;

                    continue;
                }
                $color = Pixels::pixel($image, $column, $y);
                $solid[$p] = min(array_map(fn (int $c) => Pixels::distance($c, $color), $behind[$u < 0 ? 0 : 1])) > 0.7 * self::UNLIKE;
            }
        }
        // A thin wick or stalk fades into the background: a short gap straight below something is the cake's too.
        $gap = (int) max(2, 0.04 * $r);
        for ($p = 0; $p < $width * (int) $start; $p++) {
            if ($solid[$p] && ! $solid[$p + $width]) {
                for ($k = 2; $k <= $gap && ! ($solid[$p + $k * $width] ?? true); $k++);
                for ($k = ($solid[$p + $k * $width] ?? false) ? $k : 0; $k > 0; $k--) {
                    $solid[$p + $k * $width] = true;
                }
            }
        }
        $mask = Pixels::largestPiece($solid, $width, $height);

        $left = array_fill(0, $height, -1);
        $right = array_fill(0, $height, -1);
        foreach (array_keys($mask) as $p) {
            $row = intdiv($p, $width);
            $left[$row] = $left[$row] < 0 ? $p % $width : min($left[$row], $p % $width);
            $right[$row] = max($right[$row], $p % $width);
        }

        return ['width' => $width, 'height' => $height, 'mask' => $mask, 'left' => $left, 'right' => $right];
    }

    /**
     * The drum as a fit, like CakeFitter::fit()'s.
     *
     * @param  Drum  $drum
     * @return array{shares: array<string, float>, pixels: FitPixels}
     */
    public function fit(GdImage $image, array $drum): array
    {
        [$width, $height] = [imagesx($image), imagesy($image)];
        ['x' => $x, 'r' => $r, 'start' => $start, 'end' => $end, 'curve' => $curve, 'bottom_curve' => $foot] = $drum;
        $shares = [
            'x' => $x / $width,
            'r' => $r / $width,
            'top' => ($start + $curve) / $height,
            'bottom' => ($end + $foot) / $height,
            'top_curve' => min(0.3, $curve / $height),
            'bottom_curve' => min(0.3, $foot / $height),
        ];

        return [
            'shares' => array_map(fn (float $v) => round(min(1, max(0, $v)), 3), $shares),
            'pixels' => ['x' => $x, 'r' => $r, 'center' => $start, 'curve' => $curve],
        ];
    }

    /** @return list<array{0: int, 1: int, 2: int}> */
    private function colors(GdImage $image, int $w, int $h): array
    {
        $rgb = [];
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $c = Pixels::pixel($image, $x, $y);
                $rgb[] = [($c >> 16) & 255, ($c >> 8) & 255, $c & 255];
            }
        }

        return $rgb;
    }

    /**
     * How unlike the background near it each pixel is (0 to 1): the background is what the photo's sides show at about
     * its height, and its upper edge above it.
     *
     * @param  list<array{0: int, 1: int, 2: int}>  $rgb
     * @return list<float>
     */
    private function unlikeBackground(array $rgb, int $w, int $h): array
    {
        $unlike = [];
        $reach = (int) (0.16 * $h);
        for ($y = 0; $y < $h; $y++) {
            // The two sides near this row, and the upper edge in blocks.
            $sides = [[], []];
            for ($k = max(0, $y - $reach); $k <= min($h - 1, $y + $reach); $k += 4) {
                foreach ([1, 5] as $in) {
                    $sides[0][] = $rgb[$k * $w + $in];
                    $sides[1][] = $rgb[$k * $w + $w - 1 - $in];
                }
            }
            for ($x = 0; $x < $w; $x++) {
                [$red, $green, $blue] = $rgb[$y * $w + $x];
                $near = $sides[$x < $w / 2 ? 0 : 1];
                if ($y < 0.6 * $h) {
                    for ($k = max(0, $x - 18); $k <= min($w - 1, $x + 18); $k += 6) {
                        $near[] = $rgb[2 * $w + $k];
                    }
                }
                $least = 765;
                foreach ($near as [$r, $g, $b]) {
                    $least = min($least, abs($red - $r) + abs($green - $g) + abs($blue - $b));
                }
                $unlike[] = min(1, $least / self::UNLIKE);
            }
        }

        return $this->filled($unlike, $w, $h);
    }

    /**
     * A part of the cake may have the background's color (a caramel side by a golden board): what the background can't
     * be followed to from the photo's edges, through a gap at least three pixels wide, is the cake's too.
     *
     * @param  list<float>  $unlike
     * @return list<float>
     */
    private function filled(array $unlike, int $w, int $h): array
    {
        $open = fn (int $p): bool => max($unlike[$p], $unlike[$p - 1] ?? 0, $unlike[$p + 1] ?? 0, $unlike[$p - $w] ?? 0, $unlike[$p + $w] ?? 0) < 0.6;
        $reached = [];
        $queue = [];
        for ($p = 0; $p < $w * $h; $p++) {
            if (($p % $w < 2 || $p % $w > $w - 3 || $p < 2 * $w || $p >= ($h - 2) * $w) && $open($p)) {
                $reached[$p] = true;
                $queue[] = $p;
            }
        }
        for ($i = 0; $i < count($queue); $i++) {
            foreach (Pixels::neighbours($queue[$i], $w, $h) as $q) {
                if (! isset($reached[$q]) && $open($q)) {
                    $reached[$q] = true;
                    $queue[] = $q;
                }
            }
        }
        // The rim of what was reached, which the gap's width left out.
        $background = $reached;
        foreach (array_keys($reached) as $p) {
            foreach (Pixels::neighbours($p, $w, $h) as $q) {
                $background[$q] = true;
            }
        }

        return array_map(fn (float $v, int $p): float => isset($background[$p]) ? $v : 1.0, $unlike, array_keys($unlike));
    }

    /**
     * Moves a drum's numbers one at a time while it fits better, in ever smaller steps.
     *
     * @param  list<float>  $drum  middle, half width, start, end, top curve, bottom curve, how much wider each side is at the foot
     * @param  list<float|int>  $steps
     * @param  list<array{0: int, 1: int, 2: int}>  $rgb
     * @param  array<int, list<float>>  $rows
     * @return array{0: float, 1: list<float>} how well it fits, and the drum
     */
    private function improve(array $drum, array $steps, array $rgb, array $rows, int $w, int $h): array
    {
        $score = $this->score($drum, $rgb, $rows, $w, $h);
        // One side alone, or the whole drum up or down, are moves too.
        $moves = [[1, 0, 0, 0, 0, 0, 0], [0.5, 0.5, 0, 0, 0, 0, 0], [-0.5, 0.5, 0, 0, 0, 0, 0], [0, 1, 0, 0, 0, 0, 0], [0, 0, 1, 0, 0, 0, 0], [0, 0, 0, 1, 0, 0, 0], [0, 0, 1, 1, 0, 0, 0], [0, 0, 0, 0, 1, 0, 0], [0, 0, 0, 0, 0, 1, 0], [0, 0, 0, 1, 0, -1, 0], [0, 0, 1, 0, 1, 0, 0], [0, 0, 0, 0, 0, 0, 1]];
        foreach ($steps as $step) {
            for ($round = 0; $round < 8; $round++) {
                $before = $score;
                foreach ($moves as $move) {
                    foreach ([$step, -$step] as $by) {
                        $next = array_map(fn (float|int $value, float|int $share): float => $value + $share * $by, $drum, $move);
                        $value = $this->score($next, $rgb, $rows, $w, $h);
                        if ($value > $score) {
                            [$score, $drum] = [$value, $next];
                            break;
                        }
                    }
                }
                if ($score <= $before) {
                    break;
                }
            }
        }

        return [$score, $drum];
    }

    /**
     * How well a drum fits (0 to 1): what is inside it is unlike the background and what is round it is like it, and
     * all four parts of its outline lie on edges.
     *
     * @param  list<float>  $drum
     * @param  list<array{0: int, 1: int, 2: int}>  $rgb
     * @param  array<int, list<float>>  $rows
     */
    private function score(array $drum, array $rgb, array $rows, int $w, int $h): float
    {
        [$x, $r, $start, $end, $curve, $foot, $wider] = $drum;
        $tall = $end - $start;
        if ($r < 0.18 * $w || $x - $r < 1 || $x + $r > $w - 2 || $tall < 0.25 * $r || $tall > 2.4 * $r
            || $curve < 0.08 * $r || $curve > 0.75 * $r || $foot < 0.9 * $curve || $foot > min(self::STEEPEST * $r, 2 * $curve)
            || abs($wider) > 0.14 * $r || $x - $r - $wider < 1 || $x + $r + $wider > $w - 2 || $start - $curve < 1 || $end + $foot > $h - 2) {
            return 0;
        }

        $inside = $insideArea = $outside = $outsideArea = 0.0;
        for ($y = (int) ceil($start - $curve - 0.2 * $r); $y < $end + $foot + 0.12 * $r; $y += 2) {
            if ($y < 0 || $y >= $h) {
                continue;
            }
            $half = $r;
            if ($y < $start) {
                $up = ($start - $y) / $curve;
                $half = $up < 1 ? $r * sqrt(1 - $up * $up) : 0;
            } elseif ($y > $end) {
                $below = ($y - $end) / $foot;
                $half = $below < 1 ? ($r + $wider) * sqrt(1 - $below * $below) : 0;
            } else {
                $half = $r + $wider * ($y - $start) / $tall;
            }
            [$a, $b] = [(int) round($x - $half), (int) round($x + $half)];
            $in = $rows[$y][$b] - $rows[$y][$a];
            $inside += $in;
            $insideArea += $b - $a;
            [$c, $d] = [max(0, (int) round($x - 1.2 * $r)), min($w, (int) round($x + 1.2 * $r))];
            // Toppings may stand above the back edge: what is there counts for less.
            $counts = $y < $start ? 0.5 : 1;
            $outside += $counts * ($rows[$y][$d] - $rows[$y][$c] - $in);
            $outsideArea += $counts * ($d - $c - ($b - $a));
        }
        $region = max(0, $inside / max(1, $insideArea) - $outside / max(1, $outsideArea));

        $left = $this->line($rgb, $w, $h, fn (float $t): array => [$x - $r - $wider * $t, $start + $t * $tall], 1);
        $right = $this->line($rgb, $w, $h, fn (float $t): array => [$x + $r + $wider * $t, $start + $t * $tall], 1);
        $bottom = $this->line($rgb, $w, $h, fn (float $t): array => [$x + (2 * $t - 1) * 0.93 * ($r + $wider), $end + $foot * sqrt(1 - ((2 * $t - 1) * 0.93) ** 2)], $w);
        $back = $this->line($rgb, $w, $h, fn (float $t): array => [$x + (2 * $t - 1) * 0.93 * $r, $start - $curve * sqrt(1 - ((2 * $t - 1) * 0.93) ** 2)], $w);

        // Sides that run on below the foot: it is only a glaze's or a stripe's lower edge.
        $on = min(array_map(fn (int $side): float => $this->line($rgb, $w, $h, fn (float $t): array => [
            max(4, min($w - 5, $x + $side * ($r + $wider))), min($h - 1, $end + (0.1 + 0.3 * $t) * $r),
        ], 1), [-1, 1]));

        return 0.5 * $region - 0.2 * $on + 0.13 * $left + 0.13 * $right + 0.16 * $bottom + 0.08 * $back;
    }

    /**
     * The drum with its foot on the strongest edge near it. The search counts every clear edge alike, and a board or a
     * glass stand below the cake has clear edges too; the cake's own foot is much the sharpest, when there is one.
     *
     * @param  list<float>  $drum
     * @param  list<array{0: int, 1: int, 2: int}>  $rgb
     * @return list<float>
     */
    private function foot(array $drum, array $rgb, int $w, int $h): array
    {
        [$x, $r, $start, $end, $topCurve, $foot, $wider] = $drum;
        $strength = function (float $end, float $foot) use ($x, $r, $wider, $rgb, $w): float {
            $sum = 0.0;
            foreach (self::PARTS as $from) {
                $change = [0, 0, 0];
                for ($k = $from; $k < $from + 4; $k++) {
                    $u = $k / 9.7;
                    $p = (int) round($end + $foot * sqrt(1 - $u * $u)) * $w + (int) round($x + $u * ($r + $wider));
                    foreach ([1, 2, 3] as $out) {
                        $above = $rgb[$p - $out * $w] ?? null;
                        $below = $rgb[$p + $out * $w] ?? null;
                        for ($c = 0; $above && $below && $c < 3; $c++) {
                            $change[$c] += $below[$c] - $above[$c];
                        }
                    }
                }
                $sum += array_sum(array_map(abs(...), $change)) / 12 / count(self::PARTS);
            }

            return $sum;
        };

        $edges = [];
        for ($share = 0.1; $share < self::STEEPEST; $share += 0.05) {
            for ($by = -10; $by <= 4; $by++) {
                if ($end + $by + $share * $r < $h - 3) {
                    $edges[] = [$strength($end + $by, $share * $r), $end + $by, $share * $r];
                }
            }
        }
        $most = $edges ? max(array_column($edges, 0)) : 0.0;
        $now = max(array_map(fn (int $by): float => $strength($end + $by, $foot), [-1, 0, 1]));
        if ($most < 60 || $most < 1.6 * $now) {
            return $drum;
        }

        // A flatter curve further down lies on much the same edge as a rounder one further up: the middle of them,
        // nearer to where the sides were seen to end.
        $sum = [0.0, 0.0, 0.0];
        foreach ($edges as [$edge, $at, $curve]) {
            if ($edge >= 0.88 * $most) {
                $weight = exp(-(($at - $end) / 6) ** 2);
                $sum = [$sum[0] + $weight, $sum[1] + $weight * $at, $sum[2] + $weight * $curve];
            }
        }
        $curve = $sum[2] / $sum[0];

        return [$x, $r, $start, $sum[1] / $sum[0], min($topCurve, $curve), $curve, $wider];
    }

    /**
     * How clearly a line runs along an edge (0 to 1). Along a real outline the color changes the same way all along,
     * so it adds up; the ridges and weave on a cake cancel out. In parts: a cake may be one color on its left and
     * another on its right.
     *
     * @param  list<array{0: int, 1: int, 2: int}>  $rgb
     * @param  callable(float): array{0: float, 1: float}  $at  0 to 1 along the line => a point
     * @param  int  $by  the step across the line: 1 sideways, the width up and down
     */
    private function line(array $rgb, int $w, int $h, callable $at, int $by): float
    {
        $score = 0.0;
        foreach (self::PARTS as $from) {
            [$red, $green, $blue] = [0, 0, 0];
            for ($k = $from; $k < $from + 4; $k++) {
                [$px, $py] = $at(($k + 9) / 18);
                $p = (int) round($py) * $w + (int) round($px);
                foreach ([1, 3] as $out) {
                    $before = $rgb[$p - $out * $by] ?? null;
                    $after = $rgb[$p + $out * $by] ?? null;
                    if ($before && $after) {
                        $red += $after[0] - $before[0];
                        $green += $after[1] - $before[1];
                        $blue += $after[2] - $before[2];
                    }
                }
            }
            $score += min(1, (abs($red) + abs($green) + abs($blue)) / (24 * self::EDGE)) / count(self::PARTS);
        }

        return $score;
    }

    /**
     * The top's front edge and its curve: piping or toppings standing on the rim hide it, so it is where the look of
     * the cake changes most along such a curve (piping above, the side below), near where the outline puts it.
     *
     * @return array{0: float, 1: float}
     */
    private function frontEdge(GdImage $image, float $x, float $r, float $start, float $curve, float $bottom, float $bottomCurve): array
    {
        // Rows of the cake bent along the curve, straightened: 64 points across, each row's light and how rough it is.
        $across = 64;
        $step = max(1.0, 0.02 * $r);
        $edges = [];
        foreach ([0.62, 0.7, 0.78, 0.86, 0.94] as $share) {
            // The foot is seen from higher up than the top, so it curves more.
            $b = $bottomCurve * $share;
            $rows = [];
            for ($row = $start + 0.3 * $b; $row < $bottom; $row += $step) {
                $line = [];
                for ($k = 0; $k < $across; $k++) {
                    $u = (($k + 0.5) / $across * 2 - 1) * 0.85;
                    $c = Pixels::pixel($image, (int) round($x + $u * $r), (int) round($row - $b * (1 - sqrt(1 - $u * $u))));
                    $line[] = [($c >> 16) & 255, ($c >> 8) & 255, $c & 255];
                }
                $rows[] = $line;
            }
            $count = count($rows);
            $band = 5;
            for ($k = $band; $k + $band < $count; $k++) {
                $row = $start + 0.3 * $b + ($k - 0.5) * $step;
                // The top's back edge would be this far up: just below the outline there, which is what stands on it.
                $under = $row - 2 * $b - ($start - $curve);
                if ($under < -0.05 * $r || $under > 0.28 * $r || $row > $start + 0.62 * ($bottom - $start) + 0.38 * $b) {
                    continue;
                }
                $change = 0.0;
                for ($part = 0; $part < 8; $part++) {
                    $change += $this->change($rows, $k, $band, $part * 8, 8) / 8;
                }
                $edges[] = [$change, $row, $b];
            }
        }
        if (! $edges) {
            return [$start + $curve, $curve];
        }

        // Piping has a clear edge on both sides: the last strong one is where the side begins, at the curve that shows
        // it sharpest.
        $strong = 0.6 * max(array_column($edges, 0));
        $last = 0.0;
        foreach ($edges as [$change, $row]) {
            $last = $change >= $strong ? max($last, $row) : $last;
        }
        $near = array_filter($edges, fn (array $edge) => $edge[1] > $last - 0.14 * $r);
        rsort($near);

        return [$near[0][1], $near[0][2]];
    }

    /**
     * How much a part of the straightened rows differs above and below row k: in color, and in how rough it is.
     *
     * @param  list<list<array{0: int, 1: int, 2: int}>>  $rows
     */
    private function change(array $rows, int $k, int $band, int $from, int $length): float
    {
        $looks = [];
        foreach ([$k - $band, $k] as $first) {
            $sum = [0.0, 0.0, 0.0];
            $rough = 0.0;
            for ($y = $first; $y < $first + $band; $y++) {
                for ($x = $from; $x < $from + $length; $x++) {
                    for ($c = 0; $c < 3; $c++) {
                        $sum[$c] += $rows[$y][$x][$c];
                    }
                    if ($x > $from) {
                        $rough += abs(array_sum($rows[$y][$x]) - array_sum($rows[$y][$x - 1])) / 3;
                    }
                }
            }
            $looks[] = [...array_map(fn (float $v) => $v / ($band * $length), $sum), $rough / ($band * ($length - 1))];
        }
        [$above, $below] = $looks;
        $color = (abs($above[0] - $below[0]) + abs($above[1] - $below[1]) + abs($above[2] - $below[2])) / 3;

        return min(1, $color / 60) + min(1, max(0, $above[3] - $below[3]) / 15);
    }
}
