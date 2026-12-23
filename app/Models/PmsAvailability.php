<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Rooms the hotel can still give to Prime Booking on a night. Prime Booking's own bookings are
 * not taken off yet. Rows exist only while the hotel runs its rooms in the PMS.
 */
class PmsAvailability extends Model
{
    protected $table = 'pms_availability';

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['room_id', 'date', 'available_qty'];

    protected $casts = ['room_id' => 'integer', 'available_qty' => 'integer'];
}
