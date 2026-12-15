<?php

use App\Models\Order;
use App\Models\User;
use App\Services\SiteSettings;

beforeEach(function () {
    $this->admin = User::factory()->create();
    $this->admin->forceFill(['is_admin' => true])->save();
});

function listedOrder(array $attributes): Order
{
    return Order::forceCreate([
        'customer_name' => 'Customer',
        'customer_phone' => '01700000000',
        'customer_address' => 'Dhaka',
        'total' => 1000,
        'status' => 'pending',
        ...$attributes,
    ]);
}

test('waiting orders come first by delivery date, with the other statuses on their own tabs', function () {
    $later = listedOrder(['customer_name' => 'Later Lina', 'delivery_date' => now()->addDays(3)->toDateString()]);
    $sooner = listedOrder(['customer_name' => 'Sooner Sami', 'delivery_date' => now()->addDay()->toDateString()]);
    listedOrder(['customer_name' => 'Done Dina', 'status' => 'delivered', 'delivered_at' => now()]);
    listedOrder(['customer_name' => 'Gone Gita', 'status' => 'cancelled', 'cancel_reason' => 'Asked to']);

    $this->actingAs($this->admin)->get(route('admin.orders.index'))->assertOk()
        ->assertSeeInOrder(['Sooner Sami', 'Later Lina'])
        ->assertDontSee('Done Dina')->assertDontSee('Gone Gita');

    $this->get(route('admin.orders.index', ['tab' => 'delivered']))->assertOk()->assertSee('Done Dina')->assertDontSee('Sooner Sami');
    $this->get(route('admin.orders.index', ['tab' => 'cancelled']))->assertOk()->assertSee('Gone Gita')->assertDontSee('Done Dina');
    $this->get(route('admin.orders.index', ['tab' => 'all']))->assertOk()
        ->assertSeeInOrder(['Gone Gita', 'Done Dina', 'Sooner Sami', 'Later Lina']);
    expect($sooner->id)->toBeGreaterThan($later->id);
});

test('orders are found by number, name or phone, and long lists are paged', function () {
    $rafi = listedOrder(['customer_name' => 'Rafi Ahmed', 'customer_phone' => '01811112222']);
    listedOrder(['customer_name' => 'Nadia Khan', 'customer_phone' => '01933334444']);

    $this->actingAs($this->admin);
    $this->get(route('admin.orders.index', ['q' => 'rafi']))->assertSee('Rafi Ahmed')->assertDontSee('Nadia Khan');
    $this->get(route('admin.orders.index', ['q' => '3333']))->assertSee('Nadia Khan')->assertDontSee('Rafi Ahmed');
    $this->get(route('admin.orders.index', ['q' => '#'.$rafi->id]))->assertSee('Rafi Ahmed');
    $this->get(route('admin.orders.index', ['q' => 'nobody']))->assertSee('No orders match');

    foreach (range(1, 21) as $i) {
        listedOrder(['customer_name' => "Paged {$i}"]);
    }
    $this->get(route('admin.orders.index'))->assertSee('Page 1 of 2');
    $this->get(route('admin.orders.index', ['page' => 2]))->assertSee('Page 2 of 2');
});

test('the admin home shows the last 7 days of orders and sales, without cancelled ones', function () {
    listedOrder(['total' => 1500]);
    listedOrder(['total' => 2500, 'status' => 'delivered']);
    listedOrder(['total' => 9000, 'status' => 'cancelled']);

    $this->actingAs($this->admin)->get(route('admin.home'))->assertOk()
        ->assertSee('Sales in the last 7 days')->assertSee('৳4,000');
});

test('the photo cake price is set on the sizes page and the shop details form leaves it alone', function () {
    $this->actingAs($this->admin)->get(route('admin.sizes.index'))->assertOk()->assertSee('Extra price for a photo cake');
    $this->put(route('admin.sizes.photo-cake-price'), ['photo_cake_price' => '300'])->assertRedirect(route('admin.sizes.index'));

    $this->put(route('admin.settings.update'), ['name' => 'Cake Studio'])->assertSessionHasNoErrors();
    expect(app(SiteSettings::class)->photoCakePrice())->toEqual(300.0);
});
