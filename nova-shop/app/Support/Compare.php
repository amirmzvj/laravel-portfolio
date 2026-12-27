<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Session product comparison (max 3 products), stored as a list of ids.
 */
class Compare
{
    public const MAX = 3;

    /** @return int[] */
    public static function ids(): array
    {
        return array_values(array_map('intval', session('compare', [])));
    }

    public static function count(): int
    {
        return count(self::ids());
    }

    public static function contains(int $productId): bool
    {
        return in_array($productId, self::ids(), true);
    }

    /** Toggle a product; returns a Persian status message. */
    public static function toggle(int $productId): array
    {
        $ids = self::ids();

        if (in_array($productId, $ids, true)) {
            $ids = array_values(array_diff($ids, [$productId]));
            session(['compare' => $ids]);

            return ['ok' => true, 'message' => 'کالا از مقایسه حذف شد.'];
        }

        if (count($ids) >= self::MAX) {
            return ['ok' => false, 'message' => 'حداکثر ' . Fa::digits(self::MAX) . ' کالا را می‌توانید مقایسه کنید؛ اول یکی را حذف کنید.'];
        }

        $ids[] = $productId;
        session(['compare' => $ids]);

        return ['ok' => true, 'message' => 'کالا به مقایسه اضافه شد.'];
    }

    public static function remove(int $productId): void
    {
        session(['compare' => array_values(array_diff(self::ids(), [$productId]))]);
    }

    public static function clear(): void
    {
        session()->forget('compare');
    }

    /** @return Collection<int, Product> products in the order they were added */
    public static function products(): Collection
    {
        $ids = self::ids();
        if ($ids === []) {
            return collect();
        }

        return Product::with('category')->whereIn('id', $ids)->get()
            ->sortBy(fn (Product $product) => array_search($product->id, $ids, true))
            ->values();
    }
}
