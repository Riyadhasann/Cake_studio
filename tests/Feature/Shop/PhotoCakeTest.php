<?php

use App\Models\CakeCustomization;
use App\Models\CakeDesign;
use App\Models\CakeSize;
use App\Models\CreamFlavor;
use App\Models\SpongeFlavor;
use App\Models\User;
use App\Services\Images\TopFaceFinder;
use App\Services\SiteSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');

    $this->size = CakeSize::create(['label' => '2 kg', 'weight_kg' => 2, 'price' => 1800]);
    $this->sponge = SpongeFlavor::create(['name' => 'Chocolate', 'extra_price' => 0, 'is_active' => true, 'color' => '#5b3a29']);
    $this->cream = CreamFlavor::create(['name' => 'Butter Cream', 'extra_price' => 0, 'is_active' => true, 'color' => '#fff1d6']);
});

/** @param  array<string, mixed>  $extra */
function photoCake(array $extra = []): array
{
    return [
        'cake_size_id' => test()->size->id,
        'cake_type' => 'photo',
        'photo' => UploadedFile::fake()->image('party.jpg', 800, 600),
        'layers' => [
            ['sponge_flavor_id' => test()->sponge->id, 'cream_flavor_id' => test()->cream->id],
            ['sponge_flavor_id' => test()->sponge->id, 'cream_flavor_id' => test()->cream->id],
        ],
        'quantity' => 1,
        ...$extra,
    ];
}

function placePhotoOrder(): void
{
    test()->post(route('cart.place-order'), [
        'customer_name' => 'Mina', 'customer_phone' => '01700000000', 'customer_address' => 'Dhaka',
        'delivery_date' => now()->addDays(3)->toDateString(),
    ])->assertRedirect();
}

test('the studio offers a photo cake with its price', function () {
    app(SiteSettings::class)->put(['photo_cake_price' => '350']);

    $this->get(route('cake-studio.index'))->assertOk()
        ->assertSee('Select cake type')
        ->assertSee('Photo cake')
        ->assertSee('photoPrice: 350', false);
});

test('a photo cake keeps the customer\'s picture and adds the photo cake price', function () {
    app(SiteSettings::class)->put(['photo_cake_price' => '350']);

    $this->post(route('cart.add'), photoCake(), ['Accept' => 'application/json'])->assertOk();

    $item = session('cake_cart')[0];
    expect($item['price'])->toEqual(2150)
        ->and($item['photo_image'])->toStartWith('storage/cake-orders/');
    Storage::disk('public')->assertExists(substr($item['photo_image'], strlen('storage/')));

    $this->get(route('cart.index'))->assertSee('Photo cake')->assertSee($item['photo_image'], false);

    placePhotoOrder();

    expect(CakeCustomization::sole())->photo_image->toBe($item['photo_image'])->cake_design_id->toBeNull();
});

test('the baker sees and can download the photo on the orders page', function () {
    $this->post(route('cart.add'), photoCake(), ['Accept' => 'application/json'])->assertOk();
    placePhotoOrder();
    $path = CakeCustomization::sole()->photo_image;

    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true])->save();

    $this->actingAs($admin)->get(route('admin.orders.index'))->assertOk()
        ->assertSee('Photo cake')
        ->assertSee('Download photo')
        ->assertSee(asset($path), false);
});

test('a photo cake needs a photo', function () {
    $this->post(route('cart.add'), photoCake(['photo' => null]), ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('photo');
});

test('a photo cake can\'t also have a design', function () {
    $design = CakeDesign::create(['name' => 'Roses', 'extra_price' => 500, 'is_active' => true]);

    $this->post(route('cart.add'), photoCake(['cake_design_id' => $design->id]), ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('cake_design_id');
});

test('a photo is refused on a normal cake', function () {
    $this->post(route('cart.add'), photoCake(['cake_type' => 'normal']), ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('photo');
});

test('a photo over 4 MB or that is not a picture is refused', function (UploadedFile $file) {
    $this->post(route('cart.add'), photoCake(['photo' => $file]), ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('photo');

    expect(Storage::disk('public')->allFiles('cake-orders'))->toBeEmpty();
})->with([
    'too big' => fn () => UploadedFile::fake()->image('huge.jpg', 100, 100)->size(4097),
    'not a picture' => fn () => UploadedFile::fake()->create('notes.pdf', 50, 'application/pdf'),
    'a gif' => fn () => UploadedFile::fake()->image('moving.gif', 100, 100),
]);

test('removing a photo cake from the cart deletes its photo', function () {
    $this->post(route('cart.add'), photoCake(), ['Accept' => 'application/json'])->assertOk();
    $item = session('cake_cart')[0];

    $this->delete(route('cart.remove', $item['id']))->assertRedirect();

    Storage::disk('public')->assertMissing(substr($item['photo_image'], strlen('storage/')));
});

test('deleting an order deletes its photo', function () {
    $this->post(route('cart.add'), photoCake(), ['Accept' => 'application/json'])->assertOk();
    placePhotoOrder();
    $customization = CakeCustomization::sole();

    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true])->save();
    $this->actingAs($admin)->delete(route('admin.orders.destroy', $customization->order_id))->assertRedirect();

    Storage::disk('public')->assertMissing(substr($customization->photo_image, strlen('storage/')));
});

test('the admin sets the photo cake price', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true])->save();

    $this->actingAs($admin)->put(route('admin.settings.update'), ['name' => 'Cake Studio', 'photo_cake_price' => '250'])
        ->assertSessionHasNoErrors();

    expect(app(SiteSettings::class)->photoCakePrice())->toEqual(250.0);

    $this->actingAs($admin)->put(route('admin.settings.update'), ['name' => 'Cake Studio', 'photo_cake_price' => '-5'])
        ->assertSessionHasErrors('photo_cake_price');
});

test('the top of a cut cake photo is found, so the photo can be printed on it', function () {
    // A brown cake on white: an elliptic top (centre 200, 100; radii 150, 50), straight walls, and a see-through cut
    // from the centre of the top down to the front.
    $image = imagecreatetruecolor(400, 300);
    imagesavealpha($image, true);
    imagealphablending($image, false);
    imagefill($image, 0, 0, imagecolorallocate($image, 250, 250, 250));
    $brown = imagecolorallocate($image, 150, 90, 50);
    imagefilledrectangle($image, 50, 100, 350, 260, $brown);
    imagefilledellipse($image, 200, 100, 300, 100, $brown);
    imagefilledpolygon($image, [200, 100, 110, 140, 110, 250, 290, 250, 290, 140], imagecolorallocatealpha($image, 0, 0, 0, 127));
    $file = tempnam(sys_get_temp_dir(), 'cake').'.png';
    imagepng($image, $file);

    $top = app(TopFaceFinder::class)->find($file, ['top' => [[110, 140], [200, 100], [290, 140]], 'bottom' => []]);
    @unlink($file);

    expect($top)->not->toBeNull()
        ->and($top['cx'])->toEqualWithDelta(200, 3)
        ->and($top['rx'])->toEqualWithDelta(150, 3)
        ->and($top['cy'])->toEqualWithDelta(100, 4)
        ->and($top['ry'])->toEqualWithDelta(50, 4);
});
