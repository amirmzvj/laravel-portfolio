<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Session cart stored as [product_id => quantity].
 */
class Cart
{
    public static function items(): array
    {
        return session('cart', []);
    }

    public static function count(): int
    {
        return (int) array_sum(self::items());
    }

    public static function add(int $productId, int $quantity = 1): void
    {
        $cart = self::items();
        $cart[$productId] = ($cart[$productId] ?? 0) + $quantity;
        session(['cart' => $cart]);
    }

    public static function set(int $productId, int $quantity): void
    {
        $cart = self::items();
        if ($quantity <= 0) {
            unset($cart[$productId]);
        } else {
            $cart[$productId] = $quantity;
        }
        session(['cart' => $cart]);
    }

    public static function remove(int $productId): void
    {
        $cart = self::items();
        unset($cart[$productId]);
        session(['cart' => $cart]);
    }

    public static function clear(): void
    {
        session()->forget(['cart', 'coupon']);
    }

    /**
     * Cart lines with their product models.
     *
     * @return Collection<int, array{product: Product, quantity: int, subtotal: int}>
     */
    public static function lines(): Collection
    {
        $cart = self::items();
        if ($cart === []) {
            return collect();
        }

        return Product::with('category')
            ->whereIn('id', array_keys($cart))
            ->get()
            ->map(fn (Product $product) => [
                'product' => $product,
                'quantity' => (int) $cart[$product->id],
                'subtotal' => $product->price * (int) $cart[$product->id],
            ])
            ->values();
    }

    public static function total(): int
    {
        return (int) self::lines()->sum('subtotal');
    }

    public static function discount(): int
    {
        return Coupon::discountFor(self::total());
    }

    /** Payable amount for the goods after the coupon discount (without shipping). */
    public static function payableTotal(): int
    {
        return self::total() - self::discount();
    }
}
