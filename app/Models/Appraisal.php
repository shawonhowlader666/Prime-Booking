<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appraisal extends Model
{
    use BelongsToTenant;

    protected $fillable = ['hotel_id', 'user_id', 'reviewer_id', 'reviewed_on', 'rating', 'comment'];

    protected $casts = ['reviewed_on' => DateOnly::class, 'rating' => 'integer'];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
