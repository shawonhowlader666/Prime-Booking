<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RatePlan extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'hotel_id',
        'room_type_id',
        'title',
        'start_date',
        'end_date',
        'price_per_night',
        'is_active',
    ];

    protected $casts = [
        'start_date' => DateOnly::class,
        'end_date' => DateOnly::class,
        'price_per_night' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }
}
