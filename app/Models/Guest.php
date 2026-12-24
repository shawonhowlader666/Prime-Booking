<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guest extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'hotel_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'id_type',
        'id_number_encrypted',
        'address',
        'is_vip',
        'notes',
    ];

    protected $casts = [
        'is_vip' => 'boolean',
        'id_number_encrypted' => 'encrypted',
    ];

    protected $hidden = ['id_number_encrypted'];

    protected $appends = ['full_name'];

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    /** Every word must be in the name, phone or email, so "Rahim Uddin" finds first name Rahim, last name Uddin. */
    public function scopeMatching(Builder $query, string $text): void
    {
        foreach (array_slice(preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $word) {
            $query->where(fn ($q) => $q->where('first_name', 'like', "%{$word}%")->orWhere('last_name', 'like', "%{$word}%")
                ->orWhere('phone', 'like', "%{$word}%")->orWhere('email', 'like', "%{$word}%"));
        }
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }
}
