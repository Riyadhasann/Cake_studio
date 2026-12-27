<?php

namespace App\Services\Images;

use App\Models\CakeDesign;
use App\Services\Images\DesignPhoto\CakeCutter;
use App\Services\Images\DesignPhoto\CakeFitter;
use App\Services\Images\DesignPhoto\Pixels;
use App\Services\Images\DesignPhoto\SceneOutline;
use App\Services\Images\DesignPhoto\Silhouette;
use App\Services\Images\DesignPhoto\SpacedRing;
use App\Services\Images\DesignPhoto\TopPainter;
use App\Services\Images\DesignPhoto\ToppingCutter;
use App\Services\Images\DesignPhoto\ToppingFinder;
use App\Services\Images\DesignPhoto\ToppingRing;
use App\Services\Images\DesignPhoto\ToppingShapes;
use App\Services\PublicUploads;
use GdImage;

/**
 * Reads a cake design photo (a cake on a stand or a table, on a plain background or in a real place) the way the bundled designs
 * were fitted by hand, so an uploaded design turns in 3D like them: where the cake sits (CakeDesign::$fit) and the
 * toppings standing up from its top, cut out of the photo (CakeDesign::$toppings). It also finds the cake's round top
 * in a photo taken straight down onto it (CakeDesign::$top_fit), and tells what each topping is (ToppingShapes) so the 3D
 * cake can model it; with a top photo the toppings are read off it instead (every one shows from above).
 *
 * It only runs the steps and stores the result; each step is its own class in DesignPhoto/.
 *
 * @phpstan-import-type Cake from Silhouette
 * @phpstan-import-type FitPixels from CakeFitter
 */
class DesignPhotoReader
{
    /** Photos are read at most this wide or tall (the shares come out the same); toppings are cut from the original. */
    private const READ_SIZE = 640;

    /** Larger photos are not read: decoding them could exhaust PHP's memory. */
    private const MAX_PIXELS = 4096 * 4096;

    /** Top photos are read this small for their toppings: they are large and few. */
    private const TOP_READ_SIZE = 360;

    /** Photos are cut by hand at up to this size: sharp enough for the 3D cake, and light on memory. */
    private const TRACE_SIZE = 1400;

    /** The whole cake is cut out at up to this size. */
    private const FRONT_SIZE = 1600;

    /** @var array{photo: string, found: array{cake: Cake, fit: array{shares: array<string, float>, pixels: FitPixels}, plain: bool}|null}|null */
    private ?array $last = null;

    public function __construct(
        private PublicUploads $uploads,
        private Silhouette $silhouette,
        private CakeFitter $fitter,
        private SceneOutline $scene,
        private ToppingFinder $toppings,
        private TopPainter $painter,
        private ToppingCutter $cutter,
        private ToppingShapes $shapes,
        private ToppingRing $ring,
        private SpacedRing $spaced,
        private CakeCutter $cake,
    ) {}

    /**
     * Fits the design to its cover photo and replaces its toppings with the ones cut out of it (or, with a top photo
     * that shows toppings, with those). Returns false (and changes nothing) when the photo can't be read.
     */
    public function fitDesign(CakeDesign $design): bool
    {
        $this->measureFrames($design, again: true);
        if (! $this->fitCover($design)) {
            return false;
        }
        if ($design->top_photo) {
            $this->fitTop($design);
        }

        return true;
    }

    /**
     * Measures where the cake sits in each side photo (CakeDesignFrame::$fit), so the 3D cake reads every photo of a
     * turn where its cake is, not where the cover's is. Without again only photos not measured yet are read.
     */
    public function measureFrames(CakeDesign $design, bool $again = false): void
    {
        // The cover last: where its cake is, is needed again right after (located()).
        foreach ($design->frames()->get()->reverse() as $frame) {
            if (! $again && $frame->fit !== null) {
                continue;
            }
            $file = $this->uploads->file($frame->image);
            $frame->update(['fit' => $file ? $this->readFit($file) : null]);
        }
    }

    /**
     * Where the cake sits in a side photo (CakeDesign::DEFAULT_FIT keys), without cutting out its toppings, or null
     * when the photo can't be read.
     *
     * @return array<string, float>|null
     */
    public function readFit(string $file): ?array
    {
        $photo = $this->open($file, self::READ_SIZE);
        $found = $photo ? $this->located($file, $photo) : null;

        return $found ? $found['fit']['shares'] : null;
    }

    /**
     * locate(), remembered for the photo read last: measuring a design reads its cover several times over, and finding a
     * cake in a real room takes seconds.
     *
     * @return array{cake: Cake, fit: array{shares: array<string, float>, pixels: FitPixels}, plain: bool}|null
     */
    private function located(string $file, GdImage $small): ?array
    {
        $photo = (string) md5_file($file);
        if ($this->last === null || $this->last['photo'] !== $photo) {
            $this->last = null;
            $this->last = ['photo' => $photo, 'found' => $this->locate($small)];
        }

        return $this->last['found'];
    }

    /**
     * The cake in a photo and where it sits: told from a plain background, or found in the place it was photographed.
     *
     * @return array{cake: Cake, fit: array{shares: array<string, float>, pixels: FitPixels}, plain: bool}|null
     */
    private function locate(GdImage $photo): ?array
    {
        $cake = $this->silhouette->find($photo);
        $fit = $cake ? $this->fitter->fit($photo, $cake) : null;
        if ($cake && $fit) {
            return ['cake' => $cake, 'fit' => $fit, 'plain' => true];
        }
        $drum = $cake ? null : $this->scene->find($photo);

        return $drum ? ['cake' => $this->scene->mask($photo, $drum), 'fit' => $this->scene->fit($photo, $drum), 'plain' => false] : null;
    }

    /**
     * Replaces the design's toppings with the ones on its top photo, where the top fit says the cake's top is. Keeps
     * the toppings it has when the photo shows none. Returns how many were found.
     */
    public function fitTop(CakeDesign $design): int
    {
        $file = $this->uploads->file($design->top_photo);
        $found = $file ? $this->readTopToppings($file, $design->topFitOrDefault()) : [];
        if (! $found) {
            return 0;
        }

        $old = array_column($design->toppingList(), 'image');
        $design->update(['toppings' => $found]);
        array_walk($old, fn (?string $image) => $this->uploads->delete($image));

        return count($found);
    }

    /**
     * One topping cut out of the cover photo along an outline drawn by hand, placed like the ones found, with the
     * photo (or top, the one already painted) with it painted out of the top. Null when nothing can be cut.
     *
     * @param  list<array{0: float, 1: float}>  $points  the outline, as shares of the photo
     * @param  array<string, float>  $fit  CakeDesign::DEFAULT_FIT
     * @return array{webp: string, count: int, ring: float, size: float, angle: float, kind: string, color: string, top: ?string}|null
     */
    public function cutOut(string $file, ?string $top, array $points, array $fit): ?array
    {
        $photo = $this->open($file, self::TRACE_SIZE);
        if (! $photo) {
            return null;
        }
        [$width, $height] = [imagesx($photo), imagesy($photo)];

        $shape = imagecreatetruecolor($width, $height);
        if ($shape === false) {
            return null;
        }
        $corners = [];
        foreach ($points as [$x, $y]) {
            array_push($corners, (int) round($x * ($width - 1)), (int) round($y * ($height - 1)));
        }
        imagefilledpolygon($shape, $corners, 0xFFFFFF);
        $pixels = [];
        for ($p = 0; $p < $width * $height; $p++) {
            // Inside the outline, and not the clear background of a cut-out photo.
            if (imagecolorat($shape, $p % $width, intdiv($p, $width)) && (Pixels::pixel($photo, $p % $width, intdiv($p, $width)) >> 24) < 100) {
                $pixels[] = $p;
            }
        }
        if (! $pixels || count($pixels) < 0.0002 * $width * $height) {
            return null;
        }

        $xs = array_map(fn (int $p) => $p % $width, $pixels);
        $ys = array_map(fn (int $p) => intdiv($p, $width), $pixels);
        $set = array_fill_keys($pixels, true);
        $webp = $this->cutter->cut($photo, 1, $set, $width, [min($xs), max($xs), min($ys), max($ys)]);
        $cutout = $webp !== null ? @imagecreatefromstring($webp) : false;
        if ($webp === null || $cutout === false) {
            return null;
        }

        $onPhoto = [
            'x' => $fit['x'] * $width, 'r' => max(1, $fit['r'] * $width),
            'center' => ($fit['top'] - $fit['top_curve']) * $height, 'curve' => max(1, $fit['top_curve'] * $height),
        ];
        $place = $this->toppings->place($pixels, $width, $onPhoto);
        $under = $top ? $this->open($top, self::TRACE_SIZE) : null;
        $under ??= $photo;

        return [
            'webp' => $webp,
            ...$place,
            'kind' => 'cutout',
            'color' => $this->shapes->describe($cutout, $place['size'])['color'],
            'top' => $this->painter->paint($under, $width / imagesx($under), $set, $width, $onPhoto),
        ];
    }

    /**
     * The toppings on a photo taken straight down onto a cake (see ToppingShapes::findOnTop()).
     *
     * @param  array<string, float>  $fit  CakeDesign::DEFAULT_TOP_FIT
     * @return list<array{count: int, ring: float, size: float, angle: float, kind: string, color: string}>
     */
    public function readTopToppings(string $file, array $fit): array
    {
        $photo = $this->open($file, self::TOP_READ_SIZE);

        return $photo ? $this->shapes->findOnTop($photo, [
            'x' => $fit['x'] ?? 0.5, 'y' => $fit['y'] ?? 0.5, 'r' => $fit['r'] ?? 0.45, 'turn' => $fit['turn'] ?? 0.0, 'oval' => $fit['oval'] ?? 1.0,
        ]) : [];
    }

    /** The photo scaled to at most size pixels wide or tall, or null when it can't be read. */
    private function open(string $file, int $size): ?GdImage
    {
        $info = @getimagesize($file);
        if ($info === false || $info[0] * $info[1] > self::MAX_PIXELS) {
            return null;
        }
        $photo = @imagecreatefromstring((string) file_get_contents($file));
        if ($photo === false) {
            return null;
        }
        imagepalettetotruecolor($photo);
        $scale = min(1, $size / max(imagesx($photo), imagesy($photo)));
        $small = $scale < 1 ? imagescale($photo, max(1, (int) round(imagesx($photo) * $scale)), max(1, (int) round(imagesy($photo) * $scale))) : $photo;

        return $small === false ? null : $small;
    }

    private function fitCover(CakeDesign $design): bool
    {
        $cover = $this->uploads->file($design->frames()->first()?->image);
        $reading = $cover ? $this->read($cover) : null;

        if (! $reading) {
            return false;
        }

        $old = [...array_column($design->toppingList(), 'image'), $design->top_image, $design->front_image];
        $front = $this->cutFront($cover);
        $design->update([
            'fit' => $reading['fit'],
            'toppings' => array_map(fn (array $topping) => [
                'image' => isset($topping['webp']) ? $this->uploads->storeContents($topping['webp'], 'cake-designs', 'webp') : null,
                ...array_diff_key($topping, ['webp' => true]),
            ], $reading['toppings']),
            'front_image' => $front !== null ? $this->uploads->storeContents($front, 'cake-designs', 'webp') : null,
            'top_image' => $reading['top'] !== null ? $this->uploads->storeContents($reading['top'], 'cake-designs', 'webp') : null,
        ]);
        array_walk($old, fn (?string $image) => $this->uploads->delete($image));

        return true;
    }

    /** Cuts the whole cake out of the design's cover photo again (CakeDesign::$front_image), leaving the rest as it is. */
    public function fitFront(CakeDesign $design): bool
    {
        $cover = $this->uploads->file($design->frames()->first()?->image);
        $front = $cover ? $this->cutFront($cover) : null;
        $old = $design->front_image;
        $design->update(['front_image' => $front !== null ? $this->uploads->storeContents($front, 'cake-designs', 'webp') : null]);
        $this->uploads->delete($old);

        return $front !== null;
    }

    /** The whole cake cut out of a side photo (WebP contents), or null when it can't be read. */
    public function cutFront(string $file): ?string
    {
        $small = $this->open($file, self::READ_SIZE);
        $found = $small ? $this->located($file, $small) : null;
        if (! $found) {
            return null;
        }
        // Opened only now: finding the cake needs the memory.
        $photo = $this->open($file, self::FRONT_SIZE);
        if (! $photo) {
            return null;
        }
        ['shares' => $shares, 'pixels' => $pixels] = $found['fit'];
        $height = imagesy($small);

        return $this->cake->cut($photo, $small, $found['cake'], $pixels, $shares['bottom'] * $height, $shares['bottom_curve'] * $height, $found['plain']);
    }

    /**
     * Where the cake's round top sits in a photo taken straight down onto it (see CakeDesign::DEFAULT_TOP_FIT, without
     * turn): the circle inside the largest thing standing out from the background. Null when it can't be read.
     *
     * @return array{x: float, y: float, r: float}|null
     */
    public function readTop(string $file): ?array
    {
        $info = @getimagesize($file);
        if ($info === false || $info[0] * $info[1] > self::MAX_PIXELS) {
            return null;
        }

        $photo = @imagecreatefromstring((string) file_get_contents($file));
        if ($photo === false) {
            return null;
        }
        imagepalettetotruecolor($photo);

        $scale = min(1, self::READ_SIZE / max(imagesx($photo), imagesy($photo)));
        $small = $scale < 1 ? imagescale($photo, max(1, (int) round(imagesx($photo) * $scale)), max(1, (int) round(imagesy($photo) * $scale))) : $photo;
        $cake = $small === false ? null : $this->silhouette->find($small);
        if (! $cake) {
            return null;
        }

        // The silhouette's box: rows with something in them (find() never returns an empty piece, but check anyway).
        [$left, $right, $top, $bottom] = [PHP_INT_MAX, -1, PHP_INT_MAX, -1];
        foreach ($cake['left'] as $y => $x) {
            if ($x >= 0) {
                [$left, $right] = [min($left, $x), max($right, $cake['right'][$y])];
                [$top, $bottom] = [min($top, $y), max($bottom, $y)];
            }
        }
        if ($right < 0) {
            return null;
        }

        return [
            'x' => round(($left + $right + 1) / 2 / $cake['width'], 4),
            'y' => round(($top + $bottom + 1) / 2 / $cake['height'], 4),
            'r' => round(min($right - $left + 1, $bottom - $top + 1) / 2 / $cake['width'], 4),
        ];
    }

    /**
     * The fit, the topping cut-outs (WebP contents, placed as CakeDesign::toppingList() places them) and the photo
     * with them painted out of the top (WebP contents, null without toppings), or null when the photo can't be read
     * (not an image, too large, or no cake standing out from its background).
     *
     * @return array{fit: array<string, float>, toppings: list<array{webp?: string, count: int, ring: float, size: float, angle: float, kind: string, color: string}>, top: ?string}|null
     */
    public function read(string $file): ?array
    {
        $info = @getimagesize($file);
        if ($info === false || $info[0] * $info[1] > self::MAX_PIXELS || ! function_exists('imagewebp')) {
            return null;
        }

        $photo = @imagecreatefromstring((string) file_get_contents($file));
        if ($photo === false) {
            return null;
        }
        imagepalettetotruecolor($photo);

        $scale = min(1, self::READ_SIZE / max(imagesx($photo), imagesy($photo)));
        $small = $scale < 1 ? imagescale($photo, max(1, (int) round(imagesx($photo) * $scale)), max(1, (int) round(imagesy($photo) * $scale))) : $photo;
        if ($small === false) {
            return null;
        }
        $scale = imagesx($small) / imagesx($photo);

        $found = $this->located($file, $small);
        if (! $found) {
            return null;
        }
        ['cake' => $cake, 'fit' => $fit] = $found;

        // Toppings right round the rim are modelled as a ring: they touch, so they can't be cut out one by one.
        $ring = $this->ring->find($small, $fit['pixels'], $fit['pixels']['center'] + $fit['pixels']['curve'], $photo);
        if ($ring) {
            return ['fit' => $fit['shares'], ...$ring];
        }
        // Like toppings standing apart but evenly round are a ring as well: every side of the cake then has them.
        $ring = $this->spaced->find($photo, $small, $scale, $cake, $fit['pixels']);
        if ($ring) {
            return ['fit' => $fit['shares'], ...$ring];
        }

        ['toppings' => $toppings, 'pixels' => $pixels, 'apart' => $apart] = $this->toppings->find($photo, $small, $scale, $cake, $fit['pixels']);
        foreach ($toppings as $i => $topping) {
            $cutout = @imagecreatefromstring($topping['webp']);
            $toppings[$i] += $cutout ? $this->shapes->describe($cutout, $topping['size']) : ['kind' => 'cutout', 'color' => '#ffffff'];
        }

        return [
            'fit' => $fit['shares'],
            'toppings' => $toppings,
            'top' => $pixels ? $this->painter->paint($photo, $scale, $pixels, $cake['width'], $fit['pixels'], $apart ? $cake['mask'] : null) : null,
        ];
    }
}
