<?php

namespace App\Data;

/**
 * One cake in the session cart. The session keeps plain arrays (so carts saved by older versions still load);
 * CartService turns them into this and back, and everything else only sees this.
 *
 * @phpstan-type CartLayer array{position: int, sponge_id: int|null, sponge_name: string, cream_id: int|null, cream_name: string, sponge_color?: string|null, cream_color?: string|null}
 */
final readonly class CartItem
{
    /**
     * @param  list<CartLayer>  $layers  bottom layer first
     */
    public function __construct(
        public string $id,
        public int $sizeId,
        public string $sizeLabel,
        public array $layers,
        public float $price,
        public int $quantity = 1,
        public ?string $message = null,
        public ?string $messageColor = null,
        public ?int $designId = null,
        public ?string $designName = null,
        public ?string $designImage = null,
        public ?string $photoImage = null,
    ) {}

    /**
     * Reads a cart item as the session stores it. Fields added after the first carts were saved (layers, designs,
     * message colors, photo cakes) get their "none" value; a cart item from before layers existed is one layer.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromSession(array $data): self
    {
        $layers = is_array($data['layers'] ?? null) ? $data['layers'] : [[
            'position' => 1,
            'sponge_id' => $data['sponge_id'] ?? null,
            'sponge_name' => $data['sponge_name'] ?? '',
            'cream_id' => $data['cream_id'] ?? null,
            'cream_name' => $data['cream_name'] ?? '',
        ]];
        $layers = array_values(array_filter($layers, is_array(...)));

        return new self(
            id: self::text($data['id'] ?? null) ?? '',
            sizeId: self::number($data['size_id'] ?? null) ?? 0,
            sizeLabel: self::text($data['size_label'] ?? null) ?? '',
            layers: array_map(self::layer(...), $layers, array_keys($layers)),
            price: is_numeric($data['price'] ?? null) ? (float) $data['price'] : 0.0,
            quantity: max(1, self::number($data['quantity'] ?? null) ?? 1),
            message: self::text($data['message'] ?? null),
            messageColor: self::text($data['message_color'] ?? null),
            designId: self::number($data['design_id'] ?? null),
            designName: self::text($data['design_name'] ?? null),
            designImage: self::text($data['design_image'] ?? null),
            photoImage: self::text($data['photo_image'] ?? null),
        );
    }

    /** @return array<string, mixed> the session's shape (the same keys the cart has always used) */
    public function toSession(): array
    {
        return [
            'id' => $this->id,
            'size_id' => $this->sizeId,
            'size_label' => $this->sizeLabel,
            'design_id' => $this->designId,
            'design_name' => $this->designName,
            'design_image' => $this->designImage,
            'photo_image' => $this->photoImage,
            'layers' => $this->layers,
            'message' => $this->message,
            'message_color' => $this->messageColor,
            'quantity' => $this->quantity,
            'price' => $this->price,
        ];
    }

    /**
     * The same cake priced again (RecheckCart): today's size name, layer names and colors, and price.
     *
     * @param  list<CartLayer>  $layers
     */
    public function repriced(string $sizeLabel, array $layers, float $price): self
    {
        return new self(
            $this->id, $this->sizeId, $sizeLabel, $layers, $price, $this->quantity, $this->message,
            $this->messageColor, $this->designId, $this->designName, $this->designImage, $this->photoImage,
        );
    }

    public function subtotal(): float
    {
        return $this->price * $this->quantity;
    }

    public function isPhotoCake(): bool
    {
        return $this->photoImage !== null && $this->photoImage !== '';
    }

    /** What kind of cake it is, for the cart: a photo cake, the design's name, or plain. */
    public function kind(): string
    {
        return $this->isPhotoCake() ? 'Photo cake' : ($this->designName ?? 'Plain');
    }

    /**
     * @param  array<mixed>  $layer
     * @return CartLayer
     */
    private static function layer(array $layer, int $index): array
    {
        return [
            'position' => self::number($layer['position'] ?? null) ?? $index + 1,
            'sponge_id' => self::number($layer['sponge_id'] ?? null),
            'sponge_name' => self::text($layer['sponge_name'] ?? null) ?? '',
            'cream_id' => self::number($layer['cream_id'] ?? null),
            'cream_name' => self::text($layer['cream_name'] ?? null) ?? '',
            'sponge_color' => self::text($layer['sponge_color'] ?? null),
            'cream_color' => self::text($layer['cream_color'] ?? null),
        ];
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }

    private static function number(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }
}
