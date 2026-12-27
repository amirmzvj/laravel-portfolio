<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inquiry extends Model
{
    use HasFactory;

    /** Bookable visit time slots: stored value => Persian label. */
    public const VISIT_TIMES = [
        '10-12' => '۱۰ تا ۱۲ صبح',
        '12-14' => '۱۲ تا ۱۴',
        '16-18' => '۱۶ تا ۱۸ عصر',
        '18-20' => '۱۸ تا ۲۰ شب',
    ];

    protected $fillable = [
        'property_id', 'name', 'phone', 'message', 'visit_date', 'visit_time',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
