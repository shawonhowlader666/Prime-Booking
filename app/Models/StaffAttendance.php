<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One person's working day. */
class StaffAttendance extends Model
{
    public const STATUSES = ['present' => 'Present', 'late' => 'Late', 'half_day' => 'Half day', 'absent' => 'Absent', 'leave' => 'On leave'];

    protected $guarded = ['id'];

    protected $casts = ['work_date' => 'date:Y-m-d', 'check_in' => 'datetime', 'check_out' => 'datetime'];

    public function member(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'staff_member_id')->withTrashed();
    }

    public function workedLabel(): string
    {
        return $this->worked_minutes > 0 ? intdiv($this->worked_minutes, 60) . 'h ' . ($this->worked_minutes % 60) . 'm' : '—';
    }
}
