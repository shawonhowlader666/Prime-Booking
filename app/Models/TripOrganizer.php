<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** What the Trip Board keeps about a member who posts trips: profile text and the admin's controls. */
class TripOrganizer extends Model
{
    protected $guarded = ['id'];

    // Mirrors the column defaults, so a freshly created row reads the same as a stored one.
    protected $attributes = ['is_verified' => false, 'auto_approve' => false, 'is_blocked' => false];

    protected $casts = [
        'commission_rate' => 'float',
        'is_verified'     => 'boolean',
        'auto_approve'    => 'boolean',
        'is_blocked'      => 'boolean',
    ];

    public static function for(User $user): self
    {
        return static::firstOrCreate(['user_id' => $user->id]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
