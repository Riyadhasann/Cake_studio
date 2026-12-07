<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\PlaceOrderRequest;
use App\Http\Requests\Shop\StoreCakeCustomizationRequest;
use App\Models\CakeDesign;
use App\Models\CakeSize;
use App\Models\CreamFlavor;
use App\Models\Order;
use App\Models\SpongeFlavor;
use App\Services\CartService;
use App\Services\PublicUploads;
use App\Services\SiteSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CartController extends Controller
{
    public function store(StoreCakeCustomizationRequest $request, CartService $cart, SiteSettings $settings, PublicUploads $uploads): JsonResponse
    {
        $validated = $request->validated();
        $submitted = array_values($validated['layers']);

        $size = CakeSize::findOrFail($request->integer('cake_size_id'));

        // Load every flavor once, then look each layer up. Names and prices come from the database.
        $sponges = SpongeFlavor::whereIn('id', array_column($submitted, 'sponge_flavor_id'))->get()->keyBy('id');
        $creams = CreamFlavor::whereIn('id', array_column($submitted, 'cream_flavor_id'))->get()->keyBy('id');

        $unitPrice = (float) $size->price;
        $layers = [];

        foreach ($submitted as $index => $layer) {
            $sponge = $sponges[(int) $layer['sponge_flavor_id']];
            $cream = $creams[(int) $layer['cream_flavor_id']];

            $unitPrice += (float) $sponge->extra_price + (float) $cream->extra_price;

            $layers[] = [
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

        // The design's price comes from the database too.
        $design = $request->filled('cake_design_id') ? CakeDesign::with('frames')->findOrFail($request->integer('cake_design_id')) : null;
        $unitPrice += $design ? (float) $design->extra_price : 0;
        $cover = $design?->frames->first()?->image;
        $message = filled($validated['message'] ?? null) ? $validated['message'] : null;

        // A photo cake: the customer's picture is kept (as WebP when it can be) and its price added.
        $photo = $request->file('photo');
        $photoPath = ($validated['cake_type'] ?? 'normal') === 'photo' && $photo instanceof UploadedFile ? $uploads->storeAsWebp($photo, 'cake-orders', 90) : null;
        $unitPrice += $photoPath ? $settings->photoCakePrice() : 0;

        $cart->add([
            'size_id' => $size->id,
            'size_label' => $size->label,
            'design_id' => $design?->id,
            'design_name' => $design?->name,
            'design_image' => $cover,
            'photo_image' => $photoPath,
            'layers' => $layers,
            'message' => $message,
            // Only kept with a message; the shop's first icing color when none was picked.
            'message_color' => $message !== null ? ($validated['message_color'] ?? array_values(config('studio.message_colors'))[0]) : null,
            'quantity' => (int) $validated['quantity'],
            'price' => round($unitPrice, 2),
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

    public function placeOrder(PlaceOrderRequest $request, CartService $cart): RedirectResponse
    {
        $items = $cart->items();

        if (empty($items)) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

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
}
