<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** Rooms kept aside while a Prime Booking guest is paying. */
class RoomHold extends Model
{
    use BelongsToTenant;

    protected $fillable = ['hotel_id', 'room_type_id', 'token', 'check_in_date', 'check_out_date', 'units', 'expires_at'];

    protected $casts = [
        'check_in_date' => DateOnly::class,
        'check_out_date' => DateOnly::class,
        'expires_at' => 'datetime',
        'units' => 'integer',
    ];
}
