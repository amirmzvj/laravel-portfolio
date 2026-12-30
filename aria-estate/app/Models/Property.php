<?php

namespace App\Models;

use App\Support\Fa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Property extends Model
{
    use HasFactory;

    public const TRANSACTIONS = ['sale' => 'فروش', 'rent' => 'رهن و اجاره'];

    public const TYPES = [
        'apartment' => 'آپارتمان',
        'penthouse' => 'پنت‌هاوس',
        'villa' => 'ویلا',
        'duplex' => 'دوبلکس',
    ];

    public const STATUSES = [
        'active' => 'فعال',
        'reserved' => 'رزرو شده',
        'sold' => 'فروخته شده',
        'rented' => 'اجاره رفت',
    ];

    protected $fillable = [
        'agent_id', 'title', 'slug', 'description', 'transaction', 'type',
        'city', 'neighborhood', 'address', 'price', 'mortgage', 'rent',
        'area', 'rooms', 'bathrooms', 'floor', 'year_built',
        'parking', 'elevator', 'storage', 'balcony',
        'image', 'gallery', 'featured', 'status',
    ];

    protected $casts = [
        'price' => 'integer',
        'mortgage' => 'integer',
        'rent' => 'integer',
        'area' => 'integer',
        'rooms' => 'integer',
        'bathrooms' => 'integer',
        'floor' => 'integer',
        'year_built' => 'integer',
        'parking' => 'boolean',
        'elevator' => 'boolean',
        'storage' => 'boolean',
        'balcony' => 'boolean',
        'featured' => 'boolean',
        'gallery' => 'array',
    ];

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('featured', true);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function transactionLabel(): string
    {
        return self::TRANSACTIONS[$this->transaction] ?? $this->transaction;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /** Main price label shown on cards. */
    public function priceLabel(): string
    {
        if ($this->transaction === 'rent') {
            return 'رهن ' . Fa::moneyShort($this->mortgage);
        }

        return Fa::moneyShort($this->price);
    }

    public function rentLabel(): ?string
    {
        return $this->transaction === 'rent'
            ? 'اجاره ' . Fa::moneyShort($this->rent) . ' / ماه'
            : null;
    }

    public function pricePerMeter(): ?int
    {
        if ($this->transaction !== 'sale' || ! $this->area) {
            return null;
        }

        return (int) round($this->price / $this->area);
    }

    /**
     * This sale property's price per metre versus the average of its
     * neighborhood (real DB average of active sale listings). When the
     * neighborhood has fewer than two sale listings, the city average
     * is used instead and labelled as such.
     *
     * @return array{avg_per_meter:int, diff_percent:int, label:string, tone:string, samples:int, scope:string}|null
     */
    public function neighborhoodPriceSignal(): ?array
    {
        $perMeter = $this->pricePerMeter();
        if (! $perMeter) {
            return null;
        }

        $average = function (string $column, string $value): array {
            $row = static::active()
                ->where('transaction', 'sale')
                ->where('area', '>', 0)
                ->where($column, $value)
                ->selectRaw('COUNT(*) as samples, AVG(price * 1.0 / area) as avg_per_meter')
                ->first();

            return [(int) $row->samples, $row->avg_per_meter !== null ? (int) round($row->avg_per_meter) : null];
        };

        [$samples, $avg] = $average('neighborhood', $this->neighborhood);
        $scope = 'محله';
        if ($samples < 2 || ! $avg) {
            [$samples, $avg] = $average('city', $this->city);
            $scope = $this->city;
        }
        if ($samples < 2 || ! $avg) {
            return null;
        }

        $diff = (int) round(($perMeter - $avg) / $avg * 100);
        if (abs($diff) < 2) {
            $label = 'هم‌سطح میانگین ' . $scope;
            $tone = 'near';
        } elseif ($diff < 0) {
            $label = Fa::digits(abs($diff)) . '٪ پایین‌تر از میانگین ' . $scope;
            $tone = 'below';
        } else {
            $label = Fa::digits($diff) . '٪ بالاتر از میانگین ' . $scope;
            $tone = 'above';
        }

        return [
            'avg_per_meter' => $avg,
            'diff_percent' => $diff,
            'label' => $label,
            'tone' => $tone,
            'samples' => $samples,
            'scope' => $scope,
        ];
    }

    /** @return array<string, bool> feature label => available */
    public function features(): array
    {
        return [
            'پارکینگ' => (bool) $this->parking,
            'آسانسور' => (bool) $this->elevator,
            'انباری' => (bool) $this->storage,
            'بالکن' => (bool) $this->balcony,
        ];
    }

    /** All gallery images, main image first. */
    public function images(): array
    {
        $images = array_filter(array_merge([$this->image], $this->gallery ?? []));

        return array_values(array_unique($images));
    }
}
