<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reservation extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'hotel_id',
        'reservation_code',
        'guest_id',
        'room_id',
        'room_type_id',
        'check_in_date',
        'check_out_date',
        'adults',
        'children',
        'status',
        'source',
        'total_amount',
        'paid_amount',
        'balance_amount',
        'special_requests',
        'idempotency_key',
        'cancellation_reason',
        'checked_in_at',
        'checked_out_at',
        'ota_reference',
        'ota_unit',
        'ota_version',
        'is_overbooked',
        'cancelled_at',
        'no_show_at',
        'agent_id',
        'promo_code',
        'discount_amount',
        'group_code',
    ];

    /** Bookings that occupy a room. */
    public const HOLDS_ROOM = ['CONFIRMED', 'CHECKED_IN'];

    protected $casts = [
        'check_in_date' => DateOnly::class,
        'check_out_date' => DateOnly::class,
        'adults' => 'integer',
        'children' => 'integer',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'balance_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'checked_in_at' => 'datetime',
        'checked_out_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'no_show_at' => 'datetime',
        'is_overbooked' => 'boolean',
    ];

    /** @return list<string> every night of the stay as Y-m-d */
    public function nights(): array
    {
        $nights = [];
        for ($day = $this->check_in_date->copy(); $day->lt($this->check_out_date); $day->addDay()) {
            $nights[] = $day->toDateString();
        }

        return $nights;
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Commission::class, 'agent_id');
    }

    public function folio(): HasOne
    {
        return $this->hasOne(Folio::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
