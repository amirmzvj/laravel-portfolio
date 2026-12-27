<?php

namespace App\Support;

use App\Models\Property;
use Illuminate\Support\Collection;

/**
 * Estimates a property's value from the average price per square metre of
 * active sale listings in the same neighborhood (falling back to the
 * overall average when the neighborhood has too little data), adjusted
 * for property type, building age and room count.
 */
class PriceEstimator
{
    /** Minimum sale listings before a neighborhood average is trusted. */
    public const MIN_SAMPLES = 2;

    public const TYPE_FACTORS = [
        'apartment' => 1.0,
        'duplex' => 1.05,
        'villa' => 1.10,
        'penthouse' => 1.15,
    ];

    /**
     * Per-neighborhood stats keyed by neighborhood name.
     *
     * @return Collection<string, object{neighborhood:string, city:string, total:int, sale_total:int, avg_per_meter:?int}>
     */
    public static function neighborhoodStats(): Collection
    {
        return Property::active()
            ->selectRaw(
                'neighborhood, city, COUNT(*) as total, '
                . "SUM(CASE WHEN \"transaction\" = 'sale' THEN 1 ELSE 0 END) as sale_total, "
                . "AVG(CASE WHEN \"transaction\" = 'sale' AND area > 0 THEN price * 1.0 / area END) as avg_per_meter"
            )
            ->groupBy('neighborhood', 'city')
            ->orderByDesc('total')
            ->get()
            ->map(function ($row) {
                $row->total = (int) $row->total;
                $row->sale_total = (int) $row->sale_total;
                $row->avg_per_meter = $row->avg_per_meter !== null
                    ? (int) round($row->avg_per_meter)
                    : null;

                return $row;
            })
            ->keyBy('neighborhood');
    }

    /** Average price per metre across all active sale listings. */
    public static function overallAvgPerMeter(): ?int
    {
        $avg = Property::active()
            ->where('transaction', 'sale')
            ->where('area', '>', 0)
            ->selectRaw('AVG(price * 1.0 / area) as avg_per_meter')
            ->value('avg_per_meter');

        return $avg !== null ? (int) round($avg) : null;
    }

    /**
     * @return array{
     *     estimate:int, low:int, high:int, avg_per_meter:int,
     *     used_fallback:bool, samples:int,
     *     type_factor:float, age_factor:float, rooms_factor:float, age:int
     * }|null
     */
    public static function estimate(
        string $neighborhood,
        int $area,
        int $rooms,
        ?int $yearBuilt,
        string $type
    ): ?array {
        $stats = self::neighborhoodStats()->get($neighborhood);

        $usedFallback = ! $stats
            || $stats->sale_total < self::MIN_SAMPLES
            || ! $stats->avg_per_meter;

        $avgPerMeter = $usedFallback
            ? self::overallAvgPerMeter()
            : $stats->avg_per_meter;

        if (! $avgPerMeter || $area <= 0) {
            return null;
        }

        $typeFactor = self::TYPE_FACTORS[$type] ?? 1.0;

        $age = $yearBuilt
            ? max(0, Fa::jalaliYear(now()) - $yearBuilt)
            : 10;
        // Nearly-new buildings get a small premium; each year of age
        // shaves 0.8% off, capped at a 20% discount.
        $ageFactor = max(0.80, 1.02 - 0.008 * $age);

        // A layout with more rooms than typical for its size is worth a
        // little more (and vice versa), within ±3%.
        $expectedRooms = max(1.0, $area / 45);
        $roomsFactor = 1 + max(-0.03, min(0.03, ($rooms - $expectedRooms) * 0.01));

        $estimate = $avgPerMeter * $area * $typeFactor * $ageFactor * $roomsFactor;
        $round = fn (float $value): int => (int) (round($value / 10_000_000) * 10_000_000);

        return [
            'estimate' => $round($estimate),
            'low' => $round($estimate * 0.90),
            'high' => $round($estimate * 1.10),
            'avg_per_meter' => $avgPerMeter,
            'used_fallback' => $usedFallback,
            'samples' => $usedFallback
                ? Property::active()->where('transaction', 'sale')->count()
                : $stats->sale_total,
            'type_factor' => $typeFactor,
            'age_factor' => $ageFactor,
            'rooms_factor' => $roomsFactor,
            'age' => $age,
        ];
    }
}
