<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

/**
 * Session backed shopping cart. Guests can shop without an account, so the
 * cart only stores product ids and quantities.
 */
class Cart
{
    /**
     * Session key holding the cart contents.
     */
    public const SESSION_KEY = 'cart';

    public function __construct(private readonly Session $session) {}

    /**
     * Get the cart lines with their product and computed subtotal.
     *
     * @return Collection<int, array{product: Product, quantity: int, subtotal: float}>
     */
    public function items(): Collection
    {
        $contents = $this->contents();

        if ($contents->isEmpty()) {
            return $contents;
        }

        $products = Product::query()
            ->whereIn('id', $contents->keys())
            ->get()
            ->keyBy('id');

        return $contents
            ->map(function (int $quantity, int $productId) use ($products): ?array {
                $product = $products->get($productId);

                if ($product === null || $quantity < 1) {
                    return null;
                }

                return [
                    'product' => $product,
                    'quantity' => $quantity,
                    'subtotal' => $quantity * (float) $product->price,
                ];
            })
            ->filter()
            ->values();
    }

    /**
     * Get the raw product id => quantity map held in the session.
     *
     * @return Collection<int, int>
     */
    public function contents(): Collection
    {
        $raw = $this->session->get(self::SESSION_KEY, []);

        if (! is_array($raw)) {
            return collect();
        }

        return collect($raw)
            ->map(fn ($quantity): int => (int) $quantity)
            ->filter(fn (int $quantity): bool => $quantity > 0);
    }

    /**
     * Get the total number of units in the cart (navbar badge).
     */
    public function count(): int
    {
        return (int) $this->contents()->sum();
    }

    /**
     * Get the sum of every cart line subtotal.
     */
    public function subtotal(): float
    {
        return (float) $this->items()->sum('subtotal');
    }

    /**
     * Determine whether the cart holds anything.
     */
    public function isEmpty(): bool
    {
        return $this->contents()->isEmpty();
    }

    /**
     * Add a quantity of a product to the cart.
     *
     * @return array{ok: bool, message: string}
     */
    public function add(Product $product, int $quantity): array
    {
        if ($quantity < 1) {
            return ['ok' => false, 'message' => 'Please choose a valid quantity.'];
        }

        if ($product->isOutOfStock()) {
            return ['ok' => false, 'message' => 'Sorry, "'.$product->name.'" is out of stock.'];
        }

        $newQuantity = $this->currentQuantity($product) + $quantity;

        if ($newQuantity > $product->stock) {
            return [
                'ok' => false,
                'message' => "Only {$product->stock} unit(s) of \"{$product->name}\" are in stock.",
            ];
        }

        $this->put($product->id, $newQuantity);

        return ['ok' => true, 'message' => "\"{$product->name}\" added to your cart."];
    }

    /**
     * Set an exact quantity for a cart line (zero removes it).
     *
     * @return array{ok: bool, message: string}
     */
    public function update(Product $product, int $quantity): array
    {
        if ($quantity <= 0) {
            $this->remove($product->id);

            return ['ok' => true, 'message' => 'Item removed from your cart.'];
        }

        if ($quantity > $product->stock) {
            return [
                'ok' => false,
                'message' => "Only {$product->stock} unit(s) of \"{$product->name}\" are in stock.",
            ];
        }

        $this->put($product->id, $quantity);

        return ['ok' => true, 'message' => 'Cart updated.'];
    }

    /**
     * Remove a single line from the cart.
     */
    public function remove(int $productId): void
    {
        $contents = $this->contents()->all();
        unset($contents[$productId]);

        $this->session->put(self::SESSION_KEY, $contents);
    }

    /**
     * Empty the cart, used after a successful checkout.
     */
    public function clear(): void
    {
        $this->session->forget(self::SESSION_KEY);
    }

    /**
     * Get the quantity of a product already in the cart.
     */
    public function currentQuantity(Product $product): int
    {
        return (int) $this->contents()->get($product->id, 0);
    }

    /**
     * Persist a quantity in the session.
     */
    private function put(int $productId, int $quantity): void
    {
        $contents = $this->contents()->all();
        $contents[$productId] = $quantity;

        $this->session->put(self::SESSION_KEY, $contents);
    }
}
