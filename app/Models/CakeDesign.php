<?php

namespace App\Models;

use App\Services\Images\DesignPhoto\ToppingShapes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A finished cake design customers can pick: its name, extra price and photos: the sides (one, or a full turn for
 * 360°, the cover first) and optionally one straight down onto the top. The 3D cake is built from them.
 */
class CakeDesign extends Model
{
    /**
     * Where the cake sits in the cover photo when nobody fitted it (the bundled photos' average), so the 3D cake can
     * wear the photo: the middle (x) and half width (r) of the cake as shares of the photo's width; the side's top and
     * bottom edge straight in front, and how far those edges curve up towards the sides, as shares of its height.
     */
    /** The widest half width of a cake, as a share of the photo: over 0.5 the photo cuts it off at the sides. */
    public const MAX_RADIUS = 0.56;

    public const DEFAULT_FIT = ['x' => 0.5, 'r' => 0.4, 'top' => 0.35, 'bottom' => 0.65, 'top_curve' => 0.065, 'bottom_curve' => 0.085];

    protected $fillable = [
        'name',
        'extra_price',
        'is_active',
        'is_turn',
        'sort_order',
        'fit',
        'toppings',
        'top_image',
        'front_image',
        'top_photo',
        'top_fit',
    ];

    /**
     * Where the cake's round top sits in the top photo when nobody measured it: its middle (x as a share of the
     * photo's width, y of its height), its radius (r, a share of the width) and how far (turn, degrees clockwise) the
     * photo must be turned so the cake's front, the side the cover photo shows, is at the bottom. oval is its height per
     * width in pixels: 1 is a circle, less when the photo was taken a little from the side.
     */
    public const DEFAULT_TOP_FIT = ['x' => 0.5, 'y' => 0.5, 'r' => 0.45, 'turn' => 0.0, 'oval' => 1.0];

    protected $casts = [
        'extra_price' => 'decimal:2',
        'is_active' => 'boolean',
        'is_turn' => 'boolean',
        'sort_order' => 'integer',
        'fit' => 'array',
        'toppings' => 'array',
        'top_fit' => 'array',
    ];

    /**
     * The saved top-photo fit, with the usual place for anything not saved.
     *
     * @return array<string, float>
     */
    public function topFitOrDefault(): array
    {
        $fit = array_intersect_key(is_array($this->top_fit) ? $this->top_fit : [], self::DEFAULT_TOP_FIT);

        return array_map(floatval(...), [...self::DEFAULT_TOP_FIT, ...$fit]);
    }

    /**
     * The toppings on the 3D cake's top: [image (path inside public/, or null), count, ring, size, angle, kind, color].
     * Found by DesignPhotoReader in the cover photo (cut out, count 1 each) or on the top photo (no picture); ring: how
     * far from the middle (0 middle, 0.95 the edge), size: width as a share of the radius, angle: degrees round from
     * the front. kind (ToppingShapes::KINDS) says which 3D shape models it, in color; 'cutout' stands the picture up.
     *
     * @return list<array{image: ?string, count: int, ring: float, size: float, angle: float, kind: string, color: string}>
     */
    public function toppingList(): array
    {
        $list = [];
        foreach (is_array($this->toppings) ? $this->toppings : [] as $topping) {
            if (! is_array($topping)) {
                continue;
            }
            $image = is_string($topping['image'] ?? null) ? $topping['image'] : null;
            $kind = in_array($topping['kind'] ?? null, ToppingShapes::KINDS, true) ? $topping['kind'] : 'cutout';
            // A picture-less topping can't be stood up as a picture.
            if ($image === null && $kind === 'cutout') {
                continue;
            }
            $list[] = [
                'image' => $image,
                'count' => (int) ($topping['count'] ?? 1),
                'ring' => (float) ($topping['ring'] ?? 0),
                'size' => (float) ($topping['size'] ?? 0.3),
                'angle' => (float) ($topping['angle'] ?? 0),
                'kind' => $kind,
                'color' => is_string($topping['color'] ?? null) && preg_match('/^#[0-9a-f]{6}$/i', $topping['color']) ? $topping['color'] : '#f4ead8',
            ];
        }

        return $list;
    }

    /** The 3D cake wraps every side photo round the cake: they are a turn, and there are at least two. */
    public function spins(): bool
    {
        return $this->is_turn !== false && $this->frames->count() > 1;
    }

    /**
     * Each side photo's measured fit, in spin order (null where a photo couldn't be read). The viewer reads photo k
     * with the saved fit moved by how far photo k's cake sits from the cover's, so hand corrections carry over.
     *
     * @return list<array<string, float>|null>
     */
    public function frameFits(): array
    {
        return array_values(array_map(function (CakeDesignFrame $frame): ?array {
            $fit = is_array($frame->fit) ? array_intersect_key($frame->fit, self::DEFAULT_FIT) : [];

            return count($fit) === count(self::DEFAULT_FIT) ? array_map(floatval(...), $fit) : null;
        }, $this->frames->all()));
    }

    /**
     * The saved fit, with the usual place for anything not saved.
     *
     * @return array<string, float>
     */
    public function fitOrDefault(): array
    {
        $fit = array_intersect_key(is_array($this->fit) ? $this->fit : [], self::DEFAULT_FIT);

        return array_map(floatval(...), [...self::DEFAULT_FIT, ...$fit]);
    }

    /**
     * Menu order set by the admin, oldest first when two share a position.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * The photos in spin order; the first is the cover.
     *
     * @return HasMany<CakeDesignFrame, $this>
     */
    public function frames(): HasMany
    {
        return $this->hasMany(CakeDesignFrame::class)->orderBy('position')->orderBy('id');
    }

    /** @return HasMany<CakeCustomization, $this> */
    public function customizations(): HasMany
    {
        return $this->hasMany(CakeCustomization::class);
    }
}
