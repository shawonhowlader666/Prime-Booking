<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/** One person's salary for one month. A paid payslip never changes again. */
class StaffPayslip extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'basic' => 'decimal:2', 'allowances' => 'decimal:2', 'bonus' => 'decimal:2', 'other_deduction' => 'decimal:2',
        'unpaid_days' => 'float', 'unpaid_deduction' => 'decimal:2', 'advance_deduction' => 'decimal:2', 'net' => 'decimal:2',
        'approved_at' => 'datetime', 'paid_at' => 'datetime',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'staff_member_id')->withTrashed();
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by')->withTrashed();
    }

    /** Salary for the days employed in the month, before any deduction. */
    public function earned(): float
    {
        return round(((float) $this->basic + (float) $this->allowances) * $this->employed_days / max(1, $this->month_days), 2);
    }

    public function monthLabel(): string
    {
        return Carbon::createFromFormat('!Y-m', $this->month)->format('F Y');
    }
}
