<?php

namespace App\Actions\Cart;

use App\Models\CakeDesign;
use App\Models\CakeSize;
use App\Models\CreamFlavor;
use App\Models\SpongeFlavor;
use App\Services\SiteSettings;

/**
 * Prices one cake from the database: the size, each layer's sponge and cream, the design and a photo.
 * Used when a cake is added to the cart and again at checkout, so a cake whose size, flavor or design
 * was deleted or hidden meanwhile is caught, and the price is always today's.
 *
 * @phpstan-import-type CartLayer from \App\Data\CartItem
 */
class PriceCakeItem
{
    public function __construct(private SiteSettings $settings) {}

    /**
     * @param  list<array{sponge_id: mixed, cream_id: mixed}>  $layers  bottom layer first
     * @return array{size: CakeSize, design: ?CakeDesign, layers: list<CartLayer>, price: float}|null null when something in the cake is no longer offered
     */
    public function handle(int $sizeId, array $layers, ?int $designId, bool $withPhoto): ?array
    {
        $size = CakeSize::find($sizeId);

        if ($size === null || $layers === []) {
            return null;
        }

        $sponges = SpongeFlavor::where('is_active', true)->whereIn('id', array_column($layers, 'sponge_id'))->get()->keyBy('id');
        $creams = CreamFlavor::where('is_active', true)->whereIn('id', array_column($layers, 'cream_id'))->get()->keyBy('id');

        $price = (float) $size->price;
        $priced = [];

        foreach ($layers as $index => $layer) {
            $sponge = $sponges->get((int) $layer['sponge_id']);
            $cream = $creams->get((int) $layer['cream_id']);

            if ($sponge === null || $cream === null) {
                return null;
            }

            $price += (float) $sponge->extra_price + (float) $cream->extra_price;

            $priced[] = [
                'position' => $index + 1,
                'sponge_id' => $sponge->id,
                'sponge_name' => $sponge->name,
                'cream_id' => $cream->id,
                'cream_name' => $cream->name,
                // For the little cake drawn next to each cart item
                'sponge_color' => $sponge->color,
                'cream_color' => $cream->color,
            ];
        }

        $design = null;

        if ($designId !== null) {
            $design = CakeDesign::with('frames')->where('is_active', true)->find($designId);

            if ($design === null) {
                return null;
            }

            $price += (float) $design->extra_price;
        }

        $price += $withPhoto ? $this->settings->photoCakePrice() : 0;

        return ['size' => $size, 'design' => $design, 'layers' => $priced, 'price' => round($price, 2)];
    }
}
