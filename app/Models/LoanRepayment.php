<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class LoanRepayment extends Model
{
    use BelongsToTenant;

    protected $fillable = ['hotel_id', 'employee_loan_id', 'payroll_id', 'amount', 'paid_on'];

    protected $casts = ['amount' => 'decimal:2', 'paid_on' => DateOnly::class];
}
