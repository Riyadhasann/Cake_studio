<?php

namespace App\Actions\Orders;

use App\Models\Order;
use App\Services\CartService;
use Illuminate\Support\Facades\DB;

/**
 * Turns the cart into an order in one transaction: Order → one CakeCustomization per cart item → one
 * CakeCustomizationLayer per layer. The cart is emptied once the order is saved. Run RecheckCart first.
 */
class PlaceOrder
{
    public function __construct(private CartService $cart) {}

    /**
     * @param  array{customer_name: string, customer_phone: string, customer_address: string, delivery_date: string, notes?: string|null}  $customer
     */
    public function handle(array $customer): Order
    {
        $items = $this->cart->items();
        $total = $this->cart->total();

        $order = DB::transaction(function () use ($customer, $items, $total) {
            $order = Order::create([
                'customer_name' => $customer['customer_name'],
                'customer_phone' => $customer['customer_phone'],
                'customer_address' => $customer['customer_address'],
                'delivery_date' => $customer['delivery_date'],
                'notes' => $customer['notes'] ?? null,
                'status' => 'pending',
                'total' => $total,
            ]);

            foreach ($items as $item) {
                $first = $item['layers'][0];

                $customization = $order->cakeCustomizations()->create([
                    'cake_size_id' => $item['size_id'],
                    // The original single-flavor columns mirror layer 1. The layers table is the source of truth.
                    'sponge_flavor_id' => $first['sponge_id'],
                    'cream_flavor_id' => $first['cream_id'],
                    'message' => $item['message'],
                    'message_color' => $item['message_color'] ?? null, // cart items added before colors existed have none
                    'quantity' => $item['quantity'] ?? 1,
                    'price' => $item['price'],
                    // Cart items added before designs existed have none.
                    'cake_design_id' => $item['design_id'] ?? null,
                    'design_name' => $item['design_name'] ?? null,
                    'photo_image' => $item['photo_image'] ?? null,
                ]);

                $customization->layers()->createMany(array_map(fn (array $layer) => [
                    'position' => $layer['position'],
                    'sponge_flavor_id' => $layer['sponge_id'],
                    'cream_flavor_id' => $layer['cream_id'],
                ], $item['layers']));
            }

            return $order;
        });

        $this->cart->clear();

        return $order;
    }
}
