<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Salary paid early; taken back from later payslips. */
class StaffAdvance extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['given_on' => 'date', 'amount' => 'decimal:2', 'monthly_recovery' => 'decimal:2', 'recovered' => 'decimal:2'];

    public function member(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'staff_member_id')->withTrashed();
    }

    public function outstanding(): float
    {
        return round((float) $this->amount - (float) $this->recovered, 2);
    }
}
