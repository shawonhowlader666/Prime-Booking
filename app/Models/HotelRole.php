<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class HotelRole extends Model
{
    use BelongsToTenant;

    protected $fillable = ['hotel_id', 'key', 'name', 'description', 'permissions'];

    protected $casts = ['permissions' => 'array'];
}
