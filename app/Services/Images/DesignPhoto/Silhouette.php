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
    /** A color this far from a plain background's is surely the cake. */
    private const CLEAR = 48;

    /** Up to this far it is the background itself (its noise). Between the two: cream on white, or a shadow. */
    private const NOISE = 9;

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
        $apart = [];
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $color = Pixels::pixel($image, $x, $y);
                $p = $y * $width + $x;
                $apart[$p] = $transparent ? 0 : Pixels::distance($color, $background);
                $solid[$p] = $transparent ? (($color >> 24) & 127) < 64 : $apart[$p] > self::CLEAR;
            }
        }
        if (! $transparent) {
            $solid = $this->withPaleParts($solid, $apart, $width, $height);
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

    /**
     * White cream on a white background differs from it only a little: such a pixel is the cake's when the background
     * can't be reached from it and the cake goes on below it. (The soft shadow on the table is as faint, but lies
     * beside or below the cake.)
     *
     * @param  array<int, bool>  $solid
     * @param  array<int, int>  $apart  how far each pixel is from the background's color
     * @return array<int, bool>
     */
    private function withPaleParts(array $solid, array $apart, int $width, int $height): array
    {
        $outside = [];
        $queue = [];
        $visit = function (int $p) use (&$outside, &$queue, $apart): void {
            if (! isset($outside[$p]) && $apart[$p] <= self::NOISE) {
                $outside[$p] = true;
                $queue[] = $p;
            }
        };
        for ($x = 0; $x < $width; $x++) {
            $visit($x);
            $visit(($height - 1) * $width + $x);
        }
        for ($y = 0; $y < $height; $y++) {
            $visit($y * $width);
            $visit($y * $width + $width - 1);
        }
        for ($i = 0; $i < count($queue); $i++) {
            foreach (Pixels::neighbours($queue[$i], $width, $height) as $q) {
                $visit($q);
            }
        }

        for ($x = 0; $x < $width; $x++) {
            $below = false;
            for ($y = $height - 1; $y >= 0; $y--) {
                $p = $y * $width + $x;
                $below = $below || $solid[$p];
                $solid[$p] = $solid[$p] || ($below && ! isset($outside[$p]));
            }
        }

        return $solid;
    }
}
