<?php

namespace App\Services\Images;

use App\Models\CakeDesign;
use App\Services\Images\DesignPhoto\CakeFitter;
use App\Services\Images\DesignPhoto\Silhouette;
use App\Services\Images\DesignPhoto\TopPainter;
use App\Services\Images\DesignPhoto\ToppingFinder;
use App\Services\Images\DesignPhoto\ToppingShapes;
use App\Services\PublicUploads;
use GdImage;

/**
 * Reads a cake design photo (a cake on a stand, on a transparent or plain background) the way the bundled designs
 * were fitted by hand, so an uploaded design turns in 3D like them: where the cake sits (CakeDesign::$fit) and the
 * toppings standing up from its top, cut out of the photo (CakeDesign::$toppings). It also finds the cake's round top
 * in a photo taken straight down onto it (CakeDesign::$top_fit), and tells what each topping is (ToppingShapes) so the 3D
 * cake can model it; with a top photo the toppings are read off it instead (every one shows from above).
 *
 * It only runs the steps and stores the result; each step is its own class in DesignPhoto/.
 */
class DesignPhotoReader
{
    /** Photos are read at most this wide or tall (the shares come out the same); toppings are cut from the original. */
    private const READ_SIZE = 640;

    /** Larger photos are not read: decoding them could exhaust PHP's memory. */
    private const MAX_PIXELS = 4096 * 4096;

    /** Top photos are read this small for their toppings: they are large and few. */
    private const TOP_READ_SIZE = 360;

    public function __construct(
        private PublicUploads $uploads,
        private Silhouette $silhouette,
        private CakeFitter $fitter,
        private ToppingFinder $toppings,
        private TopPainter $painter,
        private ToppingShapes $shapes,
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
        foreach ($design->frames()->get() as $frame) {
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
        $cake = $photo ? $this->silhouette->find($photo) : null;
        $fit = $cake ? $this->fitter->fit($photo, $cake) : null;

        return $fit ? $fit['shares'] : null;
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

        $old = [...array_column($design->toppingList(), 'image'), $design->top_image];
        $design->update([
            'fit' => $reading['fit'],
            'toppings' => array_map(fn (array $topping) => [
                'image' => $this->uploads->storeContents($topping['webp'], 'cake-designs', 'webp'),
                ...array_diff_key($topping, ['webp' => true]),
            ], $reading['toppings']),
            'top_image' => $reading['top'] !== null ? $this->uploads->storeContents($reading['top'], 'cake-designs', 'webp') : null,
        ]);
        array_walk($old, fn (?string $image) => $this->uploads->delete($image));

        return true;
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
     * @return array{fit: array<string, float>, toppings: list<array{webp: string, count: int, ring: float, size: float, angle: float, kind: string, color: string}>, top: ?string}|null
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

        $cake = $this->silhouette->find($small);
        $fit = $cake ? $this->fitter->fit($small, $cake) : null;

        if (! $cake || ! $fit) {
            return null;
        }

        ['toppings' => $toppings, 'pixels' => $pixels] = $this->toppings->find($photo, $small, $scale, $cake, $fit['pixels']);
        foreach ($toppings as $i => $topping) {
            $cutout = @imagecreatefromstring($topping['webp']);
            $toppings[$i] += $cutout ? $this->shapes->describe($cutout, $topping['size']) : ['kind' => 'cutout', 'color' => '#ffffff'];
        }

        return [
            'fit' => $fit['shares'],
            'toppings' => $toppings,
            'top' => $pixels ? $this->painter->paint($photo, $scale, $pixels, $cake['width'], $fit['pixels']) : null,
        ];
    }
}
