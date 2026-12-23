<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A one-time link that lets Prime Booking staff open a hotel's PMS. */
class SupportLogin extends Model
{
    protected $fillable = ['hotel_id', 'token_hash', 'actor', 'reason', 'expires_at', 'used_at'];

    protected $casts = ['expires_at' => 'datetime', 'used_at' => 'datetime'];

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }
}
