<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffLeaveType extends Model
{
    protected $fillable = ['name', 'days_per_year', 'is_paid', 'is_active'];

    protected $casts = ['days_per_year' => 'float', 'is_paid' => 'boolean', 'is_active' => 'boolean'];
}
