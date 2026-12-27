<?php

namespace App\Support;

use App\Models\Property;
use Illuminate\Support\Collection;

/**
 * Session-backed property selection: favorites and comparison list.
 * Only property IDs are stored in the session.
 */
class Selection
{
    public const COMPARE_MAX = 3;

    public const RECENT_MAX = 6;

    /** @return int[] */
    public static function favoriteIds(): array
    {
        return array_values(array_map('intval', session('favorites', [])));
    }

    /** @return int[] */
    public static function compareIds(): array
    {
        return array_values(array_map('intval', session('compare', [])));
    }

    public static function isFavorite(Property $property): bool
    {
        return in_array($property->id, self::favoriteIds(), true);
    }

    public static function inCompare(Property $property): bool
    {
        return in_array($property->id, self::compareIds(), true);
    }

    /** Toggle favorite; returns true when the property is now a favorite. */
    public static function toggleFavorite(Property $property): bool
    {
        $ids = self::favoriteIds();

        if (in_array($property->id, $ids, true)) {
            $ids = array_values(array_diff($ids, [$property->id]));
            session(['favorites' => $ids]);

            return false;
        }

        $ids[] = $property->id;
        session(['favorites' => $ids]);

        return true;
    }

    /**
     * Toggle comparison membership.
     *
     * @return string 'added'|'removed'|'full'
     */
    public static function toggleCompare(Property $property): string
    {
        $ids = self::compareIds();

        if (in_array($property->id, $ids, true)) {
            session(['compare' => array_values(array_diff($ids, [$property->id]))]);

            return 'removed';
        }

        if (count($ids) >= self::COMPARE_MAX) {
            return 'full';
        }

        $ids[] = $property->id;
        session(['compare' => $ids]);

        return 'added';
    }

    public static function clearCompare(): void
    {
        session()->forget('compare');
    }

    /** Favorite properties, in the order they were added. */
    public static function favorites(): Collection
    {
        return self::propertiesInOrder(self::favoriteIds());
    }

    /** Comparison properties, in the order they were added. */
    public static function compareProperties(): Collection
    {
        return self::propertiesInOrder(self::compareIds());
    }

    /** @return int[] most recently viewed first */
    public static function recentIds(): array
    {
        return array_values(array_map('intval', session('recently_viewed', [])));
    }

    /** Remember a property view; the newest view comes first. */
    public static function recordView(Property $property): void
    {
        $ids = array_values(array_diff(self::recentIds(), [$property->id]));
        array_unshift($ids, $property->id);
        session(['recently_viewed' => array_slice($ids, 0, self::RECENT_MAX)]);
    }

    /** Recently viewed properties, optionally excluding one (the current). */
    public static function recentlyViewed(?Property $exclude = null): Collection
    {
        $ids = self::recentIds();
        if ($exclude) {
            $ids = array_values(array_diff($ids, [$exclude->id]));
        }

        return self::propertiesInOrder($ids);
    }

    /** @param int[] $ids */
    private static function propertiesInOrder(array $ids): Collection
    {
        if ($ids === []) {
            return collect();
        }

        $properties = Property::active()->with('agent')->whereIn('id', $ids)->get()->keyBy('id');

        return collect($ids)
            ->map(fn (int $id) => $properties->get($id))
            ->filter()
            ->values();
    }
}
