<?php

namespace App\Services\Images\DesignPhoto;

use GdImage;

/** Cuts one topping out of the full-size photo, transparent round it. */
class ToppingCutter
{
    /**
     * A group's pixels cut out of the full photo (transparent round them) as WebP.
     *
     * @param  array<int, bool>  $pixels  pixel indexes in the read (small) photo
     * @param  array{0: int, 1: int, 2: int, 3: int}  $box  left, right, top, bottom in the read photo
     */
    public function cut(GdImage $photo, float $scale, array $pixels, int $smallWidth, array $box): ?string
    {
        [$left, $right, $top, $bottom] = $box;
        $x0 = (int) floor($left / $scale);
        $y0 = (int) floor($top / $scale);
        $x1 = min(imagesx($photo) - 1, (int) ceil(($right + 1) / $scale) - 1);
        $y1 = min(imagesy($photo) - 1, (int) ceil(($bottom + 1) / $scale) - 1);

        $cut = imagecreatetruecolor(max(1, $x1 - $x0 + 1), max(1, $y1 - $y0 + 1));
        if ($cut === false) {
            return null;
        }
        imagealphablending($cut, false);
        imagesavealpha($cut, true);
        imagefill($cut, 0, 0, 127 << 24);

        for ($y = $y0; $y <= $y1; $y++) {
            for ($x = $x0; $x <= $x1; $x++) {
                if (isset($pixels[(int) ($y * $scale) * $smallWidth + (int) ($x * $scale)])) {
                    imagesetpixel($cut, $x - $x0, $y - $y0, Pixels::pixel($photo, $x, $y));
                }
            }
        }

        $webp = Pixels::webp($cut, 92);
        imagedestroy($cut);

        return $webp;
    }
}
