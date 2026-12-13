<?php

namespace App\Services;

use App\Data\CartItem;

/** The session cart (no database rows until checkout). Stores plain arrays; hands out CartItem objects. */
class CartService
{
    protected string $sessionKey = 'cake_cart';

    public function __construct(private PublicUploads $uploads) {}

    public function add(CartItem $item): void
    {
        $this->save([...$this->items(), $item]);
    }

    /** Removes one cake. A photo cake's picture goes with it: nothing else uses it until the order is placed. */
    public function remove(string $id): void
    {
        $removed = collect($this->items())->first(fn (CartItem $item) => $item->id === $id);

        if ($removed?->isPhotoCake()) {
            $this->uploads->delete($removed->photoImage);
        }

        $this->save(array_values(array_filter($this->items(), fn (CartItem $item) => $item->id !== $id)));
    }

    /** Puts a changed cake (the same id) in place of the one in the cart, e.g. after a recheck. */
    public function replace(CartItem $changed): void
    {
        $this->save(array_map(fn (CartItem $item) => $item->id === $changed->id ? $changed : $item, $this->items()));
    }

    /** @return list<CartItem> */
    public function items(): array
    {
        $stored = session($this->sessionKey, []);

        return array_values(array_map(CartItem::fromSession(...), is_array($stored) ? array_filter($stored, is_array(...)) : []));
    }

    public function isEmpty(): bool
    {
        return $this->items() === [];
    }

    public function total(): float
    {
        return round(array_sum(array_map(fn (CartItem $item) => $item->subtotal(), $this->items())), 2);
    }

    public function count(): int
    {
        return array_sum(array_map(fn (CartItem $item) => $item->quantity, $this->items()));
    }

    public function clear(): void
    {
        session()->forget($this->sessionKey);
    }

    /** @param  list<CartItem>  $items */
    private function save(array $items): void
    {
        session([$this->sessionKey => array_map(fn (CartItem $item) => $item->toSession(), $items)]);
    }
}
