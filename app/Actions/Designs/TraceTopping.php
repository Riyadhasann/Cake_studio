<?php

namespace App\Actions\Designs;

use App\Models\CakeDesign;
use App\Services\Images\DesignPhotoReader;
use App\Services\PublicUploads;

/**
 * Adds a topping the admin traced on the cover photo: for toppings the photo reader can't tell from the cake
 * (chocolate on chocolate, flowers touching the piping).
 */
class TraceTopping
{
    public function __construct(private DesignPhotoReader $reader, private PublicUploads $uploads) {}

    /**
     * Cuts it out, stands it where it is in the photo and paints it off the 3D cake's top. False (nothing changed) when
     * the photo can't be read or the outline holds next to nothing.
     *
     * @param  list<array{0: float, 1: float}>  $points  shares of the photo
     */
    public function handle(CakeDesign $design, array $points): bool
    {
        $cover = $this->uploads->file($design->frames()->first()?->image);
        $cut = $cover ? $this->reader->cutOut($cover, $this->uploads->file($design->top_image), $points, $design->fitOrDefault()) : null;
        if (! $cut) {
            return false;
        }

        $oldTop = $design->top_image;
        $design->update([
            'toppings' => [...$design->toppingList(), [
                'image' => $this->uploads->storeContents($cut['webp'], 'cake-designs', 'webp'),
                ...array_diff_key($cut, ['webp' => true, 'top' => true]),
            ]],
            'top_image' => $cut['top'] !== null ? $this->uploads->storeContents($cut['top'], 'cake-designs', 'webp') : $oldTop,
        ]);
        if ($cut['top'] !== null) {
            $this->uploads->delete($oldTop);
        }

        return true;
    }
}
