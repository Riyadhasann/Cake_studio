<?php

use App\Models\CakeCustomization;
use App\Models\CakeDesign;
use App\Models\CakeSize;
use App\Models\CreamFlavor;
use App\Models\SpongeFlavor;
use App\Models\User;
use App\Services\Images\DesignPhoto\Silhouette;
use App\Services\Images\DesignPhoto\SpacedRing;
use App\Services\Images\DesignPhoto\ToppingShapes;
use App\Services\Images\DesignPhotoReader;
use Database\Seeders\CakeDesignSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');

    $this->size = CakeSize::create(['label' => '2 kg', 'weight_kg' => 2, 'price' => 1800]);
    $this->sponge = SpongeFlavor::create(['name' => 'Chocolate', 'extra_price' => 50, 'is_active' => true]);
    $this->cream = CreamFlavor::create(['name' => 'Butter Cream', 'extra_price' => 0, 'is_active' => true]);

    $this->admin = User::factory()->create();
    $this->admin->forceFill(['is_admin' => true])->save();
});

/** A design with one photo per given file name, stored like an upload. */
function designWithPhotos(string $name, int $photos = 1, float $price = 0, bool $active = true): CakeDesign
{
    $design = CakeDesign::create(['name' => $name, 'extra_price' => $price, 'is_active' => $active]);
    foreach (range(0, $photos - 1) as $position) {
        Storage::disk('public')->put("cake-designs/{$name}-{$position}.webp", 'x');
        $design->frames()->create(['image' => "storage/cake-designs/{$name}-{$position}.webp", 'position' => $position]);
    }

    return $design;
}

function cartPayload(array $extra = []): array
{
    return [
        'cake_size_id' => test()->size->id,
        'layers' => [
            ['sponge_flavor_id' => test()->sponge->id, 'cream_flavor_id' => test()->cream->id],
            ['sponge_flavor_id' => test()->sponge->id, 'cream_flavor_id' => test()->cream->id],
        ],
        'quantity' => 1,
        ...$extra,
    ];
}

test('the seeder adds the four bundled designs once, each with its photo', function () {
    $this->seed(CakeDesignSeeder::class);
    $this->seed(CakeDesignSeeder::class);

    $designs = CakeDesign::ordered()->with('frames')->get();
    expect($designs->pluck('name')->all())->toBe(array_keys(CakeDesignSeeder::DESIGNS))
        ->and($designs->every(fn (CakeDesign $design) => $design->frames->count() === 1))->toBeTrue()
        ->and($designs->first()->fitOrDefault())->toEqual(CakeDesignSeeder::FITS['Caramel Chocolate Drip'])
        // Every bundled design has its toppings cut out, stored and placed
        ->and($designs->every(fn (CakeDesign $design) => count($design->toppingList()) === count(CakeDesignSeeder::TOPPINGS[$design->name])))->toBeTrue();
    Storage::disk('public')->assertExists(substr($designs->first()->toppingList()[0]['image'], strlen('storage/')));

    Storage::disk('public')->assertExists(substr($designs->first()->frames->first()->image, strlen('storage/')));
});

test('the design page offers active designs that have a photo, with every photo in spin order', function () {
    $spinning = designWithPhotos('Drip', photos: 3, price: 250);
    designWithPhotos('Hidden', active: false);
    CakeDesign::create(['name' => 'No photo yet', 'extra_price' => 0, 'is_active' => true]);

    $response = $this->get(route('cake-studio.index'))->assertOk()->assertSee('Pick a design');

    expect($response->viewData('designs')->all())->toBe([[
        'id' => $spinning->id,
        'name' => 'Drip',
        'extra_price' => '250.00',
        'frames' => collect(range(0, 2))->map(fn ($i) => asset("storage/cake-designs/Drip-{$i}.webp"))->all(),
        // Three photos make a turn; none of them measured yet
        'turn' => true,
        'frame_fits' => [null, null, null],
        // Not fitted yet: the 3D cake wears the photo from the usual place, with no toppings stood on it
        'fit' => CakeDesign::DEFAULT_FIT,
        'toppings' => [],
        'top_image' => null,
        'front_image' => null,
        // No top photo: the top is read from the cover
        'top_photo' => null,
        'top_fit' => CakeDesign::DEFAULT_TOP_FIT,
    ]]);
});

test('admin fits a design photo for the 3D cake, which the design page then uses', function () {
    $design = designWithPhotos('Drip');
    $fit = ['x' => 0.49, 'r' => 0.42, 'top' => 0.34, 'bottom' => 0.65, 'top_curve' => 0.05, 'bottom_curve' => 0.08];

    $this->actingAs($this->admin)
        ->put(route('admin.designs.fit', $design), $fit)
        ->assertRedirectContains('/admin/designs/')
        ->assertSessionHasNoErrors();

    expect($design->fresh()->fitOrDefault())->toEqual($fit)
        ->and($this->get(route('cake-studio.index'))->viewData('designs')->first()['fit'])->toEqual($fit);

    // The bottom edge must be below the top edge, and the cake no wider than the photo
    $this->actingAs($this->admin)
        ->put(route('admin.designs.fit', $design), [...$fit, 'bottom' => 0.3, 'r' => 0.9])
        ->assertSessionHasErrors(['bottom', 'r']);
    $this->actingAs(User::factory()->create())->put(route('admin.designs.fit', $design), $fit)->assertForbidden();
});

test('a picked design adds its price on the server and is saved with the order', function () {
    $design = designWithPhotos('Drip', price: 250);

    $this->postJson(route('cart.add'), cartPayload(['cake_design_id' => $design->id]))->assertOk();

    $item = session('cake_cart')[0];
    // 1800 for the size, 2 × 50 for the chocolate sponges, 250 for the design
    expect($item['price'])->toEqual(2150.0)
        ->and($item['design_name'])->toBe('Drip');

    $this->post(route('cart.place-order'), [
        'customer_name' => 'Mina', 'customer_phone' => '01700000000', 'customer_address' => 'Dhaka',
        'delivery_date' => now()->addDays(3)->toDateString(),
    ])->assertRedirect();

    $cake = CakeCustomization::sole();
    expect($cake->cake_design_id)->toBe($design->id)
        ->and($cake->design_name)->toBe('Drip')
        ->and((float) $cake->price)->toBe(2150.0);
});

test('a plain cake has no design, and a hidden design is refused', function () {
    $hidden = designWithPhotos('Hidden', price: 999, active: false);

    $this->postJson(route('cart.add'), cartPayload())->assertOk();
    expect(session('cake_cart')[0]['design_name'])->toBeNull()
        ->and(session('cake_cart')[0]['price'])->toEqual(1900.0);

    $this->postJson(route('cart.add'), cartPayload(['cake_design_id' => $hidden->id]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('cake_design_id');
});

test('admin adds a design with photos, saved as WebP in file-name order', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.designs.store'), [
            'name' => 'Rose Drip',
            'extra_price' => 300,
            'frames' => [
                UploadedFile::fake()->image('frame-10.png', 400, 400),
                UploadedFile::fake()->image('frame-2.png', 400, 400),
                UploadedFile::fake()->image('frame-1.png', 400, 400),
            ],
        ])
        ->assertRedirectContains('/admin/designs/')
        ->assertSessionHasNoErrors();

    $design = CakeDesign::with('frames')->sole();
    expect($design->name)->toBe('Rose Drip')
        ->and((float) $design->extra_price)->toBe(300.0)
        ->and($design->frames->pluck('position')->all())->toBe([0, 1, 2])
        ->and($design->frames->every(fn ($frame) => str_starts_with($frame->image, 'storage/cake-designs/') && str_ends_with($frame->image, '.webp')))->toBeTrue();
});

test('admin adds and removes photos, but a design keeps at least one', function () {
    $design = designWithPhotos('Drip');

    $this->actingAs($this->admin)
        ->post(route('admin.designs.frames.store', $design), ['frames' => [UploadedFile::fake()->image('next.png', 400, 400)]])
        ->assertSessionHasNoErrors();
    expect($design->frames()->pluck('position')->all())->toBe([0, 1]);

    $first = $design->frames()->first();
    $this->actingAs($this->admin)->delete(route('admin.designs.frames.destroy', [$design, $first]))->assertRedirect();
    Storage::disk('public')->assertMissing('cake-designs/Drip-0.webp');

    $last = $design->frames()->sole();
    $this->actingAs($this->admin)->delete(route('admin.designs.frames.destroy', [$design, $last]))->assertSessionHasErrors('frames');
    expect($design->frames()->count())->toBe(1);
});

test('deleting a design removes its photos but orders keep its name', function () {
    $design = designWithPhotos('Drip');
    $this->postJson(route('cart.add'), cartPayload(['cake_design_id' => $design->id]));
    $this->post(route('cart.place-order'), [
        'customer_name' => 'Mina', 'customer_phone' => '01700000000', 'customer_address' => 'Dhaka',
        'delivery_date' => now()->addDays(3)->toDateString(),
    ]);

    $this->actingAs($this->admin)->delete(route('admin.designs.destroy', $design))->assertRedirect();

    expect(CakeDesign::count())->toBe(0)
        ->and(CakeCustomization::sole()->cake_design_id)->toBeNull()
        ->and(CakeCustomization::sole()->design_name)->toBe('Drip');
    Storage::disk('public')->assertMissing('cake-designs/Drip-0.webp');
});

test('admin can rename, reprice and hide a design; customers cannot reach the page', function () {
    $design = designWithPhotos('Drip');

    $this->actingAs($this->admin)
        ->put(route('admin.designs.update', $design), ['name' => 'Chocolate Drip', 'extra_price' => 120, 'is_active' => 0])
        ->assertSessionHasNoErrors();
    expect($design->fresh())->name->toBe('Chocolate Drip')->is_active->toBeFalse();

    $this->actingAs($this->admin)->get(route('admin.designs.index'))->assertOk()->assertSee('Chocolate Drip');
    $this->actingAs(User::factory()->create())->get(route('admin.designs.index'))->assertForbidden();
});

test('the design page hands the 3D cake the cut-out toppings and the top with them painted out', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.designs.store'), ['name' => 'Cherry', 'extra_price' => 0, 'frames' => [bundledPhotoUpload()]]);
    $design = CakeDesign::sole();

    $page = $this->get(route('cake-studio.index'))->viewData('designs')->first();
    expect($page['toppings'][0]['image'])->toBe(asset($design->toppingList()[0]['image']))
        ->and($page['top_image'])->toBe(asset($design->top_image));

    // Toppings are only cut out automatically: the admin page has nothing to add or remove them with
    $this->actingAs($this->admin)->get(route('admin.designs.edit', $design))->assertOk()->assertDontSee('Toppings found in the photo');
});

test('admin adds a design with side photos and a top photo, whose round top is found', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.designs.store'), [
            'name' => 'Cherry',
            'extra_price' => 0,
            'frames' => [bundledPhotoUpload()],
            'top_photo' => topPhotoUpload(),
        ])
        ->assertRedirectContains('/admin/designs/')
        ->assertSessionHasNoErrors();

    $design = CakeDesign::sole();
    expect($design->top_photo)->toStartWith('storage/cake-designs/')
        ->and($design->topFitOrDefault())->toEqualWithDelta(['x' => 0.5, 'y' => 0.5, 'r' => 0.35, 'turn' => 0.0, 'oval' => 1.0], 0.02);
    Storage::disk('public')->assertExists(substr($design->top_photo, strlen('storage/')));

    $page = $this->get(route('cake-studio.index'))->viewData('designs')->first();
    expect($page['top_photo'])->toBe(asset($design->top_photo))
        ->and($page['top_fit'])->toEqual($design->topFitOrDefault());

    $this->actingAs($this->admin)->get(route('admin.designs.edit', $design))->assertOk()->assertSee('Top photo · the top wears it');
});

test('admin adds, adjusts, replaces and removes a top photo', function () {
    $design = designWithPhotos('Drip');
    $fit = ['x' => 0.49, 'r' => 0.42, 'top' => 0.34, 'bottom' => 0.65, 'top_curve' => 0.05, 'bottom_curve' => 0.08];
    $top = ['top_x' => 0.48, 'top_y' => 0.52, 'top_r' => 0.4, 'top_turn' => 90, 'top_oval' => 0.8];

    // Without a top photo there is no top fit to save
    $this->actingAs($this->admin)->put(route('admin.designs.fit', $design), [...$fit, ...$top])->assertSessionHasNoErrors();
    expect($design->fresh()->top_fit)->toBeNull();

    $this->actingAs($this->admin)
        ->post(route('admin.designs.top-photo.store', $design), ['top_photo' => topPhotoUpload()])
        ->assertRedirectContains('/admin/designs/')
        ->assertSessionHasNoErrors();
    $first = $design->fresh()->top_photo;

    $this->actingAs($this->admin)->put(route('admin.designs.fit', $design), [...$fit, ...$top])->assertSessionHasNoErrors();
    expect($design->fresh()->topFitOrDefault())->toEqual(['x' => 0.48, 'y' => 0.52, 'r' => 0.4, 'turn' => 90.0, 'oval' => 0.8]);
    $this->actingAs($this->admin)->put(route('admin.designs.fit', $design), [...$fit, ...$top, 'top_turn' => 400])->assertSessionHasErrors('top_turn');
    $this->actingAs($this->admin)->put(route('admin.designs.fit', $design), [...$fit, ...$top, 'top_oval' => 3])->assertSessionHasErrors('top_oval');

    // Replacing it deletes the old file
    $this->actingAs($this->admin)->post(route('admin.designs.top-photo.store', $design), ['top_photo' => topPhotoUpload()])->assertSessionHasNoErrors();
    Storage::disk('public')->assertMissing(substr($first, strlen('storage/')));

    $second = $design->fresh()->top_photo;
    $this->actingAs($this->admin)->delete(route('admin.designs.top-photo.destroy', $design))->assertRedirect();
    expect($design->fresh())->top_photo->toBeNull()->top_fit->toBeNull();
    Storage::disk('public')->assertMissing(substr($second, strlen('storage/')));

    $this->actingAs($this->admin)->post(route('admin.designs.top-photo.store', $design), [])->assertSessionHasErrors('top_photo');
    $this->actingAs(User::factory()->create())->post(route('admin.designs.top-photo.store', $design), ['top_photo' => topPhotoUpload()])->assertForbidden();
});

/** A photo straight down onto a cake: a round top filling 70% of a white 400 × 400 picture. */
function topPhotoUpload(): UploadedFile
{
    $image = imagecreatetruecolor(400, 400);
    imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
    imagefilledellipse($image, 200, 200, 280, 280, imagecolorallocate($image, 120, 60, 30));
    $file = tempnam(sys_get_temp_dir(), 'top').'.png';
    imagepng($image, $file);

    return new UploadedFile($file, 'top.png', 'image/png', null, true);
}

/** A bundled design photo (cake on the stand, transparent background) as an upload. */
function bundledPhotoUpload(string $file = 'design-2.webp'): UploadedFile
{
    $copy = tempnam(sys_get_temp_dir(), 'design');
    copy(database_path("seeders/images/designs/{$file}"), $copy);

    return new UploadedFile($copy, $file, 'image/webp', null, true);
}

test('a design photo is measured like the bundled designs were fitted by hand, toppings cut out', function () {
    $reading = app(DesignPhotoReader::class)->read(database_path('seeders/images/designs/design-2.webp'));
    $fit = CakeDesignSeeder::FITS['Black Forest Cherry'];

    expect($reading)->not->toBeNull()
        ->and($reading['fit']['x'])->toEqualWithDelta($fit['x'], 0.01)
        ->and($reading['fit']['r'])->toEqualWithDelta($fit['r'], 0.01)
        ->and($reading['fit']['top'])->toEqualWithDelta($fit['top'], 0.03)
        ->and($reading['fit']['bottom'])->toEqualWithDelta($fit['bottom'], 0.04)
        // The cherries standing on the top, at the back
        ->and($reading['toppings'])->not->toBeEmpty()
        ->and(imagecreatefromstring($reading['toppings'][0]['webp']))->toBeInstanceOf(GdImage::class);

    // The photo with the cherries painted out of the top, for the 3D cake's top
    expect(imagecreatefromstring((string) $reading['top']))->toBeInstanceOf(GdImage::class);

    // A photo with no cake standing out from its background can't be read
    expect(app(DesignPhotoReader::class)->read(UploadedFile::fake()->image('plain.png', 400, 400)->getRealPath()))->toBeNull();
});

test('a new design is fitted for 3D from its photo, and can be measured again', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.designs.store'), ['name' => 'Cherry', 'extra_price' => 0, 'frames' => [bundledPhotoUpload()]])
        ->assertRedirectContains('/admin/designs/')
        ->assertSessionHasNoErrors();

    $design = CakeDesign::sole();
    $toppings = $design->toppingList();
    expect($design->fit)->not->toBeNull()
        ->and($design->fitOrDefault()['r'])->toEqualWithDelta(CakeDesignSeeder::FITS['Black Forest Cherry']['r'], 0.01)
        ->and($toppings)->not->toBeEmpty();
    Storage::disk('public')->assertExists(substr($toppings[0]['image'], strlen('storage/')));

    // Its 3D view opens on the admin page, the photo beside the 3D cake
    $this->actingAs($this->admin)
        ->get(route('admin.designs.edit', $design))
        ->assertOk()
        ->assertSee('built from the photos: check it')
        ->assertSee('Measure again')
        ->assertSee('designFit(', false);

    // Measuring again replaces the toppings and removes the old cut-outs
    $this->actingAs($this->admin)
        ->post(route('admin.designs.fit-from-photo', $design))
        ->assertRedirectContains('/admin/designs/')
        ->assertSessionHasNoErrors();
    Storage::disk('public')->assertMissing(substr($toppings[0]['image'], strlen('storage/')));
    expect($design->fresh()->toppingList())->toHaveCount(count($toppings));

    // A photo that can't be read keeps the design as it was
    $plain = designWithPhotos('Plain');
    $this->actingAs($this->admin)->post(route('admin.designs.fit-from-photo', $plain))->assertSessionHasErrors('fit');
    expect($plain->fresh()->fit)->toBeNull();
    $this->actingAs(User::factory()->create())->post(route('admin.designs.fit-from-photo', $design))->assertForbidden();
});

/** A photo straight down onto a chocolate top with a ring of eight cream swirls, as WebP contents. */
function swirlRingTop(): string
{
    $image = imagecreatetruecolor(400, 400);
    imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
    imagefilledellipse($image, 200, 200, 360, 360, imagecolorallocate($image, 90, 50, 30));
    foreach (range(0, 7) as $i) {
        $angle = deg2rad(10 + $i * 45);
        imagefilledellipse($image, (int) round(200 + sin($angle) * 110), (int) round(200 + cos($angle) * 110), 50, 50, imagecolorallocate($image, 245, 235, 215));
    }
    ob_start();
    imagewebp($image, null, 95);

    return (string) ob_get_clean();
}

test('a top photo shows its toppings: a ring of cream swirls becomes one ring of 3D swirls', function () {
    $file = tempnam(sys_get_temp_dir(), 'top').'.webp';
    file_put_contents($file, swirlRingTop());

    $toppings = app(DesignPhotoReader::class)->readTopToppings($file, ['x' => 0.5, 'y' => 0.5, 'r' => 0.45, 'turn' => 0.0]);

    expect($toppings)->toHaveCount(1)
        ->and($toppings[0])->kind->toBe('swirl')->count->toBe(8)
        // 110 px out on a top of 180 px: about 0.61 of the radius; 50 px wide: about 0.28 of it
        ->and($toppings[0]['ring'])->toEqualWithDelta(0.61, 0.05)
        ->and($toppings[0]['size'])->toEqualWithDelta(0.3, 0.06)
        ->and($toppings[0]['angle'])->toEqualWithDelta(10, 4)
        ->and(hexdec(substr($toppings[0]['color'], 1, 2)))->toBeGreaterThan(200);
});

test('a topping cut out of the front photo is told apart: swirls and balls are modelled, groups stay pictures', function () {
    $shapes = app(ToppingShapes::class);
    $cut = fn (int $w, int $h, array $rgb, bool $round = true) => tap(imagecreatetruecolor($w, $h), function (GdImage $image) use ($w, $h, $rgb, $round) {
        imagealphablending($image, false);
        imagefill($image, 0, 0, 127 << 24);
        $color = imagecolorallocate($image, ...$rgb);
        $round ? imagefilledellipse($image, intdiv($w, 2), intdiv($h, 2), $w, $h, $color) : imagefilledrectangle($image, 0, 0, $w - 1, $h - 1, $color);
    });

    expect($shapes->describe($cut(60, 50, [245, 238, 225]), 0.3))->toBe(['kind' => 'swirl', 'color' => '#f5eee1'])
        ->and($shapes->describe($cut(60, 60, [200, 20, 30]), 0.3)['kind'])->toBe('ball')
        ->and($shapes->describe($cut(60, 70, [50, 30, 20]), 0.3)['kind'])->toBe('kiss')
        // Spanning most of the top: several toppings in one picture
        ->and($shapes->describe($cut(60, 50, [245, 238, 225]), 0.9)['kind'])->toBe('cutout');
});

test('admin corrects the toppings: shape, color and count, an added ring, a removed cut-out', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.designs.store'), ['name' => 'Cherry', 'extra_price' => 0, 'frames' => [bundledPhotoUpload()]]);
    $design = CakeDesign::sole();
    $cutouts = $design->toppingList();
    expect($cutouts)->not->toBeEmpty();

    $this->actingAs($this->admin)
        ->put(route('admin.designs.toppings.update', $design), ['toppings' => [
            ['kind' => 'kiss', 'color' => '#3B2418', 'count' => 10, 'ring' => 0.62, 'size' => 0.2, 'angle' => 18],
        ]])
        ->assertRedirectContains('/admin/designs/')
        ->assertSessionHasNoErrors();

    expect($design->fresh()->toppingList())->toBe([
        ['image' => null, 'count' => 10, 'ring' => 0.62, 'size' => 0.2, 'angle' => 18.0, 'kind' => 'kiss', 'color' => '#3b2418'],
    ]);
    // The cut-outs left out are deleted
    Storage::disk('public')->assertMissing(substr($cutouts[0]['image'], strlen('storage/')));

    // A picture-less topping can't become a photo cut-out, and nonsense is refused
    $this->actingAs($this->admin)->put(route('admin.designs.toppings.update', $design), ['toppings' => [
        ['from' => 0, 'kind' => 'cutout', 'color' => '#3b2418', 'count' => 10, 'ring' => 0.62, 'size' => 0.2, 'angle' => 18],
    ]])->assertSessionHasNoErrors();
    expect($design->fresh()->toppingList()[0]['kind'])->toBe('kiss');
    $this->actingAs($this->admin)->put(route('admin.designs.toppings.update', $design), ['toppings' => [
        ['kind' => 'star', 'color' => 'brown', 'count' => 0, 'ring' => 2, 'size' => 0, 'angle' => 400],
    ]])->assertSessionHasErrors(['toppings.0.kind', 'toppings.0.color', 'toppings.0.count', 'toppings.0.ring', 'toppings.0.size', 'toppings.0.angle']);

    // Removing them all
    $this->actingAs($this->admin)->put(route('admin.designs.toppings.update', $design), [])->assertSessionHasNoErrors();
    expect($design->fresh()->toppingList())->toBe([]);
    $this->actingAs(User::factory()->create())->put(route('admin.designs.toppings.update', $design), [])->assertForbidden();
});

test('a cake photographed without a stand is measured from its own side', function () {
    // A cake with a ring of rosettes as wide as its side round the rim, cropped at the photo's edges, on white
    $image = imagecreatetruecolor(300, 300);
    imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
    $brown = imagecolorallocate($image, 80, 45, 30);
    imagefilledellipse($image, 150, 240, 300, 60, $brown); // bottom
    imagefilledrectangle($image, 0, 150, 299, 240, $brown); // side
    imagefilledellipse($image, 150, 150, 300, 60, imagecolorallocate($image, 110, 70, 50)); // top
    foreach (range(0, 9) as $i) {
        imagefilledellipse($image, 15 + $i * 30, 110, 34, 40, imagecolorallocate($image, 240, 230, 210)); // rosettes
    }
    $file = tempnam(sys_get_temp_dir(), 'side').'.png';
    imagepng($image, $file);

    $fit = app(DesignPhotoReader::class)->read($file)['fit'];

    // The side runs from the top's front edge (180 px) to the bottom's (270 px), not along the rosettes (110 px)
    expect($fit['top'])->toEqualWithDelta(0.58, 0.06)
        ->and($fit['bottom'])->toEqualWithDelta(0.9, 0.03)
        ->and($fit['x'])->toEqualWithDelta(0.5, 0.02);
});

test('the designs page lists every design as a card, each opening its own editor', function () {
    $drip = designWithPhotos('Drip');
    $hidden = designWithPhotos('Plain Rose');
    $hidden->update(['is_active' => false]);

    $this->actingAs($this->admin)->get(route('admin.designs.index'))->assertOk()
        ->assertSee(route('admin.designs.edit', $drip), false)
        ->assertSee(route('admin.designs.edit', $hidden), false)
        ->assertSee('On sale')->assertSee('Hidden')
        ->assertDontSee('designFit(', false);

    $this->get(route('admin.designs.edit', $drip))->assertOk()
        ->assertSee('Drip')->assertSee('Measure again')->assertSee('designFit(', false)
        ->assertDontSee('Plain Rose');

    $this->delete(route('admin.designs.destroy', $drip))->assertRedirect(route('admin.designs.index'));
    $this->get(route('admin.designs.edit', $drip))->assertNotFound();
});

test('deleting the front photo measures the 3D cake again from the photo that is now the front', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.designs.store'), ['name' => 'Cherry', 'extra_price' => 0, 'frames' => [bundledPhotoUpload('design-2.webp'), bundledPhotoUpload('design-4.webp')]])
        ->assertSessionHasNoErrors();
    $design = CakeDesign::with('frames')->sole();
    [$cover, $next] = $design->frames->all();
    $oldTop = $design->top_image;
    $oldToppings = array_filter(array_column($design->toppingList(), 'image'));

    $this->actingAs($this->admin)
        ->delete(route('admin.designs.frames.destroy', [$design, $cover]))
        ->assertRedirect(route('admin.designs.edit', $design))
        ->assertSessionHas('success', fn (string $message) => str_contains($message, 'measured again'));

    $design->refresh();
    $expected = app(DesignPhotoReader::class)->readFit(database_path('seeders/images/designs/design-4.webp'));
    expect($design->frames()->sole()->is($next))->toBeTrue()
        ->and($design->fitOrDefault()['x'])->toEqualWithDelta($expected['x'], 0.001)
        ->and($design->fitOrDefault()['r'])->toEqualWithDelta($expected['r'], 0.001);
    // The old cover's cut-outs and painted top are gone with it
    foreach (array_filter([$oldTop, ...$oldToppings]) as $image) {
        Storage::disk('public')->assertMissing(substr($image, strlen('storage/')));
    }
});

test('deleting a photo that is not the front keeps the 3D fit as it was', function () {
    $design = designWithPhotos('Drip', photos: 2);
    $fit = ['x' => 0.49, 'r' => 0.42, 'top' => 0.34, 'bottom' => 0.65, 'top_curve' => 0.05, 'bottom_curve' => 0.08];
    $design->update(['fit' => $fit]);

    $this->actingAs($this->admin)
        ->delete(route('admin.designs.frames.destroy', [$design, $design->frames()->get()->last()]))
        ->assertSessionHasNoErrors();

    expect($design->fresh()->fitOrDefault())->toEqual($fit);
});

test('each side photo is measured, so the 3D turn reads every photo where its cake is', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.designs.store'), ['name' => 'Cherry', 'extra_price' => 0, 'frames' => [bundledPhotoUpload('design-2.webp')]]);
    $design = CakeDesign::sole();
    $this->actingAs($this->admin)
        ->post(route('admin.designs.frames.store', $design), ['frames' => [bundledPhotoUpload('design-4.webp')]])
        ->assertSessionHasNoErrors();

    $reader = app(DesignPhotoReader::class);
    $fits = $design->load('frames')->frameFits();
    expect($fits)->toHaveCount(2)
        ->and($fits[0]['r'])->toEqualWithDelta($reader->readFit(database_path('seeders/images/designs/design-2.webp'))['r'], 0.001)
        ->and($fits[1]['r'])->toEqualWithDelta($reader->readFit(database_path('seeders/images/designs/design-4.webp'))['r'], 0.001)
        ->and($this->get(route('cake-studio.index'))->viewData('designs')->first()['frame_fits'])->toEqual($fits);

    // A photo with no cake standing out can't be measured: it is read with the design's fit
    expect($reader->readFit(UploadedFile::fake()->image('plain.png', 400, 400)->getRealPath()))->toBeNull();
});

test('admin says whether the side photos are a 360° turn or only extra pictures', function () {
    $design = designWithPhotos('Drip', photos: 2);
    $designs = fn () => $this->get(route('cake-studio.index'))->viewData('designs');
    expect($designs()->first()['turn'])->toBeTrue();

    $this->actingAs($this->admin)
        ->get(route('admin.designs.edit', $design))
        ->assertSee('The side photos go round the cake (360°)');

    $this->actingAs($this->admin)
        ->put(route('admin.designs.update', $design), ['name' => 'Drip', 'extra_price' => 0, 'is_active' => 1, 'is_turn' => 0])
        ->assertSessionHasNoErrors();
    expect($design->fresh()->is_turn)->toBeFalse()
        ->and($designs()->first()['turn'])->toBeFalse();

    // Saving the details without the switch (one photo: it isn't shown) leaves it as it was
    $this->actingAs($this->admin)
        ->put(route('admin.designs.update', $design), ['name' => 'Drip', 'extra_price' => 0, 'is_active' => 1]);
    expect($design->fresh()->is_turn)->toBeFalse();

    // One photo is never a turn
    designWithPhotos('Single');
    expect($designs()->firstWhere('name', 'Single')['turn'])->toBeFalse();
});

test('admin cuts a topping out by drawing round it on the front photo', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.designs.store'), ['name' => 'Cherry', 'extra_price' => 0, 'frames' => [bundledPhotoUpload()]]);
    $design = CakeDesign::sole();
    $before = $design->toppingList();
    $oldTop = $design->top_image;
    $fit = $design->fitOrDefault();

    // A box over the middle of the top, reaching up past its back edge
    $middle = $fit['top'] - $fit['top_curve'];
    $box = [[$fit['x'] - 0.1, $middle - 0.12], [$fit['x'] + 0.1, $middle - 0.12], [$fit['x'] + 0.1, $middle], [$fit['x'] - 0.1, $middle]];
    $this->actingAs($this->admin)
        ->post(route('admin.designs.toppings.trace', $design), ['points' => json_encode($box)])
        ->assertRedirectContains("/admin/designs/{$design->id}")
        ->assertSessionHasNoErrors();

    $design->refresh();
    $toppings = $design->toppingList();
    expect($toppings)->toHaveCount(count($before) + 1)
        ->and(array_slice($toppings, 0, -1))->toEqual($before)
        ->and(end($toppings))->kind->toBe('cutout')->count->toBe(1)
        ->and(end($toppings)['ring'])->toBeLessThan(0.35)
        ->and($design->top_image)->not->toBeNull()->not->toBe($oldTop);
    Storage::disk('public')->assertExists(substr(end($toppings)['image'], strlen('storage/')));
    Storage::disk('public')->assertExists(substr($design->top_image, strlen('storage/')));

    // Nothing drawn, nonsense, or an outline with nothing in it changes nothing
    foreach (['[]', 'nonsense', '[[0,0],[2,0],[1,1]]', '[[0.5,0.5],[0.5,0.5],[0.5,0.5]]'] as $points) {
        $this->actingAs($this->admin)->post(route('admin.designs.toppings.trace', $design), ['points' => $points])->assertSessionHasErrors();
    }
    expect($design->fresh()->toppingList())->toEqual($toppings);
    $this->actingAs(User::factory()->create())->post(route('admin.designs.toppings.trace', $design), ['points' => json_encode($box)])->assertForbidden();
});

/** A chocolate cake with a cream band on white, cut off left and right, 10 swirls and 10 kisses in turn round its rim. */
function rimRingPhoto(bool $toppings = true): string
{
    $image = imagecreatetruecolor(400, 400);
    imagefill($image, 0, 0, 0xFEFEFE);
    [$cx, $r] = [200, 208];
    imagefilledellipse($image, $cx, 300, 2 * $r, 110, 0x3A1D14);
    imagefilledrectangle($image, 0, 160, 399, 300, 0x3A1D14);
    // The band is nearly as white as the background, under a chocolate top.
    for ($y = 185; $y >= 160; $y--) {
        imagefilledellipse($image, $cx, $y, 2 * $r, 90, 0xF3ECDD);
    }
    imagefilledellipse($image, $cx, 160, 2 * $r, 90, 0x5A2E22);
    if ($toppings) {
        $ring = [];
        for ($k = 0; $k < 20; $k++) {
            $a = deg2rad(18 * $k);
            $ring[] = [cos($a), sin($a), $k % 2 === 0];
        }
        usort($ring, fn (array $one, array $other) => $one[0] <=> $other[0]); // the back ones first
        foreach ($ring as [$toward, $across, $swirl]) {
            $near = 1 / (1 - 0.82 * $toward / 5);
            $x = (int) ($cx + 0.82 * $r * $across * $near);
            $y = (int) (160 + 0.82 * 45 * $toward);
            $half = (int) (($swirl ? 36 : 21) * $near);
            imagefilledpolygon($image, [$x - $half, $y + 6, $x + $half, $y + 6, $x + (int) ($half * 0.6), $y - $half, $x, $y - (int) (1.5 * $half), $x - (int) ($half * 0.6), $y - $half], $swirl ? 0xF6EEDC : 0x3C1A12);
        }
    }
    $file = tempnam(sys_get_temp_dir(), 'ring').'.png';
    imagepng($image, $file);

    return $file;
}

test('swirls and kisses taking turns round the rim are read as two rings, on the real top edge', function () {
    $reading = app(DesignPhotoReader::class)->read(rimRingPhoto());

    expect($reading)->not->toBeNull()
        ->and($reading['toppings'])->toHaveCount(2)
        // Each wears its own picture from the photo: the pale swirl first, then the dark kiss.
        ->and(array_column($reading['toppings'], 'kind'))->toBe(['cutout', 'cutout'])
        ->and(array_map(fn (array $topping) => imagecreatefromstring($topping['webp']) !== false, $reading['toppings']))->toBe([true, true])
        ->and(hexdec(substr($reading['toppings'][0]['color'], 1, 2)))->toBeGreaterThan(200)
        ->and(hexdec(substr($reading['toppings'][1]['color'], 1, 2)))->toBeLessThan(100)
        ->and($reading['toppings'][0]['count'])->toBeBetween(9, 11)
        ->and($reading['toppings'][1]['count'])->toBe($reading['toppings'][0]['count'])
        ->and($reading['top'])->not->toBeNull()
        // The band's upper edge in front (row 205), though the band is as pale as the background.
        ->and($reading['fit']['top'])->toBeBetween(0.48, 0.55)
        ->and($reading['fit']['r'])->toBeGreaterThan(0.5);
});

test('a cake without toppings round its rim gets no ring', function () {
    expect(app(DesignPhotoReader::class)->read(rimRingPhoto(false))['toppings'])->toBe([]);
});

/** A cake photographed in a room: curtains, a table and a plate behind a drum with piping round its rim. */
function roomPhoto(bool $withCake = true): string
{
    $photo = imagecreatetruecolor(480, 480);
    foreach (range(0, 479) as $x) {
        $shade = 200 + (int) (18 * sin($x / 17));
        imageline($photo, $x, 0, $x, 330, imagecolorallocate($photo, $shade, $shade - 6, $shade - 10));
    }
    imagefilledrectangle($photo, 0, 330, 479, 479, imagecolorallocate($photo, 214, 206, 198));
    if ($withCake) {
        imagefilledellipse($photo, 240, 350, 450, 200, imagecolorallocate($photo, 240, 240, 238));
        $side = imagecolorallocate($photo, 150, 60, 70);
        imagefilledellipse($photo, 240, 340, 340, 150, $side);
        imagefilledrectangle($photo, 70, 190, 410, 340, $side);
        imagefilledellipse($photo, 240, 190, 340, 130, imagecolorallocate($photo, 236, 190, 200));
        foreach (range(0, 345, 15) as $degrees) {
            [$x, $y] = [(int) (240 + 150 * sin(deg2rad($degrees))), (int) (182 + 52 * cos(deg2rad($degrees)))];
            imagefilledellipse($photo, $x, $y, 34, 28, imagecolorallocate($photo, 120, 40, 50));
            imagefilledellipse($photo, $x, $y - 3, 22, 17, imagecolorallocate($photo, 225, 120, 130));
        }
    }
    $file = tempnam(sys_get_temp_dir(), 'room').'.png';
    imagepng($photo, $file);

    return $file;
}

test('a cake photographed in a real room is found and measured, not only one on a plain background', function () {
    $fit = app(DesignPhotoReader::class)->readFit(roomPhoto());

    expect($fit)->not->toBeNull()
        ->and($fit['x'])->toEqualWithDelta(0.5, 0.03)
        ->and($fit['r'])->toEqualWithDelta(170 / 480, 0.03)
        ->and($fit['top'])->toEqualWithDelta(255 / 480, 0.05)
        ->and($fit['bottom'])->toEqualWithDelta(415 / 480, 0.04)
        ->and($fit['top_curve'])->toEqualWithDelta(65 / 480, 0.05);
});

test('a photo of a room without a cake is not taken for one', function () {
    expect(app(DesignPhotoReader::class)->readFit(roomPhoto(withCake: false)))->toBeNull();
});

test('candles standing in a row across a cake are cut out one by one, down to their foot', function () {
    $photo = imagecreatefrompng(roomPhoto());
    $candles = [130 => [40, 90, 200], 200 => [220, 40, 90], 280 => [40, 150, 60], 350 => [230, 120, 30]];
    foreach ($candles as $x => $color) {
        imagefilledrectangle($photo, $x - 6, 60, $x + 6, 170, imagecolorallocate($photo, ...$color));
    }
    $file = tempnam(sys_get_temp_dir(), 'candles').'.png';
    imagepng($photo, $file);

    $toppings = app(DesignPhotoReader::class)->read($file)['toppings'];
    usort($toppings, fn (array $one, array $other) => sin(deg2rad($one['angle'])) * $one['ring'] <=> sin(deg2rad($other['angle'])) * $other['ring']);

    expect($toppings)->toHaveCount(4);
    foreach (array_keys($candles) as $k => $x) {
        [$width, $height] = getimagesizefromstring($toppings[$k]['webp']);
        expect($toppings[$k]['kind'])->toBe('cutout')
            ->and(sin(deg2rad($toppings[$k]['angle'])) * $toppings[$k]['ring'])->toEqualWithDelta(($x - 240) / 170, 0.06)
            ->and($width)->toBeLessThan(24)
            ->and($height)->toEqualWithDelta(111, 14);
    }
});

test('a cake on a tall glass stand is measured without its stand, not taken for one seen from above', function () {
    $photo = imagecreatetruecolor(480, 480);
    imagefilledrectangle($photo, 0, 0, 479, 329, imagecolorallocate($photo, 128, 128, 130));
    imagefilledrectangle($photo, 0, 330, 479, 479, imagecolorallocate($photo, 150, 95, 50));
    $glass = imagecolorallocate($photo, 172, 150, 128);
    imagefilledellipse($photo, 240, 325, 330, 60, $glass);
    imagefilledrectangle($photo, 218, 340, 262, 430, $glass);
    imagefilledellipse($photo, 240, 432, 140, 44, $glass);
    imagefilledellipse($photo, 240, 318, 270, 34, imagecolorallocate($photo, 200, 150, 70));
    $side = imagecolorallocate($photo, 236, 200, 212);
    imagefilledellipse($photo, 240, 312, 236, 24, $side);
    imagefilledrectangle($photo, 122, 180, 358, 312, $side);
    imagefilledellipse($photo, 240, 180, 236, 20, imagecolorallocate($photo, 250, 244, 246));
    $file = tempnam(sys_get_temp_dir(), 'stand').'.png';
    imagepng($photo, $file);

    $fit = app(DesignPhotoReader::class)->readFit($file);

    expect($fit)->not->toBeNull()
        ->and($fit['r'])->toEqualWithDelta(118 / 480, 0.02)
        ->and($fit['bottom'])->toEqualWithDelta(324 / 480, 0.03)
        ->and($fit['top_curve'])->toBeLessThan(0.08);
});

/** A glazed chocolate cake on white with chocolate kisses apart from each other on it, at the given angles (0 = the front). */
function kissesPhoto(array $angles): string
{
    $photo = imagecreatetruecolor(600, 600);
    imagefill($photo, 0, 0, 0xFEFEFE);
    [$cx, $cy, $r, $b] = [300, 260, 220, 70];
    imagefilledellipse($photo, $cx, $cy + 140, 2 * $r, 2 * $b + 16, 0x3A3536);
    imagefilledrectangle($photo, $cx - $r, $cy, $cx + $r, $cy + 140, 0x3A3536);
    imagefilledellipse($photo, $cx, $cy, 2 * $r, 2 * $b, 0x4A4547);
    // A thin line piped round through them.
    imageellipse($photo, $cx, $cy, (int) (1.7 * $r), (int) (1.7 * $b), 0xA06040);
    usort($angles, fn (int $one, int $other) => cos(deg2rad($one)) <=> cos(deg2rad($other)));
    foreach ($angles as $angle) {
        [$across, $toward] = [0.82 * sin(deg2rad($angle)), 0.82 * cos(deg2rad($angle))];
        $near = 1 / (1 - $toward / 5);
        $x = (int) ($cx + $across * $near * $r);
        $y = (int) ($cy + ($toward * $near - 0.208) / 1.042 * $b);
        $half = (int) (32 * $near);
        imagefilledellipse($photo, $x, $y, 2 * $half, (int) (2 * $half * $b / $r), 0x4A1A12);
        imagefilledpolygon($photo, [$x - $half, $y, $x + $half, $y, $x + (int) ($half * 0.7), $y - (int) ($half * 0.7), $x, $y - (int) (1.5 * $half), $x - (int) ($half * 0.7), $y - (int) ($half * 0.7)], 0x4A1A12);
    }
    $file = tempnam(sys_get_temp_dir(), 'kisses').'.png';
    imagepng($photo, $file);

    return $file;
}

/** What SpacedRing reads off kissesPhoto(), whose cake is where it was drawn. */
function spacedRing(array $angles): ?array
{
    $photo = imagecreatefrompng(kissesPhoto($angles));

    return app(SpacedRing::class)->find($photo, $photo, 1, app(Silhouette::class)->find($photo), ['x' => 300, 'r' => 220, 'center' => 260, 'curve' => 70]);
}

test('like toppings standing apart but evenly round the top are read as one ring, painted out of the top', function () {
    $reading = spacedRing([30, 90, 150, 210, 270, 330]);

    expect($reading)->not->toBeNull();
    $ring = $reading['toppings'][0];
    expect($ring['count'])->toBe(6)
        ->and($ring['kind'])->toBe('cutout')
        ->and($ring['ring'])->toEqualWithDelta(0.82, 0.08)
        ->and($ring['angle'])->toEqualWithDelta(30, 6)
        ->and($ring['size'])->toEqualWithDelta(0.29, 0.05);

    // Its picture is whole, up to its pointed tip.
    [$width, $height] = getimagesizefromstring($ring['webp']);
    expect($height / $width)->toBeGreaterThan(0.8);

    // Where the front ones stood the top shows its own dark color; the back ones' tips are cleared.
    $top = imagecreatefromstring($reading['top']);
    $front = imagecolorsforindex($top, imagecolorat($top, 408, 300));
    expect(abs($front['red'] - $front['blue']))->toBeLessThan(25)
        ->and(imagecolorsforindex($top, imagecolorat($top, 220, 165))['alpha'])->toBeGreaterThan(100);
});

test('like toppings put unevenly on a top are not taken for a ring', function () {
    expect(spacedRing([20, 65, 115, 290]))->toBeNull()
        ->and(spacedRing([0, 40, 100, 150, 260]))->toBeNull();
});
