<?php

namespace App\Services\Images\DesignPhoto;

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
}
