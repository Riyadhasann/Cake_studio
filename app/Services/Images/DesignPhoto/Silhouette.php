<?php

namespace App\Services\Images\DesignPhoto;

use GdImage;

/**
 * Finds the cake (with its stand) in a design photo on a transparent or plain background.
 *
 * @phpstan-type Cake array{width: int, height: int, mask: array<int, bool>, left: array<int, int>, right: array<int, int>}
 */
class Silhouette
{
    /**
     * The cake (with its stand) as a mask: the largest piece that stands out from the background.
     *
     * @return Cake|null
     */
    public function find(GdImage $image): ?array
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $corners = [Pixels::pixel($image, 0, 0), Pixels::pixel($image, $width - 1, 0), Pixels::pixel($image, 0, $height - 1), Pixels::pixel($image, $width - 1, $height - 1)];
        $transparent = min(array_map(fn (int $c) => ($c >> 24) & 127, $corners)) > 100;
        $background = $corners[0];

        // A plain background must be the same in every corner, else the cake can't be told from it.
        if (! $transparent && max(array_map(fn (int $c) => Pixels::distance($c, $background), $corners)) > 30) {
            return null;
        }

        $solid = [];
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $color = Pixels::pixel($image, $x, $y);
                $solid[$y * $width + $x] = $transparent ? (($color >> 24) & 127) < 64 : Pixels::distance($color, $background) > 48;
            }
        }

        $mask = Pixels::largestPiece($solid, $width, $height);
        if (count($mask) < 0.05 * $width * $height) {
            return null;
        }

        $left = array_fill(0, $height, -1);
        $right = array_fill(0, $height, -1);
        foreach (array_keys($mask) as $p) {
            $x = $p % $width;
            $y = intdiv($p, $width);
            $left[$y] = $left[$y] < 0 ? $x : min($left[$y], $x);
            $right[$y] = max($right[$y], $x);
        }

        return ['width' => $width, 'height' => $height, 'mask' => $mask, 'left' => $left, 'right' => $right];
    }
}
