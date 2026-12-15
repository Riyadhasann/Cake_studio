<x-studio-layout title="Orders" :admin="true">
    <div x-data="ordersAdmin()" @keydown.escape.window="closeCancel()">

        <x-admin.header title="Orders" description="Waiting orders come first, soonest delivery at the top. Mark an order delivered when it leaves the shop, or cancel it with a reason the customer sees when they track it." />

        <x-admin.alerts />

        {{-- Tabs by status, and a search over number, name and phone --}}
        <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
            <nav class="flex flex-wrap gap-1.5" aria-label="Orders by status">
                @foreach (['waiting' => 'Waiting', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled', 'all' => 'All'] as $key => $label)
                    <a href="{{ route('admin.orders.index', array_filter(['tab' => $key, 'q' => $search])) }}"
                       @class(['inline-flex items-center gap-2 rounded-lg border px-3.5 py-2 text-sm font-semibold transition-colors',
                               'border-primary bg-primary text-white' => $tab === $key,
                               'border-border bg-white text-text-secondary hover:border-primary hover:text-primary' => $tab !== $key])
                       @if ($tab === $key) aria-current="page" @endif>
                        {{ $label }}
                        <span @class(['rounded-full px-2 text-xs', 'bg-white/25' => $tab === $key, 'bg-bg-muted' => $tab !== $key])>{{ $counts[$key] }}</span>
                    </a>
                @endforeach
            </nav>

            <form method="GET" action="{{ route('admin.orders.index') }}" class="flex gap-2" role="search">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <label for="order-search" class="sr-only">Search orders</label>
                <input id="order-search" type="search" name="q" value="{{ $search }}" placeholder="Order #, name or phone" class="field w-60">
                <button type="submit" class="btn-outline btn-sm">Search</button>
                @if ($search !== '')
                    <a href="{{ route('admin.orders.index', ['tab' => $tab]) }}" class="self-center text-sm font-semibold text-text-secondary underline underline-offset-4 hover:text-primary">Clear</a>
                @endif
            </form>
        </div>

        @if ($orders->isEmpty())
            <div class="admin-card mt-4 text-center">
                @if ($search !== '')
                    <p class="font-semibold">No orders match “{{ $search }}”</p>
                    <p class="admin-hint mt-1">Try the order number, part of the name or the phone number{{ $tab !== 'all' ? ', or look under All' : '' }}.</p>
                @elseif ($counts['all'] === 0)
                    <p class="font-semibold">No orders yet</p>
                    <p class="admin-hint mt-1">New orders appear here as soon as a customer checks out.</p>
                @else
                    <p class="font-semibold">{{ $tab === 'waiting' ? 'Nothing waiting' : 'No '.$tab.' orders' }}</p>
                    <p class="admin-hint mt-1">{{ $tab === 'waiting' ? 'Every order is delivered or cancelled. New orders appear here.' : 'They appear here once you mark them.' }}</p>
                @endif
            </div>
        @else
            <div class="panel mt-4 overflow-x-auto">
                <table class="w-full min-w-[56rem] text-left text-sm">
                    <thead class="bg-petal text-xs font-medium tracking-wide text-ink/80">
                        <tr>
                            <th class="px-5 py-3.5">Order</th>
                            <th class="px-5 py-3.5">Customer</th>
                            <th class="px-5 py-3.5">Cakes</th>
                            <th class="px-5 py-3.5">Deliver on</th>
                            <th class="px-5 py-3.5">Total</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($orders as $order)
                            @php
                                $badge = match ($order->status) {
                                    'delivered' => 'bg-sage-soft text-sage',
                                    'cancelled' => 'bg-clay-soft text-clay',
                                    default => 'bg-brand-soft text-brand',
                                };
                            @endphp
                            <tr class="align-top">
                                <td class="px-5 py-4">
                                    <span class="font-display text-lg font-medium">#{{ $order->id }}</span><br>
                                    <span class="text-ink/80">{{ $order->created_at->format('M j, g:ia') }}</span>
                                </td>

                                <td class="px-5 py-4">
                                    <span class="font-medium">{{ $order->customer_name }}</span><br>
                                    <span class="text-ink/80">{{ $order->customer_phone }}</span><br>
                                    <span class="text-ink/80">{{ $order->customer_address }}</span>
                                    @if ($order->notes)
                                        <p class="mt-1 text-ink/80">Note: {{ $order->notes }}</p>
                                    @endif
                                </td>

                                <td class="px-5 py-4">
                                    <ul class="space-y-2">
                                        @foreach ($order->cakeCustomizations as $c)
                                            <li>
                                                <span class="font-medium">{{ $c->quantity }} &times;</span>
                                                {{ $c->cakeSize->label }} cake, {{ count($c->layer_summary) }} {{ count($c->layer_summary) === 1 ? 'layer' : 'layers' }}
                                                <span class="mt-1 block text-ink/90"><span class="font-medium text-ink">Design:</span> {{ $c->photo_image ? 'Photo cake' : ($c->design_name ?? 'Plain') }}</span>
                                                @if ($c->photo_image)
                                                    {{-- The customer's picture to print on the top, full size --}}
                                                    <span class="mt-1.5 flex items-center gap-2">
                                                        <a href="{{ asset($c->photo_image) }}" target="_blank" rel="noopener" class="shrink-0">
                                                            <img src="{{ asset($c->photo_image) }}" alt="Photo for order #{{ $order->id }}" class="size-14 rounded-md border border-line object-cover" loading="lazy">
                                                        </a>
                                                        <a href="{{ asset($c->photo_image) }}" download="order-{{ $order->id }}-photo.{{ pathinfo($c->photo_image, PATHINFO_EXTENSION) }}" class="btn-outline btn-sm">Download photo</a>
                                                    </span>
                                                @endif
                                                <x-cake.layer-list :layers="$c->layer_summary" class="mt-1" />
                                                @if ($c->message)
                                                    <br><x-order.message :message="$c->message" :color="$c->message_color" class="text-ink/80" />
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </td>

                                <td class="px-5 py-4">
                                    {{ $order->delivery_date?->format('D, M j') ?? 'No date' }}
                                    @if ($order->delivered_at)
                                        <span class="mt-1 block text-xs text-ink/80">Left the shop {{ $order->delivered_at->format('M j, g:ia') }}</span>
                                    @endif
                                </td>

                                <td class="px-5 py-4 font-display text-lg font-medium">৳{{ number_format($order->total, 2) }}</td>

                                <td class="px-5 py-4">
                                    <span class="rounded-full px-3 py-1 text-xs font-medium {{ $badge }}">{{ ucfirst($order->status) }}</span>
                                    @if ($order->status === 'cancelled')
                                        <p class="mt-2 max-w-[14rem] text-xs text-ink/80">Reason: {{ $order->cancel_reason }}</p>
                                    @endif
                                </td>

                                <td class="px-5 py-4">
                                    <div class="flex flex-col items-start gap-2">
                                        @if ($order->status === 'pending')
                                            <form action="{{ route('admin.orders.deliver', $order) }}" method="POST"
                                                  onsubmit="return confirm('Mark order #{{ $order->id }} as delivered?')">
                                                @csrf
                                                <button type="submit" class="rounded-full bg-sage px-4 py-1.5 text-xs font-medium text-white transition-colors hover:bg-sage/90">Deliver</button>
                                            </form>

                                            <button type="button"
                                                    @click="openCancel({{ $order->id }}, @js(route('admin.orders.cancel', $order)))"
                                                    class="rounded-full border border-clay px-4 py-1.5 text-xs font-medium text-clay transition-colors hover:bg-clay hover:text-white">Cancel</button>
                                        @endif

                                        <form action="{{ route('admin.orders.destroy', $order) }}" method="POST"
                                              onsubmit="return confirm('Permanently delete order #{{ $order->id }}? This cannot be undone.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-ink/80 underline underline-offset-4 hover:text-clay">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($orders->hasPages())
                <nav class="mt-4 flex items-center justify-between gap-3 text-sm" aria-label="Pages">
                    <p class="text-text-secondary">Orders {{ $orders->firstItem() }}–{{ $orders->lastItem() }} of {{ $orders->total() }}</p>
                    <div class="flex gap-2">
                        @if ($orders->onFirstPage())
                            <span class="btn-outline btn-sm pointer-events-none opacity-40">Previous</span>
                        @else
                            <a href="{{ $orders->previousPageUrl() }}" class="btn-outline btn-sm" rel="prev">Previous</a>
                        @endif
                        <span class="self-center text-text-secondary">Page {{ $orders->currentPage() }} of {{ $orders->lastPage() }}</span>
                        @if ($orders->hasMorePages())
                            <a href="{{ $orders->nextPageUrl() }}" class="btn-outline btn-sm" rel="next">Next</a>
                        @else
                            <span class="btn-outline btn-sm pointer-events-none opacity-40">Next</span>
                        @endif
                    </div>
                </nav>
            @endif
        @endif

        {{-- Cancel modal --}}
        <div
            x-show="open"
            x-cloak
            x-transition.opacity
            @click.self="closeCancel()"
            class="fixed inset-0 z-50 grid place-items-center bg-ink/60 p-4"
            role="dialog"
            aria-modal="true"
        >
            <form :action="cancelUrl" method="POST" class="w-full max-w-md rounded-[1.75rem] bg-paper p-5">
                @csrf
                <h2 class="text-xl font-bold">Cancel order <span x-text="'#' + cancelId"></span></h2>
                <p class="mt-2 text-sm text-ink/80">The customer will see this reason when they check their order.</p>

                <label for="cancel_reason" class="label mt-6">Reason for cancellation</label>
                <textarea
                    id="cancel_reason"
                    name="cancel_reason"
                    x-model="reason"
                    x-ref="reason"
                    rows="3"
                    required
                    minlength="3"
                    maxlength="500"
                    class="field"
                ></textarea>
                <p class="mt-1 text-right text-xs text-ink/80" x-text="reason.length + '/500'"></p>

                <div class="mt-6 space-y-3">
                    <button type="submit" class="btn w-full border-clay bg-clay hover:border-clay hover:bg-clay/90">
                        Cancel order and notify customer
                    </button>
                    <button type="button" @click="closeCancel()" class="btn-outline w-full">
                        Keep order
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function ordersAdmin() {
            return {
                open: false,
                cancelId: null,
                cancelUrl: '',
                reason: '',

                openCancel(id, url) {
                    this.cancelId = id;
                    this.cancelUrl = url;
                    this.reason = '';
                    this.open = true;
                    this.$nextTick(() => this.$refs.reason.focus());
                },
                closeCancel() {
                    this.open = false;
                },
            };
        }
    </script>
</x-studio-layout>
