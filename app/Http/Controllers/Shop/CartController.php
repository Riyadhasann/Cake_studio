<?php

namespace App\Http\Controllers\Shop;

use App\Actions\Cart\PriceCakeItem;
use App\Actions\Cart\RecheckCart;
use App\Actions\Orders\PlaceOrder;
use App\Data\CartItem;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\PlaceOrderRequest;
use App\Http\Requests\Shop\StoreCakeCustomizationRequest;
use App\Services\CartService;
use App\Services\PublicUploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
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

        $cart->add(new CartItem(
            id: (string) Str::uuid(),
            sizeId: $priced['size']->id,
            sizeLabel: $priced['size']->label,
            layers: $priced['layers'],
            price: $priced['price'],
            quantity: (int) $validated['quantity'],
            message: $message,
            // Only kept with a message; the shop's first icing color when none was picked.
            messageColor: $message !== null ? ($validated['message_color'] ?? array_values(config('studio.message_colors'))[0]) : null,
            designId: $design?->id,
            designName: $design?->name,
            designImage: $design?->frames->first()?->image,
            // A photo cake: the customer's picture is kept (as WebP when it can be).
            photoImage: $isPhotoCake ? $uploads->storeAsWebp($photo, 'cake-orders', 90) : null,
        ));

        return response()->json(['success' => true, 'count' => $cart->count()]);
    }

    public function index(CartService $cart): View
    {
        return view('shop.cart', [
            'items' => $cart->items(),
            'count' => $cart->count(),
            'total' => $cart->total(),
        ]);
    }

    public function destroy(string $itemId, CartService $cart): RedirectResponse
    {
        $cart->remove($itemId);

        return redirect()->route('cart.index')->with('success', 'Cake removed from your cart.');
    }

    public function placeOrder(PlaceOrderRequest $request, CartService $cart, RecheckCart $recheck, PlaceOrder $placeOrder): RedirectResponse
    {
        if ($cart->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        // The shop may have changed while the cakes sat in the cart: check them all before ordering.
        $problem = $recheck->handle();

        if ($problem !== null) {
            return redirect()->route('cart.index')->withInput()->with('error', $problem);
        }

        /** @var array{customer_name: string, customer_phone: string, customer_address: string, delivery_date: string, notes?: string|null} $customer */
        $customer = $request->validated();
        $order = $placeOrder->handle($customer);

        // Guests are anonymous: their orders are tracked in the session.
        session()->push('my_orders', $order->id);

        return redirect()
            ->route('cake-studio.index')
            ->with('order_placed', ['id' => $order->id, 'total' => (float) $order->total, 'delivery_date' => $order->delivery_date?->format('D, M j')]);
    }
}
