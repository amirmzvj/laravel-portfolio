<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUS_PENDING = 'pending';

    protected $fillable = ['customer_name', 'phone', 'address', 'total', 'status', 'coupon_code', 'discount'];

    protected function casts(): array
    {
        return ['total' => 'integer', 'discount' => 'integer'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending' => 'در حال پردازش',
            'processing' => 'در حال آماده‌سازی',
            'shipped' => 'ارسال‌شده',
            'delivered' => 'تحویل‌شده',
            'cancelled' => 'لغوشده',
            default => $this->status,
        };
    }
}
