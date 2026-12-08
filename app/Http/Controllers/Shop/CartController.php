<?php

namespace App\Http\Controllers\Shop;

use App\Actions\Cart\PriceCakeItem;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\PlaceOrderRequest;
use App\Http\Requests\Shop\StoreCakeCustomizationRequest;
use App\Models\Order;
use App\Services\CartService;
use App\Services\PublicUploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CartController extends Controller
{
    public function store(StoreCakeCustomizationRequest $request, CartService $cart, PriceCakeItem $price, PublicUploads $uploads): JsonResponse
    {
        $validated = $request->validated();
        $photo = $request->file('photo');
        $isPhotoCake = ($validated['cake_type'] ?? 'normal') === 'photo' && $photo instanceof UploadedFile;

        // Names and prices come from the database, never from the browser.
        $priced = $price->handle(
            $request->integer('cake_size_id'),
            array_map(fn (array $layer) => ['sponge_id' => $layer['sponge_flavor_id'], 'cream_id' => $layer['cream_flavor_id']], array_values($validated['layers'])),
            $request->filled('cake_design_id') ? $request->integer('cake_design_id') : null,
            $isPhotoCake,
        );
        abort_if($priced === null, 422, 'Part of this cake is no longer available. Please reload the page.');

        $design = $priced['design'];
        $message = filled($validated['message'] ?? null) ? $validated['message'] : null;

        $cart->add([
            'size_id' => $priced['size']->id,
            'size_label' => $priced['size']->label,
            'design_id' => $design?->id,
            'design_name' => $design?->name,
            'design_image' => $design?->frames->first()?->image,
            // A photo cake: the customer's picture is kept (as WebP when it can be).
            'photo_image' => $isPhotoCake ? $uploads->storeAsWebp($photo, 'cake-orders', 90) : null,
            'layers' => $priced['layers'],
            'message' => $message,
            // Only kept with a message; the shop's first icing color when none was picked.
            'message_color' => $message !== null ? ($validated['message_color'] ?? array_values(config('studio.message_colors'))[0]) : null,
            'quantity' => (int) $validated['quantity'],
            'price' => $priced['price'],
        ]);

        return response()->json(['success' => true, 'count' => $cart->count()]);
    }

    public function index(CartService $cart): View
    {
        return view('shop.cart', [
            'items' => $cart->items(),
            'total' => $cart->total(),
        ]);
    }

    public function destroy(string $itemId, CartService $cart): RedirectResponse
    {
        $cart->remove($itemId);

        return redirect()->route('cart.index')->with('success', 'Cake removed from your cart.');
    }

    public function placeOrder(PlaceOrderRequest $request, CartService $cart, PriceCakeItem $price): RedirectResponse
    {
        if (empty($cart->items())) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        // The shop may have changed while the cakes sat in the cart: check them all before ordering.
        $problem = $this->recheck($cart, $price);

        if ($problem !== null) {
            return redirect()->route('cart.index')->withInput()->with('error', $problem);
        }

        $items = $cart->items();

        $validated = $request->validated();
        $total = $cart->total();

        $order = DB::transaction(function () use ($validated, $items, $total) {
            $order = Order::create([
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'customer_address' => $validated['customer_address'],
                'delivery_date' => $validated['delivery_date'],
                'notes' => $validated['notes'] ?? null,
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

        $cart->clear();

        session()->push('my_orders', $order->id);

        return redirect()
            ->route('cake-studio.index')
            ->with('order_placed', ['id' => $order->id, 'total' => (float) $order->total, 'delivery_date' => $order->delivery_date?->format('D, M j')]);
    }

    /**
     * Prices every cart item again from the database. A cake whose size, flavor or design was deleted
     * or hidden is taken out; a changed price is updated. Returns what the customer must know, or null.
     */
    private function recheck(CartService $cart, PriceCakeItem $price): ?string
    {
        $removed = 0;
        $repriced = 0;

        foreach ($cart->items() as $item) {
            $priced = $price->handle(
                (int) ($item['size_id'] ?? 0),
                array_map(fn (array $layer) => ['sponge_id' => $layer['sponge_id'] ?? null, 'cream_id' => $layer['cream_id'] ?? null], array_values($item['layers'])),
                isset($item['design_id']) ? (int) $item['design_id'] : null,
                ! empty($item['photo_image']),
            );

            if ($priced === null) {
                $cart->remove($item['id']);
                $removed++;

                continue;
            }

            if ((float) $item['price'] !== $priced['price']) {
                $repriced++;
            }

            $cart->update($item['id'], [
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
