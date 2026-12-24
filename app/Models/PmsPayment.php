<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Subscription money received from a hotel for its PMS. */
class PmsPayment extends Model
{
    protected $fillable = ['pms_hotel_id', 'amount', 'method', 'reference', 'paid_until', 'recorded_by'];

    protected $casts = ['amount' => 'decimal:2', 'paid_until' => 'date'];

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(PmsHotel::class, 'pms_hotel_id')->withTrashed();
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by')->withTrashed();
    }
}
