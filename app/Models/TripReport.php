<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A member tells the admins that something is wrong with a trip. */
class TripReport extends Model
{
    public const REASONS = [
        'fraud'   => 'It looks like a scam',
        'wrong'   => 'Wrong price, date or place',
        'contact' => 'Asks to pay outside the site',
        'content' => 'Offensive photo, voice or text',
        'other'   => 'Something else',
    ];

    protected $guarded = ['id'];

    public function trip(): BelongsTo
    {
        return $this->belongsTo(TripPost::class, 'trip_post_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
