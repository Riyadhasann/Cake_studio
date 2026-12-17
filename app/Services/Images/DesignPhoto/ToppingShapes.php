<?php

namespace App\Services\Images\DesignPhoto;

use GdImage;

/**
 * Tells what a topping is, so the 3D cake can model it instead of standing a flat cut-out on its top:
 * 'swirl' (piped cream rosette), 'kiss' (a pointed chocolate drop), 'ball' (cherry, truffle, berry) or 'cutout'
 * (anything else: figures, flowers, groups; drawn as the picture). Also finds toppings on a photo taken straight down
 * onto the top, where every one of them shows, a ring of rosettes round the rim included.
 *
 * @phpstan-type Shape array{kind: string, color: string}
 * @phpstan-type TopTopping array{count: int, ring: float, size: float, angle: float, kind: string, color: string}
 */
class ToppingShapes
{
    public const KINDS = ['swirl', 'kiss', 'ball', 'cutout'];

    /** Toppings on a top photo smaller than this share of the top's area are specks; larger than MAX, not one topping. */
    private const MIN_AREA = 0.002;

    private const MAX_AREA = 0.12;

    /** Top photos are read this wide, softened: enough to place toppings, too small for a swirl's creases. */
    private const TOP_SIZE = 200;

    /** At most this many toppings are read off a top photo (the largest). */
    private const MAX_FROM_TOP = 40;

    /**
     * What a cut-out (transparent round the topping) shows, judged by its outline and color.
     *
     * @return Shape
     */
    public function describe(GdImage $cutout, float $size): array
    {
        $width = imagesx($cutout);
        $height = imagesy($cutout);
        $channels = [[], [], []];
        $solid = 0;
        $step = max(1, (int) floor(max($width, $height) / 160));
        for ($y = 0; $y < $height; $y += $step) {
            for ($x = 0; $x < $width; $x += $step) {
                $color = imagecolorat($cutout, $x, $y);
                if ((($color >> 24) & 127) < 64) {
                    $solid++;
                    foreach ([16, 8, 0] as $c => $shift) {
                        $channels[$c][] = ($color >> $shift) & 255;
                    }
                }
            }
        }
        if (! $channels[0]) {
            return ['kind' => 'cutout', 'color' => '#ffffff'];
        }

        $color = Pixels::medianColor($channels);
        $fill = $solid / max(1, ceil($width / $step) * ceil($height / $step));
        $tall = $height / max(1, $width);
        $kind = 'cutout';
        // A group spanning much of the top (several toppings joined, a band of piping) stays a picture.
        if ($size <= 0.6 && $fill >= 0.45) {
            $kind = match ($this->tone($color)) {
                'vivid' => $tall >= 0.6 && $tall <= 1.6 ? 'ball' : 'cutout',
                'light' => $tall <= 1.3 ? 'swirl' : 'cutout',
                'dark' => $tall >= 0.6 ? 'kiss' : 'swirl',
                default => $tall <= 1.2 ? 'swirl' : 'cutout',
            };
        }

        return ['kind' => $kind, 'color' => $this->hex($color)];
    }

    /**
     * The toppings on a photo taken straight down onto the top: blobs much lighter (cream on chocolate), much darker
     * (chocolate on cream) or more vivid (cherries) than the middle of the top, each placed where it is (ring and angle
     * as CakeDesign::toppingList() places them, the photo's front at the bottom after turning it by turn degrees).
     * Toppings of one kind evenly spaced round one ring become one ring of them. Toppings the same color as the top
     * can't be told from it: the admin adds those as a ring.
     *
     * @param  array{x: float, y: float, r: float, turn: float, oval?: float}  $fit  where the round top is (CakeDesign::DEFAULT_TOP_FIT)
     * @return list<TopTopping>
     */
    public function findOnTop(GdImage $photo, array $fit): array
    {
        // Read small and softened, so the creases of a piped swirl don't split it into pieces.
        $scale = self::TOP_SIZE / max(1, imagesx($photo));
        $small = imagescale($photo, self::TOP_SIZE, max(1, (int) round(imagesy($photo) * $scale)));
        if ($small === false) {
            return [];
        }
        imagefilter($small, IMG_FILTER_GAUSSIAN_BLUR);
        imagefilter($small, IMG_FILTER_GAUSSIAN_BLUR);
        $width = imagesx($small);
        $height = imagesy($small);
        $cx = $fit['x'] * $width;
        $cy = $fit['y'] * $height;
        $radius = $fit['r'] * $width;
        $tall = $radius * ($fit['oval'] ?? 1.0); // the top's radius down the photo: less when it was taken a little from the side
        if ($radius < 10 || $tall < 10) {
            return [];
        }

        // The top's own color: the median of its middle (a ring of toppings sits further out).
        $inside = [];
        $middle = [[], [], []];
        for ($y = max(0, (int) ($cy - $tall)); $y <= min($height - 1, (int) ($cy + $tall)); $y++) {
            for ($x = max(0, (int) ($cx - $radius)); $x <= min($width - 1, (int) ($cx + $radius)); $x++) {
                $out = (($x - $cx) / $radius) ** 2 + (($y - $cy) / $tall) ** 2;
                if ($out <= 0.97 ** 2) {
                    $color = Pixels::pixel($small, $x, $y);
                    $inside[$y * $width + $x] = $color;
                    if ($out <= 0.45 ** 2) {
                        foreach ([16, 8, 0] as $c => $shift) {
                            $middle[$c][] = ($color >> $shift) & 255;
                        }
                    }
                }
            }
        }
        if (! $middle[0]) {
            return [];
        }
        $top = Pixels::medianColor($middle);
        $topLight = $this->lightness($top);

        // Each pixel's class: lighter than the top (cream), darker (chocolate) or vivid (fruit); the rest is top.
        $classes = ['light' => [], 'dark' => [], 'vivid' => []];
        foreach ($inside as $p => $color) {
            $light = $this->lightness($color);
            if ($this->tone($color) === 'vivid' && $this->tone($top) !== 'vivid') {
                $classes['vivid'][$p] = true;
            } elseif ($light > max($topLight + 60, 150)) {
                $classes['light'][$p] = true;
            } elseif ($light < min($topLight - 60, 110)) {
                $classes['dark'][$p] = true;
            }
        }

        // Thin lines (a cream border round the rim, piping between toppings) are worn away before the pieces are
        // counted, so toppings joined only by a line come apart.
        $wear = max(1, (int) round($radius * 0.03));
        $found = [];
        foreach ($classes as $class => $pixels) {
            $pixels = $this->erode($pixels, $width, $height, $wear);
            foreach ($this->pieces($pixels, $width, $height) as $piece) {
                $xs = array_map(fn (int $p) => $p % $width, $piece);
                $ys = array_map(fn (int $p) => intdiv($p, $width), $piece);
                $boxW = max($xs) - min($xs) + 1 + 2 * $wear;
                $boxH = max($ys) - min($ys) + 1 + 2 * $wear;
                $area = $boxW * $boxH * (count($piece) / ((max($xs) - min($xs) + 1) * (max($ys) - min($ys) + 1))) / (M_PI * $radius * $tall);
                // Specks, whole bands and long thin pieces (lines, writing) are not toppings.
                if ($area < self::MIN_AREA || $area > self::MAX_AREA || max($boxW, $boxH) > 2.2 * min($boxW, $boxH)) {
                    continue;
                }

                $colors = [[], [], []];
                foreach ($piece as $p) {
                    foreach ([16, 8, 0] as $c => $shift) {
                        $colors[$c][] = ($inside[$p] >> $shift) & 255;
                    }
                }

                // Where it is, as across (to the right) and toward (the front) in radii, turned back by the photo's turn.
                $px = (array_sum($xs) / count($xs) - $cx) / $radius;
                $py = (array_sum($ys) / count($ys) - $cy) / $tall;
                $a = deg2rad($fit['turn']);
                $across = $px * cos($a) + $py * sin($a);
                $toward = -$px * sin($a) + $py * cos($a);
                $ring = min(0.95, hypot($across, $toward));

                $found[] = [
                    'count' => 1,
                    'ring' => round($ring, 3),
                    // Softening shrank its edge where it fades into the top: about a fifth of its width, measured on photos.
                    'size' => round(min(1, 1.2 * ($boxW + $boxH) / 2 / $radius), 3),
                    'angle' => $ring < 0.05 ? 0.0 : round(fmod(rad2deg(atan2($across, $toward)) + 360, 360), 1),
                    'kind' => ['light' => 'swirl', 'dark' => 'kiss', 'vivid' => 'ball'][$class],
                    'color' => $this->hex(Pixels::medianColor($colors)),
                ];
            }
        }

        $toppings = $this->rings($found);
        usort($toppings, fn (array $one, array $other) => $other['count'] * $other['size'] ** 2 <=> $one['count'] * $one['size'] ** 2);

        return array_slice($toppings, 0, self::MAX_FROM_TOP);
    }

    /**
     * Toppings of one kind lying round a circle, four or more and about evenly spaced, become one ring of them: the
     * same size and color, evenly round, as they were piped. The circle is fitted to them (its middle is where they
     * are centred), so a top circle a little off still gives a round ring. Smaller bits of the same kind left over
     * (a cream border's pieces) are dropped.
     *
     * @param  list<TopTopping>  $found
     * @return list<TopTopping>
     */
    private function rings(array $found): array
    {
        $kept = [];
        foreach (self::KINDS as $kind) {
            $all = array_values(array_filter($found, fn (array $one) => $one['kind'] === $kind));
            if (! $all) {
                continue;
            }
            $big = Pixels::median(array_map(fn (array $one) => $one['size'], $all));
            $members = array_values(array_filter($all, fn (array $one) => $one['size'] >= 0.6 * $big && $one['ring'] >= 0.2));
            $ring = count($members) >= 4 ? $this->ring($members) : null;
            if ($ring === null) {
                array_push($kept, ...$all);

                continue;
            }
            $kept[] = $ring;
            // What isn't in the ring stays, unless it is a small bit of the same cream or chocolate.
            foreach ($all as $one) {
                if (! in_array($one, $members, true) && $one['size'] >= 0.6 * $ring['size']) {
                    $kept[] = $one;
                }
            }
        }

        return $kept;
    }

    /**
     * One ring of the given toppings, or null when they don't lie evenly round a circle.
     *
     * @param  non-empty-list<TopTopping>  $members
     * @return TopTopping|null
     */
    private function ring(array $members): ?array
    {
        $points = array_map(fn (array $one) => [sin(deg2rad($one['angle'])) * $one['ring'], cos(deg2rad($one['angle'])) * $one['ring']], $members);
        $mx = array_sum(array_column($points, 0)) / count($points);
        $mz = array_sum(array_column($points, 1)) / count($points);
        $distances = array_map(fn (array $point) => hypot($point[0] - $mx, $point[1] - $mz), $points);
        $mean = array_sum($distances) / count($distances);
        $spread = sqrt(array_sum(array_map(fn (float $d) => ($d - $mean) ** 2, $distances)) / count($distances));
        if ($mean < 0.2 || $spread > 0.18 * $mean) {
            return null;
        }

        $angles = array_map(fn (array $point) => fmod(rad2deg(atan2($point[0] - $mx, $point[1] - $mz)) + 360, 360), $points);
        sort($angles);
        $n = count($angles);
        $gaps = array_map(fn (int $k) => $k + 1 < $n ? $angles[$k + 1] - $angles[$k] : $angles[0] + 360 - $angles[$k], array_keys($angles));
        // Evenly spaced; a gap about twice the usual is one topping missed, counted in.
        $usual = Pixels::median($gaps);
        if (max($gaps) > 2.5 * $usual || min($gaps) < 0.4 * $usual) {
            return null;
        }
        $count = max($n, (int) round(360 / $usual));

        $colors = [[], [], []];
        foreach ($members as $one) {
            $rgb = (int) hexdec(substr($one['color'], 1));
            foreach ([16, 8, 0] as $c => $shift) {
                $colors[$c][] = ($rgb >> $shift) & 255;
            }
        }

        return [
            'count' => $count,
            'ring' => round(min(0.95, $mean), 3),
            'size' => round(Pixels::median(array_column($members, 'size')), 3),
            'angle' => round($angles[0], 1),
            'kind' => $members[0]['kind'],
            'color' => $this->hex(Pixels::medianColor($colors)),
        ];
    }

    /** 'vivid' (cherry red, berry), 'light' (cream), 'dark' (chocolate) or 'mid'. */
    private function tone(int $color): string
    {
        [$r, $g, $b] = [($color >> 16) & 255, ($color >> 8) & 255, $color & 255];
        $light = $this->lightness($color);

        return match (true) {
            max($r, $g, $b) - min($r, $g, $b) > 90 && $light < 200 && ! ($r > $g && $g > $b && $r - $b < 140) => 'vivid',
            $light >= 170 => 'light',
            $light < 95 => 'dark',
            default => 'mid',
        };
    }

    private function lightness(int $color): float
    {
        return ((($color >> 16) & 255) + (($color >> 8) & 255) + ($color & 255)) / 3;
    }

    private function hex(int $color): string
    {
        return sprintf('#%06x', $color & 0xFFFFFF);
    }

    /**
     * @param  array<int, bool>  $pixels
     * @return array<int, bool>
     */
    private function erode(array $pixels, int $width, int $height, int $steps): array
    {
        for ($step = 0; $step < $steps; $step++) {
            $pixels = array_filter($pixels, function (bool $on, int $p) use ($pixels, $width, $height) {
                foreach (Pixels::neighbours($p, $width, $height) as $q) {
                    if (! isset($pixels[$q])) {
                        return false;
                    }
                }

                return true;
            }, ARRAY_FILTER_USE_BOTH);
        }

        return $pixels;
    }

    /**
     * The connected pieces of a set of pixels.
     *
     * @param  array<int, bool>  $pixels
     * @return list<non-empty-list<int>>
     */
    private function pieces(array $pixels, int $width, int $height): array
    {
        $seen = [];
        $pieces = [];
        foreach (array_keys($pixels) as $start) {
            if (isset($seen[$start])) {
                continue;
            }
            $seen[$start] = true;
            $queue = [$start];
            for ($i = 0; $i < count($queue); $i++) {
                foreach (Pixels::neighbours($queue[$i], $width, $height) as $q) {
                    if (isset($pixels[$q]) && ! isset($seen[$q])) {
                        $seen[$q] = true;
                        $queue[] = $q;
                    }
                }
            }
            $pieces[] = $queue;
        }

        return $pieces;
    }
}
