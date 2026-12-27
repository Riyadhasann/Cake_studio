<?php

namespace App\Services\Images\DesignPhoto;

use GdImage;

/**
 * Finds a ring of toppings piped round a cake's rim (cream swirls, or swirls and chocolate kisses in turn) in a photo
 * taken from the side. They touch, so they can't be cut out one by one; but along the rim their colors take turns
 * evenly. That gives how many there are all round, though the photo shows only the front ones.
 *
 * @phpstan-import-type FitPixels from CakeFitter
 *
 * @phpstan-type Ring array{webp?: string, count: int, ring: float, size: float, angle: float, kind: string, color: string}
 */
class ToppingRing
{
    /** How evenly the colors must take turns (0 to 1): drips and scattered decorations stay below 0.6. */
    private const EVEN = 0.7;

    /** How strongly they must differ (lightness, 0 to 255). */
    private const CONTRAST = 35;

    /** The camera's distance in radii: the front of the ring is nearer, so it looks larger and wider spaced. */
    private const CAMERA = 5.0;

    /** Points read along the rim, from one side of the cake to the other. */
    private const STEPS = 121;

    /** Toppings are cut out this wide: enlarged smoothly and sharpened when the photo is small. */
    private const CUT_WIDTH = 256;

    /** The painted top is this wide. */
    private const TOP_WIDTH = 1024;

    public function __construct(private ToppingShapes $shapes) {}

    /**
     * The ring's toppings (one entry per kind, each repeated evenly round; its picture is the clearest one in front) and the photo with a clean top painted in,
     * for the 3D cake's top. Null when there is no such ring.
     *
     * @param  FitPixels  $fit
     * @param  float  $front  the row of the top's front edge
     * @param  GdImage|null  $photo  the full photo, to cut the pictures from
     * @return array{toppings: list<Ring>, top: ?string}|null
     */
    public function find(GdImage $image, array $fit, float $front, ?GdImage $photo = null): ?array
    {
        $r = $fit['r'];
        // Read through the lower half of the toppings, where each is widest and hides what is behind it.
        $strip = [];
        foreach ([0.06, 0.09, 0.12, 0.15] as $up) {
            foreach ($this->along($image, $fit, $front - $up * $r) as $k => $color) {
                foreach ([16, 8, 0] as $c => $shift) {
                    $strip[$k][$c] = ($strip[$k][$c] ?? 0) + (($color >> $shift) & 255) / 4;
                }
            }
        }
        $light = array_map(fn (array $rgb) => array_sum($rgb) / 3, $strip);

        $best = null;
        foreach ([0.78, 0.8, 0.82, 0.84, 0.86] as $ring) {
            $points = $this->angles($light, $ring);
            for ($count = 6; $count <= 24; $count++) {
                $fold = $this->fold($points, $count);
                if ($fold && (! $best || $fold['even'] > $best['even'])) {
                    $best = [...$fold, 'count' => $count, 'ring' => $ring];
                }
            }
        }
        if (! $best || $best['even'] < self::EVEN || $best['contrast'] < self::CONTRAST) {
            return null;
        }

        $middle = $best['middle'];
        $pale = array_map(fn (float $v) => $v > $middle, $light);
        $turn = 360 / $best['count'];
        // How much of the rim each color takes, low down and higher up: a topping gets narrower as it rises, so the
        // color that gets wider is only the gap between them.
        $share = fn (float $up): float => $this->paleShare($image, $fit, $front - $up * $r, $middle, $best['ring']);
        $low = ($share(0.1) + $share(0.14)) / 2;
        $high = ($share(0.19) + $share(0.22)) / 2;

        $toppings = [];
        foreach ([[true, $low, $high, $best['phase']], [false, 1 - $low, 1 - $high, $best['phase'] + $turn / 2]] as [$isPale, $wide, $above, $angle]) {
            $larger = $wide >= 0.5;
            if (! $larger && $above > $wide + 0.05) {
                continue;
            }
            $channels = [[], [], []];
            foreach ($strip as $k => $rgb) {
                if ($pale[$k] === $isPale) {
                    foreach ($rgb as $c => $value) {
                        $channels[$c][] = (int) $value;
                    }
                }
            }
            if (! $channels[0]) {
                continue;
            }
            $color = Pixels::medianColor($channels);
            $size = max(0.08, min(0.6, ($larger ? 1.05 : 0.95) * $wide * 2 * M_PI * $best['ring'] / $best['count']));
            $picture = $this->cutOut($photo ?? $image, imagesx($photo ?? $image) / imagesx($image), $fit, $front, $best['ring'], $angle, $turn, $size, $isPale, $middle);
            $toppings[] = [
                ...($picture ?? []),
                'count' => $best['count'],
                'ring' => $best['ring'],
                // As wide as its share of the way round; the larger ones bulge a little over the smaller.
                'size' => round($picture['size'] ?? $size, 3),
                'angle' => round(fmod($angle + 720, $turn), 1),
                // Its picture looks truest; without one a 3D shape stands in for it.
                'kind' => $picture ? 'cutout' : match ($this->shapes->tone($color)) {
                    'vivid' => 'ball',
                    'dark' => 'kiss',
                    default => 'swirl',
                },
                'color' => $this->shapes->hex($color),
            ];
        }
        if (! $toppings) {
            return null;
        }

        // Seen from the side the front ones hide how far in they stand: they stay within the rim.
        $size = max(array_column($toppings, 'size'));
        $ring = round(min($best['ring'], 1 - 0.5 * $size), 3);

        return [
            'toppings' => array_map(fn (array $topping) => [...$topping, 'ring' => $ring], $toppings),
            'top' => $this->paintTop($image, $fit, $front, $ring - $size / 2),
        ];
    }

    /**
     * The topping of a kind standing nearest the front, cut out of the photo: what is of its color (pale or dark),
     * inside the outline such a topping has (a dome, or a cone between its larger neighbours), with a soft edge.
     *
     * @param  float  $scale  photo pixels per read pixel
     * @param  FitPixels  $fit
     * @return array{webp: string, size: float}|null
     */
    private function cutOut(GdImage $photo, float $scale, array $fit, float $front, float $ring, float $angle, float $turn, float $size, bool $isPale, float $middle): ?array
    {
        // Seen most from the front, it is the least hidden by its neighbours.
        $a = deg2rad($angle - $turn * round($angle / $turn));
        $near = 1 / (1 - $ring * cos($a) / self::CAMERA);
        $r = $fit['r'] * $scale;
        $u = max(-0.9, min(0.9, $ring * sin($a) * $near));
        $x = $fit['x'] * $scale + $u * $r;
        $foot = ($front - $fit['curve'] * (1 - sqrt(1 - $u * $u))) * $scale;
        $wide = 1.24 * $size * $near * $r;
        $tall = ($isPale ? 1.0 : 0.94) * $wide;
        $foot -= ($isPale ? 0 : 0.05) * $wide;

        [$w, $h] = [self::CUT_WIDTH, max(1, (int) round(self::CUT_WIDTH * $tall / $wide))];
        $crop = imagecrop($photo, ['x' => (int) round($x - $wide / 2), 'y' => (int) round($foot - $tall), 'width' => max(4, (int) round($wide)), 'height' => max(4, (int) round($tall))]);
        $large = $crop ? imagescale($crop, $w, $h, IMG_BICUBIC) : false;
        $soft = $crop ? imagescale($crop, $w, $h, IMG_BICUBIC) : false;
        if ($large === false || $soft === false) {
            return null;
        }
        for ($k = 0; $k < 6; $k++) {
            imagefilter($soft, IMG_FILTER_GAUSSIAN_BLUR);
        }
        // A small photo's pixels don't show as squares.
        for ($k = 0; $k < min(3, (int) ($w / $wide / 1.5)); $k++) {
            imagefilter($large, IMG_FILTER_GAUSSIAN_BLUR);
        }

        // How surely each pixel is the topping (0 to 1): its color, inside the outline.
        $sure = [];
        for ($y = 0; $y < $h; $y++) {
            $up = 1 - ($y + 0.5) / $h;
            $half = $isPale ? 0.5 * min(1, (1.06 - $up) ** 0.5 * 1.12) : 0.46 * min(1, 1.12 * max(0, 1.03 - $up) ** 0.85);
            // The foot is round as well: seen from a little above, its middle is the lowest.
            for ($px = 0; $px < $w; $px++) {
                $across = abs(($px + 0.5) / $w - 0.5);
                $inside = min(1, max(0, ($half - $across) / 0.02));
                $curve = 0.07 * (1 - sqrt(max(0, 1 - min(1, $across / 0.5) ** 2)));
                $inside *= min(1, max(0, ($up - $curve) / 0.02));
                $color = Pixels::pixel($soft, $px, $y);
                $light = ((($color >> 16) & 255) + (($color >> 8) & 255) + ($color & 255)) / 3;
                $off = $isPale ? $light - $middle : $middle - $light;
                $sure[$y * $w + $px] = $inside * min(1, max(0, 0.5 + $off / 40));
            }
        }
        // Thin bits joined to it (a reflection at its tip, the cream band under its foot) are opened away.
        $piece = Pixels::largestPiece($this->opened(array_map(fn (float $v) => $v >= 0.35, $sure), $w, $h, (int) round(0.035 * $w)), $w, $h);
        if (count($piece) < 0.25 * $w * $h) {
            return null;
        }
        // Dark creases inside it belong to it: between its left and right edge everything does.
        $edges = [];
        foreach (array_keys($piece) as $p) {
            $row = intdiv($p, $w);
            $edges[$row] = [min($edges[$row][0] ?? $w, $p % $w), max($edges[$row][1] ?? 0, $p % $w)];
        }

        $lefts = array_column($edges, 0);
        $rights = array_column($edges, 1);
        $rows = array_keys($edges);
        $cut = imagecreatetruecolor($w, $h);
        if ($cut === false || ! $lefts || ! $rights || ! $rows) {
            return null;
        }
        imagealphablending($cut, false);
        imagesavealpha($cut, true);
        imagefill($cut, 0, 0, 127 << 24);
        foreach ($edges as $y => [$from, $to]) {
            for ($px = $from; $px <= $to; $px++) {
                $p = $y * $w + $px;
                $share = min($px - $from, $to - $px) > 0.04 * $w ? 1.0 : $sure[$p];
                // Sharpened: away from its softened self.
                [$color, $blur] = [Pixels::pixel($large, $px, $y), Pixels::pixel($soft, $px, $y)];
                $rgb = 0;
                foreach ([16, 8, 0] as $shift) {
                    $value = ($color >> $shift) & 255;
                    $rgb |= (int) max(0, min(255, $value + 0.7 * ($value - (($blur >> $shift) & 255)))) << $shift;
                }
                imagesetpixel($cut, $px, $y, ((int) round(127 * (1 - $share)) << 24) | $rgb);
            }
        }
        // Cropped to what was cut: its width is the topping's.
        [$left, $right] = [min($lefts), max($rights)];
        [$first, $last] = [min($rows), max($rows)];
        $trimmed = imagecrop($cut, ['x' => $left, 'y' => $first, 'width' => $right - $left + 1, 'height' => $last - $first + 1]);
        if ($trimmed === false) {
            return null;
        }
        imagesavealpha($trimmed, true);
        $webp = Pixels::webp($trimmed, 92);

        return $webp === null ? null : ['webp' => $webp, 'size' => ($right - $left + 1) / $w * $wide / $r / $near];
    }

    /**
     * The solid pixels worn down by $steps and built back up: what is thinner than twice that is gone.
     *
     * @param  array<int, bool>  $solid
     * @return array<int, bool>
     */
    private function opened(array $solid, int $w, int $h, int $steps): array
    {
        foreach ([false, true] as $value) {
            for ($step = 0; $step < $steps; $step++) {
                $next = $solid;
                foreach ($solid as $p => $on) {
                    if ($on !== $value) {
                        continue;
                    }
                    $x = $p % $w;
                    // By turns to 4 and to 8 neighbours: corners stay round.
                    foreach ($step % 2 ? Pixels::neighbours($p, $w, $h) : array_filter([$x ? $p - 1 : -1, $x < $w - 1 ? $p + 1 : -1, $p - $w, $p + $w], fn (int $q) => $q >= 0 && $q < $w * $h) as $q) {
                        $next[$q] = $value;
                    }
                }
                $solid = $next;
            }
        }

        return $solid;
    }

    /**
     * How unevenly the rim is colored along one level (0: one color all along), a slow change of light left out: high
     * where toppings take turns, low on a band of cream.
     *
     * @param  FitPixels  $fit
     */
    public function unevenness(GdImage $image, array $fit, float $front): float
    {
        $light = array_map(fn (int $c) => ((($c >> 16) & 255) + (($c >> 8) & 255) + ($c & 255)) / 3, $this->along($image, $fit, $front, 0.9, 41));
        $sum = 0.0;
        foreach ($light as $k => $value) {
            $near = array_slice($light, max(0, $k - 5), 11);
            $sum += abs($value - array_sum($near) / count($near));
        }

        return $sum / max(1, count($light));
    }

    /**
     * The colors along the curve of the top's front edge, moved so its middle is at row $front.
     *
     * @param  FitPixels  $fit
     * @return list<int>
     */
    private function along(GdImage $image, array $fit, float $front, float $reach = 0.96, int $steps = self::STEPS): array
    {
        $size = max(1, (int) round(0.012 * $fit['r']));
        $colors = [];
        for ($k = 0; $k < $steps; $k++) {
            $u = $reach * (2 * $k / ($steps - 1) - 1);
            $x = max(0, min(imagesx($image) - 1, (int) round($fit['x'] + $u * $fit['r'])));
            $y = (int) round($front - $fit['curve'] * (1 - sqrt(1 - $u * $u)));
            $sum = [0, 0, 0];
            $seen = 0;
            for ($dy = -$size; $dy <= $size; $dy++) {
                for ($dx = -$size; $dx <= $size; $dx++) {
                    $color = Pixels::pixel($image, $x + $dx, $y + $dy);
                    if (($color >> 24) < 64) {
                        $seen++;
                        foreach ([16, 8, 0] as $c => $shift) {
                            $sum[$c] += ($color >> $shift) & 255;
                        }
                    }
                }
            }
            $seen = max(1, $seen);
            $colors[] = (intdiv($sum[0], $seen) << 16) | (intdiv($sum[1], $seen) << 8) | intdiv($sum[2], $seen);
        }

        return $colors;
    }

    /**
     * Each point of the strip by its angle round the cake (radians from the front), for toppings $ring from the middle.
     *
     * @param  array<int, float>  $light
     * @return list<array{angle: float, light: float, weight: float}>
     */
    private function angles(array $light, float $ring): array
    {
        $points = [];
        $angle = -1.2;
        $seen = fn (float $a): float => $ring * sin($a) / (1 - $ring * cos($a) / self::CAMERA);
        foreach ($light as $k => $value) {
            $u = 0.96 * (2 * $k / (self::STEPS - 1) - 1);
            $before = $angle;
            while ($angle < 1.2 && $seen($angle) < $u) {
                $angle += 0.004;
            }
            if ($angle > -1.2 && $angle < 1.2) {
                $points[] = ['angle' => $angle, 'light' => $value, 'weight' => $angle - $before];
            }
        }

        return $points;
    }

    /**
     * How well the points repeat $count times round: even (0 to 1), and the angle (degrees) of a pale one's middle.
     *
     * @param  list<array{angle: float, light: float, weight: float}>  $points
     * @return array{even: float, contrast: float, phase: float, middle: float}|null
     */
    private function fold(array $points, int $count): ?array
    {
        $total = array_sum(array_column($points, 'weight'));
        if ($total <= 0) {
            return null;
        }
        $mean = array_sum(array_map(fn (array $p) => $p['weight'] * $p['light'], $points)) / $total;
        $cos = $sin = $variance = 0.0;
        foreach ($points as $p) {
            $off = $p['light'] - $mean;
            $cos += $p['weight'] * $off * cos($count * $p['angle']);
            $sin += $p['weight'] * $off * sin($count * $p['angle']);
            $variance += $p['weight'] * $off * $off;
        }

        return [
            'even' => 2 * ($cos * $cos + $sin * $sin) / $total / max(1e-6, $variance),
            'contrast' => sqrt($variance / $total),
            'phase' => rad2deg(atan2($sin, $cos)) / $count,
            'middle' => $mean,
        ];
    }

    /** @param  FitPixels  $fit */
    private function paleShare(GdImage $image, array $fit, float $front, float $middle, float $ring): float
    {
        $light = array_map(fn (int $c) => ((($c >> 16) & 255) + (($c >> 8) & 255) + ($c & 255)) / 3, $this->along($image, $fit, $front));
        $points = $this->angles($light, $ring);
        $pale = array_sum(array_map(fn (array $p) => $p['light'] > $middle ? $p['weight'] : 0, $points));

        return $pale / max(1e-6, array_sum(array_column($points, 'weight')));
    }

    /**
     * The photo with a clean top: the ring hides most of the real one, but the part seen behind the front toppings
     * gives its colors from the middle outwards, laid round in circles (as a spatula leaves them).
     *
     * @param  FitPixels  $fit
     */
    private function paintTop(GdImage $image, array $fit, float $front, float $inner): ?string
    {
        ['x' => $cx, 'r' => $r, 'curve' => $b] = $fit;
        // What is seen of the top: straight up the middle, past the front toppings, the longest run of one color.
        $column = [];
        for ($y = (int) ($front - 0.25 * $r); $y > max(0, $front - 2 * $b - 0.2 * $r); $y--) {
            $column[$y] = Pixels::pixel($image, (int) $cx, $y);
        }
        $run = $longest = [];
        $last = null;
        foreach ($column as $y => $color) {
            $run = $last !== null && Pixels::distance($color, $last) < 60 ? [...$run, $y] : [$y];
            $last = $color;
            $longest = count($run) > count($longest) ? $run : $longest;
        }
        if (count($longest) < 3) {
            return null;
        }
        $row = $longest[intdiv(count($longest), 2)];
        $seenColors = [];
        for ($y = (int) ($row - 0.1 * $r); $y <= $row + 0.1 * $r; $y++) {
            for ($x = (int) ($cx - 0.4 * $r); $x <= $cx + 0.4 * $r; $x++) {
                $seenColors[] = Pixels::pixel($image, $x, $y) & 0xFFFFFF;
            }
        }
        // Its own color is among the darker of what is seen: a glaze is full of bright reflections.
        usort($seenColors, fn (int $one, int $other) => Pixels::distance($one, 0) <=> Pixels::distance($other, 0));
        $base = $seenColors[(int) (0.2 * count($seenColors))];

        // Its color at each distance from the middle, left and right of it together.
        $rings = [];
        for ($k = 0; $k <= 40; $k++) {
            $out = $k / 40 * max(0.2, $inner);
            $sum = [0, 0, 0];
            $seen = 0;
            foreach ([-1, 1] as $side) {
                for ($dy = -1; $dy <= 1; $dy++) {
                    $color = Pixels::pixel($image, (int) round($cx + $side * $out * $r), $row + $dy);
                    if (Pixels::distance($color, $base) < 160) {
                        $seen++;
                        foreach ([16, 8, 0] as $c => $shift) {
                            $sum[$c] += ($color >> $shift) & 255;
                        }
                    }
                }
            }
            $rings[] = array_map(fn (int $c, int $shift) => $seen ? (0.55 * $sum[$c] / $seen + 0.45 * (($base >> $shift) & 255)) : ($base >> $shift) & 255, [0, 1, 2], [16, 8, 0]);
        }

        $scale = max(1, self::TOP_WIDTH / imagesx($image));
        $clean = imagescale($image, (int) round(imagesx($image) * $scale), (int) round(imagesy($image) * $scale));
        if ($clean === false) {
            return null;
        }
        imagealphablending($clean, false);
        imagesavealpha($clean, true);
        [$cx, $cy, $r, $b] = [$cx * $scale, ($front - $b) * $scale, $r * $scale, $b * $scale];
        for ($y = max(0, (int) ($cy - $b)); $y <= min(imagesy($clean) - 1, $cy + $b); $y++) {
            for ($x = max(0, (int) ($cx - $r)); $x <= min(imagesx($clean) - 1, $cx + $r); $x++) {
                $out = sqrt((($x - $cx) / $r) ** 2 + (($y - $cy) / $b) ** 2);
                if ($out > 1) {
                    continue;
                }
                $at = $out / max(0.2, $inner) * 40;
                $k = (int) $at;
                $rgb = [];
                foreach ([16, 8, 0] as $c => $shift) {
                    $plain = ($base >> $shift) & 255;
                    $rgb[] = $k < 40 ? $rings[$k][$c] + ($rings[$k + 1][$c] - $rings[$k][$c]) * ($at - $k) : $plain;
                }
                imagesetpixel($clean, $x, $y, ((int) $rgb[0] << 16) | ((int) $rgb[1] << 8) | (int) $rgb[2]);
            }
        }

        return Pixels::webp($clean, 90);
    }
}
