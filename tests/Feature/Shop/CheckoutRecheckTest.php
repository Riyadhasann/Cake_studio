<?php

use App\Models\CakeDesign;
use App\Models\CakeSize;
use App\Models\CreamFlavor;
use App\Models\Order;
use App\Models\SpongeFlavor;
use App\Services\CartService;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->size = CakeSize::create(['label' => '2 kg', 'weight_kg' => 2, 'price' => 1800]);
    CakeSize::create(['label' => '3 kg', 'weight_kg' => 3, 'price' => 2500]);
    $this->sponge = SpongeFlavor::create(['name' => 'Chocolate', 'extra_price' => 100, 'is_active' => true, 'color' => '#5b3a29']);
    SpongeFlavor::create(['name' => 'Vanilla', 'extra_price' => 0, 'is_active' => true, 'is_default' => true, 'color' => '#f3e2b3']);
    $this->cream = CreamFlavor::create(['name' => 'Butter Cream', 'extra_price' => 0, 'is_active' => true, 'color' => '#fff1d6']);
});

/** @param  array<string, mixed>  $extra */
function addRecheckCake(array $extra = []): void
{
    $layer = ['sponge_flavor_id' => test()->sponge->id, 'cream_flavor_id' => test()->cream->id];

    test()->postJson(route('cart.add'), [
        'cake_size_id' => test()->size->id,
        'layers' => [$layer, $layer],
        'quantity' => 1,
        ...$extra,
    ])->assertOk();
}

function checkout(): TestResponse
{
    return test()->post(route('cart.place-order'), [
        'customer_name' => 'Mina', 'customer_phone' => '01700000000', 'customer_address' => 'Dhaka',
        'delivery_date' => now()->addDays(3)->toDateString(),
    ]);
}

test('a cake whose flavor was deleted is taken out of the cart instead of failing checkout', function () {
    addRecheckCake();
    $this->sponge->delete();

    checkout()->assertRedirect(route('cart.index'))->assertSessionHas('error')->assertSessionHasInput('customer_name', 'Mina');

    expect(Order::count())->toBe(0)
        ->and(app(CartService::class)->items())->toBe([]);
});

test('a cake whose flavor was hidden is taken out of the cart', function () {
    addRecheckCake();
    $this->sponge->update(['is_active' => false]);

    checkout()->assertRedirect(route('cart.index'))->assertSessionHas('error');

    expect(Order::count())->toBe(0);
});

test('a cake whose size was deleted is taken out of the cart', function () {
    addRecheckCake();
    $this->size->delete();

    checkout()->assertRedirect(route('cart.index'))->assertSessionHas('error');

    expect(Order::count())->toBe(0);
});

test('a cake whose design was deleted is taken out of the cart', function () {
    $design = CakeDesign::create(['name' => 'Roses', 'extra_price' => 300, 'is_active' => true]);
    addRecheckCake(['cake_design_id' => $design->id]);
    $design->delete();

    checkout()->assertRedirect(route('cart.index'))->assertSessionHas('error');

    expect(Order::count())->toBe(0);
});

test('a changed price is updated and shown before the order is placed', function () {
    addRecheckCake();
    $this->size->update(['price' => 2000]);

    checkout()->assertRedirect(route('cart.index'))->assertSessionHas('error');
    expect(Order::count())->toBe(0)
        ->and((float) app(CartService::class)->items()[0]['price'])->toBe(2200.0);

    // The customer has seen the new total: the second try goes through at today's price.
    checkout()->assertRedirect(route('cake-studio.index'));
    expect((float) Order::sole()->total)->toBe(2200.0);
});

test('an unchanged cart is ordered straight away', function () {
    addRecheckCake();

    checkout()->assertRedirect(route('cake-studio.index'));

    expect((float) Order::sole()->total)->toBe(2000.0);
});
