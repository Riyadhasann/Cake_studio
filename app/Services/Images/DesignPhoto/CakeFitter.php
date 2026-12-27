<?php

namespace App\Services\Images\DesignPhoto;

use App\Models\CakeDesign;
use GdImage;

/**
 * Where the cake sits in its photo (CakeDesign::$fit): the side, the top's and bottom's curves.
 *
 * @phpstan-import-type Cake from Silhouette
 *
 * @phpstan-type FitPixels array{x: float, r: float, center: float, curve: float}
 */
class CakeFitter
{
    /** The curve of the cake's top and bottom edge per curve of the stand's plate (measured on the bundled photos). */
    private const TOP_CURVE = 0.52;

    private const BOTTOM_CURVE = 0.67;

    /** Height per width of the plate's ellipse when the photo has no stand to measure it on. */
    private const PLATE_ASPECT = 0.32;

    /** The half width of a cake the photo cuts off left and right: a little more than half the photo. */
    private const CUT_OFF_WIDTH = 0.52;

    public function __construct(private ToppingRing $ring) {}

    /**
     * Where the cake sits: its side is the widest steady width above the stand's plate (the photo's widest row), the
     * plate's lower edge gives how much the ellipses curve and where the cake's bottom stands.
     *
     * @param  Cake  $cake
     * @return array{shares: array<string, float>, pixels: FitPixels}|null
     */
    public function fit(GdImage $image, array $cake): ?array
    {
        ['width' => $width, 'height' => $height, 'left' => $left, 'right' => $right] = $cake;
        $across = fn (int $y): int => $left[$y] < 0 ? 0 : $right[$y] - $left[$y] + 1;

        $widest = 0;
        for ($y = 0; $y < $height; $y++) {
            $widest = $across($y) > $across($widest) ? $y : $widest;
        }
        $plate = $across($widest);

        // No stand: the widest rows are the cake's own side, a tall steady band (a stand's plate is only a thin rim).
        $free = $this->withoutStand($image, $cake, $widest, $across);
        if ($free) {
            return $free;
        }

        // The side: rows of (nearly) one width, the widest such run that is long enough and narrower than the plate.
        $tolerance = 0.012 * $width;
        $side = null;
        for ($y = 0; $y < $widest; $y++) {
            $w = $across($y);
            if ($w < 0.3 * $width || $w > 0.94 * $plate) {
                continue;
            }
            [$start, $end] = [$y, $y];
            while ($end + 1 < $widest && abs($across($end + 1) - $w) <= $tolerance) {
                $end++;
            }
            while ($start > 0 && abs($across($start - 1) - $w) <= $tolerance) {
                $start--;
            }
            $longer = $side && $end - $start > $side[1] - $side[0];
            if ($end - $start + 1 >= max(6, 0.03 * $height) && (! $side || $w > $side[2] + $tolerance || (abs($w - $side[2]) <= $tolerance && $longer))) {
                $side = [$start, $end, $w];
            }
        }
        if (! $side) {
            return null;
        }

        [$start, $end] = $side;
        $widths = [];
        $middles = [];
        for ($y = $start; $y <= $end; $y++) {
            $widths[] = $across($y);
            $middles[] = ($left[$y] + $right[$y]) / 2;
        }
        $r = Pixels::median($widths) / 2;
        $x = Pixels::median($middles);

        // Below its widest row the plate's outline is the front half of an ellipse: y = center + curve * √(1 − (w / plate)²).
        $points = [];
        for ($y = $widest; $y < $height && $plate > 2.16 * $r; $y++) {
            $q = $across($y) / $plate;
            if ($q < 0.3) {
                break;
            }
            if ($q <= 0.97) {
                $points[] = [sqrt(1 - $q * $q), $y];
            }
        }
        $line = Pixels::line($points);
        $aspect = $line && $line[1] > 0 ? min(0.6, $line[1] / ($plate / 2)) : self::PLATE_ASPECT;

        // The top's ellipse is widest where the side starts. Its back edge is the outline's top in each column, except
        // where a topping stands higher: so the curve is a low share of what the columns say (the cake may have been
        // photographed from higher up than the stand, so the plate only gives a floor).
        $highest = [];
        foreach (array_keys($cake['mask']) as $p) {
            $column = $p % $width;
            $highest[$column] = min($highest[$column] ?? $height, intdiv($p, $width));
        }
        $curves = [];
        for ($column = (int) ceil($x - 0.9 * $r); $column <= $x + 0.9 * $r; $column++) {
            $share = ($column - $x) / $r;
            if (abs($share) >= 0.25 && isset($highest[$column]) && $highest[$column] < $start) {
                $curves[] = ($start - $highest[$column]) / sqrt(1 - $share * $share);
            }
        }
        sort($curves);
        $topCurve = max(self::TOP_CURVE * $aspect * $r, $curves ? $curves[(int) (0.2 * count($curves))] : 0);
        $topCurve = min(0.6 * $r, $topCurve);
        $bottomCurve = $topCurve * self::BOTTOM_CURVE / self::TOP_CURVE;
        $top = $start + $topCurve;

        // The side's bottom straight in front: going down the middle from the top's front edge, where the stand's
        // plate shows (its color at its widest row, beside the cake); else level with the plate's middle.
        $bottom = ($line ? $line[0] : $end) + $bottomCurve;
        $plateColor = $plate > 2.16 * $r ? Pixels::pixel($image, (int) round($left[$widest] + 0.04 * $plate), $widest) : null;
        $run = 0;
        for ($y = (int) ceil($top + 0.05 * $height); $plateColor !== null && $y < $widest + 0.3 * $plate && $y < $height; $y++) {
            $run = Pixels::distance(Pixels::pixel($image, (int) round($x), $y), $plateColor) < 35 ? $run + 1 : 0;
            if ($run === 3) {
                $bottom = $y - 2;
                break;
            }
        }

        $shares = [
            'x' => $x / $width,
            'r' => min(0.5, max(0.05, $r / $width)),
            'top' => $top / $height,
            'bottom' => max($top + 0.02 * $height, $bottom) / $height,
            'top_curve' => min(0.3, $topCurve / $height),
            'bottom_curve' => min(0.3, $bottomCurve / $height),
        ];

        return [
            'shares' => array_map(fn (float $v) => round(min(1, max(0, $v)), 3), $shares),
            'pixels' => ['x' => $x, 'r' => $r, 'center' => (float) $start, 'curve' => $topCurve],
        ];
    }

    /**
     * A cake photographed without a stand: its side is the longest run of (nearly) widest rows, when that run is tall
     * and nothing (a stem, a foot) hangs far below it. Below it the outline is the front half of the bottom's ellipse: its lowest point in the middle is
     * the bottom edge in front, and the top's ellipse curves a little less than the bottom's (it is nearer the eye).
     * Null when the widest rows are a thin rim (a stand's plate).
     *
     * @param  Cake  $cake
     * @param  callable(int): int  $across
     * @return array{shares: array<string, float>, pixels: FitPixels}|null
     */
    private function withoutStand(GdImage $image, array $cake, int $widest, callable $across): ?array
    {
        ['width' => $width, 'height' => $height, 'left' => $left, 'right' => $right, 'mask' => $mask] = $cake;
        // The longest run of (nearly) widest rows: toppings round the rim can be as wide as the side, but not as tall.
        $plate = $across($widest);
        [$start, $end] = [-1, -2];
        for ($y = 0, $from = null; $y <= $height; $y++) {
            if ($y < $height && $across($y) >= 0.97 * $plate) {
                $from ??= $y;
            } elseif ($from !== null) {
                if ($y - 1 - $from > $end - $start) {
                    [$start, $end] = [$from, $y - 1];
                }
                $from = null;
            }
        }
        if ($end - $start + 1 < 0.12 * $height) {
            return null;
        }

        $widths = [];
        $middles = [];
        for ($y = $start; $y <= $end; $y++) {
            $widths[] = $across($y);
            $middles[] = ($left[$y] + $right[$y]) / 2;
        }
        $r = Pixels::median($widths) / 2;
        $x = Pixels::median($middles);

        // The lowest point of the outline round the middle column.
        $lowest = $end;
        foreach (array_keys($mask) as $p) {
            if (abs($p % $width - $x) <= max(1, 0.02 * $width)) {
                $lowest = max($lowest, intdiv($p, $width));
            }
        }
        // A stand's stem and foot hang far below its plate; a cake's own bottom curves away within its radius.
        $deepest = $height - 1;
        while ($deepest > $end && $left[$deepest] < 0) {
            $deepest--;
        }
        if ($deepest - $end > 0.15 * $height) {
            return null;
        }
        // Toppings round the rim hide the top's own edge, so its curve is taken from the bottom's.
        $bottomCurve = min(0.6 * $r, max(1.0, $lowest - $end));
        $bottom = (float) $lowest;
        // Cut off by the photo's sides: it is wider than the photo, so its outline ends before the curve does.
        $cutOff = 0;
        for ($y = $start; $y <= $end; $y++) {
            $cutOff += $left[$y] <= 1 && $right[$y] >= $width - 2 ? 1 : 0;
        }
        if ($cutOff > 0.5 * ($end - $start + 1)) {
            [$x, $r] = [$width / 2, self::CUT_OFF_WIDTH * $width];
            $lows = [];
            foreach (array_keys($mask) as $p) {
                $lows[$p % $width] = max($lows[$p % $width] ?? 0, intdiv($p, $width));
            }
            $points = [];
            foreach ($lows as $column => $low) {
                $points[] = [sqrt(max(0, 1 - (($column - $x) / $r) ** 2)), $low];
            }
            $line = Pixels::line($points);
            if ($line && $line[1] > 0) {
                $bottomCurve = min(0.6 * $r, $line[1]);
                // Just inside the outline, so no background shows round the foot.
                $bottom = min($bottom, $line[0] + $line[1]) - 0.015 * $r;
            }
        }
        $topCurve = $bottomCurve * self::TOP_CURVE / self::BOTTOM_CURVE;
        [$top, $topCurve] = $this->underToppings($image, $x, $r, $start + $topCurve, $topCurve, $bottom);
        if ($bottom - $top < 0.05 * $height) {
            return null;
        }

        $shares = [
            'x' => $x / $width,
            'r' => min(CakeDesign::MAX_RADIUS, max(0.05, $r / $width)),
            'top' => $top / $height,
            'bottom' => $bottom / $height,
            'top_curve' => min(0.3, $topCurve / $height),
            'bottom_curve' => min(0.3, $bottomCurve / $height),
        ];

        return [
            'shares' => array_map(fn (float $v) => round(min(1, max(0, $v)), 3), $shares),
            'pixels' => ['x' => $x, 'r' => $r, 'center' => $top - $topCurve, 'curve' => $topCurve],
        ];
    }

    /**
     * Toppings round the rim as wide as the cake look like a part of its side. Along the edge their colors take turns
     * while the side below them is even: where that stops is the top's real front edge, at the curve that shows it
     * sharpest. Without such toppings the edge stays where the outline says.
     *
     * @return array{0: float, 1: float} the top's front edge and its curve
     */
    private function underToppings(GdImage $image, float $x, float $r, float $top, float $curve, float $bottom): array
    {
        $uneven = fn (float $row, float $b): float => $this->ring->unevenness($image, ['x' => $x, 'r' => $r, 'center' => $row - $b, 'curve' => $b], $row);
        if ($uneven($top, $curve) < 20) {
            return [$top, $curve];
        }

        $step = max(1.0, 0.012 * $r);
        $best = [0.0, $top, $curve];
        foreach ([0.8, 0.9, 1.0, 1.1, 1.2, 1.3, 1.4] as $times) {
            $b = $curve * $times;
            $levels = [];
            for ($row = $top; $row < $bottom - 0.1 * ($bottom - $top); $row += $step) {
                $levels[] = $uneven($row, $b);
            }
            for ($k = 3; $k + 2 < count($levels); $k++) {
                $below = max($levels[$k], $levels[$k + 1], $levels[$k + 2]);
                $drop = min($levels[$k - 2], $levels[$k - 3]) - $below;
                // The first even band below toppings, not a later one further down the side.
                if ($below < 12 && min(array_slice($levels, 0, $k - 1)) > 15 && $drop > max(20.0, $best[0])) {
                    $best = [$drop, $top + ($k - 0.5) * $step, $b];
                }
            }
        }

        return [$best[1], $best[2]];
    }
}
