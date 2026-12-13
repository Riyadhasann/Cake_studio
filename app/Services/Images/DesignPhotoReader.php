<?php

namespace App\Services\Images;

use App\Models\CakeDesign;
use App\Services\Images\DesignPhoto\CakeFitter;
use App\Services\Images\DesignPhoto\Silhouette;
use App\Services\Images\DesignPhoto\TopPainter;
use App\Services\Images\DesignPhoto\ToppingFinder;
use App\Services\PublicUploads;

/**
 * Reads a cake design photo (a cake on a stand, on a transparent or plain background) the way the bundled designs
 * were fitted by hand, so an uploaded design turns in 3D like them: where the cake sits (CakeDesign::$fit) and the
 * toppings standing up from its top, cut out of the photo (CakeDesign::$toppings).
 *
 * It only runs the steps and stores the result; each step is its own class in DesignPhoto/.
 */
class DesignPhotoReader
{
    /** Photos are read at most this wide or tall (the shares come out the same); toppings are cut from the original. */
    private const READ_SIZE = 640;

    /** Larger photos are not read: decoding them could exhaust PHP's memory. */
    private const MAX_PIXELS = 4096 * 4096;

    public function __construct(
        private PublicUploads $uploads,
        private Silhouette $silhouette,
        private CakeFitter $fitter,
        private ToppingFinder $toppings,
        private TopPainter $painter,
    ) {}

    /**
     * Fits the design to its cover photo and replaces its toppings with the ones cut out of it. Returns false (and
     * changes nothing) when the photo can't be read.
     */
    public function fitDesign(CakeDesign $design): bool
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
     * The fit, the topping cut-outs (WebP contents, placed as CakeDesign::toppingList() places them) and the photo
     * with them painted out of the top (WebP contents, null without toppings), or null when the photo can't be read
     * (not an image, too large, or no cake standing out from its background).
     *
     * @return array{fit: array<string, float>, toppings: list<array{webp: string, count: int, ring: float, size: float, angle: float}>, top: ?string}|null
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

        return [
            'fit' => $fit['shares'],
            'toppings' => $toppings,
            'top' => $pixels ? $this->painter->paint($photo, $scale, $pixels, $cake['width'], $fit['pixels']) : null,
        ];
    }
}
