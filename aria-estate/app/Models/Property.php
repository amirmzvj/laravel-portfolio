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
