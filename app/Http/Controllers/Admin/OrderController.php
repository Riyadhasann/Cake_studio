<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CakeCustomizationLayer;
use App\Models\Order;
use App\Services\PublicUploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrderController extends Controller
{
    /** The tabs, by status; "waiting" are the pending orders, soonest delivery first. */
    public const TABS = ['waiting' => 'pending', 'delivered' => 'delivered', 'cancelled' => 'cancelled', 'all' => null];

    public function index(Request $request): View
    {
        $tab = array_key_exists((string) $request->query('tab'), self::TABS) ? (string) $request->query('tab') : 'waiting';
        $search = trim((string) $request->query('q'));

        $orders = Order::with(
            'cakeCustomizations.cakeSize',
            'cakeCustomizations.layers.spongeFlavor',
            'cakeCustomizations.layers.creamFlavor'
        )
            ->when(self::TABS[$tab], fn ($query, string $status) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $number = ltrim($search, '#');
                    if (ctype_digit($number)) {
                        $query->where('id', (int) $number)->orWhere('customer_phone', 'like', "%{$number}%");
                    } else {
                        $query->where('customer_name', 'like', "%{$search}%")->orWhere('customer_phone', 'like', "%{$search}%");
                    }
                });
            })
            ->when($tab === 'waiting',
                fn ($query) => $query->orderByRaw('delivery_date is null')->orderBy('delivery_date')->orderBy('id'),
                fn ($query) => $query->latest('id'))
            ->paginate(20)
            ->withQueryString();

        $counts = Order::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.orders.index', [
            'orders' => $orders,
            'tab' => $tab,
            'search' => $search,
            'counts' => [
                'waiting' => (int) ($counts['pending'] ?? 0),
                'delivered' => (int) ($counts['delivered'] ?? 0),
                'cancelled' => (int) ($counts['cancelled'] ?? 0),
                'all' => (int) $counts->sum(),
            ],
        ]);
    }

    public function deliver(Order $order): RedirectResponse
    {
        if ($order->status !== 'pending') {
            return back()->with('error', "Order #{$order->id} is already {$order->status}.");
        }

        $order->update([
            'status' => 'delivered',
            'delivered_at' => now(),
        ]);

        return back()->with('success', "Order #{$order->id} marked as delivered.");
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        if ($order->status !== 'pending') {
            return back()->with('error', "Order #{$order->id} is already {$order->status}.");
        }

        $validated = $request->validate(
            ['cancel_reason' => ['required', 'string', 'min:3', 'max:500']],
            ['cancel_reason.required' => 'Please write a reason for cancelling the order.']
        );

        $order->update([
            'status' => 'cancelled',
            'cancel_reason' => $validated['cancel_reason'],
            'cancelled_at' => now(),
        ]);

        return back()->with('success', "Order #{$order->id} cancelled. The customer will see your reason.");
    }

    public function destroy(Order $order, PublicUploads $uploads): RedirectResponse
    {
        // Photo cakes' pictures go with the order, once it is gone.
        $photos = $order->cakeCustomizations()->whereNotNull('photo_image')->pluck('photo_image');

        DB::transaction(function () use ($order) {
            $customizationIds = $order->cakeCustomizations()->pluck('id');

            CakeCustomizationLayer::whereIn('cake_customization_id', $customizationIds)->delete();
            $order->cakeCustomizations()->delete();
            $order->delete();
        });

        $photos->each(fn (string $path) => $uploads->delete($path));

        return back()->with('success', "Order #{$order->id} was deleted.");
    }
}
