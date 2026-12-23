<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One photo, video or voice clip of a trip. */
class TripMedia extends Model
{
    protected $table = 'trip_media';

    protected $guarded = ['id'];

    public function getUrlAttribute(): string
    {
        return media_url($this->path);
    }
}
