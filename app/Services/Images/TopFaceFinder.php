<?php

namespace App\Services\Images;

/**
 * Finds the round top of the cake in a cake photo with a cut (the admin's cake photo), so a customer's photo can
 * be printed on it. The top is an ellipse: its width is where the cake's side walls stand (measured on the row
 * where the cut meets the rim, below the top and above the plate), and its depth comes from the outline of the
 * top's far edge, column by column, fitted to that ellipse's back half. The cut's top edge then says how much of
 * the top was taken away with the slice.
 */
class TopFaceFinder
{
    /** The photo is measured at this width; the result is scaled back to the photo's own pixels. */
    private const SEARCH_WIDTH = 400;

    private const MAX_PIXELS = 4000 * 4000;

    /**
     * The top's ellipse in the photo's pixels (centre cx, cy and radii rx, ry), or null when it can't be read.
     *
     * @param  array{top: list<array{0: int|float, 1: int|float}>, bottom: list<array{0: int|float, 1: int|float}>}  $cut  the cut face (CutFaceFinder)
     * @return array{cx: float, cy: float, rx: float, ry: float}|null
     */
    public function find(string $file, array $cut): ?array
    {
        $size = @getimagesize($file);

        if (! $size || $size[0] * $size[1] > self::MAX_PIXELS || count($cut['top']) !== 3) {
            return null;
        }

        $image = @imagecreatefromstring((string) file_get_contents($file));

        if ($image === false) {
            return null;
        }

        imagepalettetotruecolor($image);
        $scale = max(1, $size[0] / self::SEARCH_WIDTH);
        $small = $scale > 1 ? imagescale($image, (int) round($size[0] / $scale), (int) round($size[1] / $scale)) : $image;
        imagesavealpha($image, true);

        $top = $small === false ? null : $this->measure($small, array_map(fn ($p) => [$p[0] / $scale, $p[1] / $scale], $cut['top']));

        if ($small !== false && $small !== $image) {
            imagedestroy($small);
        }
        imagedestroy($image);

        return $top ? array_map(fn (float $value) => round($value * $scale, 1), $top) : null;
    }

    /**
     * @param  list<array{0: float, 1: float}>  $cutTop  the cut's top edge: left rim, centre, right rim
     * @return array{cx: float, cy: float, rx: float, ry: float}|null
     */
    private function measure(\GdImage $image, array $cutTop): ?array
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $row = (int) round(max($cutTop[0][1], $cutTop[2][1]));

        if ($row <= 0 || $row >= $height) {
            return null;
        }

        // The side walls: the outermost cake pixels on that row (the cut between them is see-through).
        $left = 0;
        while ($left < $width && $this->isBackground($image, $left, $row)) {
            $left++;
        }
        $right = $width - 1;
        while ($right > $left && $this->isBackground($image, $right, $row)) {
            $right--;
        }

        $cx = ($left + $right) / 2;
        $rx = ($right - $left) / 2;

        if ($rx < $width * 0.1) {
            return null;
        }

        // The far edge of the top, column by column: y = cy - ry * sqrt(1 - ((x - cx) / rx)^2). Fitted as a line in s.
        $samples = [];
        for ($x = (int) ceil($cx - 0.85 * $rx); $x <= (int) floor($cx + 0.85 * $rx); $x++) {
            $y = 0;
            while ($y < $row && $this->isBackground($image, $x, $y)) {
                $y++;
            }
            if ($y < $row) {
                $samples[] = [sqrt(max(0, 1 - (($x - $cx) / $rx) ** 2)), $y];
            }
        }

        if (count($samples) < 20) {
            return null;
        }

        $n = count($samples);
        $meanS = array_sum(array_column($samples, 0)) / $n;
        $meanY = array_sum(array_column($samples, 1)) / $n;
        $spread = array_sum(array_map(fn ($p) => ($p[0] - $meanS) ** 2, $samples));

        if ($spread <= 0) {
            return null;
        }

        $slope = array_sum(array_map(fn ($p) => ($p[0] - $meanS) * ($p[1] - $meanY), $samples)) / $spread;
        $ry = -$slope;
        $cy = $meanY + $ry * $meanS;

        // A top seen from above is flatter than it is wide, and its centre is above the cut's rim.
        if ($ry < $rx * 0.08 || $ry > $rx || $cy - $ry < 0 || $cy > $row + $ry) {
            return null;
        }

        return ['cx' => $cx, 'cy' => $cy, 'rx' => $rx, 'ry' => $ry];
    }

    /**
     * See-through, or the photo's backdrop: close to the color at either end of the same row (the wall behind the
     * cake, or the floor), which also works for a white cake on a gray floor.
     */
    private function isBackground(\GdImage $image, int $x, int $y): bool
    {
        $color = imagecolorat($image, $x, $y);

        // Outside the picture (false) counts as backdrop too.
        if ($color === false || (($color >> 24) & 127) >= 64) {
            return true;
        }

        foreach ([0, imagesx($image) - 1] as $edge) {
            $backdrop = imagecolorat($image, $edge, $y);

            if ($backdrop !== false && (($backdrop >> 24) & 127) < 64 && $this->distance($color, $backdrop) <= 24) {
                return true;
            }
        }

        return false;
    }

    private function distance(int $a, int $b): int
    {
        return max(abs((($a >> 16) & 255) - (($b >> 16) & 255)), abs((($a >> 8) & 255) - (($b >> 8) & 255)), abs(($a & 255) - ($b & 255)));
    }
}
