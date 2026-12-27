<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'name', 'slug', 'description', 'price', 'old_price',
        'stock', 'image', 'rating', 'sales_count', 'featured',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'old_price' => 'integer',
            'stock' => 'integer',
            'rating' => 'float',
            'sales_count' => 'integer',
            'featured' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->latest();
    }

    /** Real average rating from customer reviews, or null when there are none. */
    public function getReviewsAverageAttribute(): ?float
    {
        $average = $this->reviews_avg_rating ?? $this->reviews()->avg('rating');

        return $average === null ? null : round((float) $average, 1);
    }

    /** Percentage of the initial stock that has been sold (for the amazing-offer bar). */
    public function getSoldPercentAttribute(): int
    {
        $initial = $this->sales_count + $this->stock;

        return $initial > 0 ? min(100, (int) round($this->sales_count / $initial * 100)) : 0;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function getDiscountPercentAttribute(): ?int
    {
        if (! $this->old_price || $this->old_price <= $this->price) {
            return null;
        }

        return (int) round((1 - $this->price / $this->old_price) * 100);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('featured', true);
    }

    public function scopeDiscounted(Builder $query): Builder
    {
        return $query->whereNotNull('old_price')->whereColumn('old_price', '>', 'price');
    }
}
