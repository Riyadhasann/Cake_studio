@props(['title' => null, 'description' => null, 'step' => null, 'admin' => false, 'alerts' => true])
@inject('cart', 'App\Services\CartService')
@inject('site', 'App\Services\SiteSettings')
@php
    $shop = $site->get('name');
    $logo = $site->imageUrl('logo');
    $phone = $site->get('phone');
    $email = $site->get('email');
    $cartCount = $admin ? 0 : $cart->count();
    $pageTitle = $title ? $title.' · '.$shop : $shop;
    $description ??= $site->get('tagline');

    $links = [
        ['route' => 'cake-studio.index', 'label' => 'Cake Studio', 'active' => 'cake-studio.*', 'studio' => true],
        ['route' => 'orders.track', 'label' => 'Track Order', 'active' => 'orders.*'],
        ['route' => 'cart.index', 'label' => 'Cart', 'active' => 'cart.*'],
    ];

    // The admin menu, in groups. Icons are SVG path data (24 × 24, stroked).
    $adminMenu = [
        '' => [
            ['route' => 'admin.home', 'label' => 'Home', 'active' => 'admin.home', 'icon' => 'M3 11.5 12 4l9 7.5M5.5 10v10h13V10M10 20v-5h4v5'],
            ['route' => 'admin.orders.index', 'label' => 'Orders', 'active' => 'admin.orders.*', 'icon' => 'M6 7h12l-1 13H7L6 7ZM9 7V6a3 3 0 0 1 6 0v1'],
        ],
        'Menu' => [
            ['route' => 'admin.sizes.index', 'label' => 'Sizes & prices', 'active' => 'admin.sizes.*', 'icon' => 'M4 20h16M6 20v-5h12v5M8 15v-3h8v3M12 12V8'],
            ['route' => 'admin.cake-visuals.index', 'label' => 'Flavors & cake photo', 'active' => 'admin.cake-visuals.*', 'icon' => 'm12 3 9 5-9 5-9-5 9-5ZM3 13l9 5 9-5'],
            ['route' => 'admin.designs.index', 'label' => 'Cake designs', 'active' => 'admin.designs.*', 'icon' => 'M12 3l2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.4l-5.2 2.7 1-5.8L3.5 9.2l5.9-.9L12 3Z'],
        ],
        'Shop' => [
            ['route' => 'admin.settings.index', 'label' => 'Shop & pictures', 'active' => 'admin.settings.*', 'icon' => 'M4 5h16v14H4zM4 15l4.5-4.5L13 15M13 13l2.5-2.5L20 15M15.5 8.5h.01'],
            ['route' => 'admin.cake-variants.index', 'label' => 'Cake shapes', 'active' => 'admin.cake-variants.*', 'icon' => 'M12 3v18M5 7h14M5 12h14M5 17h14', 'note' => 'Advanced'],
        ],
    ];

    // The admin's pictures replace the bundled ones; the table spot keeps every cake standing on the new background's table.
    $siteStyle = collect([
        '--banner-image' => ($banner = $site->imageUrl('banner')) ? 'url("'.$banner.'")' : null,
        '--scene-image' => ($scene = $site->imageUrl('scene')) ? 'url("'.$scene.'")' : null,
        '--scene-foot' => $scene ? (string) $site->sceneFoot() : null,
        '--scene-aspect' => $scene ? (string) round($site->sceneAspect(), 4) : null,
    ])->filter()->map(fn ($value, $name) => $name.': '.$value.';')->implode(' ');
    // Only plain URL characters reach the style sheet (asset URLs of random file names always are).
    $siteStyle = preg_match('~^[\w\s:;/.\-%?=&"()]*$~', $siteStyle) === 1 ? $siteStyle : '';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }}</title>

    @if ($admin)
        <meta name="robots" content="noindex, nofollow">
    @else
        <meta name="description" content="{{ $description }}">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ $shop }}">
        <meta property="og:title" content="{{ $pageTitle }}">
        <meta property="og:description" content="{{ $description }}">
    @endif
    <meta name="theme-color" content="#00472f">

    @if ($favicon = $site->imageUrl('favicon'))
        <link rel="icon" href="{{ $favicon }}">
    @else
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@700&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Scroll reveal on customer pages only; set before the first paint so cards don't flash in and out --}}
    @if (! $admin)
        <script>
            if (! window.matchMedia('(prefers-reduced-motion: reduce)').matches) document.documentElement.classList.add('js-motion');
        </script>
    @endif

    @vite(['resources/css/studio.css', 'resources/js/studio.js'])
    @if ($siteStyle)
        <style>:root { {!! $siteStyle !!} }</style>
    @endif
</head>
<body class="page-bg flex min-h-screen flex-col font-sans text-ink antialiased">
    <a href="#main" class="sr-only z-50 rounded-lg bg-brand px-3 py-1.5 text-sm font-semibold text-white focus:not-sr-only focus:fixed focus:top-3 focus:left-3">Skip to content</a>

@if ($admin)
    {{-- Admin: a menu down the left on laptops; on phones and tablets a bar whose button slides the menu in --}}
    <div x-data="{ open: false }" @keydown.escape.window="open = false" class="flex min-h-screen flex-1">
        <aside id="admin-menu" class="fixed inset-y-0 left-0 z-50 flex w-64 shrink-0 -translate-x-full flex-col border-r border-line bg-white transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0"
               :class="open && 'translate-x-0 shadow-card'">
            <a href="{{ route('admin.home') }}" class="flex h-14 shrink-0 items-center gap-2 border-b border-line px-4" aria-label="{{ $shop }} admin">
                <span class="grid size-8 shrink-0 place-items-center overflow-hidden rounded-lg {{ $logo ? 'bg-white' : 'bg-brand text-white shadow-sm' }}" aria-hidden="true">
                    @if ($logo)
                        <img src="{{ $logo }}" alt="" class="size-full object-contain">
                    @else
                        <svg class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 21h16M5 21v-6a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v6M5 17c1.5 1 3 1 4.5 0s3-1 4.5 0 3 1 4.5 0M12 13V9"/><path d="M12 6.5a1.3 1.3 0 0 0 1.3-1.3C13.3 4.2 12 3 12 3s-1.3 1.2-1.3 2.2A1.3 1.3 0 0 0 12 6.5Z"/></svg>
                    @endif
                </span>
                <span class="min-w-0 truncate text-base font-bold leading-none">{{ $shop }}</span>
                <span class="rounded-md bg-brand-soft px-1.5 py-0.5 text-[0.6rem] font-bold tracking-wider text-brand-dark uppercase">Admin</span>
            </a>

            <nav class="flex-1 overflow-y-auto px-3 py-4" aria-label="Admin">
                @foreach ($adminMenu as $group => $items)
                    @if ($group)
                        <p class="mt-5 mb-1.5 px-3 text-[0.7rem] font-bold tracking-wider text-text-muted uppercase">{{ $group }}</p>
                    @endif
                    <ul class="space-y-0.5">
                        @foreach ($items as $item)
                            @php $current = request()->routeIs($item['active']); @endphp
                            <li>
                                <a href="{{ route($item['route']) }}" class="admin-nav-link" @if ($current) aria-current="page" @endif>
                                    <svg class="size-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $item['icon'] }}"/></svg>
                                    <span class="flex-1">{{ $item['label'] }}</span>
                                    @isset($item['note'])
                                        <span class="text-[0.65rem] font-semibold text-text-muted">{{ $item['note'] }}</span>
                                    @endisset
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </nav>

            <div class="space-y-0.5 border-t border-line p-3">
                <a href="{{ route('cake-studio.index') }}" class="admin-nav-link" target="_blank" rel="noopener">
                    <svg class="size-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>
                    <span class="flex-1">View shop</span>
                </a>
                @auth
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="admin-nav-link w-full text-left">
                            <svg class="size-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 4h4a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-4M10 16l-4-4 4-4M6 12h10"/></svg>
                            <span class="flex-1">Sign out</span>
                        </button>
                    </form>
                @endauth
            </div>
        </aside>
        <div x-show="open" x-cloak x-transition.opacity @click="open = false" class="fixed inset-0 z-40 bg-black/25 lg:hidden" aria-hidden="true"></div>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 flex h-14 items-center gap-3 border-b border-line bg-white/90 px-4 backdrop-blur-md lg:hidden">
                <button type="button" @click="open = true" :aria-expanded="open" aria-controls="admin-menu" class="btn-outline btn-sm" aria-label="Open the menu">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>
                <span class="truncate text-base font-bold">{{ $shop }}</span>
                <span class="rounded-md bg-brand-soft px-1.5 py-0.5 text-[0.6rem] font-bold tracking-wider text-brand-dark uppercase">Admin</span>
            </header>

            <main id="main" class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                {{ $slot }}
            </main>
        </div>
    </div>
@else
    {{-- The bakery's top bar: deep green, the shop's line on the left, order tracking and contact on the right --}}
    <div class="bg-deep text-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-2 text-xs sm:px-6">
            <p class="truncate text-white/90">{{ $site->get('tagline') }}</p>
            <div class="hidden shrink-0 items-center gap-5 font-medium sm:flex">
                <a href="{{ route('orders.track') }}" class="inline-flex items-center gap-1.5 text-white/90 transition hover:text-white">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 12a8 8 0 1 1-2.34-5.66M20 4v4h-4"/></svg>
                    Track Order
                </a>
                @if ($phone)
                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" class="inline-flex items-center gap-1.5 text-white/90 transition hover:text-white">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 16v-4M12 8h.01"/></svg>
                        Need Help? {{ $phone }}
                    </a>
                @endif
            </div>
        </div>
    </div>

    <header x-data="{ open: false }" @keydown.escape.window="open = false"
            class="site-header sticky top-0 z-40 border-b border-line bg-white">
        <div class="mx-auto flex h-[4.5rem] max-w-6xl items-center gap-3 px-4 sm:px-6">
            {{-- Phones: the menu button, a green tile with white lines --}}
            <button type="button" @click="open = ! open" :aria-expanded="open" aria-controls="mobile-nav" aria-label="Menu"
                    class="grid size-10 shrink-0 place-items-center rounded-lg bg-brand text-white transition hover:bg-brand-dark md:hidden" :class="open && 'bg-brand-dark'">
                <svg x-show="! open" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M5 7h14M5 12h14M5 17h14"/></svg>
                <svg x-show="open" x-cloak class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>

            <a href="{{ route('cake-studio.index') }}" class="flex shrink-0 items-center gap-2" aria-label="{{ $shop }}">
                @if ($logo)
                    <img src="{{ $logo }}" alt="" class="h-11 w-auto max-w-36 object-contain">
                @else
                    <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-deep text-white" aria-hidden="true">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 21h16M5 21v-6a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v6M5 17c1.5 1 3 1 4.5 0s3-1 4.5 0 3 1 4.5 0M12 13V9"/><path d="M12 6.5a1.3 1.3 0 0 0 1.3-1.3C13.3 4.2 12 3 12 3s-1.3 1.2-1.3 2.2A1.3 1.3 0 0 0 12 6.5Z"/></svg>
                    </span>
                    <span class="text-xl leading-none font-extrabold tracking-tight text-deep">{{ $shop }}</span>
                @endif
            </a>

            <nav class="ml-6 hidden items-center gap-6 md:flex" aria-label="Main">
                @foreach ($links as $link)
                    @php $current = request()->routeIs($link['active']); @endphp
                    {{-- Cake Studio is studio orange until it is the page you are on, as in the bakery's menu --}}
                    <a href="{{ route($link['route']) }}" class="nav-link {{ ($link['studio'] ?? false) && ! $current ? 'text-studio' : '' }}" @if ($current) aria-current="page" @endif>{{ $link['label'] }}</a>
                @endforeach
            </nav>

            <div class="ml-auto flex items-center gap-4">
                @if ($phone)
                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" class="hidden text-brand transition hover:text-brand-dark sm:block" aria-label="Call {{ $phone }}">
                        <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h3l2 5-2.5 1.5a11 11 0 0 0 6 6L15 14l5 2v3a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/></svg>
                    </a>
                @endif
                <a href="{{ route('cart.index') }}" class="relative text-ink transition hover:text-brand"
                   aria-label="Cart{{ $cartCount ? ', '.$cartCount.' '.str('item')->plural($cartCount) : ', empty' }}" @if (request()->routeIs('cart.*')) aria-current="page" @endif>
                    <svg class="size-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5.5 8h13l-1 12.5h-11L5.5 8Z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8"/></svg>
                    <span class="absolute -top-1.5 -right-2 grid h-5 min-w-5 place-items-center rounded-full border-2 border-white bg-brand px-1 text-[0.65rem] font-bold text-white">{{ $cartCount }}</span>
                </a>
            </div>
        </div>

        <nav id="mobile-nav" x-show="open" x-cloak x-transition.opacity.duration.150ms @click.outside="open = false"
             class="border-t border-line bg-white px-4 py-3 shadow-lift md:hidden" aria-label="Main">
            <div class="flex flex-col gap-1.5">
                @foreach ($links as $link)
                    @php $current = request()->routeIs($link['active']); @endphp
                    <a href="{{ route($link['route']) }}" @if ($current) aria-current="page" @endif
                       class="flex min-h-11 items-center rounded-lg px-3 text-sm font-bold transition {{ $current ? 'bg-brand text-white' : 'bg-mint text-deep hover:bg-mint-edge' }}">{{ $link['label'] }}</a>
                @endforeach
            </div>
        </nav>
    </header>

    {{-- Breadcrumb, as on the bakery's inner pages --}}
    @if ($title)
        <nav aria-label="Breadcrumb" class="border-b border-line bg-[#f1f3f0]">
            <ol class="mx-auto flex max-w-6xl items-center gap-2 px-4 py-2.5 text-sm text-ink sm:px-6">
                <li>
                    <a href="{{ route('cake-studio.index') }}" class="text-text-secondary transition hover:text-brand" aria-label="Home">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11.5 12 4l9 7.5M5.5 10v10h13V10M10 20v-5h4v5"/></svg>
                    </a>
                </li>
                <li class="text-text-secondary" aria-hidden="true">
                    <svg class="size-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M7.2 15.8a1 1 0 0 1 0-1.4l4.4-4.4-4.4-4.4a1 1 0 1 1 1.4-1.4l5.1 5.1a1 1 0 0 1 0 1.4l-5.1 5.1a1 1 0 0 1-1.4 0Z" clip-rule="evenodd"/></svg>
                </li>
                <li aria-current="page">{{ $title }}</li>
            </ol>
        </nav>
    @endif

    <main id="main" class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6">
        @if ($alerts)
            <x-order.alerts />
        @endif

        @if ($step)
            {{-- Order progress: square markers joined by a line; done ones filled green with a tick, the current one outlined in deep green --}}
            <ol class="mb-6 flex items-center justify-center gap-3 text-sm font-semibold" aria-label="Order progress">
                @foreach (['Design', 'Cart & delivery'] as $i => $label)
                    @php
                        $number = $i + 1;
                        $done = $step > $number;
                        $active = $step === $number;
                    @endphp
                    <li class="flex items-center gap-2 {{ $active ? 'text-deep' : ($done ? 'text-ink' : 'text-text-secondary') }}" @if ($active) aria-current="step" @endif>
                        <span class="grid size-8 place-items-center rounded-lg text-xs font-bold {{ $active ? 'border-2 border-deep bg-white text-deep' : ($done ? 'bg-brand text-white' : 'border border-line bg-white') }}">
                            @if ($done)
                                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.58l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>
                                <span class="sr-only">Done:</span>
                            @else
                                {{ $number }}
                            @endif
                        </span>
                        {{ $label }}
                    </li>
                    @if (! $loop->last)
                        <li class="h-0.5 w-12 rounded-sm {{ $done ? 'bg-brand' : 'bg-line' }}" aria-hidden="true"></li>
                    @endif
                @endforeach
            </ol>
        @endif

        {{ $slot }}
    </main>

    {{-- The bakery's footer: deep green under a fresh-green line --}}
    <footer class="mt-16 border-t-4 border-brand bg-deep text-white">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 py-12 sm:grid-cols-2 sm:px-6 lg:grid-cols-4">
            <div class="lg:col-span-2">
                @if ($logo)
                    <span class="inline-block rounded-lg bg-white p-2"><img src="{{ $logo }}" alt="{{ $shop }}" class="h-14 w-auto max-w-40 object-contain"></span>
                @else
                    <p class="text-2xl font-extrabold text-white">{{ $shop }}</p>
                @endif
                <p class="mt-4 max-w-sm text-sm text-white/75">{{ $site->get('tagline') }}</p>
            </div>
            <div>
                <h2 class="text-lg font-bold text-white">Customer Service</h2>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ route('orders.track') }}" class="text-white/75 transition hover:text-brand">Track Order</a></li>
                    <li><a href="{{ route('cart.index') }}" class="text-white/75 transition hover:text-brand">Cart</a></li>
                </ul>
            </div>
            <div>
                <h2 class="text-lg font-bold text-white">Quick Links</h2>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ route('cake-studio.index') }}" class="text-white/75 transition hover:text-brand">Create A Cake</a></li>
                    @if ($phone)
                        <li><a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" class="text-white/75 transition hover:text-brand">{{ $phone }}</a></li>
                    @endif
                    @if ($email)
                        <li><a href="mailto:{{ $email }}" class="text-white/75 wrap-anywhere transition hover:text-brand">{{ $email }}</a></li>
                    @endif
                </ul>
            </div>
        </div>
        <div class="border-t border-white/10">
            <p class="mx-auto max-w-6xl px-4 py-4 text-xs text-white/65 sm:px-6">&copy; {{ now()->year }} {{ $shop }} · Prices in BDT (৳)</p>
        </div>
    </footer>
@endif
</body>
</html>
