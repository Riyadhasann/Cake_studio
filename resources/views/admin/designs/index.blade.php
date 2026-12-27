<x-studio-layout title="Cake designs" :admin="true">

    <x-admin.header title="Cake designs" description="Finished looks customers can pick for the outside of their cake; they still choose the sponge and cream inside. Upload photos of the cake from every side and from the top: the 3D cake is built from them, toppings included." />

    <x-admin.alerts />

    {{-- Add a design --}}
    <details class="admin-card group/add mt-6" @if ($designs->isEmpty() || $errors->any()) open @endif>
        <summary class="flex cursor-pointer list-none items-center justify-between gap-3">
            <h2 class="text-lg font-bold"><span class="text-primary">+</span> Add a design</h2>
            <span class="text-sm font-semibold text-primary group-open/add:hidden">Show how</span>
        </summary>
        <ol class="mt-3 grid gap-3 text-sm sm:grid-cols-3">
            <li class="inset-box p-3">
                <p class="font-bold"><span class="text-primary">1</span> · Front</p>
                <p class="admin-hint mt-1">The cake on its stand, camera at the cake's height. This is the cover customers see first.</p>
            </li>
            <li class="inset-box p-3">
                <p class="font-bold"><span class="text-primary">2</span> · Going round</p>
                <p class="admin-hint mt-1">Step to the right round the cake, same distance and height: 4, 6 or 8 photos evenly spaced. Number the files (01.jpg, 02.jpg…), front first.</p>
            </li>
            <li class="inset-box p-3">
                <p class="font-bold"><span class="text-primary">3</span> · Top</p>
                <p class="admin-hint mt-1">Straight down onto the cake, with its front at the bottom of the photo. Optional: the 3D cake's top wears it.</p>
            </li>
        </ol>
        <p class="admin-hint mt-3">PNG, JPG or WebP, the whole cake in the middle, seen a little from above. A plain background reads best, but a real room works too. One front photo is enough: roses, piping and other toppings on the top are cut out and raised in 3D by themselves.</p>
        <form action="{{ route('admin.designs.store') }}" method="POST" enctype="multipart/form-data" class="mt-5 grid gap-4 md:grid-cols-2 lg:grid-cols-[1fr_10rem_1fr_1fr_auto] lg:items-end">
            @csrf
            <div>
                <label for="new-name" class="label">Name</label>
                <input id="new-name" name="name" value="{{ old('name') }}" required maxlength="80" class="field" placeholder="e.g. Chocolate Drip">
            </div>
            <div>
                <label for="new-price" class="label">Extra price (৳)</label>
                <input id="new-price" name="extra_price" type="number" min="0" step="0.01" value="{{ old('extra_price', 0) }}" required class="field">
            </div>
            <div>
                <label for="new-frames" class="label">Side photos <span class="font-medium text-ink/70">(front first)</span></label>
                <x-admin.file-drop id="new-frames" name="frames[]" :multiple="true" required text="Drop side photos" />
            </div>
            <div>
                <label for="new-top" class="label">Top photo <span class="font-medium text-ink/70">(optional)</span></label>
                <x-admin.file-drop id="new-top" name="top_photo" text="Drop the top photo" />
            </div>
            <button type="submit" class="btn">Add design</button>
        </form>
    </details>

    {{-- The designs --}}
    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @forelse ($designs as $design)
            @php
                $cover = $design->frames->first();
                $sides = $design->frames->count();
            @endphp
            <a href="{{ route('admin.designs.edit', $design) }}" class="admin-card group flex flex-col gap-3 p-3 transition hover:border-primary/60 hover:shadow-lift">
                <div class="cake-scene relative aspect-square overflow-hidden rounded-lg border border-line">
                    @if ($cover)
                        <img src="{{ asset($cover->image) }}" alt="" class="cake-scene-item" loading="lazy">
                    @endif
                    <span @class(['absolute top-2 left-2 rounded-full px-2.5 py-0.5 text-xs font-bold',
                                  'bg-primary text-white' => $design->is_active,
                                  'bg-white text-text-secondary' => ! $design->is_active])>{{ $design->is_active ? 'On sale' : 'Hidden' }}</span>
                </div>
                <div class="flex items-baseline justify-between gap-2">
                    <p class="truncate font-bold text-ink group-hover:text-primary">{{ $design->name }}</p>
                    <p class="shrink-0 text-sm font-semibold text-deep">{{ (float) $design->extra_price > 0 ? '+৳'.number_format((float) $design->extra_price) : 'No extra' }}</p>
                </div>
                <p class="flex flex-wrap gap-1.5 text-xs font-semibold">
                    <span class="chip">{{ $sides }} side {{ str('photo')->plural($sides) }}{{ $design->spins() ? ' · 360°' : '' }}</span>
                    <span class="chip">{{ $design->top_photo ? 'Top photo' : 'No top photo' }}</span>
                </p>
                <p class="mt-auto text-xs text-text-secondary">In {{ $design->customizations_count }} ordered {{ str('cake')->plural($design->customizations_count) }} · <span class="font-semibold whitespace-nowrap text-primary">Edit →</span></p>
            </a>
        @empty
            <p class="panel p-4 text-sm text-ink/80 sm:col-span-2 lg:col-span-3 xl:col-span-4">No designs yet. Customers only see the plain cake until you add one.</p>
        @endforelse
    </div>
</x-studio-layout>
