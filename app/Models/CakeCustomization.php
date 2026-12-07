<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CakeCustomization extends Model
{
    protected $fillable = [
        'order_id',
        'cake_size_id',
        'sponge_flavor_id', // mirrors layer 1, kept so the original columns stay valid
        'cream_flavor_id',  // mirrors layer 1, kept so the original columns stay valid
        'message',
        'message_color', // the icing color of the message, a hex color
        'quantity',
        'price',
        'cake_design_id', // null for a plain cake
        'design_name',    // kept when the design is deleted later
        'photo_image',    // a photo cake's picture (path inside public/), null for a normal cake
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'quantity' => 'integer',
    ];

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<CakeSize, $this> */
    public function cakeSize(): BelongsTo
    {
        return $this->belongsTo(CakeSize::class);
    }

    /** @return BelongsTo<CakeDesign, $this> */
    public function design(): BelongsTo
    {
        return $this->belongsTo(CakeDesign::class, 'cake_design_id');
    }

    /** @return BelongsTo<SpongeFlavor, $this> */
    public function spongeFlavor(): BelongsTo
    {
        return $this->belongsTo(SpongeFlavor::class);
    }

    /** @return BelongsTo<CreamFlavor, $this> */
    public function creamFlavor(): BelongsTo
    {
        return $this->belongsTo(CreamFlavor::class);
    }

    /**
     * The layers are the source of truth, bottom layer first.
     *
     * @return HasMany<CakeCustomizationLayer, $this>
     */
    public function layers(): HasMany
    {
        return $this->hasMany(CakeCustomizationLayer::class)->orderBy('position');
    }

    /**
     * Plain arrays for views: [['position' => 1, 'sponge_name' => ..., 'cream_name' => ..., 'sponge_color' => ..., 'cream_color' => ...], ...]
     * Same shape the cart uses, so one Blade component can show both.
     * Eager load layers.spongeFlavor and layers.creamFlavor to avoid extra queries.
     *
     * @return Attribute<array<int, array{position: non-negative-int, sponge_name: string, cream_name: string, sponge_color: string|null, cream_color: string|null}>, never>
     */
    protected function layerSummary(): Attribute
    {
        // `?? 'Unknown'` also covers a flavor row that no longer exists.
        return Attribute::get(fn () => $this->layers->map(fn (CakeCustomizationLayer $layer) => [
            'position' => $layer->position,
            'sponge_name' => $layer->spongeFlavor->name ?? 'Unknown',
            'cream_name' => $layer->creamFlavor->name ?? 'Unknown',
            'sponge_color' => $layer->spongeFlavor?->color,
            'cream_color' => $layer->creamFlavor?->color,
        ])->values()->all());
    }
}
