<x-studio-layout :title="$design->name.' · Cake designs'" :admin="true">
    @vite('resources/js/cake-3d.js')

    @php
        $cover = $design->frames->first();
        $sides = $design->frames->count();
    @endphp

    <x-back-link :href="route('admin.designs.index')" label="All cake designs" />

    <div class="mt-3">
        <x-admin.header :title="$design->name" description="Its name and price, the photos the 3D cake is built from, and the 3D cake itself: check it after adding photos.">
            <x-slot:actions>
                <a href="{{ route('cake-studio.index', ['design' => $design->id]) }}" target="_blank" rel="noopener" class="btn-outline btn-sm">See it on the shop ↗</a>
            </x-slot:actions>
        </x-admin.header>
    </div>

    <x-admin.alerts />

    <div class="mt-6">
            <section class="panel p-4">
                {{-- Details --}}
                <div class="grid gap-4 sm:grid-cols-[8rem_1fr]">
                    <div class="cake-scene relative aspect-square overflow-hidden rounded-xl border border-line">
                        @if ($cover)
                            <img src="{{ asset($cover->image) }}" alt="{{ $design->name }}" class="cake-scene-item">
                        @endif
                    </div>
                    <div class="min-w-0">
                        <form action="{{ route('admin.designs.update', $design) }}" method="POST" class="grid gap-4 sm:grid-cols-[1fr_12rem] sm:items-end">
                            @csrf
                            @method('PUT')
                            <div>
                                <label for="name-{{ $design->id }}" class="label">Name</label>
                                <input id="name-{{ $design->id }}" name="name" value="{{ $design->name }}" required maxlength="80" class="field">
                            </div>
                            <div>
                                <label for="price-{{ $design->id }}" class="label">Extra price (৳)</label>
                                <input id="price-{{ $design->id }}" name="extra_price" type="number" min="0" step="0.01" value="{{ $design->extra_price }}" required class="field">
                            </div>
                            <label class="flex items-center gap-2 text-sm font-semibold">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" @checked($design->is_active) class="size-4 accent-brand">
                                Customers can pick it
                            </label>
                            @if ($sides > 1)
                                <label class="flex items-center gap-2 text-sm font-semibold sm:col-span-2">
                                    <input type="hidden" name="is_turn" value="0">
                                    <input type="checkbox" name="is_turn" value="1" @checked($design->is_turn) class="size-4 accent-brand">
                                    The side photos go round the cake (360°)
                                    <span class="font-medium text-ink/70">· off: the extra photos are only pictures, the 3D back mirrors the front</span>
                                </label>
                            @endif
                            <div class="flex justify-end">
                                <button type="submit" class="btn-outline btn-sm">Save</button>
                            </div>
                        </form>
                        <p class="mt-3 flex flex-wrap gap-2 text-xs font-semibold">
                            <span class="chip">{{ $design->spins() ? $sides.' side photos · every side photographed' : ($sides > 1 ? $sides.' side photos · not a turn, back mirrored' : '1 side photo · back mirrored') }}</span>
                            <span class="chip">{{ $design->top_photo ? 'Top photo · the top wears it' : 'No top photo' }}</span>
                        </p>
                    </div>
                </div>

                @if ($cover)
                    <div x-data="designFit(@js($design->fitOrDefault()), @js($design->topFitOrDefault()), @js(['image' => asset($cover->image), 'frames' => $design->frames->map(fn ($frame) => asset($frame->image))->values()->all(), 'turn' => $design->spins(), 'frameFits' => $design->frameFits(), 'topImage' => $design->top_image ? asset($design->top_image) : null, 'frontImage' => $design->front_image ? asset($design->front_image) : null, 'topPhoto' => $design->top_photo ? asset($design->top_photo) : null, 'toppings' => array_map(fn (array $topping) => [...$topping, 'image' => $topping['image'] ? asset($topping['image']) : null], $design->toppingList())]))"
                         class="mt-5 grid gap-4 lg:grid-cols-2">
                        {{-- Step 1: the sides --}}
                        <div class="rounded-xl border border-line bg-white p-4">
                            <h3 class="text-sm font-bold"><span class="text-primary">1</span> · Side photos <span class="font-medium text-ink/70">· front first, then going round to the right</span></h3>
                            <ul class="mt-3 flex flex-wrap gap-2">
                                @foreach ($design->frames as $frame)
                                    <li class="relative">
                                        <img src="{{ asset($frame->image) }}" alt="{{ $design->name }}, side photo {{ $loop->iteration }}" class="cake-scene size-20 rounded-xl border border-line object-contain px-3 pt-2 pb-3">
                                        <span class="absolute inset-x-1 bottom-1 rounded-full bg-cocoa/85 px-1.5 text-center text-[0.6rem] font-bold text-white">
                                            {{ $loop->first ? 'Front' : ($design->spins() ? round($loop->index * 360 / $sides).'°' : 'Photo '.$loop->iteration) }}
                                        </span>
                                        @if ($sides > 1)
                                            <form action="{{ route('admin.designs.frames.destroy', [$design, $frame]) }}" method="POST" class="absolute -right-1.5 -top-1.5">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="grid size-6 place-items-center rounded-full border border-line bg-white text-xs font-bold text-ink/80 shadow-sm hover:text-clay"
                                                        aria-label="Remove side photo {{ $loop->iteration }} of {{ $design->name }}">&times;</button>
                                            </form>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                            <form action="{{ route('admin.designs.frames.store', $design) }}" method="POST" enctype="multipart/form-data" class="mt-4 flex flex-wrap items-center gap-3">
                                @csrf
                                <x-admin.file-drop id="frames-{{ $design->id }}" name="frames[]" :multiple="true" required :auto="true" class="w-full" text="Drop more side photos here, or click to choose" />
                            </form>
                            <p class="admin-hint mt-2">Added after the last one. The photos are spaced evenly round the cake, so keep the steps between them the same: 8 to 12 photos give a clean 360°. Where the cake sits is measured in each photo, so a small drift on the turntable is fine.</p>
                        </div>

                        {{-- Step 2: the top --}}
                        <div class="rounded-xl border border-line bg-white p-4">
                            <h3 class="text-sm font-bold"><span class="text-primary">2</span> · Top photo <span class="font-medium text-ink/70">· straight down, front at the bottom</span></h3>
                            @if ($design->top_photo)
                                <div class="mt-3 flex flex-wrap items-start gap-4">
                                    <div class="relative w-40 overflow-hidden rounded-xl border border-line bg-white">
                                        <img src="{{ asset($design->top_photo) }}" alt="{{ $design->name }} from above" class="block h-auto w-full" x-ref="topPhoto"
                                             @load="topAspect = $event.target.naturalWidth / $event.target.naturalHeight">
                                        <svg class="absolute inset-0 h-full w-full" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true" fill="none">
                                            <ellipse :cx="top.x * 100" :cy="top.y * 100" :rx="top.r * 100" :ry="top.r * topAspect * top.oval * 100" stroke="#0ea5e9" stroke-width="2" vector-effect="non-scaling-stroke" />
                                            <ellipse :cx="frontMark.x" :cy="frontMark.y" rx="3" :ry="3 * topAspect" fill="#0ea5e9" />
                                        </svg>
                                    </div>
                                    <div class="min-w-0 flex-1 space-y-3">
                                        <p class="admin-hint">Blue: the cake's top as found; the dot is its front, the side the front photo shows. Off? Use <em>Adjust by hand</em> under the 3D cake.</p>
                                        <form action="{{ route('admin.designs.top-photo.store', $design) }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3">
                                            @csrf
                                            <x-admin.file-drop id="top-{{ $design->id }}" name="top_photo" required :auto="true" class="w-full" text="Drop a new top photo to replace it" />
                                        </form>
                                        <form action="{{ route('admin.designs.top-photo.destroy', $design) }}" method="POST"
                                              onsubmit="return confirm({{ Js::from('Remove the top photo of '.$design->name.'?') }})">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-ink/80 underline underline-offset-4 hover:text-clay">Remove top photo</button>
                                        </form>
                                    </div>
                                </div>
                            @else
                                <p class="admin-hint mt-3">Without one, the top is read from the front photo. With one, the 3D cake's top wears this photo and its toppings are read off it.</p>
                                <form action="{{ route('admin.designs.top-photo.store', $design) }}" method="POST" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-3">
                                    @csrf
                                    <x-admin.file-drop id="top-{{ $design->id }}" name="top_photo" required :auto="true" class="w-full" text="Drop the top photo here, or click to choose" />
                                </form>
                            @endif
                        </div>

                        {{-- Step 3: the 3D cake built from them --}}
                        <details class="rounded-xl border border-line bg-petal/60 p-4 lg:col-span-2" open>
                            <summary class="cursor-pointer text-sm font-bold text-ink">
                                <span class="text-primary">3</span> · 3D cake
                                <span class="font-medium text-ink/80">· {{ $design->fit ? 'built from the photos: check it' : 'not measured yet: press Measure again' }}</span>
                            </summary>
                            <form action="{{ route('admin.designs.fit', $design) }}" method="POST" class="mt-4 grid gap-4 sm:grid-cols-2">
                                @csrf
                                @method('PUT')
                                {{-- While adjusting by hand the pictures stay pinned above the sliders (smaller, side by side), so every change shows as it is made --}}
                                <div class="grid min-w-0 gap-4 sm:col-span-2"
                                     :class="adjusting ? '{{ $design->top_photo ? 'grid-cols-3 max-w-3xl' : 'grid-cols-2 max-w-xl' }} sticky top-16 z-20 mx-auto w-full gap-2! rounded-xl border border-line bg-white/95 p-2 shadow-lift backdrop-blur lg:top-3' : 'sm:grid-cols-2'">
                                <figure class="min-w-0">
                                    <figcaption class="mb-1.5 text-xs font-bold text-ink">Front photo <span x-show="!adjusting" class="font-medium text-ink/80">· blue: where the cake was found</span></figcaption>
                                    <div class="relative overflow-hidden rounded-xl border border-line bg-white">
                                        <img src="{{ asset($cover->image) }}" alt="{{ $design->name }}" class="block h-auto w-full">
                                        <svg class="absolute inset-0 h-full w-full" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true" fill="none">
                                            <g stroke="#0ea5e9" stroke-width="2" vector-effect="non-scaling-stroke">
                                                <ellipse :cx="fit.x * 100" :cy="(fit.top - fit.top_curve) * 100" :rx="fit.r * 100" :ry="fit.top_curve * 100" vector-effect="non-scaling-stroke" />
                                                <path :d="bottomArc" vector-effect="non-scaling-stroke" />
                                                <line :x1="(fit.x - fit.r) * 100" :x2="(fit.x - fit.r) * 100" :y1="(fit.top - fit.top_curve) * 100" :y2="(fit.bottom - fit.bottom_curve) * 100" vector-effect="non-scaling-stroke" />
                                                <line :x1="(fit.x + fit.r) * 100" :x2="(fit.x + fit.r) * 100" :y1="(fit.top - fit.top_curve) * 100" :y2="(fit.bottom - fit.bottom_curve) * 100" vector-effect="non-scaling-stroke" />
                                            </g>
                                        </svg>
                                    </div>
                                </figure>
                                <figure class="min-w-0">
                                    <figcaption class="mb-1.5 text-xs font-bold text-ink">3D cake <span x-show="!adjusting" class="font-medium text-ink/80">· as customers see it</span></figcaption>
                                    <div class="stage-3d relative aspect-square overflow-hidden rounded-xl border border-line">
                                        <div x-ref="stage" class="absolute inset-0 cursor-grab active:cursor-grabbing" tabindex="0" role="group" aria-roledescription="3D cake"
                                             aria-label="{{ $design->name }} in 3D. Drag, or use the arrow keys, to turn it."></div>
                                        <p x-show="status3d" x-text="status3d" x-cloak class="absolute inset-x-3 top-1/2 -translate-y-1/2 text-center text-xs font-semibold text-ink/80"></p>
                                    </div>
                                    <div x-show="!adjusting" class="mt-2 flex flex-wrap gap-2">
                                        <button type="button" @click="front()" :aria-pressed="still" class="chip" :class="still && 'ring-2 ring-brand'">Front, like the photo</button>
                                        <button type="button" @click="turn()" :aria-pressed="!still" class="chip" :class="!still && 'ring-2 ring-brand'">Turn round</button>
                                    </div>
                                </figure>
                                @if ($design->top_photo)
                                    <figure x-show="adjusting" x-cloak class="min-w-0">
                                        <figcaption class="mb-1.5 text-xs font-bold text-ink">Top photo</figcaption>
                                        <div class="relative overflow-hidden rounded-xl border border-line bg-white">
                                            <img src="{{ asset($design->top_photo) }}" alt="{{ $design->name }} from above" class="block h-auto w-full">
                                            <svg class="absolute inset-0 h-full w-full" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true" fill="none">
                                                <ellipse :cx="top.x * 100" :cy="top.y * 100" :rx="top.r * 100" :ry="top.r * topAspect * top.oval * 100" stroke="#0ea5e9" stroke-width="2" vector-effect="non-scaling-stroke" />
                                                <ellipse :cx="frontMark.x" :cy="frontMark.y" rx="3" :ry="3 * topAspect" fill="#0ea5e9" />
                                            </svg>
                                        </div>
                                    </figure>
                                @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-3 sm:col-span-2">
                                    <button type="submit" form="fit-from-photo-{{ $design->id }}" class="btn btn-sm">Measure again</button>
                                    <p class="min-w-0 flex-1 text-xs leading-5 text-ink/80">
                                        Done for you when photos are added: the cake is found in the front photo, the side photos are wrapped round it, the top photo is laid on top,
                                        and what stands on the top (cherries, curls, figures) is cut out and stood on the 3D cake.
                                    </p>
                                </div>

                                {{-- Only if an outline is off: the 3D cake follows the sliders before saving --}}
                                <details class="rounded-xl border border-line bg-white p-3 sm:col-span-2" @toggle="adjusting = $el.open; if (adjusting) front()">
                                    <summary class="cursor-pointer text-xs font-bold text-ink">Adjust by hand <span class="font-medium text-ink/80">· only if a blue outline misses the cake</span></summary>
                                    <p class="mt-3 text-xs font-bold uppercase tracking-[0.16em] text-brown">Front photo</p>
                                    <div class="mt-2 grid gap-3 sm:grid-cols-2">
                                        @foreach (['x' => ['Middle', 0, 1], 'r' => ['Half width', 0.05, \App\Models\CakeDesign::MAX_RADIUS], 'top' => ['Top edge (front)', 0, 1], 'bottom' => ['Bottom edge (front)', 0, 1], 'top_curve' => ['Top curve', 0, 0.3], 'bottom_curve' => ['Bottom curve', 0, 0.3]] as $key => [$label, $min, $max])
                                            <label class="block text-xs font-bold text-ink">
                                                {{ $label }}
                                                <input type="range" name="{{ $key }}" min="{{ $min }}" max="{{ $max }}" step="0.002" x-model.number="fit.{{ $key }}" class="mt-1 w-full accent-brand">
                                            </label>
                                        @endforeach
                                        <p class="text-xs leading-5 text-ink/80 sm:col-span-2">
                                            The ellipse is the top of the cake's side, the lower curve where it meets the board. Leave decorations on top outside the outline.
                                        </p>
                                    </div>
                                    @if ($design->top_photo)
                                        <p class="mt-4 text-xs font-bold uppercase tracking-[0.16em] text-brown">Top photo</p>
                                        <div class="mt-2 grid gap-3 sm:grid-cols-2">
                                            @foreach (['x' => ['Middle (across)', 0, 1, 0.002], 'y' => ['Middle (down)', 0, 1, 0.002], 'r' => ['Size', 0.05, 0.75, 0.002], 'oval' => ['Oval (squash up/down)', 0.4, 1.6, 0.005], 'turn' => ['Turn (front dot)', -180, 180, 1]] as $key => [$label, $min, $max, $step])
                                                <label class="block text-xs font-bold text-ink">
                                                    {{ $label }}
                                                    <input type="range" name="top_{{ $key }}" min="{{ $min }}" max="{{ $max }}" step="{{ $step }}" x-model.number="top.{{ $key }}" class="mt-1 w-full accent-brand">
                                                </label>
                                            @endforeach
                                        </div>
                                    @endif
                                    <div class="mt-3 flex flex-wrap items-center gap-3">
                                        <button type="submit" class="btn-outline btn-sm">Save outline</button>
                                        <button type="button" @click="fit = { ...defaults }" class="text-xs font-semibold text-ink/80 underline underline-offset-4 hover:text-brand">Usual place</button>
                                    </div>
                                </details>
                            </form>
                            <form id="fit-from-photo-{{ $design->id }}" action="{{ route('admin.designs.fit-from-photo', $design) }}" method="POST" class="hidden"
                                  @if ($design->fit) onsubmit="return confirm({{ Js::from('Measure '.$design->name.' from its photos again? This replaces its outline and toppings.') }})" @endif>
                                @csrf
                            </form>

                            {{-- The toppings: modelled in 3D in their color; the 3D cake follows every change before saving --}}
                            <form action="{{ route('admin.designs.toppings.update', $design) }}" method="POST" class="mt-4 rounded-xl border border-line bg-white p-3">
                                @csrf
                                @method('PUT')
                                <div class="flex flex-wrap items-baseline justify-between gap-2">
                                    <p class="text-xs font-bold text-ink">Toppings <span class="font-medium text-ink/80">· found in the photos and built in 3D</span></p>
                                    <button type="button" @click="addRing()" class="text-xs font-semibold text-primary underline underline-offset-4">+ Add a ring</button>
                                </div>
                                <p x-show="!toppings.length" class="admin-hint mt-2">None cut out to stand by themselves. Piping, roses and other toppings lying on the top are raised in 3D from the photo automatically: check the 3D cake. One that still looks flat can be cut out below, or added as a ring.</p>
                                <ul class="mt-2 space-y-2">
                                    <template x-for="(topping, i) in toppings" :key="topping.key">
                                        <li class="grid items-end gap-2 rounded-lg border border-line p-2 text-xs sm:grid-cols-[2.5rem_8rem_4rem_1fr_1fr_1fr_auto]">
                                            <input type="hidden" :name="`toppings[${i}][from]`" :value="topping.from ?? ''" :disabled="topping.from === null">
                                            <label class="block font-bold">Color
                                                <input type="color" :name="`toppings[${i}][color]`" x-model="topping.color" class="mt-1 h-8 w-10 cursor-pointer rounded border border-line">
                                            </label>
                                            <label class="block font-bold">Shape
                                                <select :name="`toppings[${i}][kind]`" x-model="topping.kind" class="field mt-1 !py-1 text-xs">
                                                    <option value="swirl">Cream swirl</option>
                                                    <option value="kiss">Chocolate kiss</option>
                                                    <option value="ball">Ball / cherry</option>
                                                    <option value="cutout" :disabled="!topping.image">Photo cut-out</option>
                                                </select>
                                            </label>
                                            <label class="block font-bold">How many
                                                <input type="number" min="1" max="40" :name="`toppings[${i}][count]`" x-model.number="topping.count" class="field mt-1 !py-1 text-xs">
                                            </label>
                                            <label class="block font-bold">From middle
                                                <input type="range" min="0" max="0.95" step="0.01" :name="`toppings[${i}][ring]`" x-model.number="topping.ring" class="mt-2 w-full accent-brand">
                                            </label>
                                            <label class="block font-bold">Size
                                                <input type="range" min="0.03" max="{{ \App\Services\Images\DesignPhoto\ToppingFinder::MAX_SIZE }}" step="0.01" :name="`toppings[${i}][size]`" x-model.number="topping.size" class="mt-2 w-full accent-brand">
                                            </label>
                                            <label class="block font-bold">Turn
                                                <input type="range" min="0" max="360" step="1" :name="`toppings[${i}][angle]`" x-model.number="topping.angle" class="mt-2 w-full accent-brand">
                                            </label>
                                            <button type="button" @click="toppings.splice(i, 1)" class="grid size-7 place-items-center rounded-full border border-line font-bold text-ink/80 hover:text-clay" :aria-label="`Remove topping ${i + 1}`">&times;</button>
                                        </li>
                                    </template>
                                </ul>
                                <button type="submit" class="btn-outline btn-sm mt-3">Save toppings</button>
                            </form>

                            {{-- A topping the photo reader missed or cut badly: drawn round by hand --}}
                            <details class="mt-4 rounded-xl border border-line bg-white p-3">
                                <summary class="cursor-pointer text-xs font-bold text-ink">Cut a topping out by hand <span class="font-medium text-ink/80">· when one is missing or cut badly</span></summary>
                                <p class="admin-hint mt-2">Draw round the topping: hold and drag, or click point by point. Then press Cut out. Save other topping changes first, and remove a badly cut one from the list above.</p>
                                <div class="relative mt-3 max-w-2xl touch-none cursor-crosshair overflow-hidden rounded-xl border border-line bg-white select-none"
                                     @pointerdown.prevent="tracing = true; $el.setPointerCapture($event.pointerId); tracePoint($event, $el)"
                                     @pointermove="tracing && tracePoint($event, $el)" @pointerup="tracing = false" @pointercancel="tracing = false">
                                    <img src="{{ asset($cover->image) }}" alt="{{ $design->name }}: draw round a topping" class="pointer-events-none block h-auto w-full" draggable="false">
                                    <svg class="pointer-events-none absolute inset-0 h-full w-full" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                                        <polygon :points="trace.map(([x, y]) => `${x * 100},${y * 100}`).join(' ')" fill="#0ea5e9" fill-opacity="0.25" stroke="#0ea5e9" stroke-width="2" vector-effect="non-scaling-stroke" />
                                    </svg>
                                </div>
                                <form action="{{ route('admin.designs.toppings.trace', $design) }}" method="POST" class="mt-3 flex flex-wrap items-center gap-3">
                                    @csrf
                                    <input type="hidden" name="points" :value="JSON.stringify(trace)">
                                    <button type="submit" class="btn btn-sm" :disabled="trace.length < 3">Cut out</button>
                                    <button type="button" @click="trace = []" x-show="trace.length" class="text-xs font-semibold text-ink/80 underline underline-offset-4 hover:text-clay">Start again</button>
                                </form>
                            </details>
                        </details>
                    </div>
                @endif

                <div class="mt-5 flex items-center justify-between gap-4 border-t border-line pt-4 text-xs text-ink/80">
                    <span>Used in {{ $design->customizations_count }} ordered {{ str('cake')->plural($design->customizations_count) }}.</span>
                    <form action="{{ route('admin.designs.destroy', $design) }}" method="POST"
                          onsubmit="return confirm({{ Js::from('Delete '.$design->name.' and its photos? Orders keep its name.') }})">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="underline underline-offset-4 hover:text-clay">Delete design</button>
                    </form>
                </div>
            </section>
    </div>

    <script>
        // The outline of the cake in a design photo, in percent of the photo, and the 3D cake it makes: both follow
        // the sliders; with a top photo, where its round top sits too. design: { image, frames, turn, frameFits, toppings, topImage, topPhoto }.
        function designFit(saved, savedTop, design) {
            let viewer = null; // kept outside Alpine data (Alpine would proxy three.js objects)
            let redraw = null;

            return {
                fit: { ...saved },
                top: { ...savedTop },
                // Editable copies of the toppings; from: which saved topping each was (keeps its cut-out picture).
                toppings: design.toppings.map((topping, i) => ({ ...topping, from: i, key: `t${i}` })),
                topAspect: 1, // the top photo's width per height
                defaults: @js(\App\Models\CakeDesign::DEFAULT_FIT),
                still: true,
                adjusting: false, // "Adjust by hand" is open: the pictures stay pinned above the sliders
                status3d: '',
                trace: [], // the outline being drawn round a topping, [x, y] shares of the front photo
                tracing: false,
                tracePoint(event, box) {
                    const { left, top, width, height } = box.getBoundingClientRect();
                    const share = (value) => Math.round(Math.min(1, Math.max(0, value)) * 10000) / 10000;
                    const point = [share((event.clientX - left) / width), share((event.clientY - top) / height)];
                    const last = this.trace.at(-1);
                    if (this.trace.length < 600 && (!last || Math.hypot(point[0] - last[0], point[1] - last[1]) > 0.004)) this.trace.push(point);
                },
                // A new ring of toppings (chocolate kisses between the swirls, say): edited in place, then saved.
                addRing() {
                    const ring = this.toppings.find((topping) => topping.count > 3);
                    this.toppings.push({
                        image: null, from: null, key: `n${Date.now()}`, kind: 'kiss', color: '#3b2418',
                        count: ring?.count ?? 10, ring: ring?.ring ?? 0.62, size: Math.min(0.25, ring?.size ?? 0.2),
                        angle: ring ? (ring.angle + 180 / ring.count) % 360 : 0,
                    });
                },
                // Where the cake's front is on the top photo (in percent), for the dot.
                get frontMark() {
                    const a = this.top.turn * Math.PI / 180;
                    return { x: (this.top.x - this.top.r * Math.sin(a)) * 100, y: (this.top.y + this.top.r * this.topAspect * this.top.oval * Math.cos(a)) * 100 };
                },
                // The front half of the bottom edge.
                get bottomArc() {
                    const { x, r, bottom, bottom_curve: b } = this.fit;
                    const cy = (bottom - b) * 100;
                    return `M ${(x - r) * 100} ${cy} A ${r * 100} ${b * 100} 0 0 0 ${(x + r) * 100} ${cy}`;
                },
                init() {
                    const shot = this.$refs.topPhoto;
                    if (shot?.complete && shot.naturalHeight) this.topAspect = shot.naturalWidth / shot.naturalHeight;
                    if (!window.canDraw3d()) {
                        this.status3d = 'The 3D preview needs a browser with WebGL.';
                        return;
                    }
                    // Started the first time the panel is open (the stage needs its size).
                    const seen = new IntersectionObserver(async ([entry]) => {
                        if (!entry.isIntersecting) return;
                        seen.disconnect();
                        try {
                            viewer = await (await window.whenCake3d()).create(this.$refs.stage);
                            await this.draw();
                        } catch (error) {
                            this.status3d = 'The 3D preview could not start in this browser.';
                        }
                    });
                    seen.observe(this.$refs.stage);
                    const later = () => {
                        clearTimeout(redraw);
                        redraw = setTimeout(() => this.draw(), 150);
                    };
                    this.$watch('fit', later);
                    this.$watch('top', later);
                    this.$watch('toppings', later);
                },
                async draw() {
                    await viewer?.render({ kg: 2, layers: [], design: { image: design.image, frames: design.frames, turn: design.turn, frameFits: design.frameFits, fit: { ...this.fit }, toppings: this.toppings.map(({ from, key, ...topping }) => topping), topImage: design.topImage, frontImage: design.frontImage, topPhoto: design.topPhoto, topFit: { ...this.top } } });
                    viewer?.showFront(this.still);
                },
                front() {
                    this.still = true;
                    viewer?.showFront(true);
                },
                turn() {
                    this.still = false;
                    viewer?.showFront(false);
                },
            };
        }
    </script>
</x-studio-layout>
