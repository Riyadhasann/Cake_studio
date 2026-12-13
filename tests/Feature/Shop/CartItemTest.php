<?php

use App\Data\CartItem;

test('a cart item saved before layers, designs and photo cakes existed still loads as one layer', function () {
    $item = CartItem::fromSession([
        'id' => 'old-1',
        'size_id' => '2',
        'size_label' => '1 kg',
        'sponge_id' => 3,
        'sponge_name' => 'Vanilla',
        'cream_id' => 4,
        'cream_name' => 'Butter Cream',
        'message' => '',
        'price' => '1500',
    ]);

    expect($item->sizeId)->toBe(2)
        ->and($item->price)->toBe(1500.0)
        ->and($item->quantity)->toBe(1)
        ->and($item->message)->toBeNull()
        ->and($item->designId)->toBeNull()
        ->and($item->isPhotoCake())->toBeFalse()
        ->and($item->kind())->toBe('Plain')
        ->and($item->layers)->toHaveCount(1)
        ->and($item->layers[0])->toMatchArray(['position' => 1, 'sponge_id' => 3, 'sponge_name' => 'Vanilla', 'cream_id' => 4, 'cream_name' => 'Butter Cream']);
});

test('a cart item keeps every field through the session', function () {
    $item = new CartItem(
        id: 'abc',
        sizeId: 1,
        sizeLabel: '2 kg',
        layers: [['position' => 1, 'sponge_id' => 1, 'sponge_name' => 'Chocolate', 'cream_id' => 2, 'cream_name' => 'Fresh Cream', 'sponge_color' => '#5b3a29', 'cream_color' => '#fff8ee']],
        price: 2100.0,
        quantity: 2,
        message: 'Happy birthday',
        messageColor: 'pink',
        designId: 5,
        designName: 'Red Velvet',
        designImage: 'storage/cake-designs/x.webp',
    );

    expect(CartItem::fromSession($item->toSession()))->toEqual($item)
        ->and($item->subtotal())->toBe(4200.0)
        ->and($item->kind())->toBe('Red Velvet');
});
