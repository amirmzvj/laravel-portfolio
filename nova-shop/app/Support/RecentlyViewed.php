<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Recently viewed products kept in the session (most recent first, max 8).
 */
class RecentlyViewed
{
    public const MAX = 8;

    public static function record(int $productId): void
    {
        $ids = array_values(array_diff(
            array_map('intval', session('recently_viewed', [])),
            [$productId]
        ));
        array_unshift($ids, $productId);
        session(['recently_viewed' => array_slice($ids, 0, self::MAX)]);
    }

    /** @return Collection<int, Product> */
    public static function products(?int $excludeId = null, int $limit = 4): Collection
    {
        $ids = array_values(array_diff(
            array_map('intval', session('recently_viewed', [])),
            $excludeId ? [$excludeId] : []
        ));
        $ids = array_slice($ids, 0, $limit);
        if ($ids === []) {
            return collect();
        }

        return Product::with('category')->whereIn('id', $ids)->get()
            ->sortBy(fn (Product $product) => array_search($product->id, $ids, true))
            ->values();
    }
}
