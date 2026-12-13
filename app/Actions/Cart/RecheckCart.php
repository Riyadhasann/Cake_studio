<?php

namespace App\Actions\Cart;

use App\Services\CartService;

/**
 * Prices every cart item again from the database before an order is placed. A cake whose size, flavor or
 * design was deleted or hidden is taken out; a changed price is updated.
 */
class RecheckCart
{
    public function __construct(private CartService $cart, private PriceCakeItem $price) {}

    /** Returns what the customer must know before ordering, or null when the cart is unchanged. */
    public function handle(): ?string
    {
        $removed = 0;
        $repriced = 0;

        foreach ($this->cart->items() as $item) {
            $priced = $this->price->handle(
                (int) ($item['size_id'] ?? 0),
                array_map(fn (array $layer) => ['sponge_id' => $layer['sponge_id'] ?? null, 'cream_id' => $layer['cream_id'] ?? null], array_values($item['layers'])),
                isset($item['design_id']) ? (int) $item['design_id'] : null,
                ! empty($item['photo_image']),
            );

            if ($priced === null) {
                $this->cart->remove($item['id']);
                $removed++;

                continue;
            }

            if ((float) $item['price'] !== $priced['price']) {
                $repriced++;
            }

            $this->cart->update($item['id'], [
                'size_label' => $priced['size']->label,
                'layers' => $priced['layers'],
                'price' => $priced['price'],
            ]);
        }

        if ($removed > 0) {
            return ($removed === 1 ? 'A cake in your cart is' : "{$removed} cakes in your cart are")
                .' no longer available (a size, flavor or design was taken off the menu), so we removed it. Please check your cart and place the order again.';
        }

        if ($repriced > 0) {
            return 'Some prices have changed since you added your cakes. Please check the new total and place the order again.';
        }

        return null;
    }
}
