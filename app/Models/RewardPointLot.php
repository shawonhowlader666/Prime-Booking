<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One credit of reward points (a stay, a refund, an opening balance) with its own
 * release date and expiry date. See the create_reward_point_lots migration.
 */
class RewardPointLot extends Model
{
    public const PENDING   = 'pending';
    public const AVAILABLE = 'available';
    public const SPENT     = 'spent';
    public const EXPIRED   = 'expired';
    public const CANCELLED = 'cancelled';

    protected $fillable = [
        'user_id', 'booking_id', 'reward_transaction_id', 'source',
        'points', 'remaining', 'status', 'release_at', 'expires_at', 'expiry_notified_at',
    ];

    protected $casts = [
        'points'             => 'integer',
        'remaining'          => 'integer',
        'release_at'         => 'datetime',
        'expires_at'         => 'datetime',
        'expiry_notified_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(RewardTransaction::class, 'reward_transaction_id');
    }

    /** Usable lots, the one that expires first at the front; lots without an expiry last. */
    public function scopeSpendable(Builder $query): Builder
    {
        return $query->where('status', self::AVAILABLE)
            ->where('remaining', '>', 0)
            ->orderByRaw('expires_at IS NULL')
            ->orderBy('expires_at')
            ->orderBy('id');
    }
}
