<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffLeaveRequest extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['from_date' => 'date', 'to_date' => 'date', 'days' => 'float', 'half_day' => 'boolean', 'decided_at' => 'datetime'];

    public function member(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'staff_member_id')->withTrashed();
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(StaffLeaveType::class, 'leave_type_id');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by')->withTrashed();
    }

    public function period(): string
    {
        return $this->from_date->equalTo($this->to_date)
            ? $this->from_date->format('d M Y')
            : $this->from_date->format('d M') . ' – ' . $this->to_date->format('d M Y');
    }
}
