<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** What a passenger says about an organizer after a completed trip. */
class TripReview extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['rating' => 'integer', 'is_hidden' => 'boolean'];

    /** @return array{reviews:int, rating:float} */
    public static function summary(int $organizerId): array
    {
        $row = static::where('organizer_id', $organizerId)->where('is_hidden', false)->selectRaw('COUNT(*) AS n, AVG(rating) AS average')->toBase()->first();

        return ['reviews' => (int) $row->n, 'rating' => round((float) $row->average, 1)];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(TripPost::class, 'trip_post_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id')->withTrashed();
    }
}
