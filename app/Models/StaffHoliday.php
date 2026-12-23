<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffHoliday extends Model
{
    protected $fillable = ['holiday_date', 'name'];

    protected $casts = ['holiday_date' => 'date:Y-m-d'];
}
