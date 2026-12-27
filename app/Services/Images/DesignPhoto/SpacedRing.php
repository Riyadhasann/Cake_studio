<?php

namespace App\Services\Images\DesignPhoto;

use GdImage;

/**
 * Finds a ring of like toppings standing apart from each other on a cake's top (six chocolate kisses on a glaze) in a
 * photo taken from the side, where the top shows between them. ToppingRing reads the ones that touch right round the
 * rim; here each shows by itself, so its place on the top is measured, and together they must lie evenly on a circle.
 *
 * @phpstan-import-type Cake from Silhouette
 * @phpstan-import-type FitPixels from CakeFitter
 *
 * @phpstan-type Blob array{pixels: non-empty-list<int>, box: array{int, int, int, int}, size: float, ring: float, angle: float, toward: float, color: int}
 */
class SpacedRing
{
    /** The camera's distance in radii (as ToppingRing reads it): what is nearer looks larger and further out. */
    private const CAMERA = 5.0;

    /** How far a pixel's tint (red − green, green − blue) or lightness must be from the top's to be a topping's. */
    private const TINT = 16;

    private const LIGHTNESS = 60;

    /** How wide one is, as a share of the cake's radius. */
    private const SIZES = [0.1, 0.5];

    /** How far from their even places they may stand on average, and any one of them (those at the sides are the hardest to place), as shares of the turn from one to the next. */
    private const OFF = 0.14;

    private const OFF_ONE = 0.3;

    /** The share of a ring's places that must show one: with only four seen, none may be missing. */
    private const SEEN = 0.83;

    public function __construct(private ToppingShapes $shapes, private ToppingCutter $cutter) {}

    /**
     * The ring (its picture is the clearest one in front) and the photo with all of them painted out of the top. Null
     * when there is no such ring.
     *
     * @param  float  $scale  read pixels per photo pixel
     * @param  Cake  $cake
     * @param  FitPixels  $fit
     * @return array{toppings: list<array{webp: string, count: int, ring: float, size: float, angle: float, kind: string, color: string}>, top: ?string}|null
     */
    public function find(GdImage $photo, GdImage $small, float $scale, array $cake, array $fit): ?array
    {
        if ($fit['curve'] < 0.08 * $fit['r']) {
            return null; // seen level with the top: places on it can't be told
        }
        $blobs = $this->blobs($small, $cake, $fit);
        $ring = count($blobs) >= 4 ? $this->ring($blobs) : null;
        if (! $ring) {
            return null;
        }

        // The one nearest the front hides nothing of itself, and shows its front.
        usort($blobs, fn (array $one, array $other) => $other['toward'] <=> $one['toward']);
        $front = $blobs[0];
        $width = $cake['width'];
        $webp = $this->cutter->cut($photo, $scale, array_fill_keys($front['pixels'], true), $width, $front['box']);
        if ($webp === null) {
            return null;
        }

        // Painted out with a little round them: their soft edges and the shade at their foot.
        $gone = $this->grown(array_fill_keys(array_merge(...array_column($blobs, 'pixels')), true), $width, $cake['height'], max(3, (int) round(0.025 * $fit['r'])));

        return [
            'toppings' => [[
                'webp' => $webp,
                ...$ring,
                'size' => round(Pixels::median(array_column($blobs, 'size')), 3),
                'kind' => 'cutout',
                'color' => $this->shapes->hex($front['color']),
            ]],
            'top' => $this->paintTop($photo, $scale, $gone, $width, $fit),
        ];
    }

    /**
     * What stands on the top by itself, each about as large and of the same color as most.
     *
     * @param  Cake  $cake
     * @param  FitPixels  $fit
     * @return list<Blob>
     */
    private function blobs(GdImage $small, array $cake, array $fit): array
    {
        ['width' => $width, 'height' => $height, 'mask' => $mask] = $cake;
        ['x' => $cx, 'r' => $r, 'center' => $cy, 'curve' => $b] = $fit;

        // The top's own color, from its middle: a ring stands further out.
        $middle = [[], [], []];
        for ($y = (int) ($cy - 0.5 * $b); $y <= $cy + 0.5 * $b; $y++) {
            for ($x = (int) ($cx - 0.5 * $r); $x <= $cx + 0.5 * $r; $x++) {
                $color = Pixels::pixel($small, $x, $y);
                foreach ([16, 8, 0] as $c => $shift) {
                    $middle[$c][] = ($color >> $shift) & 255;
                }
            }
        }
        if (! $middle[0]) {
            return [];
        }
        $top = Pixels::medianColor($middle);

        // Of another color than the top, on it or rising above its back edge.
        $other = [];
        foreach (array_keys($mask) as $p) {
            $u = ($p % $width - $cx) / $r;
            $y = intdiv($p, $width);
            if (abs($u) < 0.99 && $y <= $cy + 0.97 * $b * sqrt(1 - $u * $u) && $this->differs(Pixels::pixel($small, $p % $width, $y), $top)) {
                $other[$p] = true;
            }
        }
        // Creases closed (only just: lines piped side by side must not run together), then those lines and the shine
        // along the top's edge worn away.
        $close = max(1, (int) round(0.004 * $r));
        $other = $this->grown($other, $width, $height, $close);
        $other = $this->worn($other, $width, $height, $close);
        $wear = max(2, (int) round(0.03 * $r));
        $whole = $other;
        $other = $this->grown($this->worn($other, $width, $height, $wear), $width, $height, $wear);

        $blobs = [];
        foreach ($this->pieces($other, $width, $height) as $pixels) {
            $xs = array_map(fn (int $p) => $p % $width, $pixels);
            $ys = array_map(fn (int $p) => intdiv($p, $width), $pixels);
            $box = [min($xs), max($xs), min($ys), max($ys)];
            [$wide, $tall] = [$box[1] - $box[0] + 1, $box[3] - $box[2] + 1];
            if ($wide < self::SIZES[0] * $r || $wide > self::SIZES[1] * $r || $tall > 1.7 * $wide || $tall < 0.45 * $wide || count($pixels) < 0.4 * $wide * $tall) {
                continue;
            }
            $place = $this->place($box, $fit);
            $pixels = $this->outlined($pixels, $box, $whole, $width, $b / $r);
            $box[2] = intdiv(min($pixels), $width);
            $channels = [[], [], []];
            foreach ($pixels as $p) {
                $color = Pixels::pixel($small, $p % $width, intdiv($p, $width));
                foreach ([16, 8, 0] as $c => $shift) {
                    $channels[$c][] = ($color >> $shift) & 255;
                }
            }
            $blobs[] = ['pixels' => $pixels, 'box' => $box, 'color' => Pixels::medianColor($channels), ...$place];
        }
        if (! $blobs) {
            return [];
        }
        $size = Pixels::median(array_column($blobs, 'size'));
        $color = Pixels::medianColor(array_map(fn (int $shift) => array_map(fn (array $blob) => ($blob['color'] >> $shift) & 255, $blobs), [16, 8, 0]));

        return array_values(array_filter($blobs, fn (array $blob) => abs($blob['size'] / $size - 1) < 0.35 && Pixels::distance($blob['color'], $color) < 90));
    }

    /**
     * One's pixels as its whole outline: the pointed tip that was worn away with the lines given back, its creases
     * filled, and its foot rounded (the ends of lines running into it left out).
     *
     * @param  non-empty-list<int>  $pixels
     * @param  array{int, int, int, int}  $box
     * @param  array<int, bool>  $whole  everything of another color than the top, before thin parts were worn away
     * @param  float  $flat  how flat a circle on the top looks
     * @return non-empty-list<int>
     */
    private function outlined(array $pixels, array $box, array $whole, int $width, float $flat): array
    {
        [$left, $right, $top, $bottom] = $box;
        $half = ($right - $left + 1) / 2;
        $middle = ($left + $right) / 2;
        $rows = [];
        foreach ($pixels as $p) {
            $y = intdiv($p, $width);
            $rows[$y] = [min($rows[$y][0] ?? $width, $p % $width), max($rows[$y][1] ?? 0, $p % $width)];
        }
        // Up from its shoulders, each row no wider than the one below it.
        $shoulders = (int) round($top + 0.35 * ($bottom - $top));
        [$from, $to] = $rows[$shoulders] ?? $rows[$top];
        for ($y = $shoulders - 1; $y >= $top - 0.8 * $half; $y--) {
            $row = array_filter(range($from, $to), fn (int $x) => isset($whole[$y * $width + $x]));
            if (! $row) {
                break;
            }
            $rows[$y] = [$from, $to] = [min($row), max($row)];
        }
        $foot = $bottom - $half * $flat;
        $all = [];
        foreach ($rows as $y => [$from, $to]) {
            $reach = $y > $foot ? $half * sqrt(max(0, 1 - (($y - $foot) / ($half * $flat)) ** 2)) : $half;
            for ($x = (int) ceil(max($from, $middle - $reach)); $x <= min($to, $middle + $reach); $x++) {
                $all[] = $y * $width + $x;
            }
        }

        return $all ?: $pixels;
    }

    /**
     * The photo with the toppings gone from its top, each spot taking the colors beside them at the same distance from
     * the top's middle: lines piped round the top go on as circles. What stood up above the top's back edge is clear.
     *
     * @param  array<int, bool>  $gone  pixels of the read photo
     * @param  FitPixels  $fit
     */
    private function paintTop(GdImage $photo, float $scale, array $gone, int $width, array $fit): ?string
    {
        $clean = imagecreatetruecolor(imagesx($photo), imagesy($photo));
        if ($clean === false) {
            return null;
        }
        imagealphablending($clean, false);
        imagesavealpha($clean, true);
        imagecopy($clean, $photo, 0, 0, 0, 0, imagesx($photo), imagesy($photo));

        $size = (int) ceil(1 / $scale);
        $step = 3 / $fit['r'];
        foreach (array_keys($gone) as $p) {
            [$px, $py] = [$p % $width, intdiv($p, $width)];
            [$x, $z] = $this->onTop($px + 0.5, $py + 0.5, $fit);
            $ends = [];
            // Its middle decides for the whole pixel; the outermost ring is read a little further in.
            if (hypot($x, $z) <= 1.0) {
                foreach ([-1, 1] as $way) {
                    for ($by = $step; $by < M_PI; $by += $step) {
                        [$sx, $sy] = $this->onPhoto(...$this->turned($x, $z, $way * $by, 0.98), fit: $fit);
                        if (! isset($gone[(int) $sy * $width + (int) $sx])) {
                            $ends[] = $way * ($by + $step / 3);
                            break;
                        }
                    }
                }
            }
            for ($y = (int) ($py / $scale); $y < (int) ($py / $scale) + $size; $y++) {
                for ($at = (int) ($px / $scale); $at < (int) ($px / $scale) + $size; $at++) {
                    if (count($ends) < 2) {
                        // Above the top's edge nothing is left; the side below its front keeps its photo.
                        if ($py < $fit['center'] + 0.5 * $fit['curve']) {
                            imagesetpixel($clean, $at, $y, 127 << 24);
                        }

                        continue;
                    }
                    [$x, $z] = $this->onTop(($at + 0.5) * $scale, ($y + 0.5) * $scale, $fit);
                    $colors = [];
                    foreach ($ends as $turn) {
                        [$sx, $sy] = $this->onPhoto(...$this->turned($x, $z, $turn, 0.98), fit: $fit);
                        $colors[] = Pixels::pixel($photo, (int) ($sx / $scale), (int) ($sy / $scale));
                    }
                    $share = abs($ends[0]) / (abs($ends[0]) + abs($ends[1])); // the nearer end counts more
                    $rgb = 0;
                    foreach ([16, 8, 0] as $shift) {
                        $rgb |= (int) round((($colors[0] >> $shift) & 255) * (1 - $share) + (($colors[1] >> $shift) & 255) * $share) << $shift;
                    }
                    imagesetpixel($clean, $at, $y, $rgb);
                }
            }
        }

        return Pixels::webp($clean, 90);
    }

    /**
     * A point on the top turned round its middle, kept within most of the radius.
     *
     * @return array{float, float}
     */
    private function turned(float $x, float $z, float $by, float $most): array
    {
        $in = min(1, $most / max(1e-6, hypot($x, $z)));

        return [$in * ($x * cos($by) - $z * sin($by)), $in * ($x * sin($by) + $z * cos($by))];
    }

    /**
     * A pixel of the read photo as a point on the top seen from above, in radii (z towards the camera), read back
     * through the camera's perspective: the middle of the top shows above the middle of its ellipse.
     *
     * @param  FitPixels  $fit
     * @return array{float, float}
     */
    private function onTop(float $x, float $y, array $fit): array
    {
        $far = self::CAMERA;
        [$front, $back] = [1 / (1 - 1 / $far), 1 / (1 + 1 / $far)];
        $v = ($y - $fit['center']) / $fit['curve'] * ($front + $back) / 2 + ($front - $back) / 2;
        $z = $v / (1 + $v / $far);

        return [($x - $fit['x']) / $fit['r'] * $this->nearness($z), $z];
    }

    /**
     * The other way: a point on the top as a pixel of the read photo.
     *
     * @param  FitPixels  $fit
     * @return array{float, float}
     */
    private function onPhoto(float $x, float $z, array $fit): array
    {
        $far = self::CAMERA;
        [$front, $back] = [1 / (1 - 1 / $far), 1 / (1 + 1 / $far)];
        $v = ($z / (1 - $z / $far) - ($front - $back) / 2) / (($front + $back) / 2);

        return [$fit['x'] + $x / $this->nearness($z) * $fit['r'], $fit['center'] + $v * $fit['curve']];
    }

    /** How large something z towards the camera is, for its size in the photo in radii of the top's ellipse. */
    private function nearness(float $z): float
    {
        return (1 - $z / self::CAMERA) / sqrt(1 - 1 / self::CAMERA ** 2);
    }

    /**
     * Where one stands on the top seen from above, and its width in radii: its round foot's middle.
     *
     * @param  array{int, int, int, int}  $box
     * @param  FitPixels  $fit
     * @return array{size: float, ring: float, angle: float, toward: float}
     */
    private function place(array $box, array $fit): array
    {
        [$left, $right, , $bottom] = $box;
        $wide = $right - $left + 1;
        [$x, $z] = $this->onTop(($left + $right + 1) / 2, $bottom + 1 - $wide / 2 * $fit['curve'] / $fit['r'], $fit);

        return ['size' => $wide / $fit['r'] * $this->nearness($z), 'ring' => hypot($x, $z), 'angle' => rad2deg(atan2($x, $z)), 'toward' => $z];
    }

    /**
     * How many there are evenly round, how far out, and the angle of the first; null when they don't lie on a circle
     * or not evenly.
     *
     * @param  non-empty-list<Blob>  $blobs
     * @return array{count: int, ring: float, angle: float}|null
     */
    private function ring(array $blobs): ?array
    {
        $out = Pixels::median(array_column($blobs, 'ring'));
        foreach ($blobs as $blob) {
            if ($out < 0.35 || abs($blob['ring'] - $out) > 0.2) {
                return null;
            }
        }

        // The number of places that suits them best: with one hidden or missed there is a place more than are seen.
        $best = null;
        $least = self::OFF;
        for ($count = count($blobs); $count <= count($blobs) / self::SEEN; $count++) {
            $turn = 360 / $count;
            $cos = $sin = 0.0;
            foreach ($blobs as $blob) {
                $cos += cos(deg2rad($blob['angle'] * $count));
                $sin += sin(deg2rad($blob['angle'] * $count));
            }
            $first = rad2deg(atan2($sin, $cos)) / $count;
            $places = [];
            $off = 0.0;
            foreach ($blobs as $blob) {
                $at = ($blob['angle'] - $first) / $turn;
                $off += abs($at - round($at)) / count($blobs);
                if (abs($at - round($at)) <= self::OFF_ONE) {
                    $places[((int) round($at) + 2 * $count) % $count] = true;
                }
            }
            if (count($places) === count($blobs) && $off <= $least) {
                $least = $off;
                $best = ['count' => $count, 'ring' => round(min(0.95, $out), 3), 'angle' => round(fmod($first + 360, $turn), 1)];
            }
        }

        return $best;
    }

    private function differs(int $color, int $top): bool
    {
        [$r, $g, $b] = [($color >> 16) & 255, ($color >> 8) & 255, $color & 255];
        [$tr, $tg, $tb] = [($top >> 16) & 255, ($top >> 8) & 255, $top & 255];

        return abs(($r - $g) - ($tr - $tg)) + abs(($g - $b) - ($tg - $tb)) > self::TINT || abs($r + $g + $b - $tr - $tg - $tb) / 3 > self::LIGHTNESS;
    }

    /**
     * @param  array<int, bool>  $pixels
     * @return list<non-empty-list<int>> its connected pieces
     */
    private function pieces(array $pixels, int $width, int $height): array
    {
        $pieces = [];
        $seen = [];
        foreach (array_keys($pixels) as $start) {
            if (isset($seen[$start])) {
                continue;
            }
            $seen[$start] = true;
            $piece = [$start];
            for ($i = 0; $i < count($piece); $i++) {
                foreach (Pixels::neighbours($piece[$i], $width, $height) as $q) {
                    if (isset($pixels[$q]) && ! isset($seen[$q])) {
                        $seen[$q] = true;
                        $piece[] = $q;
                    }
                }
            }
            $pieces[] = $piece;
        }

        return $pieces;
    }

    /**
     * @param  array<int, bool>  $pixels
     * @return array<int, bool>
     */
    private function grown(array $pixels, int $width, int $height, int $steps): array
    {
        $edge = array_keys($pixels);
        for ($step = 0; $step < $steps; $step++) {
            $next = [];
            foreach ($edge as $p) {
                foreach (Pixels::neighbours($p, $width, $height) as $q) {
                    if (! isset($pixels[$q])) {
                        $pixels[$q] = true;
                        $next[] = $q;
                    }
                }
            }
            $edge = $next;
        }

        return $pixels;
    }

    /**
     * @param  array<int, bool>  $pixels
     * @return array<int, bool>
     */
    private function worn(array $pixels, int $width, int $height, int $steps): array
    {
        for ($step = 0; $step < $steps; $step++) {
            $pixels = array_filter($pixels, function (bool $_, int $p) use ($pixels, $width, $height) {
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
}
