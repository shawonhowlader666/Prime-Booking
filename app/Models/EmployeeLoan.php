<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmployeeLoan extends Model
{
    use BelongsToTenant;

    // "repaid" is changed only by LoanService, together with a repayment row.
    protected $fillable = ['hotel_id', 'user_id', 'amount', 'installment', 'given_on', 'purpose', 'created_by_user_id'];

    protected $casts = ['amount' => 'decimal:2', 'installment' => 'decimal:2', 'repaid' => 'decimal:2', 'given_on' => DateOnly::class];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function repayments(): HasMany
    {
        return $this->hasMany(LoanRepayment::class);
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereColumn('repaid', '<', 'amount');
    }

    public function due(): float
    {
        return round((float) $this->amount - (float) $this->repaid, 2);
    }
}
